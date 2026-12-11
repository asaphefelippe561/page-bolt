<?php
/**
 * Puts the two layers and the score together for one page.
 *
 *   blocks (v2 titles/descriptions) → deterministic + AI (batched) → unit score
 *   "other" text (buttons, prices…)  → deterministic block rules   → unit score
 *   rendered HTML                    → deterministic page rules
 *                                      + AI page call              → page-rules score
 *   page score = PageBolt_Compliance_Score::page()
 *
 * evaluate() is pure orchestration: the AI calls come in as callables, so the
 * tests run it end to end with fixtures. evaluate_post() is the WordPress
 * entry point: it reads the presell, renders the HTML that goes live and
 * stores the report in `_pagebolt_compliance_report`.
 */

if ( ! defined( 'ABSPATH' ) && ! defined( 'PAGEBOLT_TESTING' ) ) {
    exit;
}

class PageBolt_Compliance_Evaluator {

    const META_REPORT = '_pagebolt_compliance_report';
    const META_NICHE  = '_pagebolt_niche';

    /**
     * @param array $input {
     *   template, content, meta, html, niche,
     *   context { affiliate_link, page_url, product_name, language, source_shingles }
     * }
     * @param array $deps {
     *   rules         PageBolt_Compliance_Rules
     *   deterministic PageBolt_Compliance_Deterministic
     *   ai_blocks     callable( array $blocks, string $niche, array $ctx ): array  (PageBolt_Compliance_AI::evaluate_blocks shape)
     *   ai_page       callable( string $html, string $niche, array $ctx ): array   (PageBolt_Compliance_AI::evaluate_page shape)
     *   cache         PageBolt_Compliance_Cache (optional) — AI verdicts reused when text, checklist and niche are unchanged
     * }
     *
     * $input may carry `blocks` ([{ id, kind, label, text }]) and `other` (string)
     * instead of template/content: the calibration script evaluates arbitrary
     * HTML pages that have no PageBolt content structure.
     * @return array The report (see the end of this method).
     */
    public static function evaluate( array $input, array $deps ) {
        /** @var PageBolt_Compliance_Rules $rules */
        $rules = $deps['rules'];
        /** @var PageBolt_Compliance_Deterministic $det */
        $det   = $deps['deterministic'];
        $niche = $rules->normalize_niche( isset( $input['niche'] ) ? $input['niche'] : 'general' );
        $ctx   = isset( $input['context'] ) ? (array) $input['context'] : array();
        $usage = array( 'calls' => 0, 'input_tokens' => 0, 'output_tokens' => 0, 'cached_tokens' => 0 );
        $model = '';

        /** @var PageBolt_Compliance_Cache $cache */
        $cache   = isset( $deps['cache'] ) ? $deps['cache'] : PageBolt_Compliance_Cache::none();
        $version = $rules->version();
        $stats   = array( 'blocks_cached' => 0, 'blocks_called' => 0, 'page_cached' => false );

        $extracted = isset( $input['blocks'] )
            ? array( 'blocks' => (array) $input['blocks'], 'other' => isset( $input['other'] ) ? (string) $input['other'] : '' )
            : PageBolt_Compliance_Blocks::extract(
                (string) $input['template'],
                isset( $input['content'] ) ? (array) $input['content'] : array(),
                isset( $input['meta'] ) ? (array) $input['meta'] : array()
            );

        // --- Blocks: deterministic, then the AI in batches — cached ones skip it ---
        $ai_blocks = array( 'blocks' => array() );
        $payload   = array();
        $keys      = array();
        foreach ( $extracted['blocks'] as $b ) {
            $plain             = PageBolt_Compliance_Deterministic::plain( $b['text'] );
            $keys[ $b['id'] ]  = PageBolt_Compliance_Cache::key( 'block', $b['kind'], $plain, $niche, $version );
            $hit               = $cache->get( $keys[ $b['id'] ] );
            if ( null !== $hit ) {
                $ai_blocks['blocks'][ $b['id'] ] = $hit;
                $stats['blocks_cached']++;
                continue;
            }
            $payload[] = array( 'id' => $b['id'], 'text' => $plain, 'kind' => $b['kind'] );
        }
        if ( $payload ) {
            $fresh = call_user_func( $deps['ai_blocks'], $payload, $niche, $ctx );
            self::add_usage( $usage, $model, $fresh );
            $stats['blocks_called'] = count( $payload );
            foreach ( $payload as $p ) {
                if ( isset( $fresh['blocks'][ $p['id'] ] ) ) {
                    $ai_blocks['blocks'][ $p['id'] ] = $fresh['blocks'][ $p['id'] ];
                    $cache->set( $keys[ $p['id'] ], $fresh['blocks'][ $p['id'] ] );
                }
            }
        }

        $blocks      = array();
        $block_units = array();
        foreach ( $extracted['blocks'] as $b ) {
            $ai   = isset( $ai_blocks['blocks'][ $b['id'] ] ) ? $ai_blocks['blocks'][ $b['id'] ] : array( 'evaluated' => false, 'results' => array(), 'error' => 'missing_from_response' );
            $unit = PageBolt_Compliance_Score::unit( $det->evaluate_block( $b['text'], $niche ), $ai, $rules );

            $blocks[ $b['id'] ] = array(
                'kind'   => $b['kind'],
                'label'  => isset( $b['label'] ) ? $b['label'] : $b['id'],
                'hash'   => PageBolt_Compliance_Blocks::hash( $b['text'] ),
                'cached' => isset( $keys[ $b['id'] ] ) && ! in_array( $b['id'], array_column( $payload, 'id' ), true ),
            ) + $unit;
            $block_units[] = $unit;
        }

        // --- The rest of the copy: deterministic block rules only ---------------
        $other = PageBolt_Compliance_Score::unit(
            '' !== $extracted['other']
                ? $det->evaluate_text_rules( $extracted['other'], $rules->applicable( 'block', $niche, 'deterministic' ) )
                : array(),
            null,
            $rules
        );
        $block_units[] = $other;

        // --- Each of those texts on its own, for the editor's small indicator ---
        // Automatic checks only; display, not score (the pooled unit above is
        // what counts in the page score).
        $fields = array();
        foreach ( isset( $extracted['fields'] ) ? $extracted['fields'] : array() as $f ) {
            $fields[ $f['id'] ] = self::field_check( $det, $rules, $f['text'], $niche ) + array( 'label' => $f['label'] );
        }

        // --- The rendered page ---------------------------------------------------
        // The page's cache key is what the AI page call reads: the visible text
        // and where the links go.
        $html     = (string) $input['html'];
        $page_key = PageBolt_Compliance_Cache::key( 'page', 'page', $det->page_text( $html ) . "\n--\n" . $det->link_summary( $html, $ctx ), $niche, $version );
        $hit      = $cache->get( $page_key );
        if ( null !== $hit ) {
            $ai_page             = array( 'blocks' => array( 'page' => $hit ) );
            $stats['page_cached'] = true;
        } else {
            $ai_page = call_user_func( $deps['ai_page'], $html, $niche, $ctx );
            self::add_usage( $usage, $model, $ai_page );
            if ( isset( $ai_page['blocks']['page'] ) ) {
                $cache->set( $page_key, $ai_page['blocks']['page'] );
            }
        }
        $cache->save();
        $page_ai   = isset( $ai_page['blocks']['page'] ) ? $ai_page['blocks']['page'] : array( 'evaluated' => false, 'results' => array(), 'error' => 'missing_from_response' );
        $page_unit = PageBolt_Compliance_Score::unit( $det->evaluate_page( $html, $niche, $ctx ), $page_ai, $rules );

        $page = PageBolt_Compliance_Score::page( $page_unit, $block_units );

        return array(
            'rules_version' => $rules->version(),
            'niche'         => $niche,
            'template'      => (string) $input['template'],
            'model'         => $model,
            'evaluated_at'  => time(),
            'page'          => $page + array( 'rules' => $page_unit ),
            'blocks'        => $blocks,
            'other'         => $other,
            'fields'        => $fields,
            'usage'         => $usage,
            'cache'         => $stats,
        );
    }

