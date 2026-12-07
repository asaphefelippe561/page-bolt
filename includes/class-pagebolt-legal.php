<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Built-in generic Privacy Policy and Terms of Use pages.
 *
 * Every presell site needs these for Google Ads compliance, but affiliates
 * rarely write their own. PageBolt serves generic pages at /legal/privacy-policy/
 * and /legal/terms-of-use/, and pagebolt_advertiser() auto-fills the URLs
 * when the operator hasn't set custom ones.
 */
class PageBolt_Legal {

    const PAGES = array( 'privacy', 'terms' );

    public static function init() {
        add_filter( 'query_vars', array( __CLASS__, 'query_vars' ) );
        add_filter( 'rewrite_rules_array', array( __CLASS__, 'add_routes' ) );
        add_action( 'template_redirect', array( __CLASS__, 'serve' ) );
    }

    public static function query_vars( $vars ) {
        $vars[] = 'pagebolt_legal';
        return $vars;
    }

    /** Exact rules for the two legal pages, ahead of everything else. */
    public static function add_routes( $rules ) {
        return array(
            '^legal/privacy-policy/?$' => 'index.php?pagebolt_legal=privacy',
            '^legal/terms-of-use/?$'   => 'index.php?pagebolt_legal=terms',
        ) + $rules;
    }

    /** Intercept the request early and render the legal page. */
    public static function serve() {
        $page = get_query_var( 'pagebolt_legal' );
        if ( ! $page || ! in_array( $page, self::PAGES, true ) ) {
            return;
        }
        status_header( 200 );
        nocache_headers();
        include PAGEBOLT_PLUGIN_DIR . 'public/templates/template-legal.php';
        exit;
    }

    public static function privacy_url() {
        return home_url( user_trailingslashit( 'legal/privacy-policy' ) );
    }

    public static function terms_url() {
        return home_url( user_trailingslashit( 'legal/terms-of-use' ) );
    }

    /**
     * Detect best language from Accept-Language header.
     *
     * @return string Two-letter language code ('en' or 'pt').
     */
    public static function detect_language() {
        $supported = array( 'pt', 'es', 'en' );

        if ( ! empty( $_SERVER['HTTP_ACCEPT_LANGUAGE'] ) ) {
            $header = strtolower( $_SERVER['HTTP_ACCEPT_LANGUAGE'] );
            if ( preg_match_all( '/([a-z]{2})(?:-[a-z]{2})?/', $header, $m ) ) {
                foreach ( $m[1] as $code ) {
                    if ( in_array( $code, $supported, true ) ) {
                        return $code;
                    }
                }
            }
        }

        return 'en';
    }

    /**
     * Content for a legal page, with placeholders replaced.
     *
     * @param string $page 'privacy' or 'terms'.
     * @return array{title: string, body: string, lang: string}
     */
    public static function content( $page ) {
        $lang = self::detect_language();

        // Read advertiser data directly to avoid auto-fill loop.
        $raw  = function_exists( 'get_option' ) ? get_option( 'pagebolt_advertiser', array() ) : array();
        $raw  = is_array( $raw ) ? $raw : array();
        $name = isset( $raw['name'] ) ? trim( (string) $raw['name'] ) : '';
        $email = isset( $raw['email'] ) ? trim( (string) $raw['email'] ) : '';

        $fallback_name = array(
            'en' => 'the site operator',
            'pt' => 'o operador deste site',
            'es' => 'el operador de este sitio',
        );
        $name_display = '' !== $name ? $name : ( isset( $fallback_name[ $lang ] ) ? $fallback_name[ $lang ] : $fallback_name['en'] );

        $texts = self::texts();

        // Spanish falls back to English (no dedicated content yet).
        $text_lang = isset( $texts[ $lang ] ) ? $lang : 'en';
        $data = $texts[ $text_lang ][ $page ];

        $replacements = array(
            '{name}'  => esc_html( $name_display ),
            '{email}' => esc_html( $email ),
            '{year}'  => gmdate( 'Y' ),
        );

        $data['title'] = strtr( $data['title'], $replacements );
        $data['body']  = strtr( $data['body'], $replacements );
        $data['lang']  = $lang;

        // Hide contact block when no email is configured.
        if ( '' === $email ) {
            $data['body'] = preg_replace( '/<p class="contact">[^<]*<\/p>/s', '', $data['body'] );
        }

        // Cross-link to the other legal page.
        $other_url   = 'privacy' === $page ? self::terms_url() : self::privacy_url();
        $other_label = 'privacy' === $page
            ? ( 'pt' === $text_lang ? 'Termos de Uso' : 'Terms of Use' )
            : ( 'pt' === $text_lang ? 'Política de Privacidade' : 'Privacy Policy' );
        $data['other_url']   = $other_url;
        $data['other_label'] = $other_label;

        return $data;
    }

