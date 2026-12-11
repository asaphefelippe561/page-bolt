<?php
/**
 * Plugin side of the AI evaluator (Edge Function ai-compliance).
 *
 * The backend already validates the model's answer. This class validates it
 * AGAIN against the plugin's own checklist, because the plugin is what shows
 * the result: a result is only kept when
 *
 *   - its rule exists here, is an `llm` rule of the right scope and applies to
 *     the page's niche;
 *   - its status is one of pass / warn / fail / not_applicable;
 *   - a fail or warn quotes the text the plugin sent, literally — otherwise it
 *     becomes pass, marked `downgraded`;
 *   - every applicable rule came back — otherwise the block is "not
 *     evaluated". A missing verdict is never filled in.
 *
 * sanitize_results() is pure PHP, tested in tests/compliance-ai.php.
 */

if ( ! defined( 'ABSPATH' ) && ! defined( 'PAGEBOLT_TESTING' ) ) {
    exit;
}

class PageBolt_Compliance_AI {

    /** Matches the backend's MAX_BLOCKS: more than this goes in several requests. */
    const MAX_BLOCKS_PER_REQUEST = 80;

    /**
     * Evaluates titles/descriptions.
     *
     * @param array[] $blocks  [{ id, text, kind: title|description }]
     * @param string  $niche
     * @param array   $ctx     { product_name, language }
     * @return array {
     *   @type bool   $ok
     *   @type string $code     'evaluated' or the backend/transport error code
     *   @type array  $blocks   id => { evaluated, results[], error? }
     *   @type array  $usage    { calls, input_tokens, output_tokens, cached_tokens }
     *   @type string $model
     * }
     */
    public static function evaluate_blocks( array $blocks, $niche, array $ctx = array() ) {
        $rules  = PageBolt_Compliance::rules();
        $niche  = $rules->normalize_niche( $niche );
        $out    = self::empty_response();
        $texts  = array();

        foreach ( $blocks as $block ) {
            $texts[ $block['id'] ] = (string) $block['text'];
        }

        foreach ( array_chunk( $blocks, self::MAX_BLOCKS_PER_REQUEST ) as $chunk ) {
            $response = self::call( array(
                'mode'   => 'blocks',
                'niche'  => $niche,
                'blocks' => array_map( function ( $b ) {
                    return array( 'id' => (string) $b['id'], 'text' => (string) $b['text'], 'kind' => isset( $b['kind'] ) ? $b['kind'] : 'description' );
                }, $chunk ),
            ) + self::context( $ctx ) );

            if ( ! $response['ok'] ) {
                foreach ( $chunk as $b ) {
                    $out['blocks'][ $b['id'] ] = array( 'evaluated' => false, 'results' => array(), 'error' => $response['code'] );
                }
                $out['ok']   = false;
                $out['code'] = $response['code'];
                continue;
            }

            self::merge_usage( $out, $response['body'] );
            foreach ( isset( $response['body']['blocks'] ) ? (array) $response['body']['blocks'] : array() as $raw ) {
                $id = isset( $raw['id'] ) ? (string) $raw['id'] : '';
                if ( ! isset( $texts[ $id ] ) ) {
                    continue;
                }
                $out['blocks'][ $id ] = self::sanitize_block( $raw, $texts[ $id ], $rules, 'block', $niche );
            }
            foreach ( $chunk as $b ) {
                if ( ! isset( $out['blocks'][ $b['id'] ] ) ) {
                    $out['blocks'][ $b['id'] ] = array( 'evaluated' => false, 'results' => array(), 'error' => 'missing_from_response' );
                }
            }
        }

        return $out;
    }

    /**
     * Evaluates the rendered page: the visible text of the final HTML plus a
     * summary of where its links and buttons go.
     */
    public static function evaluate_page( $html, $niche, array $ctx = array() ) {
        $rules = PageBolt_Compliance::rules();
        $niche = $rules->normalize_niche( $niche );
        $det   = PageBolt_Compliance::deterministic();
        $text  = $det->page_text( $html );
        $out   = self::empty_response();

        $response = self::call( array(
            'mode'  => 'page',
            'niche' => $niche,
            'page'  => array( 'text' => $text, 'links' => $det->link_summary( $html, $ctx ) ),
        ) + self::context( $ctx ) );

        if ( ! $response['ok'] ) {
            $out['ok']             = false;
            $out['code']           = $response['code'];
            $out['blocks']['page'] = array( 'evaluated' => false, 'results' => array(), 'error' => $response['code'] );
            return $out;
        }

        self::merge_usage( $out, $response['body'] );
        $raw = isset( $response['body']['blocks'][0] ) ? $response['body']['blocks'][0] : array( 'evaluated' => false, 'error' => 'missing_from_response' );
        $out['blocks']['page'] = self::sanitize_block( $raw, $text, $rules, 'page', $niche );
        return $out;
    }