    /**
     * The automatic checks of one short text: its fail/warn issues and the
     * worst status. No score — the indicator says "ok" or "N problemas".
     */
    public static function field_check( PageBolt_Compliance_Deterministic $det, PageBolt_Compliance_Rules $rules, $text, $niche ) {
        $results = $det->evaluate_block( $text, $niche );
        $issues  = PageBolt_Compliance_Score::issues( $results, $rules );
        $worst   = 'pass';
        foreach ( $issues as $i ) {
            if ( 'fail' === $i['status'] ) {
                $worst = 'fail';
                break;
            }
            $worst = 'warn';
        }
        return array(
            'worst'     => $worst,
            'high_risk' => (bool) PageBolt_Compliance_Score::tally( $results, $rules )['high_risk'],
            'issues'    => $issues,
        );
    }

    private static function add_usage( array &$usage, &$model, array $response ) {
        foreach ( array_keys( $usage ) as $k ) {
            $usage[ $k ] += isset( $response['usage'][ $k ] ) ? (int) $response['usage'][ $k ] : 0;
        }
        if ( ! empty( $response['model'] ) ) {
            $model = $response['model'];
        }
    }

    // ── WordPress ────────────────────────────────────────────────────────

    /** The page's niche: its own, or the default from the Conformidade screen. */
    public static function niche_for( $post_id ) {
        $niche = (string) get_post_meta( $post_id, self::META_NICHE, true );
        if ( '' === $niche ) {
            $settings = PageBolt_Compliance::settings();
            $niche    = $settings['default_niche'];
        }
        return PageBolt_Compliance::rules()->normalize_niche( $niche );
    }

