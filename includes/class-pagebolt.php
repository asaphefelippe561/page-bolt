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
        require_once PAGEBOLT_PLUGIN_DIR . 'includes/class-pagebolt-templates-v2.php';
        require_once PAGEBOLT_PLUGIN_DIR . 'includes/class-pagebolt-cpt.php';
        require_once PAGEBOLT_PLUGIN_DIR . 'includes/class-pagebolt-admin.php';
        require_once PAGEBOLT_PLUGIN_DIR . 'includes/class-pagebolt-render.php';
        require_once PAGEBOLT_PLUGIN_DIR . 'includes/class-pagebolt-tracking.php';
        require_once PAGEBOLT_PLUGIN_DIR . 'includes/class-pagebolt-utm.php';
        require_once PAGEBOLT_PLUGIN_DIR . 'includes/class-pagebolt-license-api.php';
        require_once PAGEBOLT_PLUGIN_DIR . 'includes/class-pagebolt-license.php';
        require_once PAGEBOLT_PLUGIN_DIR . 'includes/class-pagebolt-ai-log.php';
        require_once PAGEBOLT_PLUGIN_DIR . 'includes/class-pagebolt-ai-api.php';
        require_once PAGEBOLT_PLUGIN_DIR . 'includes/class-pagebolt-ai-fetch.php';
        require_once PAGEBOLT_PLUGIN_DIR . 'includes/class-pagebolt-ai-media.php';
        require_once PAGEBOLT_PLUGIN_DIR . 'includes/class-pagebolt-ai.php';
        require_once PAGEBOLT_PLUGIN_DIR . 'includes/class-pagebolt-ajax.php';
        require_once PAGEBOLT_PLUGIN_DIR . 'includes/class-pagebolt-legal.php';
        require_once PAGEBOLT_PLUGIN_DIR . 'includes/class-pagebolt-svg.php';
        require_once PAGEBOLT_PLUGIN_DIR . 'includes/class-pagebolt-compliance-rules.php';
        require_once PAGEBOLT_PLUGIN_DIR . 'includes/class-pagebolt-compliance-terms.php';
        require_once PAGEBOLT_PLUGIN_DIR . 'includes/class-pagebolt-compliance-deterministic.php';
        require_once PAGEBOLT_PLUGIN_DIR . 'includes/class-pagebolt-compliance.php';
        require_once PAGEBOLT_PLUGIN_DIR . 'includes/class-pagebolt-compliance-ai.php';
        require_once PAGEBOLT_PLUGIN_DIR . 'includes/class-pagebolt-compliance-blocks.php';
        require_once PAGEBOLT_PLUGIN_DIR . 'includes/class-pagebolt-compliance-score.php';
        require_once PAGEBOLT_PLUGIN_DIR . 'includes/class-pagebolt-compliance-evaluator.php';
        require_once PAGEBOLT_PLUGIN_DIR . 'includes/class-pagebolt-compliance-generate.php';
        require_once PAGEBOLT_PLUGIN_DIR . 'includes/class-pagebolt-compliance-cache.php';
    }

    private function init_hooks() {
        PageBolt_CPT::init();
        PageBolt_Admin::init();
        PageBolt_Render::init();
        // Tracking and UTM register no hooks yet — they are read directly by
        // the admin views. They get an init() here once they do.
        PageBolt_License::init();
        PageBolt_AI::init();
        PageBolt_Ajax::init();
        PageBolt_Legal::init();
        PageBolt_SVG::init();
        PageBolt_Compliance::init();
    }

    public static function activate() {
        PageBolt_CPT::register_post_type();
        flush_rewrite_rules();
    }

    public static function deactivate() {
        PageBolt_License::clear_cron();
        flush_rewrite_rules();
    }
}
