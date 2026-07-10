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
        require_once PAGEBOLT_PLUGIN_DIR . 'includes/class-pagebolt-cpt.php';
        require_once PAGEBOLT_PLUGIN_DIR . 'includes/class-pagebolt-admin.php';
        require_once PAGEBOLT_PLUGIN_DIR . 'includes/class-pagebolt-render.php';
        require_once PAGEBOLT_PLUGIN_DIR . 'includes/class-pagebolt-tracking.php';
        require_once PAGEBOLT_PLUGIN_DIR . 'includes/class-pagebolt-analytics.php';
        require_once PAGEBOLT_PLUGIN_DIR . 'includes/class-pagebolt-utm.php';
        require_once PAGEBOLT_PLUGIN_DIR . 'includes/class-pagebolt-ajax.php';
    }

    private function init_hooks() {
        PageBolt_CPT::init();
        PageBolt_Admin::init();
        PageBolt_Render::init();
        PageBolt_Tracking::init();
        PageBolt_Analytics::init();
        PageBolt_UTM::init();
        PageBolt_Ajax::init();
    }

    public static function activate() {
        PageBolt_CPT::register_post_type();
        self::create_tables();
        flush_rewrite_rules();
    }

    public static function deactivate() {
        flush_rewrite_rules();
    }

    private static function create_tables() {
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

        update_option( 'pagebolt_db_version', PAGEBOLT_VERSION );
    }
}