    /**
     * Evaluates the page as it is ON SCREEN — the wizard's current values —
     * without saving anything.
     *
     * Saving first would push an edit to a published page before the operator
     * decided to publish it. So the meta comes from the request, and the
     * template renders it through a get_post_metadata filter (render_with_meta)
     * instead of the database. A page that was never saved works too.
     *
     * @param array $meta    Presell meta in get_presell_meta() shape.
     * @param int   $post_id 0 for a page not saved yet. When set, the report is
     *                       stored on the post.
     * @return array|WP_Error
     */
    public static function evaluate_data( array $meta, $post_id = 0 ) {
        if ( ! PageBolt_Compliance::enabled() ) {
            return new WP_Error( 'compliance_disabled', 'A checagem de conformidade está desligada.' );
        }

        $html = self::render_with_meta( $meta, $post_id );
        if ( '' === $html ) {
            return new WP_Error( 'render_failed', 'Não foi possível renderizar a página para avaliar.' );
        }

        $niche = ! empty( $meta['niche'] ) ? $meta['niche'] : ( $post_id ? self::niche_for( $post_id ) : PageBolt_Compliance::settings()['default_niche'] );
        $shingles = $post_id ? get_post_meta( $post_id, '_pagebolt_source_shingles', true ) : array();
        if ( ! $shingles && 'ai' === ( isset( $meta['content_source'] ) ? $meta['content_source'] : '' ) ) {
            // Imported but not saved yet: the hashes are still in the import's transient.
            $shingles = get_transient( 'pagebolt_src_shingles_' . get_current_user_id() );
        }

        $report = self::evaluate(
            array(
                'template' => (string) $meta['template'],
                'content'  => is_array( $meta['content'] ) ? $meta['content'] : array(),
                'meta'     => $meta,
                'html'     => $html,
                'niche'    => $niche,
                'context'  => array(
                    'affiliate_link'  => (string) $meta['affiliate_link'],
                    'page_url'        => $post_id ? (string) get_permalink( $post_id ) : home_url( '/' ),
                    'product_name'    => (string) $meta['product_name'],
                    'language'        => (string) $meta['language'],
                    'source_shingles' => is_array( $shingles ) ? $shingles : array(),
                ),
            ),
            array(
                'rules'         => PageBolt_Compliance::rules(),
                'deterministic' => PageBolt_Compliance::deterministic(),
                'ai_blocks'     => array( 'PageBolt_Compliance_AI', 'evaluate_blocks' ),
                'ai_page'       => array( 'PageBolt_Compliance_AI', 'evaluate_page' ),
                'cache'         => PageBolt_Compliance_Cache::for_page( $post_id ),
            )
        );

        PageBolt_Compliance::log_usage( 'page', $report['usage'], $report['model'], $post_id, $report['cache'] );
        if ( $post_id ) {
            update_post_meta( $post_id, self::META_REPORT, $report );
        }
        return $report;
    }

