<?php
/**
 * Phase 6, plugin half: the deterministic round after an AI import.
 *
 * The backend already evaluated the generated copy with the AI rules and
 * rewrote what failed. The term lists the operator edits live here, so this
 * class runs them over the generated blocks and, for every block that fails a
 * BLOCKING or HIGH deterministic rule ("resultado garantido", "Ozempic",
 * "c.u.r.a"…), asks the backend to rewrite that block (ai-compliance, mode
 * "rewrite") and checks it again — at most MAX_ROUNDS times.
 *
 * Every replacement joins the backend's in one list, each with its source:
 *   { id, kind, before, after, rules[], rounds, source: llm|deterministic }
 * which the editor prints as "origem: X → trocado por: Y, regra UC-011".
 *
 * Only v2 templates have blocks; on the classic ones the backend loop is the
 * whole pass. Nothing here may fail an import: errors are reported.
 *
 * run() takes the rewrite call as a callable, so tests/compliance-generate.php
 * drives it without network.
 */

if ( ! defined( 'ABSPATH' ) && ! defined( 'PAGEBOLT_TESTING' ) ) {
    exit;
}

class PageBolt_Compliance_Generate {

    const MAX_ROUNDS = 2;
    const SEVERITIES = array( 'blocking', 'high' );

    /**
     * @param string   $template
     * @param array    $content  Generated content — modified in place.
     * @param string   $niche
     * @param array    $deps { rules, deterministic, rewrite: callable( array $items, string $niche ): array{ ok, code, texts: id=>text, usage } }
     * @return array { changes[], unresolved[], rounds, usage, error? }
     */
    public static function run( $template, array &$content, $niche, array $deps ) {
        /** @var PageBolt_Compliance_Rules $rules */
        $rules = $deps['rules'];
        /** @var PageBolt_Compliance_Deterministic $det */
        $det   = $deps['deterministic'];
        $out   = array(
            'changes'    => array(),
            'unresolved' => array(),
            'rounds'     => 0,
            'usage'      => array( 'calls' => 0, 'input_tokens' => 0, 'output_tokens' => 0, 'cached_tokens' => 0 ),
        );

        $extracted = PageBolt_Compliance_Blocks::extract( $template, $content );
        $blocks    = array();
        foreach ( $extracted['blocks'] as $b ) {
            $blocks[ $b['id'] ] = $b;
        }
        if ( ! $blocks ) {
            return $out;
        }

        $failing_of = function ( $text ) use ( $det, $rules, $niche ) {
            $issues = array();
            foreach ( $det->evaluate_block( $text, $niche ) as $r ) {
                $rule = $rules->get( $r['rule_id'] );
                if ( 'fail' === $r['status'] && $rule && in_array( $rule['severity'], self::SEVERITIES, true ) ) {
                    $issues[] = array( 'rule_id' => $r['rule_id'], 'evidence' => $r['evidence'], 'explanation' => $r['explanation'] );
                }
            }
            return $issues;
        };

        $issues = array();
        foreach ( $blocks as $id => $b ) {
            $found = $failing_of( $b['text'] );
            if ( $found ) {
                $issues[ $id ] = $found;
            }
        }

        $changes = array();
        for ( $round = 1; $round <= self::MAX_ROUNDS && $issues; $round++ ) {
            $out['rounds'] = $round;
            $items = array();
            foreach ( $issues as $id => $list ) {
                $items[] = array( 'id' => $id, 'text' => $blocks[ $id ]['text'], 'kind' => $blocks[ $id ]['kind'], 'issues' => $list );
            }

            $answer = call_user_func( $deps['rewrite'], $items, $niche );
            foreach ( array_keys( $out['usage'] ) as $k ) {
                $out['usage'][ $k ] += isset( $answer['usage'][ $k ] ) ? (int) $answer['usage'][ $k ] : 0;
            }
            if ( empty( $answer['ok'] ) ) {
                $out['error'] = isset( $answer['code'] ) ? $answer['code'] : 'rewrite_failed';
                break;
            }

            $changed = false;
            foreach ( $issues as $id => $list ) {
                $text = isset( $answer['texts'][ $id ] ) ? trim( (string) $answer['texts'][ $id ] ) : '';
                if ( '' === $text || $text === $blocks[ $id ]['text'] ) {
                    continue;
                }
                $prior          = isset( $changes[ $id ] ) ? $changes[ $id ] : null;
                $changes[ $id ] = array(
                    'id'     => $id,
                    'kind'   => $blocks[ $id ]['kind'],
                    'before' => $prior ? $prior['before'] : $blocks[ $id ]['text'],
                    'after'  => $text,
                    'rules'  => array_values( array_unique( array_merge( $prior ? $prior['rules'] : array(), array_column( $list, 'rule_id' ) ) ) ),
                    'rounds' => ( $prior ? $prior['rounds'] : 0 ) + 1,
                    'source' => 'deterministic',
                );
                $blocks[ $id ]['text'] = $text;
                self::set( $content, $id, $text );
                $changed = true;
            }
            if ( ! $changed ) {
                break;
            }

            $next = array();
            foreach ( array_keys( $issues ) as $id ) {
                $found = $failing_of( $blocks[ $id ]['text'] );
                if ( $found ) {
                    $next[ $id ] = $found;
                }
            }
            $issues = $next;
        }

        $out['changes'] = array_values( $changes );
        foreach ( $issues as $id => $list ) {
            $out['unresolved'][] = array( 'id' => $id, 'rules' => array_column( $list, 'rule_id' ), 'reason' => 'still_failing', 'source' => 'deterministic' );
        }
        return $out;
    }