    // ------------------------------------------------------------------
    // Content
    // ------------------------------------------------------------------

    private static function texts() {
        return array(
            'en' => array(
                'privacy' => array(
                    'title' => 'Privacy Policy',
                    'body'  => self::privacy_en(),
                ),
                'terms' => array(
                    'title' => 'Terms of Use',
                    'body'  => self::terms_en(),
                ),
            ),
            'pt' => array(
                'privacy' => array(
                    'title' => 'Política de Privacidade',
                    'body'  => self::privacy_pt(),
                ),
                'terms' => array(
                    'title' => 'Termos de Uso',
                    'body'  => self::terms_pt(),
                ),
            ),
        );
    }

    private static function privacy_en() {
        return
        '<p>This Privacy Policy describes how {name} collects, uses and protects information when you visit this website.</p>'

        . '<h2>Information We Collect</h2>'
        . '<p>When you visit our website we may automatically collect:</p>'
        . '<ul>'
        . '<li>IP address and approximate location</li>'
        . '<li>Browser type and operating system</li>'
        . '<li>Pages visited and time spent on the site</li>'
        . '<li>Referring website address</li>'
        . '</ul>'
        . '<p>We do not collect personally identifiable information unless you voluntarily provide it.</p>'

        . '<h2>Cookies and Tracking</h2>'
        . '<p>This website uses cookies and similar technologies to improve your experience and analyse traffic. These may include essential cookies, analytics cookies, and advertising cookies. You can manage cookies through your browser settings.</p>'

        . '<h2>Third-Party Links</h2>'
        . '<p>This website contains links to third-party websites and products. We are not responsible for the privacy practices of external sites and encourage you to review their policies.</p>'

        . '<h2>Affiliate Disclosure</h2>'
        . '<p>Some links on this website are affiliate links. If you make a purchase through these links we may earn a commission at no additional cost to you. This does not influence the content presented.</p>'

        . '<h2>How We Use Information</h2>'
        . '<p>Collected information is used to improve the website, analyse usage patterns, and comply with legal obligations.</p>'

        . '<h2>Data Security</h2>'
        . '<p>We take reasonable measures to protect information collected through this website. However, no method of internet transmission is completely secure.</p>'

        . '<h2>Your Rights</h2>'
        . '<p>Depending on your location you may have the right to access, correct or delete your personal data. To exercise these rights, contact us using the information below.</p>'

        . '<h2>Changes</h2>'
        . '<p>We may update this Privacy Policy from time to time. Changes will be reflected on this page.</p>'

        . '<p class="contact">Contact: {email}</p>';
    }

    private static function terms_en() {
        return
        '<p>Please read these Terms of Use carefully before using this website operated by {name}.</p>'

        . '<h2>Acceptance of Terms</h2>'
        . '<p>By accessing and using this website you agree to be bound by these Terms of Use. If you do not agree, please do not use this site.</p>'

        . '<h2>Nature of Content</h2>'
        . '<p>The content on this website is provided for informational and advertising purposes. It contains promotional material and affiliate links to third-party products and services.</p>'

        . '<h2>Affiliate Disclosure</h2>'
        . '<p>This website participates in affiliate marketing programmes. When you click on certain links and make a purchase we may receive a commission at no additional cost to you.</p>'

        . '<h2>No Professional Advice</h2>'
        . '<p>Nothing on this website constitutes medical, financial, legal or other professional advice. Always consult a qualified professional before making decisions based on information found here.</p>'

        . '<h2>Product Claims and Results</h2>'
        . '<p>Individual results may vary. Testimonials and examples used are not guarantees of similar results. Product claims should be verified on the official product website.</p>'

        . '<h2>Third-Party Links</h2>'
        . '<p>This website contains links to external sites. We are not responsible for the content, accuracy or practices of those sites.</p>'

        . '<h2>Intellectual Property</h2>'
        . '<p>All content on this website, including text, images and design, is protected by intellectual property laws. Unauthorised reproduction is prohibited.</p>'

        . '<h2>Limitation of Liability</h2>'
        . '<p>To the maximum extent permitted by law, we shall not be liable for any damages arising from your use of this website or products and services obtained through links on this site.</p>'

        . '<h2>Governing Law</h2>'
        . '<p>These Terms are governed by the laws applicable in the jurisdiction where the site operator is established.</p>'

        . '<h2>Changes</h2>'
        . '<p>We reserve the right to modify these Terms at any time. Continued use of the site constitutes acceptance of the updated Terms.</p>'

        . '<p class="contact">Contact: {email}</p>';
    }

