<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class PageBolt_Admin {

    private static $hook_suffix = '';
    private static $subpage_hooks = array();

    public static function init() {
        add_action( 'admin_menu', array( __CLASS__, 'register_menu' ) );
        add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_assets' ) );
    }

    public static function register_menu() {
        self::$hook_suffix = add_menu_page(
            'PageBolt AI',
            'PageBolt AI',
            'manage_options',
            'pagebolt',
            array( __CLASS__, 'render_dashboard' ),
            'data:image/svg+xml;base64,' . base64_encode( self::get_menu_icon() ),
            30
        );

        self::$subpage_hooks['dashboard'] = self::$hook_suffix;

        self::$subpage_hooks['create'] = add_submenu_page(
            'pagebolt',
            'Create Page — PageBolt AI',
            'Create Page',
            'manage_options',
            'pagebolt-create',
            array( __CLASS__, 'render_create' )
        );

        self::$subpage_hooks['pages'] = add_submenu_page(
            'pagebolt',
            'My Pages — PageBolt AI',
            'My Pages',
            'manage_options',
            'pagebolt-pages',
            array( __CLASS__, 'render_pages' )
        );

        self::$subpage_hooks['templates'] = add_submenu_page(
            'pagebolt',
            'Templates — PageBolt AI',
            'Templates',
            'manage_options',
            'pagebolt-templates',
            array( __CLASS__, 'render_templates' )
        );

        self::$subpage_hooks['tracking'] = add_submenu_page(
            'pagebolt',
            'Tracking — PageBolt AI',
            'Tracking',
            'manage_options',
            'pagebolt-tracking',
            array( __CLASS__, 'render_tracking' )
        );

        self::$subpage_hooks['brandkit'] = add_submenu_page(
            'pagebolt',
            'Brand Kit — PageBolt AI',
            'Brand Kit',
            'manage_options',
            'pagebolt-brandkit',
            array( __CLASS__, 'render_brandkit' )
        );

        // Rename the first submenu item from "PageBolt AI" to "Dashboard"
        global $submenu;
        if ( isset( $submenu['pagebolt'] ) ) {
            $submenu['pagebolt'][0][0] = 'Dashboard';
        }
    }

    public static function enqueue_assets( $hook ) {
        if ( ! self::is_pagebolt_page( $hook ) ) {
            return;
        }

        wp_enqueue_style(
            'pagebolt-admin',
            PAGEBOLT_PLUGIN_URL . 'admin/css/pagebolt-admin.css',
            array(),
            PAGEBOLT_VERSION
        );

        wp_enqueue_script(
            'pagebolt-admin',
            PAGEBOLT_PLUGIN_URL . 'admin/js/pagebolt-admin.js',
            array( 'jquery' ),
            PAGEBOLT_VERSION,
            true
        );

        wp_localize_script( 'pagebolt-admin', 'pagebolt', array(
            'ajax_url'  => admin_url( 'admin-ajax.php' ),
            'nonce'     => wp_create_nonce( 'pagebolt_nonce' ),
            'admin_url' => admin_url( 'admin.php' ),
            'plugin_url' => PAGEBOLT_PLUGIN_URL,
            'template_defaults' => array(
                'simple' => PageBolt_CPT::get_template_defaults( 'simple' ),
                'robust' => PageBolt_CPT::get_template_defaults( 'robust' ),
                'cookie' => PageBolt_CPT::get_template_defaults( 'cookie' ),
                'age'    => PageBolt_CPT::get_template_defaults( 'age' ),
            ),
        ) );

        wp_enqueue_media();
    }

    private static function is_pagebolt_page( $hook ) {
        foreach ( self::$subpage_hooks as $subhook ) {
            if ( $hook === $subhook ) {
                return true;
            }
        }
        return false;
    }

    public static function render_dashboard() {
        include PAGEBOLT_PLUGIN_DIR . 'admin/views/dashboard.php';
    }

    public static function render_create() {
        include PAGEBOLT_PLUGIN_DIR . 'admin/views/create.php';
    }

    public static function render_pages() {
        include PAGEBOLT_PLUGIN_DIR . 'admin/views/pages.php';
    }

    public static function render_templates() {
        include PAGEBOLT_PLUGIN_DIR . 'admin/views/templates.php';
    }

    public static function render_tracking() {
        include PAGEBOLT_PLUGIN_DIR . 'admin/views/tracking.php';
    }

    public static function render_brandkit() {
        include PAGEBOLT_PLUGIN_DIR . 'admin/views/brandkit.php';
    }

    private static function get_menu_icon() {
        return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor"><path d="M13.5 3H5a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2V6.5L13.5 3zM15 15H5V5h7v3h3v7z"/><path d="M7 9h6v1.5H7zm0 3h6v1.5H7z"/></svg>';
    }
}