    /** Writes a block back by its id: "hero.headline" or "faq.items.2.answer". */
    public static function set( array &$content, $id, $value ) {
        $parts = explode( '.', $id );
        if ( 2 === count( $parts ) ) {
            $content[ $parts[0] ][ $parts[1] ] = $value;
        } elseif ( 4 === count( $parts ) && isset( $content[ $parts[0] ][ $parts[1] ][ (int) $parts[2] ] ) ) {
            $content[ $parts[0] ][ $parts[1] ][ (int) $parts[2] ][ $parts[3] ] = $value;
        }
    }

    /**
     * Merges the backend's loop result and this round's into the payload the
     * wizard reads (result.compliance).
     */
    public static function merge_report( $backend, array $local ) {
        $backend = is_array( $backend ) ? $backend : array();
        $changes = array();
        foreach ( isset( $backend['changes'] ) ? (array) $backend['changes'] : array() as $c ) {
            $changes[ $c['id'] ] = $c + array( 'source' => 'llm' );
        }
        foreach ( $local['changes'] as $c ) {
            if ( isset( $changes[ $c['id'] ] ) ) {
                // Both layers rewrote the block: origin is the first text, the
                // result is the last one, the rules are both lists.
                $first          = $changes[ $c['id'] ];
                $c['before']    = $first['before'];
                $c['rules']     = array_values( array_unique( array_merge( $first['rules'], $c['rules'] ) ) );
                $c['rounds']   += $first['rounds'];
                $c['source']    = 'llm+deterministic';
            }
            $changes[ $c['id'] ] = $c;
        }

        $unresolved = array();
        foreach ( isset( $backend['unresolved'] ) ? (array) $backend['unresolved'] : array() as $u ) {
            $unresolved[] = $u + array( 'source' => 'llm' );
        }
        $unresolved = array_merge( $unresolved, $local['unresolved'] );

        return array_merge( $backend, array(
            'changes'          => array_values( $changes ),
            'unresolved'       => $unresolved,
            'local_rounds'     => $local['rounds'],
            'local_usage'      => $local['usage'],
            'local_error'      => isset( $local['error'] ) ? $local['error'] : null,
        ) );
    }
}