    /**
     * Renders a template with meta supplied by the caller instead of the
     * database: every get_post_meta() of the rendered post answers from
     * $meta while the include runs. Keys $meta lacks fall through to the
     * saved values (or nothing, for a new page).
     */
    public static function render_with_meta( array $meta, $post_id = 0 ) {
        $post = $post_id ? get_post( $post_id ) : null;
        if ( ! $post ) {
            // A page never saved: a stand-in post, never written anywhere.
            $post = new WP_Post( (object) array(
                'ID'                => PHP_INT_MAX,
                'post_type'         => 'pagebolt_presell',
                'post_status'       => 'draft',
                'post_title'        => isset( $meta['product_name'] ) ? (string) $meta['product_name'] : '',
                'post_name'         => '',
                'post_date'         => current_time( 'mysql' ),
                'post_date_gmt'     => current_time( 'mysql', true ),
                'post_modified'     => current_time( 'mysql' ),
                'post_modified_gmt' => current_time( 'mysql', true ),
                'filter'            => 'raw',
            ) );
        }

        $values = array();
        foreach ( $meta as $key => $value ) {
            $values[ '_pagebolt_' . $key ] = $value;
        }
        $id     = (int) $post->ID;
        $filter = function ( $check, $object_id, $meta_key, $single ) use ( $id, $values ) {
            if ( (int) $object_id !== $id || ! array_key_exists( $meta_key, $values ) ) {
                return $check;
            }
            return array( $values[ $meta_key ] );
        };

        add_filter( 'get_post_metadata', $filter, 10, 4 );
        $html = self::render_post_html( $post, isset( $meta['template'] ) ? (string) $meta['template'] : '' );
        remove_filter( 'get_post_metadata', $filter, 10 );
        return $html;
    }

    /**
     * Evaluates a saved presell and stores the report.
     *
     * @return array|WP_Error
     */
    public static function evaluate_post( $post_id ) {
        if ( ! PageBolt_Compliance::enabled() ) {
            return new WP_Error( 'compliance_disabled', 'A checagem de conformidade está desligada.' );
        }
        $post = get_post( $post_id );
        if ( ! $post || 'pagebolt_presell' !== $post->post_type ) {
            return new WP_Error( 'not_found', 'Página não encontrada.' );
        }

        $meta = PageBolt_CPT::get_presell_meta( $post_id );
        $html = self::render_post_html( $post );
        if ( '' === $html ) {
            return new WP_Error( 'render_failed', 'Não foi possível renderizar a página para avaliar.' );
        }

        $shingles = get_post_meta( $post_id, '_pagebolt_source_shingles', true );

        $report = self::evaluate(
            array(
                'template' => (string) $meta['template'],
                'content'  => is_array( $meta['content'] ) ? $meta['content'] : array(),
                'meta'     => $meta,
                'html'     => $html,
                'niche'    => self::niche_for( $post_id ),
                'context'  => array(
                    'affiliate_link'  => (string) $meta['affiliate_link'],
                    'page_url'        => (string) get_permalink( $post ),
                    'product_name'    => (string) $meta['product_name'],
                    'language'        => (string) $meta['language'],
                    'source_shingles' => is_array( $shingles ) ? $shingles : array(),
                ),
            ),
            array(
                'rules'         => PageBolt_Compliance::rules(),
                'deterministic' => PageBolt_Compliance::deterministic(),
                'ai_blocks'     => array( 'PageBolt_Compliance_AI', 'evaluate_blocks' ),
                'ai_page'       => array( 'PageBolt_Compliance_AI', 'evaluate_page' ),
                'cache'         => PageBolt_Compliance_Cache::for_page( $post_id ),
            )
        );

        PageBolt_Compliance::log_usage( 'page', $report['usage'], $report['model'], $post_id, $report['cache'] );
        update_post_meta( $post_id, self::META_REPORT, $report );
        return $report;
    }

    /**
     * The HTML that goes live, rendered in the admin: the template reads its
     * post through get_the_ID(), so the global post is pointed at the presell
     * for the duration of the include.
     */
    public static function render_post_html( WP_Post $post, $template = '' ) {
        $template = '' !== $template ? $template : (string) get_post_meta( $post->ID, '_pagebolt_template', true );
        $file     = PAGEBOLT_PLUGIN_DIR . 'public/templates/template-' . sanitize_file_name( $template ) . '.php';
        if ( ! $template || ! file_exists( $file ) ) {
            $file = PAGEBOLT_PLUGIN_DIR . 'public/templates/template-simple.php';
        }

        global $wp_query;
        $previous_post  = isset( $GLOBALS['post'] ) ? $GLOBALS['post'] : null;
        $previous_query = $wp_query;

        $GLOBALS['post'] = $post;
        setup_postdata( $post );

        ob_start();
        try {
            include $file;
        } catch ( \Throwable $e ) {
            ob_end_clean();
            $GLOBALS['post'] = $previous_post;
            $wp_query        = $previous_query;
            wp_reset_postdata();
            return '';
        }
        $html = (string) ob_get_clean();

        $GLOBALS['post'] = $previous_post;
        $wp_query        = $previous_query;
        wp_reset_postdata();
        return $html;
    }
}
