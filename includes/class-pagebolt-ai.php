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

        if ( ! $source_url ) {
            self::fail( 'validate', 'Informe o link da página que deseja importar.' );
        }

        if ( ! in_array( $template, array( 'simple', 'robust', 'cookie', 'age', 'review' ), true ) ) {
            self::fail( 'validate', 'Template não suportado pela geração com IA.' );
        }

        // Two sequential HTTP calls live in this one request (page fetch, then
        // the Edge Function). Where the host allows it, raise the ceiling so a
        // slow offer page cannot end the request with no response at all.
        if ( function_exists( 'set_time_limit' ) ) {
            @set_time_limit( 120 );
        }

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

        // A 200 with no readable text is a JavaScript-rendered page (Framer,
        // React, Webflow interactions). The backend fetch would hit the same
        // wall from its own IP, so there is nothing to gain by opening a job:
        // fail here, name the reason, and leave the quota alone.
        if ( 'plugin_ok' === $fetched['status'] && $fetched['text_len'] < PageBolt_AI_Fetch::MIN_TEXT ) {
            $detail = $fetched['excerpt']
                ? sprintf( ' O pouco que deu para ler foi: “%s”', $fetched['excerpt'] )
                : '';

            self::fail(
                'start',
                sprintf(
                    'Essa página respondeu, mas só trouxe %d caracteres de texto — ela monta o conteúdo por JavaScript, então nenhum servidor consegue lê-la.%s Use a URL de uma página de vendas que carregue o texto direto no HTML.',
                    $fetched['text_len'],
                    $detail
                ),
                array(
                    'code'     => 'page_js_only',
                    'text_len' => $fetched['text_len'],
                    'bytes'    => $fetched['bytes'],
                )
            );
        }

        $started  = microtime( true );
        $response = PageBolt_AI_API::generate( array(
            'license_key'     => PageBolt_License::get_key_for_backend(),
            'domain'          => PageBolt_License::get_domain(),
            'installation_id' => PageBolt_License::get_installation_id(),
            'plugin_version'  => PAGEBOLT_VERSION,
            'template'        => $template,
            'target_language' => $language,
            'source_url'      => $fetched['final_url'] ? $fetched['final_url'] : $source_url,
            'html'            => $fetched['html'],
        ) );

        if ( ! $response['ok'] ) {
            PageBolt_AI_Log::timed( 'backend', 'error', $started, array( 'transport' => $response['error'] ) );
            self::fail(
                'start',
                'Não foi possível falar com o servidor do PageBolt: ' . $response['error']
            );
        }

        $body = $response['body'];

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
                'code'   => $error_code,
                'status' => 'error',
                'detail' => isset( $body['error_message'] ) ? $body['error_message'] : '',
            ) );
        }

        wp_send_json_success( array(
            'status'          => $status,
            'phase'           => $phase,
            'result'          => isset( $body['result'] ) ? $body['result'] : null,
            'quota'           => isset( $body['quota'] ) ? $body['quota'] : null,
            'fetch_status'    => isset( $body['fetch_status'] ) ? $body['fetch_status'] : '',
            'brief_cache_hit' => ! empty( $body['brief_cache_hit'] ),
            'log'             => PageBolt_AI_Log::payload(),
        ) );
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
            'page_gone'             => 'Essa URL não respondeu com uma página. Confira se o link da oferta ainda está no ar.',
            'page_js_only'          => 'Essa página monta o conteúdo por JavaScript e não entrega texto no HTML. Use uma página de vendas que carregue o texto direto.',
            'page_unreadable'       => 'Não foi possível ler essa página. Ela pode exigir JavaScript ou estar bloqueando acessos automáticos. Tente a URL final da oferta em vez do link de afiliado.',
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