    /**
     * Phase 6: rewrites blocks that fail deterministic rules (ai-compliance,
     * mode "rewrite"). Only usable rewrites come back; a block missing from
     * `texts` was not rewritten.
     *
     * @param array[] $items [{ id, text, kind, issues: [{ rule_id, evidence, explanation }] }]
     * @return array { ok, code, texts: id => text, usage }
     */
    public static function rewrite_blocks( array $items, $niche, array $ctx = array() ) {
        $response = self::call( array(
            'mode'   => 'rewrite',
            'niche'  => PageBolt_Compliance::rules()->normalize_niche( $niche ),
            'blocks' => array_values( $items ),
        ) + self::context( $ctx ) );

        $out = array( 'ok' => $response['ok'], 'code' => $response['code'], 'texts' => array(), 'usage' => array() );
        if ( ! $response['ok'] ) {
            return $out;
        }
        $out['usage'] = isset( $response['body']['usage'] ) ? (array) $response['body']['usage'] : array();
        $known        = array_column( $items, 'id' );
        foreach ( isset( $response['body']['blocks'] ) ? (array) $response['body']['blocks'] : array() as $b ) {
            $id = isset( $b['id'] ) ? (string) $b['id'] : '';
            if ( in_array( $id, $known, true ) && isset( $b['text'] ) && '' !== trim( (string) $b['text'] ) ) {
                $out['texts'][ $id ] = wp_kses( (string) $b['text'], array( 'strong' => array(), 'b' => array(), 'em' => array(), 'i' => array(), 's' => array(), 'br' => array() ) );
            }
        }
        return $out;
    }

    // ── Validation (pure) ────────────────────────────────────────────────

    /**
     * One block of the backend's answer, checked against the local checklist.
     */
    public static function sanitize_block( array $raw, $text, PageBolt_Compliance_Rules $rules, $scope, $niche ) {
        if ( empty( $raw['evaluated'] ) ) {
            return array( 'evaluated' => false, 'results' => array(), 'error' => isset( $raw['error'] ) ? (string) $raw['error'] : 'not_evaluated' );
        }

        $results = self::sanitize_results( isset( $raw['results'] ) ? (array) $raw['results'] : array(), $text, $rules, $scope, $niche );
        if ( null === $results ) {
            return array( 'evaluated' => false, 'results' => array(), 'error' => 'incomplete_results' );
        }
        return array( 'evaluated' => true, 'results' => $results );
    }

    /**
     * @return array[]|null Results for every applicable llm rule, or null when
     *                      any of them is missing.
     */
    public static function sanitize_results( array $raw, $text, PageBolt_Compliance_Rules $rules, $scope, $niche ) {
        $expected = array();
        foreach ( $rules->applicable( $scope, $niche, 'llm' ) as $rule ) {
            $expected[ $rule['id'] ] = true;
        }

        $out = array();
        foreach ( $raw as $r ) {
            $id     = isset( $r['rule_id'] ) ? (string) $r['rule_id'] : '';
            $status = isset( $r['status'] ) ? (string) $r['status'] : '';
            if ( ! isset( $expected[ $id ] ) || isset( $out[ $id ] ) || ! in_array( $status, PageBolt_Compliance_Rules::STATUSES, true ) ) {
                continue;
            }

            $result = array(
                'rule_id'       => $id,
                'status'        => $status,
                'evidence'      => '',
                'explanation'   => '',
                'suggested_fix' => '',
                'source'        => 'llm',
                'evidence_type' => 'quote',
            );

            if ( 'fail' === $status || 'warn' === $status ) {
                $evidence = self::strip_wrapping( isset( $r['evidence'] ) ? (string) $r['evidence'] : '' );
                if ( ! self::is_literal( $evidence, $text ) ) {
                    $result['status']     = 'pass';
                    $result['downgraded'] = 'no_literal_evidence';
                } else {
                    $result['evidence']      = $evidence;
                    $result['explanation']   = isset( $r['explanation'] ) ? self::clean_text( $r['explanation'] ) : '';
                    $result['suggested_fix'] = isset( $r['suggested_fix'] ) ? self::clean_text( $r['suggested_fix'] ) : '';
                }
            } elseif ( ! empty( $r['downgraded'] ) ) {
                $result['downgraded'] = 'no_literal_evidence';
            }

            $out[ $id ] = $result;
        }

        if ( count( $out ) !== count( $expected ) ) {
            return null;
        }

        // Checklist order, whatever order the answer came in.
        $ordered = array();
        foreach ( array_keys( $expected ) as $id ) {
            $ordered[] = $out[ $id ];
        }
        return $ordered;
    }

