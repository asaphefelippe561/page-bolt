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

        self::$subpage_hooks['compliance'] = add_submenu_page(
            'pagebolt',
            'Conformidade — PageBolt AI',
            'Conformidade',
            'manage_options',
            'pagebolt-compliance',
            array( __CLASS__, 'render_compliance' )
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

        // Design system typefaces. Registered as a dependency of the stylesheet
        // so it is always in the document before the rules that ask for it,
        // and with a null version because Google serves its own cache key.
        wp_enqueue_style(
            'pagebolt-admin-fonts',
            'https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&family=JetBrains+Mono:wght@400;500&display=swap',
            array(),
            null
        );

        wp_enqueue_style(
            'pagebolt-admin',
            PAGEBOLT_PLUGIN_URL . 'admin/css/pagebolt-admin.css',
            array( 'pagebolt-admin-fonts' ),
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
            // v2 templates: fields rendered from the PHP spec. The spec only
            // travels on this screen, so it rides on this script, not on core.
            wp_enqueue_script(
                'pagebolt-form-v2',
                PAGEBOLT_PLUGIN_URL . 'admin/js/pagebolt-form-v2.js',
                array( 'pagebolt-core', 'pagebolt-form-builder' ),
                PAGEBOLT_VERSION,
                true
            );
            $colors = array( '_default' => array( 'button' => '#16a34a', 'button_text' => '#ffffff', 'background' => '#ffffff', 'text' => '#272727' ) );
            foreach ( PageBolt_Templates_V2::ids() as $id ) {
                $colors[ $id ] = PageBolt_Templates_V2::colors( $id );
            }
            wp_add_inline_script(
                'pagebolt-form-v2',
                'window.pagebolt = window.pagebolt || {};'
                . 'pagebolt.v2_specs = ' . wp_json_encode( PageBolt_Templates_V2::client_specs() ) . ';'
                . 'pagebolt.v2_disclosure = ' . wp_json_encode( PageBolt_Templates_V2::disclosure_fields() ) . ';'
                . 'pagebolt.v2_pricing_images = ' . wp_json_encode( PageBolt_Templates_V2::pricing_image_fields() ) . ';'
                . 'pagebolt.template_colors = ' . wp_json_encode( $colors ) . ';',
                'before'
            );
            wp_enqueue_script(
                'pagebolt-create',
                PAGEBOLT_PLUGIN_URL . 'admin/js/pagebolt-create.js',
                array( 'pagebolt-core', 'pagebolt-form-builder', 'pagebolt-form-v2' ),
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
            // Compliance badges in step 3 — only with the check switched on.
            if ( PageBolt_Compliance::enabled() ) {
                wp_enqueue_script(
                    'pagebolt-compliance',
                    PAGEBOLT_PLUGIN_URL . 'admin/js/pagebolt-compliance.js',
                    array( 'pagebolt-core', 'pagebolt-create' ),
                    PAGEBOLT_VERSION,
                    true
                );
                $rule_map = array();
                foreach ( PageBolt_Compliance::rules()->all() as $rule ) {
                    $rule_map[ $rule['id'] ] = array( 'policy' => $rule['policy'], 'url' => $rule['source_url'], 'severity' => $rule['severity'], 'rule' => $rule['rule'] );
                }
                wp_localize_script( 'pagebolt-compliance', 'pageboltCompliance', array(
                    'version' => PageBolt_Compliance::rules()->version(),
                    'niches'  => PageBolt_Compliance::niche_labels(),
                    'rules'   => $rule_map,
                ) );
            }
        } elseif ( 'pages' === $screen ) {
            wp_enqueue_script(
                'pagebolt-pages',
                PAGEBOLT_PLUGIN_URL . 'admin/js/pagebolt-pages.js',
                array( 'pagebolt-core' ),
                PAGEBOLT_VERSION,
                true
            );
        } elseif ( 'compliance' === $screen ) {
            wp_enqueue_script(
                'pagebolt-compliance-settings',
                PAGEBOLT_PLUGIN_URL . 'admin/js/pagebolt-compliance-settings.js',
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

    public static function render_compliance() {
        include PAGEBOLT_PLUGIN_DIR . 'admin/views/compliance.php';
    }

    public static function render_license() {
        include PAGEBOLT_PLUGIN_DIR . 'admin/views/license.php';
    }

    /**
     * Lucide-style line icons, inlined.
     *
     * The design system rules emojis out — they render as someone else's
     * artwork on every platform and carry colour we do not control. An icon
     * font would be one more request in wp-admin for a handful of glyphs, so
     * the paths live here and inherit `currentColor` from the chip around them.
     *
     * $solid is for the logo mark, the one place the system asks for a filled
     * white bolt instead of a stroked line icon.
     */
    public static function icon( $name, $size = 20, $solid = false ) {
        $paths = array(
            'zap'        => '<polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"/>',
            'cookie'     => '<path d="M12 2a10 10 0 1 0 10 10 4 4 0 0 1-5-5 4 4 0 0 1-5-5"/><path d="M8.5 8.5v.01"/><path d="M16 15.5v.01"/><path d="M12 12v.01"/><path d="M11 17v.01"/><path d="M7 14v.01"/>',
            'shield'     => '<path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67 0C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z"/><path d="m9 12 2 2 4-4"/>',
            'file-text'  => '<path d="M15 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7Z"/><path d="M14 2v5h5"/><path d="M16 13H8"/><path d="M16 17H8"/><path d="M10 9H8"/>',
            'star'       => '<polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/>',
            'sparkles'   => '<path d="M9.94 14.06 12 20l2.06-5.94L20 12l-5.94-2.06L12 4l-2.06 5.94L4 12z"/><path d="M19 3v4"/><path d="M17 5h4"/>',
            'plus'       => '<path d="M5 12h14"/><path d="M12 5v14"/>',
            'layers'     => '<path d="m12 2 9 5-9 5-9-5 9-5Z"/><path d="m3 12 9 5 9-5"/><path d="m3 17 9 5 9-5"/>',
            'layout'     => '<rect width="18" height="7" x="3" y="3" rx="1"/><rect width="9" height="7" x="3" y="14" rx="1"/><rect width="5" height="7" x="16" y="14" rx="1"/>',
            'target'     => '<circle cx="12" cy="12" r="10"/><circle cx="12" cy="12" r="6"/><circle cx="12" cy="12" r="2"/>',
            'key'        => '<path d="m15.5 7.5 3 3L22 7l-3-3"/><path d="m21 2-9.6 9.6"/><circle cx="7.5" cy="15.5" r="5.5"/>',
            'check'      => '<path d="M20 6 9 17l-5-5"/>',
            'x'          => '<path d="M18 6 6 18"/><path d="m6 6 12 12"/>',
            'globe'      => '<circle cx="12" cy="12" r="10"/><path d="M12 2a14.5 14.5 0 0 0 0 20 14.5 14.5 0 0 0 0-20"/><path d="M2 12h20"/>',
            'message'    => '<path d="M7.9 20A9 9 0 1 0 4 16.1L2 22Z"/>',
        );

        if ( ! isset( $paths[ $name ] ) ) {
            return '';
        }

        return sprintf(
            '<svg xmlns="http://www.w3.org/2000/svg" width="%1$d" height="%1$d" viewBox="0 0 24 24" fill="%2$s" stroke="%3$s" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">%4$s</svg>',
            (int) $size,
            $solid ? 'currentColor' : 'none',
            $solid ? 'none' : 'currentColor',
            $paths[ $name ]
        );
    }

    /**
     * Every template, as the picker and the catalogue screen show them: the
     * five originals, then the v2 set from PageBolt_Templates_V2::catalog().
     *
     * Both screens listed these by hand with the same copy, so a new template
     * meant editing two files and an icon change meant editing ten blocks.
     */
    public static function templates_catalog() {
        return array(
            'simple' => array(
                'icon'        => 'zap',
                'name'        => 'Presell Simples',
                'description' => 'Página rápida de aquecimento com título, benefícios e CTA. Ideal para tráfego direto.',
            ),
            'cookie' => array(
                'icon'        => 'cookie',
                'name'        => 'Consentimento de Cookies',
                'description' => 'Página de consentimento de cookies com opções de aceitar, recusar e gerenciar. Para conformidade com LGPD/GDPR.',
            ),
            'age' => array(
                'icon'        => 'shield',
                'name'        => 'Verificação de Idade',
                'description' => 'Página de verificação de idade para produtos que exigem confirmação de maioridade.',
            ),
            'robust' => array(
                'icon'        => 'file-text',
                'name'        => 'Presell Robusta',
                'description' => 'Página completa de aquecimento com problema, solução, benefícios, FAQ e mais. Para tráfego frio.',
            ),
            'review' => array(
                'icon'        => 'star',
                'name'        => 'Review / Advertorial',
                'description' => 'Página de review estilo editorial com prós, contras, comparação e veredito.',
            ),
        ) + PageBolt_Templates_V2::catalog();
    }

    /**
     * The screen header: logo mark, wordmark and the screen name as a kicker.
     *
     * Every view printed this block by hand, which is how the wordmark drifted
     * out of sync with the design system in six places at once.
     *
     * $action is an optional array( 'url', 'label', 'icon' ) rendered as the
     * primary button on the right — the "Criar Nova Página" affordance.
     */
    public static function render_header( $screen_label, $action = array() ) {
        ?>
        <div class="pagebolt-header">
            <div class="pagebolt-logo">
                <span class="pagebolt-logo-mark"><?php echo self::icon( 'zap', 17, true ); ?></span>
                <h1>PageBolt <em>AI</em></h1>
            </div>
            <p class="pagebolt-subtitle"><?php echo esc_html( $screen_label ); ?></p>
            <?php if ( ! empty( $action['url'] ) ) : ?>
                <a href="<?php echo esc_url( $action['url'] ); ?>" class="pagebolt-btn pagebolt-btn-primary">
                    <?php echo self::icon( isset( $action['icon'] ) ? $action['icon'] : 'plus', 17 ); ?>
                    <?php echo esc_html( $action['label'] ); ?>
                </a>
            <?php endif; ?>
        </div>
        <?php
    }

    /**
     * The admin-menu glyph: the same bolt as the logo mark.
     *
     * It was a generic document icon, which is the one place in the dashboard
     * where the product has a name and was not wearing its own mark.
     * WordPress recolours it for the menu, so it ships as a solid shape.
     */
    private static function get_menu_icon() {
        return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"><polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"/></svg>';
    }
}
