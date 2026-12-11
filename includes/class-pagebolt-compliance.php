<?php
/**
 * Compliance checker — WordPress side: the on/off switch, the Conformidade
 * screen's AJAX and the factory the rest of the plugin asks for a checker.
 *
 * Everything is behind `enabled()`. With the switch off nothing here touches
 * generation, saving or rendering: the screen still opens (it is where the
 * switch lives), and that is all.
 *
 * The checklist itself is PageBolt_Compliance_Rules (policy-rules.json), the
 * term lists PageBolt_Compliance_Terms, the detectors
 * PageBolt_Compliance_Deterministic — all three free of WordPress, so the
 * tests run them standalone.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class PageBolt_Compliance {

    const OPT_SETTINGS = 'pagebolt_compliance_settings';

    /** Max characters accepted by the "testar texto" box. */
    const TEST_MAX = 5000;

    public static function init() {
        add_action( 'wp_ajax_pagebolt_compliance_save_settings', array( __CLASS__, 'ajax_save_settings' ) );
        add_action( 'wp_ajax_pagebolt_compliance_save_terms', array( __CLASS__, 'ajax_save_terms' ) );
        add_action( 'wp_ajax_pagebolt_compliance_reset_terms', array( __CLASS__, 'ajax_reset_terms' ) );
        add_action( 'wp_ajax_pagebolt_compliance_test', array( __CLASS__, 'ajax_test' ) );
        add_action( 'wp_ajax_pagebolt_compliance_save_advertiser', array( __CLASS__, 'ajax_save_advertiser' ) );
        add_action( 'wp_ajax_pagebolt_compliance_evaluate', array( __CLASS__, 'ajax_evaluate' ) );
        add_action( 'wp_ajax_pagebolt_compliance_evaluate_block', array( __CLASS__, 'ajax_evaluate_block' ) );
        add_action( 'wp_ajax_pagebolt_compliance_check_field', array( __CLASS__, 'ajax_check_field' ) );
    }

    // ── Settings ─────────────────────────────────────────────────────────

    public static function settings() {
        $saved = get_option( self::OPT_SETTINGS, array() );
        return wp_parse_args( is_array( $saved ) ? $saved : array(), array(
            'enabled'       => false,
            'default_niche' => 'general',
        ) );
    }

    public static function enabled() {
        $settings = self::settings();
        return ! empty( $settings['enabled'] );
    }

    public static function rules() {
        return PageBolt_Compliance_Rules::load();
    }

    /** A deterministic checker with the operator's current term lists. */
    public static function deterministic() {
        return new PageBolt_Compliance_Deterministic( self::rules(), PageBolt_Compliance_Terms::current() );
    }

    /** "Score de conformidade — checklist PageBolt v1.0.0" — the mandatory label. */
    public static function label() {
        return sprintf( 'Score de conformidade — checklist PageBolt v%s', self::rules()->version() );
    }

    const DISCLAIMER = 'Indicador interno baseado nas políticas públicas do Google Ads. Não garante aprovação.';

    /** Niche labels for the screens. */
    public static function niche_labels() {
        return array(
            'general'       => 'Geral',
            'health'        => 'Saúde',
            'weight_loss'   => 'Emagrecimento',
            'finance'       => 'Finanças / renda',
            'beauty'        => 'Beleza',
            'sexual_health' => 'Saúde sexual',
        );
    }

    // ── Cost log ─────────────────────────────────────────────────────────

    const OPT_USAGE = 'pagebolt_compliance_usage';
    const META_LOG  = '_pagebolt_compliance_log';

    /**
     * Public prices of the default evaluator model (gpt-5.5, per 1M tokens,
     * OpenAI model page, 2026-11-17). Only for the estimate on the screen —
     * the real bill is OpenAI's. Update when the pinned model changes.
     */
    const PRICE_INPUT  = 5.0;
    const PRICE_CACHED = 0.5;
    const PRICE_OUTPUT = 30.0;

    /** USD estimate. OpenAI's input count includes the cached part. */
    public static function estimate_cost( array $usage ) {
        $input  = isset( $usage['input_tokens'] ) ? (int) $usage['input_tokens'] : 0;
        $cached = isset( $usage['cached_tokens'] ) ? (int) $usage['cached_tokens'] : 0;
        $output = isset( $usage['output_tokens'] ) ? (int) $usage['output_tokens'] : 0;
        return ( max( 0, $input - $cached ) * self::PRICE_INPUT + $cached * self::PRICE_CACHED + $output * self::PRICE_OUTPUT ) / 1000000;
    }

    /**
     * Records the tokens one evaluation spent: on the page (last 30 runs) and
     * in the site's monthly totals (last 12 months). Runs served entirely from
     * cache are recorded too — they are the point of the cache.
     *
     * @param string $type  page | block | generate
     */
    public static function log_usage( $type, array $usage, $model = '', $post_id = 0, array $cache = array() ) {
        $usage = array(
            'calls'         => isset( $usage['calls'] ) ? (int) $usage['calls'] : 0,
            'input_tokens'  => isset( $usage['input_tokens'] ) ? (int) $usage['input_tokens'] : 0,
            'output_tokens' => isset( $usage['output_tokens'] ) ? (int) $usage['output_tokens'] : 0,
            'cached_tokens' => isset( $usage['cached_tokens'] ) ? (int) $usage['cached_tokens'] : 0,
        );

        $month  = gmdate( 'Y-m' );
        $totals = get_option( self::OPT_USAGE, array() );
        $totals = is_array( $totals ) ? $totals : array();
        if ( ! isset( $totals[ $month ] ) ) {
            $totals[ $month ] = array( 'evaluations' => 0, 'calls' => 0, 'input_tokens' => 0, 'output_tokens' => 0, 'cached_tokens' => 0, 'by_type' => array() );
        }
        $totals[ $month ]['evaluations']++;
        foreach ( $usage as $k => $v ) {
            $totals[ $month ][ $k ] += $v;
        }
        $totals[ $month ]['by_type'][ $type ] = ( isset( $totals[ $month ]['by_type'][ $type ] ) ? $totals[ $month ]['by_type'][ $type ] : 0 ) + 1;
        krsort( $totals );
        update_option( self::OPT_USAGE, array_slice( $totals, 0, 12, true ), false );

        if ( $post_id ) {
            $log   = get_post_meta( $post_id, self::META_LOG, true );
            $log   = is_array( $log ) ? $log : array();
            $log[] = array( 'at' => time(), 'type' => $type, 'model' => (string) $model, 'usage' => $usage, 'cache' => $cache, 'cost_usd' => round( self::estimate_cost( $usage ), 4 ) );
            update_post_meta( $post_id, self::META_LOG, array_slice( $log, -30 ) );
        }
    }

    public static function usage_totals() {
        $totals = get_option( self::OPT_USAGE, array() );
        return is_array( $totals ) ? $totals : array();
    }

    // ── Advertiser data ──────────────────────────────────────────────────

    const OPT_ADVERTISER = 'pagebolt_advertiser';

    /** Labels of the advertiser fields, in screen order. */
    public static function advertiser_fields() {
        return array(
            'name'        => array( 'Empresa ou responsável', 'text', 'Ex.: Fulano Marketing Digital LTDA' ),
            'document'    => array( 'CNPJ / registro', 'text', 'Ex.: CNPJ 00.000.000/0001-00' ),
            'address'     => array( 'Endereço', 'text', 'Rua, número — cidade/UF' ),
            'email'       => array( 'E-mail de contato', 'email', 'contato@seusite.com' ),
            'phone'       => array( 'Telefone', 'text', '(11) 90000-0000' ),
            'privacy_url' => array( 'URL da política de privacidade', 'url', 'https://seusite.com/politica-de-privacidade/' ),
            'terms_url'   => array( 'URL dos termos de uso', 'url', 'https://seusite.com/termos/' ),
            'disclosure'  => array( 'Aviso de afiliado', 'textarea', 'Este site pode receber comissão pelas compras feitas através dos links desta página.' ),
        );
    }

    public static function ajax_save_advertiser() {
        self::verify_request();

        $out = array();
        foreach ( self::advertiser_fields() as $key => $meta ) {
            $raw = isset( $_POST[ $key ] ) ? wp_unslash( $_POST[ $key ] ) : '';
            switch ( $meta[1] ) {
                case 'email':
                    $out[ $key ] = sanitize_email( $raw );
                    break;
                case 'url':
                    $out[ $key ] = esc_url_raw( trim( $raw ) );
                    break;
                case 'textarea':
                    $out[ $key ] = sanitize_textarea_field( $raw );
                    break;
                default:
                    $out[ $key ] = sanitize_text_field( $raw );
            }
        }
        update_option( self::OPT_ADVERTISER, $out, false );
        wp_send_json_success( array( 'message' => 'Dados do anunciante salvos. Eles aparecem no rodapé de todas as páginas.' ) );
    }

    /**
     * The phase-6 change list as it may be stored: known keys, plain strings,
     * bounded. It comes back from the browser, so it is cleaned like input.
     */
    public static function clean_changes( array $data ) {
        $out = array( 'niche' => '', 'changes' => array(), 'unresolved' => array() );
        $out['niche'] = self::rules()->normalize_niche( isset( $data['niche'] ) ? (string) $data['niche'] : '' );
        $keep = array( 'strong' => array(), 'b' => array(), 'em' => array(), 'i' => array(), 's' => array(), 'br' => array() );
        foreach ( array_slice( isset( $data['changes'] ) ? (array) $data['changes'] : array(), 0, 200 ) as $c ) {
            if ( ! is_array( $c ) || empty( $c['id'] ) ) {
                continue;
            }
            $out['changes'][] = array(
                'id'     => sanitize_text_field( (string) $c['id'] ),
                'kind'   => isset( $c['kind'] ) && 'title' === $c['kind'] ? 'title' : 'description',
                'before' => wp_kses( (string) ( $c['before'] ?? '' ), $keep ),
                'after'  => wp_kses( (string) ( $c['after'] ?? '' ), $keep ),
                'rules'  => array_values( array_filter( array_map( 'strval', (array) ( $c['rules'] ?? array() ) ), array( self::rules(), 'has' ) ) ),
                'rounds' => (int) ( $c['rounds'] ?? 1 ),
                'source' => sanitize_key( (string) ( $c['source'] ?? '' ) ),
                'undone' => ! empty( $c['undone'] ),
            );
        }
        foreach ( array_slice( isset( $data['unresolved'] ) ? (array) $data['unresolved'] : array(), 0, 200 ) as $u ) {
            if ( ! is_array( $u ) || empty( $u['id'] ) ) {
                continue;
            }
            $out['unresolved'][] = array(
                'id'     => sanitize_text_field( (string) $u['id'] ),
                'rules'  => array_values( array_filter( array_map( 'strval', (array) ( $u['rules'] ?? array() ) ), array( self::rules(), 'has' ) ) ),
                'reason' => sanitize_key( (string) ( $u['reason'] ?? '' ) ),
                'source' => sanitize_key( (string) ( $u['source'] ?? '' ) ),
            );
        }
        return $out;
    }

    // ── Evaluation ───────────────────────────────────────────────────────

    /**
     * The wizard's current values, sanitized the way PageBolt_Ajax::save_presell()
     * sanitizes them — so the page evaluated is the page that would be saved.
     */
    private static function meta_from_request( $post_id ) {
        $saved = $post_id ? PageBolt_CPT::get_presell_meta( $post_id ) : array();
        $in    = function ( $key, $default = '' ) {
            return isset( $_POST[ $key ] ) ? wp_unslash( $_POST[ $key ] ) : $default;
        };

        $content = $in( 'content', '' );
        $content = is_string( $content ) ? json_decode( $content, true ) : $content;

        $meta = array(
            'template'          => sanitize_text_field( $in( 'template', 'simple' ) ),
            'affiliate_link'    => esc_url_raw( $in( 'affiliate_link' ) ),
            'product_name'      => sanitize_text_field( $in( 'product_name' ) ),
            'product_url'       => esc_url_raw( $in( 'product_url' ) ),
            'country'           => sanitize_text_field( $in( 'country' ) ),
            'language'          => sanitize_text_field( $in( 'language', 'en' ) ),
            'brand_name'        => sanitize_text_field( $in( 'brand_name' ) ),
            'brand_logo'        => esc_url_raw( $in( 'brand_logo' ) ),
            'favicon'           => esc_url_raw( $in( 'favicon' ) ),
            'color_button'      => sanitize_hex_color( $in( 'color_button', '#16a34a' ) ),
            'color_background'  => sanitize_hex_color( $in( 'color_background', '#ffffff' ) ),
            'color_text'        => sanitize_hex_color( $in( 'color_text', '#1f2937' ) ),
            'color_button_text' => sanitize_hex_color( $in( 'color_button_text', '#ffffff' ) ),
            'cta_text'          => sanitize_text_field( $in( 'cta_text' ) ),
            'main_image'        => esc_url_raw( $in( 'main_image' ) ),
            'utm_passthrough'   => sanitize_text_field( $in( 'utm_passthrough', 'on' ) ),
            'content'           => is_array( $content ) ? $content : array(),
            'content_source'    => 'ai' === sanitize_text_field( $in( 'content_source' ) ) ? 'ai' : 'manual',
            'niche'             => self::rules()->normalize_niche( sanitize_key( $in( 'niche', isset( $saved['niche'] ) ? $saved['niche'] : '' ) ) ),
        );

        // Custom scripts are on the page that goes live — a redirect or a
        // cloaking script lives there. Only someone allowed to write them gets
        // the on-screen version; everyone else is evaluated with what is saved.
        foreach ( array( 'custom_script_head', 'custom_script_body' ) as $field ) {
            $meta[ $field ] = current_user_can( 'unfiltered_html' ) && isset( $_POST[ $field ] )
                ? wp_unslash( $_POST[ $field ] )
                : ( isset( $saved[ $field ] ) ? $saved[ $field ] : '' );
        }

        return $meta;
    }

    /** Whole page, as on screen. Nothing is saved but the report (when the page exists). */
    public static function ajax_evaluate() {
        self::verify_request();
        if ( ! self::enabled() ) {
            wp_send_json_error( array( 'message' => 'A checagem de conformidade está desligada (PageBolt AI → Conformidade).' ) );
        }

        $post_id = isset( $_POST['post_id'] ) ? absint( $_POST['post_id'] ) : 0;
        if ( $post_id && 'pagebolt_presell' !== get_post_type( $post_id ) ) {
            $post_id = 0;
        }

        $report = PageBolt_Compliance_Evaluator::evaluate_data( self::meta_from_request( $post_id ), $post_id );
        if ( is_wp_error( $report ) ) {
            wp_send_json_error( array( 'message' => $report->get_error_message() ) );
        }

        wp_send_json_success( array(
            'message' => self::report_message( $report ),
            'report'  => $report,
        ) );
    }

    /**
     * One block again — after "Aplicar sugestão" or an edit. The page score is
     * not recomputed here: the rendered page changed, so the screen marks it
     * outdated until the next full evaluation.
     */
    public static function ajax_evaluate_block() {
        self::verify_request();
        if ( ! self::enabled() ) {
            wp_send_json_error( array( 'message' => 'A checagem de conformidade está desligada.' ) );
        }

        $text  = isset( $_POST['text'] ) ? (string) wp_unslash( $_POST['text'] ) : '';
        $text  = wp_kses( $text, array( 'strong' => array(), 'b' => array(), 'em' => array(), 'i' => array(), 'u' => array(), 's' => array(), 'small' => array(), 'br' => array() ) );
        $id    = isset( $_POST['block_id'] ) ? sanitize_text_field( wp_unslash( $_POST['block_id'] ) ) : 'block';
        $kind  = isset( $_POST['kind'] ) && 'title' === $_POST['kind'] ? 'title' : 'description';
        $niche = self::rules()->normalize_niche( isset( $_POST['niche'] ) ? sanitize_key( wp_unslash( $_POST['niche'] ) ) : self::settings()['default_niche'] );
        $ctx   = array(
            'product_name' => isset( $_POST['product_name'] ) ? sanitize_text_field( wp_unslash( $_POST['product_name'] ) ) : '',
            'language'     => isset( $_POST['language'] ) ? sanitize_text_field( wp_unslash( $_POST['language'] ) ) : '',
        );

        if ( '' === trim( $text ) ) {
            wp_send_json_error( array( 'message' => 'O campo está vazio.' ) );
        }

        $post_id = isset( $_POST['post_id'] ) ? absint( $_POST['post_id'] ) : 0;
        $cache   = PageBolt_Compliance_Cache::for_page( $post_id && 'pagebolt_presell' === get_post_type( $post_id ) ? $post_id : 0 );
        $plain   = PageBolt_Compliance_Deterministic::plain( $text );
        $key     = PageBolt_Compliance_Cache::key( 'block', $kind, $plain, $niche, self::rules()->version() );
        $outcome = $cache->get( $key );
        $ai      = array( 'usage' => array( 'calls' => 0, 'input_tokens' => 0, 'output_tokens' => 0, 'cached_tokens' => 0 ), 'model' => '' );
        if ( null === $outcome ) {
            $ai      = PageBolt_Compliance_AI::evaluate_blocks( array( array( 'id' => $id, 'text' => $plain, 'kind' => $kind ) ), $niche, $ctx );
            $outcome = isset( $ai['blocks'][ $id ] ) ? $ai['blocks'][ $id ] : array( 'evaluated' => false, 'results' => array(), 'error' => 'missing_from_response' );
            $cache->set( $key, $outcome );
            $cache->save();
        }
        self::log_usage( 'block', $ai['usage'], $ai['model'], $post_id, $cache->stats() );
        // A failed AI half is not "no AI layer": the unit must read as not evaluated.
        $unit = PageBolt_Compliance_Score::unit( self::deterministic()->evaluate_block( $text, $niche ), $outcome, self::rules() );

        wp_send_json_success( array(
            'message' => 'Bloco reavaliado.',
            'block'   => array( 'kind' => $kind, 'hash' => PageBolt_Compliance_Blocks::hash( $text ) ) + $unit,
            'usage'   => $ai['usage'],
        ) );
    }

    /**
     * Automatic checks of one short text (button, price, name…). Free and
     * instant, so the editor calls it on every change of such a field.
     */
    public static function ajax_check_field() {
        self::verify_request();
        if ( ! self::enabled() ) {
            wp_send_json_error( array( 'message' => 'A checagem de conformidade está desligada.' ) );
        }
        $text  = isset( $_POST['text'] ) ? (string) wp_unslash( $_POST['text'] ) : '';
        $text  = function_exists( 'mb_substr' ) ? mb_substr( $text, 0, self::TEST_MAX ) : substr( $text, 0, self::TEST_MAX );
        $niche = self::rules()->normalize_niche( isset( $_POST['niche'] ) ? sanitize_key( wp_unslash( $_POST['niche'] ) ) : self::settings()['default_niche'] );

        wp_send_json_success( array(
            'field' => PageBolt_Compliance_Evaluator::field_check( self::deterministic(), self::rules(), wp_kses_post( $text ), $niche ),
        ) );
    }

    private static function report_message( array $report ) {
        $page = $report['page'];
        if ( 'complete' !== $page['state'] ) {
            return $page['pending_blocks']
                ? sprintf( 'Avaliação incompleta: %d bloco(s) não avaliado(s). Tente de novo.', $page['pending_blocks'] )
                : 'Avaliação incompleta: a leitura da página não voltou. Tente de novo.';
        }
        return sprintf( 'Avaliado: %d%%%s.', $page['shown'], $page['high_risk'] ? ' — alto risco de reprovação' : '' );
    }

    // ── AJAX ─────────────────────────────────────────────────────────────

    private static function verify_request() {
        if ( ! check_ajax_referer( 'pagebolt_nonce', 'nonce', false ) ) {
            wp_send_json_error( array( 'message' => 'Token de segurança inválido.' ), 403 );
        }
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => 'Permissão negada.' ), 403 );
        }
    }

    public static function ajax_save_settings() {
        self::verify_request();

        $niche = self::rules()->normalize_niche( isset( $_POST['default_niche'] ) ? sanitize_key( wp_unslash( $_POST['default_niche'] ) ) : '' );

        update_option( self::OPT_SETTINGS, array(
            'enabled'       => ! empty( $_POST['enabled'] ) && 'false' !== $_POST['enabled'],
            'default_niche' => $niche,
        ), false );

        wp_send_json_success( array( 'message' => 'Configurações salvas.', 'settings' => self::settings() ) );
    }

    /**
     * Saves one list (a detector's fail/warn/except or a vocab list). Lists
     * arrive as textarea text, one term per line. A /regex/ that does not
     * compile is refused with the offending lines — a broken pattern would
     * otherwise just silently match nothing.
     */
    public static function ajax_save_terms() {
        self::verify_request();

        $group = isset( $_POST['group'] ) ? sanitize_key( wp_unslash( $_POST['group'] ) ) : '';
        $key   = isset( $_POST['key'] ) ? sanitize_text_field( wp_unslash( $_POST['key'] ) ) : '';
        $raw   = isset( $_POST['levels'] ) && is_array( $_POST['levels'] ) ? wp_unslash( $_POST['levels'] ) : array();

        $defaults = PageBolt_Compliance_Terms::defaults();
        $override = get_option( PageBolt_Compliance_Terms::OPTION, array() );
        $override = is_array( $override ) ? $override : array();

        if ( 'lists' === $group && isset( $defaults['lists'][ $key ] ) ) {
            $entry = array();
            foreach ( PageBolt_Compliance_Terms::LEVELS as $level ) {
                $lines = PageBolt_Compliance_Terms::parse_lines( isset( $raw[ $level ] ) ? $raw[ $level ] : '' );
                $bad   = PageBolt_Compliance_Terms::invalid_entries( $lines );
                if ( $bad ) {
                    wp_send_json_error( array( 'message' => 'Regex inválida: ' . implode( ', ', $bad ) ) );
                }
                $entry[ $level ] = $lines;
            }
            $override['lists'][ $key ] = $entry;
        } elseif ( 'vocab' === $group && isset( $defaults['vocab'][ $key ] ) ) {
            $lines = PageBolt_Compliance_Terms::parse_lines( isset( $raw['list'] ) ? $raw['list'] : '' );
            $bad   = PageBolt_Compliance_Terms::invalid_entries( $lines );
            if ( $bad ) {
                wp_send_json_error( array( 'message' => 'Regex inválida: ' . implode( ', ', $bad ) ) );
            }
            $override['vocab'][ $key ] = $lines;
        } else {
            wp_send_json_error( array( 'message' => 'Lista desconhecida.' ) );
        }

        update_option( PageBolt_Compliance_Terms::OPTION, $override, false );
        wp_send_json_success( array( 'message' => 'Lista salva.' ) );
    }

    /** Drops the override of one list (or of everything) — back to the shipped defaults. */
    public static function ajax_reset_terms() {
        self::verify_request();

        $group    = isset( $_POST['group'] ) ? sanitize_key( wp_unslash( $_POST['group'] ) ) : '';
        $key      = isset( $_POST['key'] ) ? sanitize_text_field( wp_unslash( $_POST['key'] ) ) : '';
        $override = get_option( PageBolt_Compliance_Terms::OPTION, array() );
        $override = is_array( $override ) ? $override : array();

        if ( 'all' === $group ) {
            $override = array();
        } elseif ( isset( $override[ $group ][ $key ] ) ) {
            unset( $override[ $group ][ $key ] );
        }

        update_option( PageBolt_Compliance_Terms::OPTION, $override, false );

        $defaults = PageBolt_Compliance_Terms::defaults();
        $restored = 'lists' === $group && isset( $defaults['lists'][ $key ] ) ? $defaults['lists'][ $key ]
            : ( 'vocab' === $group && isset( $defaults['vocab'][ $key ] ) ? $defaults['vocab'][ $key ] : null );

        wp_send_json_success( array( 'message' => 'Lista padrão restaurada.', 'restored' => $restored ) );
    }

    /**
     * Runs the deterministic block rules over a sample text — the quickest
     * way for the operator to see what an edited list does.
     */
    public static function ajax_test() {
        self::verify_request();

        $text  = isset( $_POST['text'] ) ? wp_unslash( $_POST['text'] ) : '';
        $text  = function_exists( 'mb_substr' ) ? mb_substr( (string) $text, 0, self::TEST_MAX ) : substr( (string) $text, 0, self::TEST_MAX );
        $niche = self::rules()->normalize_niche( isset( $_POST['niche'] ) ? sanitize_key( wp_unslash( $_POST['niche'] ) ) : '' );

        $results = self::deterministic()->evaluate_block( wp_kses_post( $text ), $niche );
        $flagged = array();
        foreach ( $results as $r ) {
            if ( 'fail' === $r['status'] || 'warn' === $r['status'] ) {
                $rule      = self::rules()->get( $r['rule_id'] );
                $flagged[] = array_merge( $r, array(
                    'rule'       => $rule ? $rule['rule'] : '',
                    'severity'   => $rule ? $rule['severity'] : '',
                    'source_url' => $rule ? $rule['source_url'] : '',
                ) );
            }
        }

        wp_send_json_success( array(
            'message' => $flagged ? sprintf( '%d regra(s) apontada(s).', count( $flagged ) ) : 'Nenhuma regra determinística apontou problema.',
            'checked' => count( $results ),
            'flagged' => $flagged,
        ) );
    }
}