    /** Same rule as the backend's isLiteral(): exact, or equal once whitespace is collapsed. */
    public static function is_literal( $evidence, $text ) {
        $evidence = self::strip_wrapping( $evidence );
        if ( ( function_exists( 'mb_strlen' ) ? mb_strlen( $evidence ) : strlen( $evidence ) ) < 3 ) {
            return false;
        }
        if ( false !== strpos( $text, $evidence ) ) {
            return true;
        }
        $squash = function ( $s ) {
            return trim( preg_replace( '~\s+~u', ' ', $s ) );
        };
        return false !== strpos( $squash( $text ), $squash( $evidence ) );
    }

    private static function strip_wrapping( $evidence ) {
        $evidence = trim( (string) $evidence );
        $evidence = preg_replace( '~^["\'“”‘’«»]+|["\'“”‘’«»]+$~u', '', $evidence );
        $evidence = preg_replace( '~^(\.\.\.|…)\s*|\s*(\.\.\.|…)$~u', '', $evidence );
        return trim( $evidence );
    }

    // ── Transport ────────────────────────────────────────────────────────

    private static function context( array $ctx ) {
        return array(
            'product_name' => isset( $ctx['product_name'] ) ? (string) $ctx['product_name'] : '',
            'language'     => isset( $ctx['language'] ) ? (string) $ctx['language'] : '',
        );
    }

    /** @return array { ok, code, body } */
    private static function call( array $args ) {
        $response = PageBolt_AI_API::compliance( array_merge( array(
            'license_key'     => PageBolt_License::get_key_for_backend(),
            'domain'          => PageBolt_License::get_domain(),
            'installation_id' => PageBolt_License::get_installation_id(),
            'plugin_version'  => PAGEBOLT_VERSION,
            'rules_version'   => PageBolt_Compliance::rules()->version(),
        ), $args ) );

        if ( ! $response['ok'] ) {
            return array( 'ok' => false, 'code' => 'network', 'body' => array( 'message' => $response['error'] ) );
        }
        $body = $response['body'];
        if ( 200 !== $response['http'] || empty( $body['ok'] ) ) {
            return array( 'ok' => false, 'code' => isset( $body['code'] ) ? (string) $body['code'] : 'http_' . $response['http'], 'body' => $body );
        }
        return array( 'ok' => true, 'code' => 'evaluated', 'body' => $body );
    }

    private static function empty_response() {
        return array(
            'ok'     => true,
            'code'   => 'evaluated',
            'blocks' => array(),
            'usage'  => array( 'calls' => 0, 'input_tokens' => 0, 'output_tokens' => 0, 'cached_tokens' => 0 ),
            'model'  => '',
            'temperature' => null,
        );
    }

    private static function merge_usage( array &$out, array $body ) {
        foreach ( array( 'calls', 'input_tokens', 'output_tokens', 'cached_tokens' ) as $k ) {
            $out['usage'][ $k ] += isset( $body['usage'][ $k ] ) ? (int) $body['usage'][ $k ] : 0;
        }
        if ( ! empty( $body['model'] ) ) {
            $out['model'] = (string) $body['model'];
        }
        if ( array_key_exists( 'temperature', $body ) ) {
            $out['temperature'] = $body['temperature'];
        }
    }

    /** Plain text from the model: tags out, whitespace tidy, length capped. */
    private static function clean_text( $value ) {
        $value = trim( preg_replace( '~\s+~u', ' ', strip_tags( (string) $value ) ) );
        return function_exists( 'mb_substr' ) ? mb_substr( $value, 0, 600 ) : substr( $value, 0, 600 );
    }
}
