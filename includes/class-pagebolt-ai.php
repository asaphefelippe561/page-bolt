<?php
/**
 * AI-10 / AI-14 — AI import orchestration.
 *
 * Three AJAX endpoints, one per step of the flow:
 *   pagebolt_ai_start        fetch the source page and open a backend job
 *   pagebolt_ai_status       poll that job
 *   pagebolt_ai_import_media sideload the chosen images
 *
 * Media import is deliberately its own call: it can take longer than the
 * generation itself on a slow host, and the user should already be looking at
 * the filled-in wizard while it runs.
 *
 * AI-15: every step is recorded through PageBolt_AI_Log and shipped back with
 * each response. A generation that stalls costs quota, so where it stopped has
 * to be readable — not inferred from a spinner.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class PageBolt_AI {

    /**
     * Failures on our side of the AI provider (empty credit balance, revoked
     * key, missing secret). Retrying cannot fix them, and every customer is
     * failing the same way until someone at PageBolt acts.
     */
    const PERMANENT_CODES = array( 'ai_billing', 'ai_auth', 'ai_config' );

    public static function init() {
        add_action( 'wp_ajax_pagebolt_ai_start', array( __CLASS__, 'ajax_start' ) );
        add_action( 'wp_ajax_pagebolt_ai_status', array( __CLASS__, 'ajax_status' ) );
        add_action( 'wp_ajax_pagebolt_ai_import_media', array( __CLASS__, 'ajax_import_media' ) );
    }

    /**
     * Shared gate. AI-14: generation is a premium feature, so it follows the
     * same restricted-mode rule as saving a presell.
     */
    private static function verify_request() {
        if ( ! check_ajax_referer( 'pagebolt_nonce', 'nonce', false ) ) {
            wp_send_json_error( array( 'message' => 'Token de segurança inválido.' ), 403 );
        }

        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => 'Permissão negada.' ), 403 );
        }

        if ( ! PageBolt_License::can_use_premium() ) {
            wp_send_json_error( array(
                'message'    => 'Licença inativa. Ative sua licença do PageBolt AI para usar a geração com IA.',
                'restricted' => true,
            ), 403 );
        }
    }

    /** Every failure past the gate is logged before it reaches the browser. */
    private static function fail( $step, $message, $extra = array() ) {
        PageBolt_AI_Log::add( $step, 'error', array_merge(
            array( 'message' => $message ),
            $extra
        ) );

        wp_send_json_error( array_merge( $extra, array(
            'message' => $message,
            'log'     => PageBolt_AI_Log::payload(),
        ) ) );
    }

    /**
     * Extra cleaning for pasted HTML.
     *
     * Browser paste carries much more junk than a fetch: data-URIs, inline
     * styles as attributes, iframes, nav/footer chrome, hidden divs, etc.
     * Strip them before the standard clean() so the payload stays within
     * PHP limits and the backend gets usable markup.
     *
     * Order matters: lazy-image promotion runs BEFORE data-* stripping,
     * and form/button unwrapping runs BEFORE element removal.
     */
    private static function clean_pasted_html( $html ) {
        // 1. Promote lazy-loaded images — must run before data-* attributes
        //    are stripped. Many pages set src to a tiny placeholder and the
        //    real URL in data-src / data-lazy-src / data-original.
        $html = preg_replace_callback(
            '#<img\b([^>]*?)>#is',
            array( __CLASS__, 'promote_lazy_img' ),
            $html
        ) ?: $html;

        // 2. Unwrap <form> tags — keep inner content (CTAs and pricing).
        $html = preg_replace( '#</?form\b[^>]*>#is', '', $html ) ?: $html;

        // 3. Convert <button> to plain text so CTA copy survives.
        $html = preg_replace_callback(
            '#<button\b[^>]*>(.*?)</button>#is',
            function ( $m ) {
                $text = trim( wp_strip_all_tags( $m[1] ) );
                return $text ? ' ' . $text . ' ' : '';
            },
            $html
        ) ?: $html;

        // 4. Remove elements that are never content.
        $patterns = array(
            '#<nav\b[^>]*>.*?</nav>#is',
            '#<footer\b[^>]*>.*?</footer>#is',
            '#<header\b[^>]*>.*?</header>#is',
            '#<noscript\b[^>]*>.*?</noscript>#is',
            '#<iframe\b[^>]*>.*?</iframe>#is',
            '#<input\b[^>]*>#is',
            '#<select\b[^>]*>.*?</select>#is',
        );

        $html = preg_replace( $patterns, '', $html );
        if ( null === $html ) {
            $html = isset( $_POST['pasted_html'] ) ? wp_unslash( $_POST['pasted_html'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
        }

        // 5. Data-URI images can be MBs each — remove them.
        $html = preg_replace( '#<img\b[^>]*\bsrc=["\']data:[^"\']*["\'][^>]*>#is', '', $html ) ?: $html;

        // 6. Strip heavy attributes the backend never reads.
        $html = preg_replace( '#\s+(?:style|class|data-[\w-]+|on\w+|aria-[\w-]+|role|tabindex|id)\s*=\s*"[^"]*"#i', '', $html ) ?: $html;
        $html = preg_replace( "#\s+(?:style|class|data-[\\w-]+|on\\w+|aria-[\\w-]+|role|tabindex|id)\\s*=\\s*'[^']*'#i", '', $html ) ?: $html;

        // 7. Standard clean (scripts, styles, SVG, comments, 2MB cap).
        $html = PageBolt_AI_Fetch::clean( $html );

        // 8. Remove empty block elements left by the stripping above.
        $html = preg_replace( '#<(div|p|span|section|article)\b[^>]*>\s*</\1>#is', '', $html ) ?: $html;

        // 9. Wrap in a full document if the paste is a fragment — the backend
        //    extractor expects <html><body> to parse correctly.
        if ( false === stripos( $html, '<body' ) ) {
            $html = '<html><body>' . $html . '</body></html>';
        }

        return $html;
    }

    /**
     * Callback for preg_replace_callback: if an <img> has no real src,
     * promote data-src / data-lazy-src / data-original to src.
     */
    private static function promote_lazy_img( $m ) {
        $attrs = $m[1];

        // Already has a non-data: src — nothing to do.
        if ( preg_match( '#\bsrc=["\'][^"\']+["\']#i', $attrs )
            && ! preg_match( '#\bsrc=["\']data:#i', $attrs ) ) {
            return $m[0];
        }

        if ( preg_match( '#\bdata-(?:src|lazy-src|original|lazy)=["\']([^"\']+)["\']#i', $attrs, $lazy ) ) {
            if ( preg_match( '#\bsrc=#i', $attrs ) ) {
                $attrs = preg_replace( '#\bsrc=["\'][^"\']*["\']#i', 'src="' . esc_attr( $lazy[1] ) . '"', $attrs );
            } else {
                $attrs .= ' src="' . esc_attr( $lazy[1] ) . '"';
            }
            return '<img' . $attrs . '>';
        }

        return $m[0];
    }

    // --- Start ---------------------------------------------------------------

    public static function ajax_start() {
        self::verify_request();

        $source_url = isset( $_POST['source_url'] ) ? esc_url_raw( wp_unslash( $_POST['source_url'] ) ) : '';
        $template   = isset( $_POST['template'] ) ? sanitize_text_field( wp_unslash( $_POST['template'] ) ) : '';
        $language   = isset( $_POST['language'] ) ? sanitize_text_field( wp_unslash( $_POST['language'] ) ) : 'auto';

        $run_id = PageBolt_AI_Log::start( array(
            'source_url' => $source_url,
            'template'   => $template,
            'language'   => $language,
        ) );

        $has_pasted = ! empty( $_POST['pasted_html'] );

        if ( ! $source_url && ! $has_pasted ) {
            self::fail( 'validate', 'Informe o link da página que deseja importar.' );
        }

        // When the operator pasted HTML but left the URL empty, the backend
        // still requires source_url for deduplication/storage. Use a stable
        // placeholder so the request is accepted; the affiliate link field
        // stays empty for the operator to fill later.
        if ( ! $source_url && $has_pasted ) {
            $source_url = 'https://pasted.pagebolt.ai/' . wp_generate_uuid4();
        }

        $v2 = PageBolt_Templates_V2::is_v2( $template );
        if ( ! $v2 && ! in_array( $template, array( 'simple', 'robust', 'cookie', 'age', 'review' ), true ) ) {
            self::fail( 'validate', 'Template não suportado pela geração com IA.' );
        }

        // Two sequential HTTP calls live in this one request (page fetch, then
        // the Edge Function). Where the host allows it, raise the ceiling so a
        // slow offer page cannot end the request with no response at all.
        if ( function_exists( 'set_time_limit' ) ) {
            @set_time_limit( 120 );
        }

        // Pasted HTML: the operator accessed the geo-restricted page via VPN,
        // copied it (Ctrl+A → Ctrl+C) and pasted the rich HTML into the wizard.
        // Skip the fetch entirely — the content is already here.
        $pasted_html = isset( $_POST['pasted_html'] ) ? wp_unslash( $_POST['pasted_html'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput

        if ( $pasted_html ) {
            $cleaned  = self::clean_pasted_html( $pasted_html );
            $text_len = PageBolt_AI_Fetch::visible_text_length( $cleaned );

            if ( $text_len < PageBolt_AI_Fetch::MIN_TEXT ) {
                self::fail( 'fetch', 'O conteúdo colado tem pouco texto (' . $text_len . ' caracteres). Copie a página inteira com Ctrl+A antes de colar.' );
            }

            $fetched = array(
                'html'         => $cleaned,
                'final_url'    => $source_url,
                'status'       => 'plugin_ok',
                'error'        => '',
                'http'         => 0,
                'bytes'        => strlen( $cleaned ),
                'text_len'     => $text_len,
                'excerpt'      => PageBolt_AI_Fetch::text_excerpt( $cleaned ),
                'hops'         => 0,
                'favicon'      => '',
                'retryable'    => false,
                'render_debug' => '',
            );

            PageBolt_AI_Log::add( 'fetch', 'ok', array(
                'source' => 'pasted_html',
                'bytes'  => $fetched['bytes'],
                'text'   => $text_len,
            ) );
        } else {
            // Fetch from the customer's host first — see PageBolt_AI_Fetch.
            $started = microtime( true );
            $fetched = PageBolt_AI_Fetch::fetch( $source_url );

            // A 200 that carried no text is not an "ok" step, whatever the HTTP
            // code says — marking it green is what made a dead read look healthy
            // for the four seconds before the backend said otherwise.
            $fetch_ok = ( 'plugin_ok' === $fetched['status'] && $fetched['text_len'] >= PageBolt_AI_Fetch::MIN_TEXT );

            PageBolt_AI_Log::timed(
                'fetch',
                $fetch_ok ? 'ok' : 'error',
                $started,
                array(
                    'status'    => $fetched['status'],
                    'http'      => $fetched['http'],
                    'bytes'     => $fetched['bytes'],
                    'text'      => $fetched['text_len'],
                    'hops'      => $fetched['hops'],
                    'final_url' => $fetched['final_url'],
                    'favicon'   => $fetched['favicon'],
                    'error'     => $fetched['error'],
                )
            );

            // A dead end on our side is a dead end on the backend's too: a 404 does
            // not become a 200 because another server asked. Only a block (403/429)
            // or a flaky server is worth the second attempt, so anything else stops
            // here instead of opening a job that is already lost.
            if ( 'plugin_ok' !== $fetched['status'] && ! $fetched['retryable'] ) {
                self::fail( 'start', $fetched['error'], array(
                    'code' => 'page_gone',
                    'http' => $fetched['http'],
                ) );
            }

            // A 200 with no readable text is likely a JavaScript-rendered page
            // (Svelte, React, Framer). The backend has a rendering fallback that
            // executes the page's scripts before extracting — let the request
            // through so it can try.
            if ( 'plugin_ok' === $fetched['status'] && $fetched['text_len'] < PageBolt_AI_Fetch::MIN_TEXT ) {
                $info = array(
                    'note'     => 'js_rendered_detected',
                    'text_len' => $fetched['text_len'],
                    'bytes'    => $fetched['bytes'],
                );
                if ( ! empty( $fetched['render_debug'] ) ) {
                    $info['render'] = $fetched['render_debug'];
                }
                PageBolt_AI_Log::add( 'fetch', 'info', $info );
            }
        }

        $started = microtime( true );
        $request = array(
            'license_key'     => PageBolt_License::get_key_for_backend(),
            'domain'          => PageBolt_License::get_domain(),
            'installation_id' => PageBolt_License::get_installation_id(),
            'plugin_version'  => PAGEBOLT_VERSION,
            'template'        => $template,
            'target_language' => $language,
            'source_url'      => $fetched['final_url'] ? $fetched['final_url'] : $source_url,
            'html'            => $fetched['html'],
        );

        // v2 templates are generated from their field spec, sent along: the
        // backend builds the schema from it (see PageBolt_Templates_V2::ai_spec).
        if ( $v2 ) {
            $request['spec'] = PageBolt_Templates_V2::ai_spec( $template );
        }

        // Phase 6: copy generated already in compliance. The operator's niche
        // goes along when they chose one; empty = detect it from the offer.
        $compliance = PageBolt_Compliance::enabled();
        $niche      = '';
        if ( $compliance ) {
            $niche = isset( $_POST['niche'] ) ? sanitize_key( wp_unslash( $_POST['niche'] ) ) : '';
            $niche = in_array( $niche, PageBolt_Compliance::rules()->niches(), true ) ? $niche : '';
            $request['compliance'] = array(
                'enabled'       => true,
                'rules_version' => PageBolt_Compliance::rules()->version(),
                'niche'         => $niche,
            );
        }

        // IO-004 (copied content) compares the presell with the page it came
        // from. Only hashes of 8-word runs are kept, never the source text,
        // for the user's next save or evaluation.
        if ( $compliance && ! empty( $fetched['html'] ) ) {
            set_transient(
                'pagebolt_src_shingles_' . get_current_user_id(),
                PageBolt_Compliance_Deterministic::shingles_from_text( PageBolt_Compliance::deterministic()->page_text( $fetched['html'] ) ),
                DAY_IN_SECONDS
            );
        }

        $response = PageBolt_AI_API::generate( $request );

        if ( ! $response['ok'] ) {
            PageBolt_AI_Log::timed( 'backend', 'error', $started, array( 'transport' => $response['error'] ) );
            self::fail(
                'start',
                'Não foi possível falar com o servidor do PageBolt: ' . $response['error']
            );
        }

        $body = $response['body'];

        // The job id belongs in the run's header from the moment it exists: a
        // run that fails later is reported by it, and support looks it up.
        if ( ! empty( $body['job_id'] ) ) {
            PageBolt_AI_Log::set_job( $body['job_id'] );
        }

        PageBolt_AI_Log::timed( 'backend', empty( $body['ok'] ) ? 'error' : 'ok', $started, array(
            'http'   => $response['http'],
            'code'   => isset( $body['code'] ) ? $body['code'] : '',
            'job_id' => isset( $body['job_id'] ) ? $body['job_id'] : '',
        ) );

        if ( empty( $body['ok'] ) ) {
            $code = isset( $body['code'] ) ? $body['code'] : '';
            self::fail( 'start', self::message_for_code( $code, $body ), array(
                'code'  => $code,
                'quota' => isset( $body['quota'] ) ? $body['quota'] : null,
            ) );
        }

        if ( $compliance ) {
            // What ajax_status needs to run the deterministic round when the
            // job lands; it does not know the template otherwise.
            set_transient( self::compliance_job_key( $body['job_id'] ), array(
                'template' => $template,
                'niche'    => $niche,
            ), DAY_IN_SECONDS );
        }

        wp_send_json_success( array(
            'run_id'       => $run_id,
            'job_id'       => $body['job_id'],
            'quota'        => isset( $body['quota'] ) ? $body['quota'] : null,
            'fetch_status' => $fetched['status'],
            'fetch_error'  => $fetched['error'],
            // Read from the source markup, not from the model — the wizard
            // holds it until the job lands and imports it with the images.
            'favicon'      => $fetched['favicon'],
            'log'          => PageBolt_AI_Log::payload(),
        ) );
    }

    // --- Poll ----------------------------------------------------------------

    public static function ajax_status() {
        self::verify_request();

        $job_id = isset( $_POST['job_id'] ) ? sanitize_text_field( wp_unslash( $_POST['job_id'] ) ) : '';

        if ( ! $job_id ) {
            self::fail( 'poll', 'Job inválido.' );
        }

        $response = PageBolt_AI_API::job( array(
            'license_key' => PageBolt_License::get_key_for_backend(),
            'job_id'      => $job_id,
        ) );

        if ( ! $response['ok'] ) {
            // The job survives a failed poll, so this is not logged as a step
            // failure — the browser retries and only the timeout is fatal.
            wp_send_json_error( array(
                'message'   => 'Falha ao consultar o status: ' . $response['error'],
                'retryable' => true,
                'log'       => PageBolt_AI_Log::payload(),
            ) );
        }

        $body = $response['body'];
        $code = isset( $body['code'] ) ? $body['code'] : '';

        if ( empty( $body['ok'] ) ) {
            // A poll rejected for rate limiting says nothing about the job:
            // treat it as a retry, not as a dead generation.
            if ( 'rate_limited' === $code ) {
                wp_send_json_error( array(
                    'message'   => 'Consultas demais em sequência. Aguardando para tentar de novo.',
                    'code'      => $code,
                    'retryable' => true,
                    'log'       => PageBolt_AI_Log::payload(),
                ) );
            }

            self::fail( 'poll', self::message_for_code( $code, $body ), array( 'code' => $code ) );
        }

        $status = isset( $body['status'] ) ? $body['status'] : '';
        $phase  = isset( $body['phase'] ) ? $body['phase'] : '';

        self::log_phase_change( $phase, $status, $body );

        if ( 'error' === $status ) {
            $error_code = isset( $body['error_code'] ) ? $body['error_code'] : '';
            self::fail( 'job', self::message_for_code( $error_code, $body ), array(
                'code'      => $error_code,
                'status'    => 'error',
                'detail'    => isset( $body['error_message'] ) ? $body['error_message'] : '',
                // The wizard says "tell support" for these instead of
                // inviting a retry that cannot succeed.
                'can_retry' => ! in_array( $error_code, self::PERMANENT_CODES, true ),
            ) );
        }

        $result = isset( $body['result'] ) ? $body['result'] : null;
        if ( 'done' === $status && is_array( $result ) ) {
            $result = self::compliance_round( $job_id, $result );
        }

        wp_send_json_success( array(
            'status'          => $status,
            'phase'           => $phase,
            'result'          => $result,
            'quota'           => isset( $body['quota'] ) ? $body['quota'] : null,
            'fetch_status'    => isset( $body['fetch_status'] ) ? $body['fetch_status'] : '',
            'brief_cache_hit' => ! empty( $body['brief_cache_hit'] ),
            'log'             => PageBolt_AI_Log::payload(),
        ) );
    }

    private static function compliance_job_key( $job_id ) {
        return 'pagebolt_cjob_' . md5( (string) $job_id );
    }

    /**
     * Phase 6, plugin half: the deterministic round over the generated copy
     * (see PageBolt_Compliance_Generate). Runs once per job — the processed
     * result is kept in the job's transient, so a repeated poll answers with
     * the same text instead of rewriting it again.
     */
    private static function compliance_round( $job_id, array $result ) {
        $key = self::compliance_job_key( $job_id );
        $job = get_transient( $key );
        if ( ! is_array( $job ) || ! PageBolt_Compliance::enabled() || empty( $result['content'] ) ) {
            return $result;
        }
        if ( isset( $job['result'] ) ) {
            return $job['result'];
        }

        $backend = isset( $result['compliance'] ) ? $result['compliance'] : null;
        $niche   = is_array( $backend ) && ! empty( $backend['niche'] ) ? $backend['niche'] : ( $job['niche'] ? $job['niche'] : PageBolt_Compliance::settings()['default_niche'] );
        $content = (array) $result['content'];
        $ctx     = array(
            'product_name' => isset( $result['meta']['product_name'] ) ? $result['meta']['product_name'] : '',
            'language'     => isset( $result['meta']['language'] ) ? $result['meta']['language'] : '',
        );

        $local = PageBolt_Compliance_Generate::run( $job['template'], $content, $niche, array(
            'rules'         => PageBolt_Compliance::rules(),
            'deterministic' => PageBolt_Compliance::deterministic(),
            'rewrite'       => function ( $items, $niche ) use ( $ctx ) {
                return PageBolt_Compliance_AI::rewrite_blocks( $items, $niche, $ctx );
            },
        ) );

        $result['content']    = $content;
        $result['compliance'] = PageBolt_Compliance_Generate::merge_report( $backend, $local ) + array( 'niche' => $niche );

        PageBolt_AI_Log::add( 'compliance', empty( $local['error'] ) ? 'ok' : 'error', array(
            'niche'      => $niche,
            'changes'    => count( $result['compliance']['changes'] ),
            'unresolved' => count( $result['compliance']['unresolved'] ),
            'local'      => count( $local['changes'] ),
            'error'      => isset( $local['error'] ) ? $local['error'] : ( is_array( $backend ) && ! empty( $backend['error'] ) ? $backend['error'] : '' ),
        ) );

        // Cost log: the backend loop and this round together.
        $spent = array();
        foreach ( array( 'calls', 'input_tokens', 'output_tokens', 'cached_tokens' ) as $k ) {
            $spent[ $k ] = ( is_array( $backend ) && isset( $backend['usage'][ $k ] ) ? (int) $backend['usage'][ $k ] : 0 ) + ( isset( $local['usage'][ $k ] ) ? (int) $local['usage'][ $k ] : 0 );
        }
        PageBolt_Compliance::log_usage( 'generate', $spent, is_array( $backend ) && ! empty( $backend['model'] ) ? $backend['model'] : '' );

        $job['result'] = $result;
        set_transient( $key, $job, DAY_IN_SECONDS );
        return $result;
    }

    /**
     * Records a phase only when it actually changes. Polling every few seconds
     * would otherwise write the same line dozens of times and bury the moment
     * the job stopped moving — which is the one thing the log exists to show.
     */
    private static function log_phase_change( $phase, $status, $body ) {
        $last    = PageBolt_AI_Log::last( 'phase' );
        $current = $phase ? $phase : $status;

        if ( $last && isset( $last['detail']['phase'] ) && $last['detail']['phase'] === $current ) {
            return;
        }

        PageBolt_AI_Log::add( 'phase', 'done' === $status ? 'ok' : 'info', array(
            'phase'           => $current,
            'status'          => $status,
            'fetch_status'    => isset( $body['fetch_status'] ) ? $body['fetch_status'] : '',
            'brief_cache_hit' => ! empty( $body['brief_cache_hit'] ),
        ) );
    }

    // --- Media ---------------------------------------------------------------

    public static function ajax_import_media() {
        self::verify_request();

        $post_id = isset( $_POST['post_id'] ) ? absint( $_POST['post_id'] ) : 0;
        $images  = isset( $_POST['images'] ) ? wp_unslash( $_POST['images'] ) : '';

        if ( is_string( $images ) ) {
            $images = json_decode( $images, true );
        }

        if ( ! is_array( $images ) || ! $images ) {
            self::fail( 'media', 'Nenhuma imagem para importar.' );
        }

        $started  = microtime( true );
        $imported = PageBolt_AI_Media::import( $images, $post_id );

        PageBolt_AI_Log::timed( 'media', 'ok', $started, array(
            'requested' => count( $images, COUNT_RECURSIVE ),
            'imported'  => count( $imported, COUNT_RECURSIVE ),
        ) );

        wp_send_json_success( array(
            'images' => $imported,
            'count'  => count( $imported, COUNT_RECURSIVE ),
            'log'    => PageBolt_AI_Log::payload(),
        ) );
    }

    // --- Messages ------------------------------------------------------------

    /**
     * Backend codes are stable identifiers; the customer-facing wording lives
     * here so it can change without a backend deploy.
     */
    private static function message_for_code( $code, $body = array() ) {
        $quota   = isset( $body['quota'] ) && is_array( $body['quota'] ) ? $body['quota'] : array();
        $limit   = isset( $quota['limit'] ) ? (int) $quota['limit'] : 0;
        $used    = isset( $quota['used'] ) ? (int) $quota['used'] : 0;

        $messages = array(
            'invalid_key'           => 'Licença não reconhecida. Verifique sua chave na tela de Licença.',
            'inactive'              => 'Sua licença não está ativa no momento.',
            'domain_not_authorized' => 'Este domínio não está autorizado na sua licença. Ative-o na tela de Licença.',
            'ai_not_in_plan'        => 'Seu plano não inclui geração com IA.',
            'quota_exceeded'        => sprintf(
                'Você usou %d de %d gerações com IA neste mês. O limite renova no dia 1º.',
                $used,
                $limit
            ),
            'rate_limited'          => 'Muitas requisições em sequência. Aguarde um minuto e tente de novo.',
            // The plugin already allows every template through; this code can
            // now only mean the backend has no schema for it yet, which is a
            // deploy on our side, not something the operator did wrong.
            'unsupported_template'  => 'O servidor do PageBolt ainda não sabe gerar este template. É uma pendência nossa, não da sua página — use outro template por enquanto.',
            // A v2 spec the backend refused: a plugin/backend mismatch, ours.
            'invalid_spec'          => 'O servidor do PageBolt recusou a estrutura deste template. É uma pendência nossa — atualize o plugin ou use outro template por enquanto.',
            'page_gone'             => 'Essa URL não respondeu com uma página. Confira se o link da oferta ainda está no ar.',
            'page_js_only'          => 'Essa página monta o conteúdo por JavaScript e mesmo o renderizador não conseguiu lê-la. Tente a URL final da oferta em vez do link de afiliado.',
            'page_unreadable'       => 'Não foi possível ler essa página, nem com renderização de JavaScript. Ela pode estar bloqueando acessos automáticos. Tente a URL final da oferta.',
            // AI provider failures, one code per cause (backend ai-errors.ts).
            // Billing and auth are ours and hit every customer at once, so
            // they say "tell support" instead of "try again".
            'ai_billing'            => 'Serviço de IA temporariamente indisponível (limite da conta). Avise o suporte.',
            'ai_auth'               => 'O serviço de IA recusou a credencial do servidor PageBolt. Avise o suporte — nada foi descontado da sua cota.',
            'ai_rate_limit'         => 'O serviço de IA recebeu pedidos demais e não respondeu mesmo após novas tentativas. Aguarde alguns minutos e tente de novo.',
            'ai_unavailable'        => 'O serviço de IA está instável ou sobrecarregado agora (já tentamos 3 vezes). Tente novamente em alguns minutos.',
            'ai_network'            => 'A conexão entre o servidor PageBolt e o serviço de IA falhou, mesmo após novas tentativas. Tente novamente em alguns minutos.',
            // Codes from backends older than the split above. Jobs that
            // finished before the deploy still carry them.
            'ai_rate_limited'       => 'O serviço de IA está sobrecarregado agora. Tente novamente em alguns minutos.',
            'ai_overloaded'         => 'O serviço de IA está temporariamente indisponível. Tente novamente em alguns minutos.',
            'ai_refused'            => 'A IA não conseguiu gerar conteúdo para essa página. Tente outra página da oferta.',
            'ai_truncated'          => 'A página é longa demais para gerar de uma vez. Tente uma página mais enxuta da mesma oferta.',
            'ai_invalid_json'       => 'A geração falhou ao montar o conteúdo. Tente novamente.',
            'ai_config'             => 'Erro de configuração no servidor de IA. Fale com o suporte.',
            'ai_schema'             => 'O servidor de IA recusou o formato do pedido. É um erro nosso, não da sua página — o detalhe está no log de etapas.',
            'ai_failed'             => 'A geração falhou no serviço de IA. Abra "Ver etapas" e copie o log: o motivo exato está na última linha.',
            'job_not_found'         => 'Essa geração não foi encontrada. Ela pode ter expirado.',
            'server_error'          => 'Erro no servidor do PageBolt. Tente novamente.',
            // The reaper marks a job whose server-side run was killed mid-flight.
            'abandoned'             => 'A geração foi interrompida no servidor antes de terminar. Nada foi descontado da sua cota — tente de novo.',
            // Validation codes from the Edge Function itself. Their absence here
            // is what turned a real failure into a useless generic message once.
            'missing_fields'        => 'Faltam dados na requisição. Verifique se a licença está ativa e tente de novo.',
            'invalid_json'          => 'A requisição foi rejeitada pelo servidor. Tente novamente.',
            'method_not_allowed'    => 'Requisição inválida para o servidor de IA.',
        );

        if ( isset( $messages[ $code ] ) ) {
            return $messages[ $code ];
        }

        // Never swallow an unknown code: showing it is what makes the next
        // failure diagnosable instead of a shrug.
        if ( $code ) {
            return sprintf( 'A geração falhou (%s). Se persistir, envie esse código ao suporte.', $code );
        }

        return 'Não foi possível concluir a geração com IA — o servidor não respondeu como esperado.';
    }
}
