<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class PageBolt {

    private static $instance = null;

    public static function instance() {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        $this->load_dependencies();
        $this->init_hooks();
    }

    private function load_dependencies() {
        require_once PAGEBOLT_PLUGIN_DIR . 'includes/pagebolt-i18n.php';
        require_once PAGEBOLT_PLUGIN_DIR . 'includes/pagebolt-template-helpers.php';
        require_once PAGEBOLT_PLUGIN_DIR . 'includes/class-pagebolt-cpt.php';
        require_once PAGEBOLT_PLUGIN_DIR . 'includes/class-pagebolt-admin.php';
        require_once PAGEBOLT_PLUGIN_DIR . 'includes/class-pagebolt-render.php';
        require_once PAGEBOLT_PLUGIN_DIR . 'includes/class-pagebolt-tracking.php';
        require_once PAGEBOLT_PLUGIN_DIR . 'includes/class-pagebolt-analytics.php';
        require_once PAGEBOLT_PLUGIN_DIR . 'includes/class-pagebolt-utm.php';
        require_once PAGEBOLT_PLUGIN_DIR . 'includes/class-pagebolt-license-api.php';
        require_once PAGEBOLT_PLUGIN_DIR . 'includes/class-pagebolt-license.php';
        require_once PAGEBOLT_PLUGIN_DIR . 'includes/class-pagebolt-ai-log.php';
        require_once PAGEBOLT_PLUGIN_DIR . 'includes/class-pagebolt-ai-api.php';
        require_once PAGEBOLT_PLUGIN_DIR . 'includes/class-pagebolt-ai-fetch.php';
        require_once PAGEBOLT_PLUGIN_DIR . 'includes/class-pagebolt-ai-media.php';
        require_once PAGEBOLT_PLUGIN_DIR . 'includes/class-pagebolt-ai.php';
        require_once PAGEBOLT_PLUGIN_DIR . 'includes/class-pagebolt-ajax.php';
    }

    private function init_hooks() {
        add_action( 'plugins_loaded', array( __CLASS__, 'maybe_upgrade' ) );

        PageBolt_CPT::init();
        PageBolt_Admin::init();
        PageBolt_Render::init();
        // Tracking, Analytics and UTM register no hooks yet — they are read
        // directly by the admin views. They get an init() here once they do.
        PageBolt_License::init();
        PageBolt_AI::init();
        PageBolt_Ajax::init();
    }

    public static function activate() {
        PageBolt_CPT::register_post_type();
        self::install_schema();
        flush_rewrite_rules();
    }

    public static function deactivate() {
        PageBolt_License::clear_cron();
        flush_rewrite_rules();
    }

    /**
     * Run pending schema upgrades on already-active installs.
     *
     * The activation hook does not fire when the plugin is updated in place
     * (WP updater, FTP, git pull), so we compare the stored schema version on
     * every load and re-run dbDelta only when it differs from PAGEBOLT_DB_VERSION.
     */
    public static function maybe_upgrade() {
        if ( get_option( 'pagebolt_db_version' ) === PAGEBOLT_DB_VERSION ) {
            return;
        }
        self::install_schema();
    }

    /**
     * Create or update the analytics table. dbDelta is idempotent, so this is
     * safe to call both on activation and on upgrade.
     */
    private static function install_schema() {
        global $wpdb;

        $charset_collate = $wpdb->get_charset_collate();
        $table_analytics = $wpdb->prefix . 'pagebolt_analytics';

        $sql = "CREATE TABLE $table_analytics (
            id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            post_id BIGINT(20) UNSIGNED NOT NULL,
            event_type VARCHAR(50) NOT NULL,
            event_data TEXT,
            referrer VARCHAR(500),
            user_agent VARCHAR(500),
            ip_hash VARCHAR(64),
            device VARCHAR(20),
            country VARCHAR(10),
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY post_id (post_id),
            KEY event_type (event_type),
            KEY created_at (created_at)
        ) $charset_collate;";

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        dbDelta( $sql );

        update_option( 'pagebolt_db_version', PAGEBOLT_DB_VERSION );
    }
}