    private static function privacy_pt() {
        return
        '<p>Esta Política de Privacidade descreve como {name} coleta, usa e protege informações quando você visita este site.</p>'

        . '<h2>Informações que Coletamos</h2>'
        . '<p>Ao visitar nosso site, podemos coletar automaticamente:</p>'
        . '<ul>'
        . '<li>Endereço IP e localização aproximada</li>'
        . '<li>Tipo de navegador e sistema operacional</li>'
        . '<li>Páginas visitadas e tempo gasto no site</li>'
        . '<li>Endereço do site de origem</li>'
        . '</ul>'
        . '<p>Não coletamos informações pessoais identificáveis, a menos que você as forneça voluntariamente.</p>'

        . '<h2>Cookies e Rastreamento</h2>'
        . '<p>Este site usa cookies e tecnologias semelhantes para melhorar sua experiência e analisar o tráfego. Isso pode incluir cookies essenciais, analíticos e de publicidade. Você pode gerenciar cookies nas configurações do seu navegador.</p>'

        . '<h2>Links de Terceiros</h2>'
        . '<p>Este site contém links para sites e produtos de terceiros. Não somos responsáveis pelas práticas de privacidade de sites externos e recomendamos que você revise as políticas deles.</p>'

        . '<h2>Divulgação de Afiliados</h2>'
        . '<p>Alguns links neste site são links de afiliados. Se você fizer uma compra através desses links, podemos ganhar uma comissão sem custo adicional para você. Isso não influencia o conteúdo apresentado.</p>'

        . '<h2>Como Usamos as Informações</h2>'
        . '<p>As informações coletadas são usadas para melhorar o site, analisar padrões de uso e cumprir obrigações legais.</p>'

        . '<h2>Segurança dos Dados</h2>'
        . '<p>Tomamos medidas razoáveis para proteger as informações coletadas. No entanto, nenhum método de transmissão pela Internet é completamente seguro.</p>'

        . '<h2>Seus Direitos</h2>'
        . '<p>Dependendo da sua localização, você pode ter o direito de acessar, corrigir ou excluir seus dados pessoais. Para exercer esses direitos, entre em contato conosco.</p>'

        . '<h2>Alterações</h2>'
        . '<p>Podemos atualizar esta Política de Privacidade periodicamente. As alterações serão refletidas nesta página.</p>'

        . '<p class="contact">Contato: {email}</p>';
    }

    private static function terms_pt() {
        return
        '<p>Por favor, leia estes Termos de Uso com atenção antes de usar este site operado por {name}.</p>'

        . '<h2>Aceitação dos Termos</h2>'
        . '<p>Ao acessar e usar este site, você concorda em cumprir estes Termos de Uso. Se não concordar, por favor não use este site.</p>'

        . '<h2>Natureza do Conteúdo</h2>'
        . '<p>O conteúdo deste site é fornecido para fins informativos e publicitários. Ele contém material promocional e links de afiliados para produtos e serviços de terceiros.</p>'

        . '<h2>Divulgação de Afiliados</h2>'
        . '<p>Este site participa de programas de marketing de afiliados. Quando você clica em determinados links e faz uma compra, podemos receber uma comissão sem custo adicional para você.</p>'

        . '<h2>Sem Aconselhamento Profissional</h2>'
        . '<p>Nada neste site constitui aconselhamento médico, financeiro, jurídico ou profissional de qualquer natureza. Sempre consulte um profissional qualificado antes de tomar decisões com base em informações encontradas aqui.</p>'

        . '<h2>Alegações e Resultados</h2>'
        . '<p>Os resultados individuais podem variar. Depoimentos e exemplos utilizados não são garantias de resultados semelhantes. As alegações sobre produtos devem ser verificadas no site oficial do produto.</p>'

        . '<h2>Links de Terceiros</h2>'
        . '<p>Este site contém links para sites externos. Não somos responsáveis pelo conteúdo, precisão ou práticas desses sites.</p>'

        . '<h2>Propriedade Intelectual</h2>'
        . '<p>Todo o conteúdo deste site, incluindo textos, imagens e design, é protegido por leis de propriedade intelectual. A reprodução não autorizada é proibida.</p>'

        . '<h2>Limitação de Responsabilidade</h2>'
        . '<p>Na máxima extensão permitida por lei, não seremos responsáveis por quaisquer danos decorrentes do uso deste site ou de produtos e serviços obtidos através de links neste site.</p>'

        . '<h2>Lei Aplicável</h2>'
        . '<p>Estes Termos são regidos pelas leis aplicáveis na jurisdição onde o operador do site está estabelecido.</p>'

        . '<h2>Alterações</h2>'
        . '<p>Reservamo-nos o direito de modificar estes Termos a qualquer momento. O uso continuado do site constitui aceitação dos Termos atualizados.</p>'

        . '<p class="contact">Contato: {email}</p>';
    }
}
