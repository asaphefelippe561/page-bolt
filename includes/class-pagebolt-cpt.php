<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class PageBolt_CPT {

    const POST_TYPE = 'pagebolt_presell';

    /**
     * Bump to re-route already-published presells on an in-place update.
     *
     * Rewrite rules live in an option, and the activation hook does not fire
     * when a plugin is updated by the WP updater, FTP or git pull — without
     * this, an install that upgrades keeps serving the old URLs until someone
     * saves a permalink setting by hand.
     */
    const ROUTE_VERSION = '3';

    /** Presells that get a route. Past this, the option would be the problem. */
    const MAX_ROUTES = 500;

    /** At most one flush per request, however many presells were saved. */
    private static $flushed = false;

    public static function init() {
        add_action( 'init', array( __CLASS__, 'register_post_type' ) );

        // Presells live at the root of the domain: /bilhon-os-6/, not
        // /presell/bilhon-os-6/. A presell is meant to read as a page of the
        // affiliate's own site, and a /presell/ segment in the URL announces
        // that it is not one.
        add_filter( 'rewrite_rules_array', array( __CLASS__, 'add_routes' ) );
        add_filter( 'post_type_link', array( __CLASS__, 'permalink' ), 10, 2 );

        // The route IS the slug, so anything that creates, renames, hides or
        // removes a presell changes the routing table.
        add_action( 'save_post_' . self::POST_TYPE, array( __CLASS__, 'flush_routes' ) );
        add_action( 'deleted_post', array( __CLASS__, 'flush_routes_for' ), 10, 2 );
        add_action( 'trashed_post', array( __CLASS__, 'flush_routes_for' ) );
        add_action( 'untrashed_post', array( __CLASS__, 'flush_routes_for' ) );

        // Late on init: register_post_type() has run, so a flush here rebuilds
        // every plugin's rules, not a set missing half of them.
        add_action( 'init', array( __CLASS__, 'flush_routes_on_upgrade' ), 99 );
    }

    /**
     * One exact rule per published presell, ahead of the WordPress rules.
     *
     * Exact rules rather than a catch-all `^([^/]+)/?$`: a catch-all at the
     * root claims every single-segment URL on the site, so the client's pages,
     * posts, feeds and sitemap.xml would all have to be handed back by a
     * fallback filter — and anything the fallback missed would 404 on a site
     * that has nothing to do with presells. A rule that matches one known slug
     * cannot take a URL that was not ours.
     *
     * The query runs when rules are rebuilt, not per request: the result is
     * stored in the `rewrite_rules` option like every other rule.
     */
    public static function add_routes( $rules ) {
        $routes = array();

        foreach ( self::published_slugs() as $slug ) {
            $routes[ '^' . preg_quote( $slug, '#' ) . '/?$' ] =
                'index.php?' . self::POST_TYPE . '=' . $slug;
        }

        return $routes + $rules;
    }

    /** Slugs of published presells, straight from the table. */
    private static function published_slugs() {
        global $wpdb;

        $slugs = $wpdb->get_col(
            $wpdb->prepare(
                "SELECT post_name FROM {$wpdb->posts}
                 WHERE post_type = %s AND post_status = 'publish' AND post_name <> ''
                 ORDER BY ID ASC LIMIT %d",
                self::POST_TYPE,
                self::MAX_ROUTES
            )
        );

        return is_array( $slugs ) ? $slugs : array();
    }

    /**
     * The presell's own URL, at the root of the site.
     *
     * With 'rewrite' => false the post type has no permastruct of its own, so
     * WordPress would hand out `?pagebolt_presell=slug` — which works, and is
     * not a URL anyone pastes into an ad.
     */
    public static function permalink( $url, $post ) {
        if ( ! $post || self::POST_TYPE !== $post->post_type || ! $post->post_name ) {
            return $url;
        }

        // Plain permalinks: there are no rewrite rules to match, and the query
        // string WordPress already built is the only URL that resolves.
        if ( ! get_option( 'permalink_structure' ) ) {
            return $url;
        }

        return home_url( user_trailingslashit( $post->post_name ) );
    }

    public static function flush_routes_for( $post_id, $post = null ) {
        $type = $post ? $post->post_type : get_post_type( $post_id );

        if ( self::POST_TYPE === $type ) {
            self::flush_routes();
        }
    }

    public static function flush_routes() {
        if ( self::$flushed ) {
            return;
        }
        self::$flushed = true;

        // Soft flush: the rules live in an option, and nothing here touches
        // .htaccess, so rewriting the server config would be a side effect the
        // operator never asked for.
        flush_rewrite_rules( false );
    }

    public static function flush_routes_on_upgrade() {
        if ( get_option( 'pagebolt_route_version' ) === self::ROUTE_VERSION ) {
            return;
        }

        update_option( 'pagebolt_route_version', self::ROUTE_VERSION, false );
        self::flush_routes();
    }

    public static function register_post_type() {
        $labels = array(
            'name'               => 'Presells',
            'singular_name'      => 'Presell',
            'add_new'            => 'Adicionar Nova',
            'add_new_item'       => 'Adicionar Nova Presell',
            'edit_item'          => 'Editar Presell',
            'new_item'           => 'Nova Presell',
            'view_item'          => 'Ver Presell',
            'search_items'       => 'Pesquisar Presells',
            'not_found'          => 'Nenhuma presell encontrada',
            'not_found_in_trash' => 'Nenhuma presell encontrada na lixeira',
        );

        $args = array(
            'labels'              => $labels,
            'public'              => true,
            'publicly_queryable'  => true,
            'show_ui'             => false,
            'show_in_menu'        => false,
            'query_var'           => true,
            // No permastruct of its own: the routes are built per published
            // slug in add_routes(), so presells answer at the site root.
            'rewrite'             => false,
            'capability_type'     => 'post',
            'has_archive'         => false,
            'hierarchical'        => false,
            'supports'            => array( 'title', 'author' ),
            'show_in_rest'        => false,
        );

        register_post_type( self::POST_TYPE, $args );
    }

    public static function get_meta_fields() {
        return array(
            '_pagebolt_template',
            '_pagebolt_affiliate_link',
            '_pagebolt_product_name',
            '_pagebolt_product_url',
            '_pagebolt_country',
            '_pagebolt_language',
            '_pagebolt_brand_name',
            '_pagebolt_brand_logo',
            '_pagebolt_favicon',
            '_pagebolt_color_button',
            '_pagebolt_color_background',
            '_pagebolt_color_text',
            '_pagebolt_color_button_text',
            '_pagebolt_cta_text',
            '_pagebolt_main_image',
            '_pagebolt_content',
            '_pagebolt_content_source',
            '_pagebolt_tracking',
            '_pagebolt_utm_passthrough',
            '_pagebolt_checklist',
            '_pagebolt_custom_script_head',
            '_pagebolt_custom_script_body',
            // Compliance niche (general, health, weight_loss, finance, beauty,
            // sexual_health) — picks which checklist rules apply.
            '_pagebolt_niche',
        );
    }

    public static function save_presell_meta( $post_id, $data ) {
        foreach ( self::get_meta_fields() as $field ) {
            $key = str_replace( '_pagebolt_', '', $field );
            if ( isset( $data[ $key ] ) ) {
                $value = $data[ $key ];
                if ( is_array( $value ) ) {
                    $value = wp_json_encode( $value );
                }
                update_post_meta( $post_id, $field, sanitize_meta_value( $field, $value ) );
            }
        }
    }

    public static function get_template_defaults( $template_type ) {
        // The v2 templates declare their sample copy with their fields.
        if ( PageBolt_Templates_V2::is_v2( $template_type ) ) {
            return PageBolt_Templates_V2::defaults( $template_type );
        }

        if ( $template_type === 'simple' ) {
            return array(
                'hero' => array(
                    'title'    => 'ProDentim',
                    'subtitle' => 'Probióticos Orais Avançados para Dentes e Gengivas Saudáveis',
                    'rating'   => 5,
                ),
                'product_image' => '',
                'cta' => array(
                    'text'  => 'Clique aqui para acessar',
                    'link'  => '',
                ),
                'badges' => array(
                    array( 'line1' => 'BOAS PRÁTICAS DE', 'line2' => 'GMP CERTIFICADO', 'line3' => 'FABRICAÇÃO' ),
                    array( 'line1' => 'FEITO EM', 'line2' => 'FDA', 'line3' => 'FÁBRICA REGISTRADA' ),
                    array( 'line1' => '', 'line2' => '100% NATURAL', 'line3' => 'INGREDIENTES' ),
                    array( 'line1' => 'FEITO NOS EUA', 'line2' => "\xe2\x98\x85 \xe2\x98\x85 \xe2\x98\x85", 'line3' => 'FEITO NOS EUA' ),
                    array( 'line1' => '', 'line2' => 'SEM OGM', 'line3' => '' ),
                ),
                'footer' => array(
                    'copyright' => 'Todos os Direitos Reservados',
                ),
                'disclosure' => 'Esta página contém links de afiliados. Se você clicar em um link e fizer uma compra, podemos receber uma comissão sem custo adicional para você.',
            );
        }

        if ( $template_type === 'robust' ) {
            return array(
                'hero' => array(
                    'badge'       => 'Probióticos Totalmente Novos',
                    'headline'    => 'Especialmente Desenvolvido Para a Saúde dos Seus Dentes e Gengivas',
                    'subheadline' => 'Experimente o ProDentim: uma combinação única de 3,5 bilhões de cepas probióticas e nutrientes respaldados por pesquisas clínicas.',
                ),
                'problem' => array(
                    'label'         => 'Maio de 2022 — Nova Descoberta Científica',
                    'text'          => 'Um estudo recente publicado na revista Springer Nature descobriu que pessoas com dentes saudáveis possuem uma grande população de bactérias benéficas na boca.',
                    'hint'          => '(Dica — Sem Pasta de Dente ou Enxaguante Bucal)',
                    'detail'        => 'Como se descobriu, muitos produtos dentários comuns (como pasta de dente e enxaguante bucal) contêm ingredientes tóxicos que podem destruir o microbioma da boca. Isso explica por que os dentes podem sobreviver por centenas de anos fora da boca (em fósseis), enquanto na nossa boca são arruinados por algo tão simples como chocolate.',
                    'ref_link_text' => 'Link de Referência',
                ),
                'solution' => array(
                    'banner'   => "É por isso que criamos",
                    'headline' => "O ProDentim é diferente de tudo que você já experimentou na vida.",
                    'text'     => "É o único produto no mundo com uma combinação exclusiva de 3,5 bilhões de probióticos e nutrientes, especialmente desenvolvido para repovoar sua boca com bactérias benéficas.",
                    'extra'    => 'Cada ProDentim que você mastiga ajuda a manter a saúde das suas gengivas e dentes.',
                ),
                'trust' => array(
                    'text'  => 'Recomendado por profissionais de odontologia que confiam na ciência por trás de um microbioma oral mais saudável.',
                    'image' => '',
                ),
                'ingredients' => array(
                    'headline'    => "Dentro de cada ProDentim você encontra:",
                    'description' => '3,5 bilhões de probióticos, junto com 3 ingredientes únicos clinicamente comprovados para apoiar a saúde dos seus dentes e gengivas.',
                    'items'       => array(
                        array( 'name' => 'Lactobacillus Paracasei', 'benefits' => array( 'Apoia a saúde das suas gengivas', 'Ajuda a manter seus seios nasais livres e abertos' ) ),
                        array( 'name' => 'B.lactis BL-04®', 'benefits' => array( 'Apoia o equilíbrio das bactérias bucais', 'Apoia o trato respiratório', 'Mantém um sistema imunológico saudável' ) ),
                        array( 'name' => 'Lactobacillus Reuteri', 'benefits' => array( 'Ajuda com a inflamação', 'Apoia um ambiente bucal saudável' ) ),
                        array( 'name' => 'Blend Proprietário de 4 Plantas e Minerais', 'benefits' => array( 'A inulina apoia as bactérias benéficas', 'O ácido málico dos morangos ajuda a manter a brancura dos dentes', 'O fosfato tricálcico apoia a saúde dos dentes', 'A hortelã-pimenta é um anti-inflamatório natural' ) ),
                    ),
                ),
                'checklist' => array( 'Fórmula Natural', 'Fácil de Usar', 'Sem OGM', 'Sem Estimulantes', 'Não Causa Dependência', 'Sem Glúten' ),
                'bonuses' => array(
                    'headline'  => 'Peça 6 Frascos e Ganhe 3 Bônus GRÁTIS!',
                    'rrp_label' => 'PVP',
                    'free_label' => 'GRÁTIS',
                    'items'    => array(
                        array( 'title' => 'Mau Hálito Eliminado. Detox de Um Dia', 'description' => 'Comece sua jornada com o ProDentim e desfrute de um hálito fresco naturalmente com 7 misturas surpreendentes de especiarias e ervas da sua cozinha que fazem maravilhas.', 'original_price' => 55 ),
                        array( 'title' => 'Dentes Brancos de Hollywood em Casa', 'description' => "Descubra tudo sobre o método simples de 10 segundos \"Dentes Brilhantes\" que você pode fazer agora mesmo. Você também vai descobrir um truque de escovação pouco conhecido que é muito popular entre celebridades e muito mais!", 'original_price' => 54 ),
                        array( 'title' => 'Reset Oral em Casa', 'description' => 'Descubra o truque de bochecho de 10 segundos e casca de fruta que clareia os dentes instantaneamente e remove a placa. Além disso, receba um poderoso enxágue de 3 ingredientes e exercício de língua que fortalece seu sorriso.', 'original_price' => 54 ),
                    ),
                    'footer' => '<strong>Todo Pedido de 6 Frascos Tem Frete GRÁTIS!</strong><br>*97% dos Clientes Pedem 6 Frascos (Nossa Opção Recomendada)',
                ),
                'testimonials' => array(
                    'banner' => 'Usuários Reais do ProDentim. Resultados Reais que Mudam Vidas.',
                    'items'  => array(
                        array( 'name' => 'Sam Perkin', 'location' => 'Dallas, EUA', 'headline' => 'Sam Perkin está aproveitando uma saúde bucal melhor...', 'quote' => "Eu sempre cuidei muito bem dos meus dentes, mas sempre senti que não era o suficiente. Agora, pela primeira vez em décadas, meus dentes estão incríveis.", 'rating' => 5 ),
                        array( 'name' => 'Portia Thompson', 'location' => 'Flórida, EUA', 'headline' => 'Portia Thompson adora seu hálito fresco...', 'quote' => "É simplesmente inacreditável o quanto eu gosto do ProDentim. Estou tão feliz que meu dentista me recomendou!", 'rating' => 5 ),
                        array( 'name' => 'Theo Franklin', 'location' => 'Chicago, EUA', 'headline' => "Theo Franklin não gasta fortunas com dentistas...", 'quote' => "Minhas gengivas nunca estiveram tão bem. É tão bom não ter que se preocupar com os dentes. Eu simplesmente amo!", 'rating' => 5 ),
                    ),
                ),
                'pricing' => array(
                    'headline'       => 'Garanta Seu ProDentim com Desconto Abaixo Enquanto Durar o Estoque!',
                    'currency'       => '$',
                    'per_unit_label'  => '/frasco',
                    'supply_label'   => 'Dias de Uso',
                    'total_label'    => 'Total:',
                    'best_value_badge' => 'Melhor Valor',
                    'popular_badge'  => 'Mais Popular',
                    'options'  => array(
                        array( 'variant' => 'basic', 'label' => '2 FRASCOS', 'supply_days' => 60, 'price_per_unit' => 79, 'total_price' => 158, 'original_price' => 358, 'shipping' => '+ $9,99', 'image' => '', 'link' => '' ),
                        array( 'variant' => 'best-value', 'label' => '3 + 3 FRASCOS', 'supply_days' => 180, 'price_per_unit' => 49, 'total_price' => 294, 'original_price' => 1074, 'shipping' => 'GRÁTIS', 'image' => '', 'link' => '' ),
                        array( 'variant' => 'popular', 'label' => '2 + 1 FRASCOS', 'supply_days' => 90, 'price_per_unit' => 69, 'total_price' => 207, 'original_price' => 537, 'shipping' => 'GRÁTIS', 'image' => '', 'link' => '' ),
                    ),
                    'reviews_text' => 'Nossos clientes dizem ★★★★★ com base em 95.000 avaliações!',
                ),
                'guarantee' => array(
                    'title'       => 'Garantia de 100% de Satisfação — Reembolso em 60 Dias',
                    'description' => "Seu pedido de hoje é coberto pela nossa garantia blindada de 60 dias com 100% do dinheiro de volta. Se você não ficar impressionado com a transformação das suas gengivas e dentes ou não admirar seu sorriso de estrela de Hollywood, a qualquer momento nos próximos 60 dias escreva para nós e reembolsaremos cada centavo.",
                    'image'       => '',
                ),
                'faq' => array(
                    array( 'question' => 'Como e por que o ProDentim funciona?', 'answer' => 'O ProDentim usa uma combinação única de 3,5 bilhões de probióticos e nutrientes que trabalham juntos para repovoar a boca com bactérias benéficas, apoiando dentes e gengivas saudáveis de dentro para fora.' ),
                    array( 'question' => 'Existem efeitos colaterais?', 'answer' => 'O ProDentim é feito com ingredientes naturais e geralmente é bem tolerado. Como qualquer suplemento, consulte seu médico se tiver alguma condição médica ou estiver grávida ou amamentando.' ),
                    array( 'question' => 'Quando e como devo tomar o ProDentim?', 'answer' => 'Mastigue um comprimido de ProDentim todas as manhãs para ajudar a apoiar a saúde dos seus dentes e gengivas ao longo do dia.' ),
                    array( 'question' => 'Pode me falar sobre a garantia novamente?', 'answer' => 'Todo pedido é respaldado por uma garantia de 60 dias com 100% do dinheiro de volta. Se você não estiver satisfeito, entre em contato conosco em até 60 dias para um reembolso total.' ),
                    array( 'question' => 'Como posso começar?', 'answer' => 'Simplesmente escolha um pacote abaixo e faça seu pedido — seu suprimento de ProDentim estará a caminho em breve.' ),
                ),
                'references' => array(
                    'Booth S. Bacteria in your mouth can affect your brain. Healthline. 2019, May 5',
                    'Burhenne M. The oral microbiome & its impact on every other system in the body. Ask the Dentist. 2020, April 9',
                    'Burhenne M. How to avoid toxins in your toothpaste: 12 ingredients to ditch now. Experience Life. 2022, January 14',
                    'Schlagenhauf U, Jockel-Schneider Y. Probiotics in the management of gingivitis and periodontitis. A review. Frontiers in Dental Medicine. 2021: 2',
                    'Daniells S. Probiotic lactobacillus paracasei shows oral health benefits: Study. nutraingredients.com. 2014, September 2',
                    'Daniells S. Live or dead reuteri bacteria may offer oral health benefits: Study. nutraingredients-latam.com. 2019, December 12',
                    'Invernici MM, Salvador SL, Silva PH, et al. Effects of Bifidobacterium probiotic on the treatment of chronic periodontitis. Journal of Clinical Periodontology. 2012;45(10):1198-1210',
                    'Mu Q, Tavella VJ, Luo XM. Role of lactobacillus reuteri in human health and diseases. Frontiers in Microbiology. 2018;9',
                    'Campbell K. Oral microbiome findings challenge dentistry dogma. Nature. 2021.',
                ),
                'faq_headline'    => 'Perguntas Frequentes',
                'references_title' => 'Referências Científicas',
                'footer' => array(
                    'disclaimer' => 'As declarações neste site não foram avaliadas pela Food and Drug Administration. Os produtos não se destinam a diagnosticar, tratar, curar ou prevenir qualquer doença. Se você está grávida, amamentando, tomando medicamentos ou tem uma condição médica, consulte seu médico antes de usar nossos produtos. *Para envios internacionais (fora dos Estados Unidos), taxas de frete serão aplicadas.',
                    'copyright'  => 'Todos os Direitos Reservados',
                ),
                'disclosure' => 'Esta página contém links de afiliados. Se você clicar em um link e fizer uma compra, podemos receber uma comissão sem custo adicional para você.',
            );
        }
        if ( $template_type === 'cookie' ) {
            return array(
                'consent_text'      => 'Este site usa cookies para personalizar conteúdo e anúncios, fornecer recursos de mídia social e analisar nosso tráfego. Ao clicar em "Aceitar", você concorda com o uso de cookies. Para mais informações, visite nossa Política de Cookies.',
                'accept_text'       => 'Aceitar Todos os Cookies',
                'decline_text'      => 'Recusar',
                'manage_text'       => 'Gerenciar Preferências',
                'cookie_policy_url' => '',
                'footer' => array(
                    'copyright' => 'Todos os Direitos Reservados',
                ),
                'disclosure' => 'Esta página contém links de afiliados. Se você clicar em um link e fizer uma compra, podemos receber uma comissão sem custo adicional para você.',
            );
        }

        if ( $template_type === 'age' ) {
            return array(
                'badge_text'        => '18+',
                'title'             => 'Confirmação de Idade',
                'description'       => 'Este conteúdo é destinado a pessoas com 18 anos ou mais. Por favor, confirme sua idade para continuar navegando.',
                'confirm_text'      => 'Sim, tenho 18+',
                'decline_text'      => 'Não',
                'terms_text'        => 'Ao confirmar, você concorda com nossos Termos de Uso e Política de Privacidade.',
                'footer' => array(
                    'copyright' => 'Todos os Direitos Reservados',
                ),
                'disclosure' => 'Esta página contém links de afiliados. Se você clicar em um link e fizer uma compra, podemos receber uma comissão sem custo adicional para você.',
            );
        }

        return array();
    }

    /**
     * Paths in the defaults that are UI furniture, not copy.
     *
     * Everything else in get_template_defaults() is ProDentim sample text. On
     * an AI-generated page the sample text must never surface, but these have
     * to survive or the layout loses its scaffolding — a price with no "Total:"
     * label reads as a bare number.
     *
     * The list is a whitelist on purpose: a content field added to the defaults
     * later is treated as copy (blanked) until someone deliberately says
     * otherwise, which is the safe direction to fail in.
     */
    private static function ui_label_paths( $template ) {
        $paths = array(
            'robust' => array(
                'footer.copyright',
                'pricing.currency',
                'pricing.per_unit_label',
                'pricing.supply_label',
                'pricing.total_label',
                'pricing.best_value_badge',
                'pricing.popular_badge',
                'bonuses.rrp_label',
                'bonuses.free_label',
                'problem.ref_link_text',
                'faq_headline',
                'references_title',
            ),
            'simple' => array(
                'footer.copyright',
            ),
            // The consent banner IS the page: its buttons are chrome, not copy,
            // and blanking them left a cookie modal with nothing to click.
            'cookie' => array(
                'footer.copyright',
                'accept_text',
                'decline_text',
                'manage_text',
            ),
            'age'    => array(
                'footer.copyright',
                'confirm_text',
                'decline_text',
            ),
        );

        return isset( $paths[ $template ] ) ? $paths[ $template ] : array();
    }

    /**
     * Which UI string a label path translates to.
     *
     * Most paths map by their last segment, so this only lists the ones that
     * cannot: 'decline_text' is "Decline" on a cookie banner and "No" on an age
     * gate, which is the same path meaning two different words.
     *
     * @param string $template Template id.
     * @return array<string, string> path => i18n key.
     */
    private static function ui_label_i18n_keys( $template ) {
        $map = array(
            'cookie' => array(
                'footer.copyright' => 'rights_reserved',
                'accept_text'      => 'accept_cookies',
                'decline_text'     => 'decline',
                'manage_text'      => 'manage_preferences',
            ),
            'age'    => array(
                'footer.copyright' => 'rights_reserved',
                'confirm_text'     => 'age_confirm',
                'decline_text'     => 'age_decline',
            ),
            'robust' => array(
                'footer.copyright' => 'rights_reserved',
            ),
            'simple' => array(
                'footer.copyright' => 'rights_reserved',
            ),
        );

        return isset( $map[ $template ] ) ? $map[ $template ] : array();
    }

    /**
     * The defaults with every piece of sample copy emptied out.
     *
     * This is the merge base for a page whose content came from the AI. The
     * wizard already renders such a page's fields blank, but that only governs
     * what the operator sees: a key with no field in the wizard is never
     * submitted, so without this the default would quietly win at render time.
     * That is exactly how a bonuses footer about "6 frascos" reached a live
     * page that had nothing to do with ProDentim.
     */
    public static function get_template_skeleton( $template, $language = '' ) {
        $paths = self::ui_label_paths( $template );

        $skeleton = self::blank_copy(
            self::get_template_defaults( $template ),
            '',
            $paths
        );

        return self::localize_labels( $skeleton, $paths, self::ui_label_i18n_keys( $template ), $language );
    }

    /**
     * Translates the labels the skeleton kept into the page's language.
     *
     * The defaults are written in Portuguese, but an imported page speaks
     * whatever the offer page spoke. Without this, English copy rendered under
     * a "Perguntas Frequentes" heading.
     *
     * The i18n key defaults to the last segment of the path, so a label added
     * to the whitelist is translated automatically once the string exists;
     * ui_label_i18n_keys() overrides that where the name collides. A path with
     * no translation (pricing.currency, which is a symbol, not a word) keeps
     * the default.
     *
     * @param array  $content  Skeleton content.
     * @param array  $paths    Whitelisted label paths.
     * @param array  $keys     path => i18n key overrides.
     * @param string $language Language tag from the presell meta.
     * @return array
     */
    private static function localize_labels( $content, $paths, $keys, $language ) {
        foreach ( $paths as $path ) {
            $segments = explode( '.', $path );
            $key      = isset( $keys[ $path ] ) ? $keys[ $path ] : end( $segments );

            $translated = pagebolt_ui_string( $key, $language );
            if ( '' === $translated ) {
                continue;
            }

            // Walk to the parent of the leaf, bailing out if the shape changed.
            $target = &$content;
            $leaf   = array_pop( $segments );
            $found  = true;

            foreach ( $segments as $segment ) {
                if ( ! is_array( $target ) || ! array_key_exists( $segment, $target ) ) {
                    $found = false;
                    break;
                }
                $target = &$target[ $segment ];
            }

            if ( $found && is_array( $target ) && array_key_exists( $leaf, $target ) ) {
                $target[ $leaf ] = $translated;
            }

            unset( $target );
        }

        return $content;
    }

    /** Recursively empties values whose path is not whitelisted. */
    private static function blank_copy( $value, $prefix, $keep ) {
        if ( is_array( $value ) ) {
            // A list of sample items becomes no items at all.
            if ( isset( $value[0] ) ) {
                return array();
            }

            $out = array();
            foreach ( $value as $key => $inner ) {
                $path        = $prefix ? $prefix . '.' . $key : $key;
                $out[ $key ] = self::blank_copy( $inner, $path, $keep );
            }
            return $out;
        }

        if ( in_array( $prefix, $keep, true ) ) {
            return $value;
        }

        return is_int( $value ) || is_float( $value ) ? 0 : '';
    }

    public static function get_presell_meta( $post_id ) {
        $meta = array();
        foreach ( self::get_meta_fields() as $field ) {
            $key = str_replace( '_pagebolt_', '', $field );
            $value = get_post_meta( $post_id, $field, true );

            if ( in_array( $key, array( 'content', 'tracking', 'checklist' ), true ) && is_string( $value ) ) {
                $decoded = json_decode( $value, true );
                if ( json_last_error() === JSON_ERROR_NONE ) {
                    $value = $decoded;
                }
            }

            $meta[ $key ] = $value;
        }
        return $meta;
    }
}

function sanitize_meta_value( $field, $value ) {
    if ( in_array( $field, array( '_pagebolt_affiliate_link', '_pagebolt_product_url', '_pagebolt_brand_logo', '_pagebolt_favicon' ), true ) ) {
        return esc_url_raw( $value );
    }
    if ( $field === '_pagebolt_content' || $field === '_pagebolt_tracking' || $field === '_pagebolt_checklist' ) {
        return $value;
    }
    // Custom scripts are markup by definition: sanitizing them would strip the
    // very tags the user is trying to add. The gate is the capability check at
    // save time (see PageBolt_Ajax::save_presell), not a filter here.
    if ( $field === '_pagebolt_custom_script_head' || $field === '_pagebolt_custom_script_body' ) {
        return $value;
    }
    return sanitize_text_field( $value );
}
