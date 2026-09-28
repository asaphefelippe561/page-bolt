<?php
/**
 * License subsystem — installation ID, local cache, activation lifecycle,
 * periodic validation and restricted mode.
 *
 * Covers PLG-01 (installation id), PLG-04 (activate), PLG-05 (cache),
 * PLG-06 (periodic check), PLG-07 (restricted mode) and PLG-08 (deactivate).
 * Talks to the backend only through PageBolt_License_API.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class PageBolt_License {

    const OPT_INSTALL_ID = 'pagebolt_installation_id';
    const OPT_STATE      = 'pagebolt_license';
    const OPT_KEY        = 'pagebolt_license_key';
    const CRON_HOOK      = 'pagebolt_license_check';

    // Days the plugin keeps working on cache alone when the backend cannot be
    // reached. Refreshed on every successful valid check (PLG-06).
    const GRACE_DAYS = 7;

    // Statuses that count as a paid, working license (matches the backend rule).
    private static $valid_statuses = array( 'active', 'past_due', 'canceled' );

    public static function init() {
        add_action( 'wp_ajax_pagebolt_license_activate', array( __CLASS__, 'ajax_activate' ) );
        add_action( 'wp_ajax_pagebolt_license_deactivate', array( __CLASS__, 'ajax_deactivate' ) );
        add_action( 'wp_ajax_pagebolt_license_refresh', array( __CLASS__, 'ajax_refresh' ) );

        add_action( self::CRON_HOOK, array( __CLASS__, 'run_scheduled_check' ) );

        add_action( 'admin_init', array( __CLASS__, 'ensure_cron' ) );
        add_action( 'admin_notices', array( __CLASS__, 'maybe_render_notice' ) );
    }

    // --- PLG-01: installation identifier -------------------------------------

    /**
     * Stable per-install UUID, generated once and kept across domain changes.
     */
    public static function get_installation_id() {
        $id = get_option( self::OPT_INSTALL_ID );
        if ( ! $id ) {
            $id = wp_generate_uuid4();
            update_option( self::OPT_INSTALL_ID, $id, false );
        }
        return $id;
    }

    public static function get_domain() {
        $host = wp_parse_url( home_url(), PHP_URL_HOST );
        return $host ? $host : '';
    }

    /**
     * Full license key, kept locally (autoload off) so periodic checks and
     * deactivation can identify the license — the backend matches by key hash.
     * This is the customer's own key, never a backend secret (PLG-10 unaffected),
     * and it is never exposed to the browser (only key_last_four is returned).
     */
    private static function get_key() {
        return (string) get_option( self::OPT_KEY, '' );
    }

    /**
     * Server-side accessor for other backend calls that must identify the
     * license (AI-08). Same rule as get_key(): this value is used only in
     * server-to-server requests and must never be echoed into a page, a script
     * localization or an AJAX response.
     */
    public static function get_key_for_backend() {
        return self::get_key();
    }

    // --- PLG-05: local cache -------------------------------------------------

    public static function get_state() {
        $defaults = array(
            'activated'     => false,
            'key_last_four' => '',
            'status'        => '',
            'plan'          => '',
            'plan_slug'     => '',
            'expires_at'    => '',
            'domain'        => '',
            'last_check'    => 0,
            'next_check'    => 0,
            'grace_until'   => 0,
            'message'       => '',
        );
        $state = get_option( self::OPT_STATE, array() );
        return wp_parse_args( is_array( $state ) ? $state : array(), $defaults );
    }

    private static function update_state( array $patch ) {
        $state = array_merge( self::get_state(), $patch );
        update_option( self::OPT_STATE, $state, false );
        return $state;
    }

    private static function clear_state() {
        delete_option( self::OPT_STATE );
    }

    public static function is_activated() {
        $state = self::get_state();
        return ! empty( $state['activated'] );
    }

    /**
     * PLG-07 gate. Premium features are allowed while the license is activated,
     * its cached status is a paid one, it has not expired, and we are still
     * inside the grace window (which a successful check keeps pushing forward).
     */
    public static function can_use_premium() {
        $state = self::get_state();

        if ( empty( $state['activated'] ) ) {
            return false;
        }
        if ( ! in_array( $state['status'], self::$valid_statuses, true ) ) {
            return false;
        }
        if ( ! empty( $state['expires_at'] ) && strtotime( $state['expires_at'] ) < time() ) {
            return false;
        }
        if ( ! empty( $state['grace_until'] ) && time() > (int) $state['grace_until'] ) {
            return false;
        }
        return true;
    }

    // --- PLG-04: activation --------------------------------------------------

    public static function activate( $license_key ) {
        $license_key = self::sanitize_key( $license_key );
        if ( '' === $license_key ) {
            return array( 'ok' => false, 'message' => 'Informe uma chave de licença.' );
        }

        $res = PageBolt_License_API::activate( array(
            'license_key'     => $license_key,
            'product'         => PAGEBOLT_PRODUCT_SLUG,
            'domain'          => self::get_domain(),
            'installation_id' => self::get_installation_id(),
            'plugin_version'  => PAGEBOLT_VERSION,
        ) );

        if ( ! $res['ok'] ) {
            return array( 'ok' => false, 'message' => 'Não foi possível contatar o servidor de licenças. Tente novamente.' );
        }

        $body = $res['body'];
        if ( empty( $body['ok'] ) ) {
            return array( 'ok' => false, 'message' => self::code_message( $body['code'] ?? 'error', $body ) );
        }

        // Persist the full key locally (autoload off) for later check/deactivate.
        update_option( self::OPT_KEY, $license_key, false );

        $now = time();
        self::update_state( array(
            'activated'     => true,
            'key_last_four' => substr( $license_key, -4 ),
            'status'        => $body['status'] ?? 'active',
            'plan'          => $body['plan'] ?? '',
            'plan_slug'     => $body['plan_slug'] ?? '',
            'expires_at'    => $body['expires_at'] ?? '',
            'domain'        => self::get_domain(),
            'last_check'    => $now,
            'next_check'    => $now + DAY_IN_SECONDS,
            'grace_until'   => $now + ( self::GRACE_DAYS * DAY_IN_SECONDS ),
            'message'       => '',
        ) );

        self::ensure_cron();

        return array( 'ok' => true, 'message' => 'Licença ativada com sucesso!', 'state' => self::get_state() );
    }

    // --- PLG-08: deactivation ------------------------------------------------

    public static function deactivate() {
        if ( ! self::is_activated() ) {
            return array( 'ok' => false, 'message' => 'Nenhuma licença ativa neste site.' );
        }

        // Best-effort release of the remote slot; we clear local data regardless
        // so the admin is never stuck if the backend is unreachable.
        PageBolt_License_API::deactivate( array(
            'license_key'     => self::get_key(),
            'domain'          => self::get_domain(),
            'installation_id' => self::get_installation_id(),
        ) );

        self::clear_state();
        delete_option( self::OPT_KEY );
        self::clear_cron();

        return array( 'ok' => true, 'message' => 'Licença desativada neste site.' );
    }

    // --- PLG-06: periodic validation ----------------------------------------

    public static function ensure_cron() {
        if ( self::is_activated() && ! wp_next_scheduled( self::CRON_HOOK ) ) {
            wp_schedule_event( time() + DAY_IN_SECONDS, 'daily', self::CRON_HOOK );
        }
    }

    public static function clear_cron() {
        $timestamp = wp_next_scheduled( self::CRON_HOOK );
        if ( $timestamp ) {
            wp_unschedule_event( $timestamp, self::CRON_HOOK );
        }
    }

    /**
     * Daily check. On a reachable backend we trust the returned status; on a
     * transport failure we keep the cache and let the grace window decide.
     */
    public static function run_scheduled_check() {
        if ( ! self::is_activated() ) {
            self::clear_cron();
            return;
        }

        $key = self::get_key();
        if ( '' === $key ) {
            return;
        }

        $res = PageBolt_License_API::check( array(
            'license_key'     => $key,
            'domain'          => self::get_domain(),
            'installation_id' => self::get_installation_id(),
            'plugin_version'  => PAGEBOLT_VERSION,
        ) );

        $now = time();

        // Transport failure: don't touch status; grace window keeps counting.
        if ( ! $res['ok'] ) {
            self::update_state( array(
                'last_check' => $now,
                'next_check' => $now + DAY_IN_SECONDS,
            ) );
            return;
        }

        $body = $res['body'];

        // Key/domain no longer recognized → drop to restricted immediately.
        if ( empty( $body['valid'] ) || empty( $body['domain_authorized'] ) ) {
            self::update_state( array(
                'status'      => $body['status'] ?? 'invalid',
                'expires_at'  => $body['expires_at'] ?? '',
                'last_check'  => $now,
                'next_check'  => $now + DAY_IN_SECONDS,
                'grace_until' => $now, // no grace on an explicit invalid answer.
                'message'     => self::code_message( $body['code'] ?? 'inactive', $body ),
            ) );
            return;
        }

        // Valid: refresh cache and push the grace window forward.
        self::update_state( array(
            'status'      => $body['status'] ?? 'active',
            'plan'        => $body['plan'] ?? '',
            'plan_slug'   => $body['plan_slug'] ?? '',
            'expires_at'  => $body['expires_at'] ?? '',
            'last_check'  => $now,
            'next_check'  => $now + DAY_IN_SECONDS,
            'grace_until' => $now + ( self::GRACE_DAYS * DAY_IN_SECONDS ),
            'message'     => '',
        ) );
    }

    // --- AJAX ----------------------------------------------------------------

    private static function verify_request() {
        if ( ! check_ajax_referer( 'pagebolt_nonce', 'nonce', false ) ) {
            wp_send_json_error( array( 'message' => 'Token de segurança inválido.' ), 403 );
        }
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => 'Permissão negada.' ), 403 );
        }
    }

    public static function ajax_activate() {
        self::verify_request();
        $key    = isset( $_POST['license_key'] ) ? wp_unslash( $_POST['license_key'] ) : '';
        $result = self::activate( $key );
        if ( $result['ok'] ) {
            wp_send_json_success( $result );
        }
        wp_send_json_error( $result );
    }

    public static function ajax_deactivate() {
        self::verify_request();
        $result = self::deactivate();
        if ( $result['ok'] ) {
            wp_send_json_success( $result );
        }
        wp_send_json_error( $result );
    }

    public static function ajax_refresh() {
        self::verify_request();
        self::run_scheduled_check();
        wp_send_json_success( array( 'message' => 'Verificação concluída.', 'state' => self::get_state() ) );
    }

    // --- PLG-07: restricted-mode admin notice --------------------------------

    public static function maybe_render_notice() {
        if ( ! current_user_can( 'manage_options' ) ) {
            return;
        }
        // Don't nag on the license screen itself.
        if ( isset( $_GET['page'] ) && 'pagebolt-license' === $_GET['page'] ) {
            return;
        }
        // Only nag on PageBolt screens to avoid polluting the whole admin.
        $screen = get_current_screen();
        if ( ! $screen || false === strpos( $screen->id, 'pagebolt' ) ) {
            return;
        }
        if ( self::can_use_premium() ) {
            return;
        }

        $url = admin_url( 'admin.php?page=pagebolt-license' );
        $msg = self::is_activated()
            ? 'A licença do PageBolt AI está inválida ou expirada. Os recursos premium estão suspensos até a regularização.'
            : 'Ative sua licença do PageBolt AI para criar e publicar páginas.';

        printf(
            '<div class="notice notice-warning"><p><strong>PageBolt AI:</strong> %s <a href="%s">Gerenciar licença</a></p></div>',
            esc_html( $msg ),
            esc_url( $url )
        );
    }

    // --- Helpers -------------------------------------------------------------

    private static function sanitize_key( $key ) {
        // Keys look like NOME-8K4M-X92A-... — keep alnum and dashes only.
        $key = strtoupper( trim( (string) $key ) );
        return preg_replace( '/[^A-Z0-9\-]/', '', $key );
    }

    private static function code_message( $code, $body = array() ) {
        switch ( $code ) {
            case 'invalid_key':
                return 'Chave de licença inválida.';
            case 'product_mismatch':
                return 'Esta chave pertence a outro produto.';
            case 'activation_limit':
                $max = isset( $body['max_activations'] ) ? (int) $body['max_activations'] : 0;
                return sprintf( 'Limite de ativações atingido (%d site(s)). Desative outro site antes.', $max );
            case 'inactive':
                $status = isset( $body['status'] ) ? $body['status'] : '';
                return 'Licença inativa' . ( $status ? ' (' . $status . ')' : '' ) . '.';
            case 'domain_not_authorized':
                return 'Este domínio não está autorizado para a licença.';
            case 'rate_limited':
                return 'Muitas tentativas. Aguarde alguns instantes e tente de novo.';
            default:
                return 'Não foi possível validar a licença.';
        }
    }
}
