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
            'Criar Página — PageBolt AI',
            'Criar Página',
            'manage_options',
            'pagebolt-create',
            array( __CLASS__, 'render_create' )
        );

        self::$subpage_hooks['pages'] = add_submenu_page(
            'pagebolt',
            'Minhas Páginas — PageBolt AI',
            'Minhas Páginas',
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
            'Rastreamento — PageBolt AI',
            'Rastreamento',
            'manage_options',
            'pagebolt-tracking',
            array( __CLASS__, 'render_tracking' )
        );

        self::$subpage_hooks['brandkit'] = add_submenu_page(
            'pagebolt',
            'Kit da Marca — PageBolt AI',
            'Kit da Marca',
            'manage_options',
            'pagebolt-brandkit',
            array( __CLASS__, 'render_brandkit' )
        );

        self::$subpage_hooks['license'] = add_submenu_page(
            'pagebolt',
            'Licença — PageBolt AI',
            'Licença',
            'manage_options',
            'pagebolt-license',
            array( __CLASS__, 'render_license' )
        );

        // Rename the first submenu item from "PageBolt AI" to "Dashboard"
        global $submenu;
        if ( isset( $submenu['pagebolt'] ) ) {
            $submenu['pagebolt'][0][0] = 'Painel';
        }
    }

    public static function enqueue_assets( $hook ) {
        $screen = self::get_pagebolt_screen( $hook );
        if ( ! $screen ) {
            return;
        }

        wp_enqueue_style(
            'pagebolt-admin',
            PAGEBOLT_PLUGIN_URL . 'admin/css/pagebolt-admin.css',
            array(),
            PAGEBOLT_VERSION
        );

        // Core module: shared namespace + utilities, loaded on every PageBolt screen.
        wp_enqueue_script(
            'pagebolt-core',
            PAGEBOLT_PLUGIN_URL . 'admin/js/pagebolt-core.js',
            array( 'jquery' ),
            PAGEBOLT_VERSION,
            true
        );

        wp_localize_script( 'pagebolt-core', 'pagebolt', array(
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

        // Per-view modules, declared with pagebolt-core as a dependency so load
        // order (and therefore the shared namespace) is guaranteed.
        if ( 'create' === $screen ) {
            wp_enqueue_script(
                'pagebolt-form-builder',
                PAGEBOLT_PLUGIN_URL . 'admin/js/pagebolt-form-builder.js',
                array( 'pagebolt-core' ),
                PAGEBOLT_VERSION,
                true
            );
            wp_enqueue_script(
                'pagebolt-create',
                PAGEBOLT_PLUGIN_URL . 'admin/js/pagebolt-create.js',
                array( 'pagebolt-core', 'pagebolt-form-builder' ),
                PAGEBOLT_VERSION,
                true
            );
            // AI-11: import block. Depends on the form-builder because it
            // hands the generated content over through _loadedContent.
            wp_enqueue_script(
                'pagebolt-ai-import',
                PAGEBOLT_PLUGIN_URL . 'admin/js/pagebolt-ai-import.js',
                array( 'pagebolt-core', 'pagebolt-form-builder', 'pagebolt-create' ),
                PAGEBOLT_VERSION,
                true
            );
        } elseif ( 'pages' === $screen ) {
            wp_enqueue_script(
                'pagebolt-pages',
                PAGEBOLT_PLUGIN_URL . 'admin/js/pagebolt-pages.js',
                array( 'pagebolt-core' ),
                PAGEBOLT_VERSION,
                true
            );
        } elseif ( 'license' === $screen ) {
            wp_enqueue_script(
                'pagebolt-license',
                PAGEBOLT_PLUGIN_URL . 'admin/js/pagebolt-license.js',
                array( 'pagebolt-core' ),
                PAGEBOLT_VERSION,
                true
            );
        }
    }

    private static function get_pagebolt_screen( $hook ) {
        $screen = array_search( $hook, self::$subpage_hooks, true );
        return false !== $screen ? $screen : '';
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

    public static function render_license() {
        include PAGEBOLT_PLUGIN_DIR . 'admin/views/license.php';
    }

    private static function get_menu_icon() {
        return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor"><path d="M13.5 3H5a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2V6.5L13.5 3zM15 15H5V5h7v3h3v7z"/><path d="M7 9h6v1.5H7zm0 3h6v1.5H7z"/></svg>';
    }
}
