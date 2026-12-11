<?php
/**
 * The v2 templates: field specs, sample copy and catalogue entries.
 *
 * The five original templates declare their fields three times — defaults in
 * PageBolt_CPT, a hand-written builder in pagebolt-form-builder.js and the
 * template itself — and the populate/collect pair drifted apart more than once
 * because of it. The v2 templates declare each field ONCE, here, with its label,
 * type and sample value:
 *
 *   - get_template_defaults() derives the sample copy from the spec;
 *   - the wizard renders the spec generically (pagebolt-form-v2.js);
 *   - the tests walk the spec to prove every field reaches the page.
 *
 * Content shape is always content[section][key]. A `lines` field is stored as
 * a newline-separated string (it lives in a textarea) and split at render
 * time; a `repeat` field is a list of objects.
 *
 * Sample copy is the MemoHoney page the templates were built from, in English.
 * `{year}` and `{date}` in any text are replaced at render time.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class PageBolt_Templates_V2 {

    /** Template ids, in catalogue order. */
    public static function ids() {
        return array( 'robust-v2', 'cookie-v2', 'quiz-v2', 'flags-v2', 'review-editorial-v2', 'review-personal-v2' );
    }

    public static function is_v2( $template ) {
        return in_array( $template, self::ids(), true );
    }

    /**
     * Catalogue entries, plus the colours each page was designed in and the
     * field that carries the affiliate disclosure (for the step-4 checklist).
     *
     * The colours are what the wizard pre-fills when the template is picked for
     * a new page: the quiz is a dark page, and opening it on the wizard's white
     * default would show the operator something nobody designed.
     */
    public static function catalog() {
        return array(
            'robust-v2' => array(
                'icon'        => 'file-text',
                'name'        => 'Presell Robusta v2',
                'description' => 'Página de vendas longa com hero, mural de depoimentos, pacotes, garantia, benefícios, FAQ e barra fixa.',
                'colors'      => array( 'button' => '#ba801f', 'button_text' => '#ffffff', 'background' => '#eef1f6', 'text' => '#233043' ),
                'disclosure'  => 'disclaimer.text',
                'ai_note'     => 'ROBUST PRESELL v2 — a long sales page for cold traffic: top bar, hero with a checklist, a two-row wall of short customer quotes, package cards, a guarantee band, product pillars, a shipping note, a daily-ritual section with stats, a mechanism box, \'what is it\', a benefits grid, a second package block, FAQ and a final call to action.',
                'pricing_images' => 'offer.packs',
            ),
            'cookie-v2' => array(
                'icon'        => 'cookie',
                'name'        => 'Cookies + Review v2',
                'description' => 'Aviso de cookies sobre uma página de oferta real, com conteúdo expansível e um review completo em modal.',
                'colors'      => array( 'button' => '#ba801f', 'button_text' => '#ffffff', 'background' => '#ffffff', 'text' => '#39414c' ),
                'disclosure'  => 'legal.text',
                'ai_note'     => 'COOKIES + REVIEW v2 — a short offer page shown under a cookie notice: hero, a discount/guarantee card, three benefits, an expandable \'learn more\' area (content blocks, testimonials, FAQ) and a full product review opened in a modal from the notice. The notice reads as a real consent prompt; its accept button leads to the offer.',
            ),
            'quiz-v2' => array(
                'icon'        => 'target',
                'name'        => 'Quiz v2',
                'description' => 'Quiz de perguntas que leva ao resultado e à oferta, seguido de um guia completo do produto. Tema escuro.',
                'colors'      => array( 'button' => '#ba801f', 'button_text' => '#201404', 'background' => '#201404', 'text' => '#f5ead4' ),
                'disclosure'  => 'footer.disclaimer',
                'ai_note'     => 'QUIZ v2 — a short engagement quiz (about 3 questions, 2 answers each; every answer advances, there is no scoring) ending in a positive result and a call to action, followed by a product guide: what it is, how it works, ingredients, testimonials, guarantee, two buy boxes and FAQ. Questions ask about the reader\'s everyday situation the product addresses, taken from the brief\'s problem framing — never diagnostic or medical questions.',
            ),
            'flags-v2' => array(
                'icon'        => 'globe',
                'name'        => 'Seletor de País v2',
                'description' => 'Bandeiras clicáveis com link por país, destaque automático do país do visitante, conteúdo e FAQ.',
                'colors'      => array( 'button' => '#ba801f', 'button_text' => '#ffffff', 'background' => '#f7f6f2', 'text' => '#201404' ),
                'disclosure'  => 'footer.paragraphs',
                'ai_note'     => 'COUNTRY PICKER v2 — a region selector: the reader picks a country flag and goes to the offer. Hero, the list of countries (only markets the brief supports; when it names none, just the source page\'s own market), a short product explanation, three steps, and a FAQ about regions, currency and orders.',
            ),
            'review-editorial-v2' => array(
                'icon'        => 'star',
                'name'        => 'Review Editorial v2',
                'description' => 'Review impessoal de portal: ficha técnica, nota com anel e barras, prós e contras, linha do tempo, tabela de preços e FAQ.',
                'colors'      => array( 'button' => '#ffce33', 'button_text' => '#171717', 'background' => '#ffffff', 'text' => '#333333' ),
                'disclosure'  => 'disclaimer.text',
                'ai_note'     => 'EDITORIAL REVIEW v2 — an impersonal review on a health and wellness portal, written by an editorial desk in the third person (\'this review looked at...\'). Quick facts table, what it is, how it works, ingredients, benefits, a 0-10 score with sub-scores, pros and cons (real downsides from the source, never invented), usage, who it is for, safety, a 0-5 customer rating summary, testimonials, a results timeline, a pricing table, where to buy, conclusion and FAQ. Scores must be plausible and consistent with each other; never claim lab testing.',
            ),
            'review-personal-v2' => array(
                'icon'        => 'message',
                'name'        => 'Review Relato Pessoal v2',
                'description' => 'Review em primeira pessoa: experiência própria, ingredientes, prós e contras, avaliações, pacotes e veredito.',
                'colors'      => array( 'button' => '#ba801f', 'button_text' => '#0f2035', 'background' => '#ffffff', 'text' => '#26313f' ),
                'disclosure'  => 'disclaimer.text',
                'ai_note'     => 'PERSONAL REVIEW v2 — a first-person review by someone who bought and used the product (\'I spend most of my day...\'). Quick facts, what it is, ingredients, side effects, dosage, honest pros and cons from the source, 0-5 buyer ratings and short buyer testimonials, package cards, refund policy, where to buy, \'is it a scam\', a verdict with a 0-5 score, and FAQ.',
                'pricing_images' => 'pricing.packs',
            ),
        );
    }

    /**
     * section.key of the package-card list whose rows take the AI's package
     * shots, in order — only templates whose cards carry an image.
     */
    public static function pricing_image_fields() {
        $out = array();
        foreach ( self::catalog() as $id => $entry ) {
            if ( ! empty( $entry['pricing_images'] ) ) {
                $out[ $id ] = $entry['pricing_images'];
            }
        }
        return $out;
    }

    /** section.key of the field that carries each template's affiliate disclosure. */
    public static function disclosure_fields() {
        $out = array();
        foreach ( self::catalog() as $id => $entry ) {
            $out[ $id ] = $entry['disclosure'];
        }
        return $out;
    }

    /** The product the sample copy was written for; the AI must never echo it. */
    const EXAMPLE_PRODUCT = 'MemoHoney';

    /**
     * The spec as the AI backend reads it (ai-generate, schemas/spec.ts).
     *
     * The backend builds the copy schema from this, so a v2 field is generated
     * as soon as it exists here — no backend deploy, no second list to keep in
     * step. Each field travels with its sample value as an EXAMPLE of form and
     * length; the backend tells the model it belongs to another product and
     * replaces the example product's name if it ever leaks. Image and URL
     * fields go along and are skipped there: images are placed by the mapper,
     * links belong to the operator.
     */
    public static function ai_spec( $template ) {
        $catalog = self::catalog();
        if ( ! isset( $catalog[ $template ] ) ) {
            return array();
        }

        $sections = array();
        foreach ( self::spec( $template ) as $section ) {
            $sections[] = array(
                'name'   => $section['name'],
                'label'  => $section['label'],
                'hint'   => $section['hint'],
                'fields' => array_map( array( __CLASS__, 'ai_field' ), $section['fields'] ),
            );
        }

        return array(
            'note'            => $catalog[ $template ]['ai_note'],
            'example_product' => self::EXAMPLE_PRODUCT,
            'sections'        => $sections,
        );
    }

    private static function ai_field( $field ) {
        $out = array(
            'key'   => $field['key'],
            'label' => $field['label'],
            'type'  => $field['type'],
            'hint'  => $field['hint'],
        );

        if ( 'repeat' === $field['type'] ) {
            // One sample row is enough to show the shape of an item.
            $first          = isset( $field['default'][0] ) ? $field['default'][0] : array();
            $out['example'] = $first ? self::clip( wp_json_encode( $first ) ) : '';
            $out['fields']  = array_map( array( __CLASS__, 'ai_field' ), $field['fields'] );
        } else {
            $out['example'] = self::clip( (string) $field['default'] );
        }

        if ( 'select' === $field['type'] ) {
            $out['options'] = $field['options'];
        }

        return $out;
    }

    /** The backend caps an example at 400 characters; stay under it. */
    private static function clip( $text ) {
        return function_exists( 'mb_substr' ) ? mb_substr( $text, 0, 380, 'UTF-8' ) : substr( $text, 0, 380 );
    }

    /** Colours a template was designed in (button, button_text, background, text). */
    public static function colors( $template ) {
        $catalog = self::catalog();
        return isset( $catalog[ $template ]['colors'] ) ? $catalog[ $template ]['colors'] : array();
    }

    // ── Spec DSL ──────────────────────────────────────────────────────────

    private static function s( $name, $label, $fields, $hint = '' ) {
        return array( 'name' => $name, 'label' => $label, 'hint' => $hint, 'fields' => $fields );
    }

    /** Single-line text. */
    private static function t( $key, $label, $default = '', $hint = '' ) {
        return array( 'key' => $key, 'label' => $label, 'type' => 'text', 'default' => $default, 'hint' => $hint );
    }

    /** Multi-line text. */
    private static function a( $key, $label, $default = '', $hint = '', $rows = 3 ) {
        return array( 'key' => $key, 'label' => $label, 'type' => 'textarea', 'default' => $default, 'hint' => $hint, 'rows' => $rows );
    }

    /** One item per line, stored as a newline-separated string. */
    private static function l( $key, $label, $default = array(), $hint = 'Um item por linha.' ) {
        return array( 'key' => $key, 'label' => $label, 'type' => 'lines', 'default' => implode( "\n", (array) $default ), 'hint' => $hint, 'rows' => max( 3, count( (array) $default ) + 1 ) );
    }

    /** Paragraphs: one paragraph per line. */
    private static function p( $key, $label, $default = array() ) {
        return array( 'key' => $key, 'label' => $label, 'type' => 'lines', 'default' => implode( "\n", (array) $default ), 'hint' => 'Um parágrafo por linha.', 'rows' => max( 3, count( (array) $default ) * 2 ) );
    }

    private static function img( $key, $label, $hint = 'Vazio = imagem principal do passo 4 (ou o placeholder).' ) {
        return array( 'key' => $key, 'label' => $label, 'type' => 'image', 'default' => '', 'hint' => $hint );
    }

    private static function u( $key, $label, $default = '', $hint = 'Vazio = link de afiliado.' ) {
        return array( 'key' => $key, 'label' => $label, 'type' => 'url', 'default' => $default, 'hint' => $hint );
    }

    private static function sel( $key, $label, $options, $default ) {
        return array( 'key' => $key, 'label' => $label, 'type' => 'select', 'options' => $options, 'default' => $default, 'hint' => '' );
    }

    /**
     * A repeatable list. $items are sample rows keyed by field; a `lines`
     * field may be given as an array and is joined like a top-level one.
     */
    private static function r( $key, $label, $item_label, $fields, $items ) {
        $rows = array();
        foreach ( $items as $item ) {
            $row = array();
            foreach ( $fields as $field ) {
                $value = isset( $item[ $field['key'] ] ) ? $item[ $field['key'] ] : $field['default'];
                $row[ $field['key'] ] = is_array( $value ) ? implode( "\n", $value ) : $value;
            }
            $rows[] = $row;
        }

        return array( 'key' => $key, 'label' => $label, 'type' => 'repeat', 'item_label' => $item_label, 'fields' => $fields, 'default' => $rows, 'hint' => '' );
    }

    /** label + url rows: nav and footer links. */
    private static function links( $key, $label, $labels ) {
        $items = array();
        foreach ( $labels as $text ) {
            $items[] = array( 'label' => $text );
        }
        return self::r( $key, $label, 'Link', array( self::t( 'label', 'Texto' ), self::u( 'url', 'URL' ) ), $items );
    }

    private static function faq( $items ) {
        $rows = array();
        foreach ( $items as $pair ) {
            $rows[] = array( 'question' => $pair[0], 'answer' => $pair[1] );
        }
        return self::r( 'items', 'Perguntas', 'Pergunta', array( self::t( 'question', 'Pergunta' ), self::a( 'answer', 'Resposta', '', '', 2 ) ), $rows );
    }

    private static function highlight() {
        return self::sel( 'highlight', 'Destaque', array( 'none' => 'Nenhum', 'best' => 'Melhor valor (borda + selo no topo)', 'popular' => 'Mais popular (faixa)' ), 'none' );
    }

    // ── Specs ─────────────────────────────────────────────────────────────

    /** The field spec of one template, or an empty array. */
    public static function spec( $template ) {
        switch ( $template ) {
            case 'robust-v2':
                return self::spec_robust();
            case 'cookie-v2':
                return self::spec_cookie();
            case 'quiz-v2':
                return self::spec_quiz();
            case 'flags-v2':
                return self::spec_flags();
            case 'review-editorial-v2':
                return self::spec_review_editorial();
            case 'review-personal-v2':
                return self::spec_review_personal();
        }
        return array();
    }

    /** Sample content, derived from the spec. */
    public static function defaults( $template ) {
        $out = array();
        foreach ( self::spec( $template ) as $section ) {
            foreach ( $section['fields'] as $field ) {
                $out[ $section['name'] ][ $field['key'] ] = $field['default'];
            }
        }
        return $out;
    }

    /** Every spec, for the wizard. */
    public static function client_specs() {
        $out = array();
        foreach ( self::ids() as $id ) {
            $out[ $id ] = self::spec( $id );
        }
        return $out;
    }

    private static function packs( $with_name ) {
        $fields = array( self::highlight(), self::t( 'badge', 'Texto do selo', '', 'Ex.: BEST VALUE. Vazio = sem selo.' ) );
        if ( $with_name ) {
            $fields[] = self::t( 'name', 'Nome do pacote' );
        }
        $fields = array_merge( $fields, array(
            self::t( 'qty', 'Quantidade' ),
            self::t( 'days', 'Duração' ),
            self::img( 'image', 'Imagem do pacote' ),
            self::t( 'price', 'Preço por unidade' ),
            self::t( 'unit', 'Sufixo do preço', '/bottle' ),
            self::t( 'was', 'Preço riscado' ),
            self::t( 'total', 'Total' ),
        ) );
        if ( $with_name ) {
            $fields[] = self::t( 'save', 'Economia' );
        }
        $fields[] = self::t( 'button', 'Texto do botão', 'BUY NOW' );
        $fields[] = self::u( 'url', 'Link do botão' );

        return $fields;
    }

    private static function spec_robust() {
        $packs = array(
            array( 'highlight' => 'none', 'badge' => '', 'name' => 'Basic', 'qty' => '2 Bottles', 'days' => '60 Day Supply', 'price' => '$79', 'was' => '$358', 'total' => 'Total $158', 'save' => 'You save $200' ),
            array( 'highlight' => 'best', 'badge' => 'BEST VALUE', 'name' => 'Best Value', 'qty' => '6 Bottles', 'days' => '180 Day Supply', 'price' => '$49', 'was' => '$1074', 'total' => 'Total $294 · Free Shipping', 'save' => 'You save $780' ),
            array( 'highlight' => 'popular', 'badge' => 'MOST POPULAR', 'name' => 'Most Popular', 'qty' => '3 Bottles', 'days' => '90 Day Supply', 'price' => '$69', 'was' => '$537', 'total' => 'Total $207 · Free Shipping', 'save' => 'You save $330' ),
        );

        $quote = array( self::t( 'quote', 'Depoimento' ), self::t( 'name', 'Nome' ) );

        return array(
            self::s( 'topbar', 'Barra do topo', array(
                self::t( 'brand', 'Marca', 'Memohoney', 'Vazio = logo ou nome da marca do passo 2.' ),
                self::t( 'tagline', 'Linha abaixo da marca', 'MemoHoney' ),
                self::links( 'links', 'Links do menu', array( 'Benefits', 'How It Works', 'Reviews', 'FAQ' ) ),
                self::t( 'button', 'Botão', 'Order Now' ),
            ) ),
            self::s( 'hero', 'Hero', array(
                self::t( 'eyebrow', 'Faixa acima do título', 'Forgetting names? Losing focus? It may not be your age.' ),
                self::t( 'headline', 'Título', 'Support Your <em>Mental Clarity</em> and Everyday Focus', 'Use <em>…</em> para a palavra em destaque.' ),
                self::a( 'lead', 'Texto de apoio', "MemoHoney is a daily capsule made in the USA, formulated to support mental clarity, sustained energy, and overall cognitive well-being. It's designed to work gently, without causing anxious energy or a jittery crash. See the official page for the complete ingredient list." ),
                self::l( 'checks', 'Lista com check', array( 'Made in the USA', 'Non-GMO capsules', 'No jitters, no crash', '60-Day money-back guarantee' ) ),
                self::t( 'cta', 'Botão', 'Get MemoHoney and save today!' ),
                self::l( 'trust', 'Selos abaixo do botão', array( '100% Natural', 'Made in USA', 'Non-GMO', '60-Day Guarantee' ) ),
                self::img( 'image', 'Imagem do produto' ),
                self::t( 'caption', 'Etiqueta sobre a imagem', 'Daily Cognitive Support' ),
                self::t( 'rated', 'Selo de avaliação', 'Loved by customers across the USA' ),
            ) ),
            self::s( 'wall', 'Mural de depoimentos', array(
                self::t( 'title', 'Título', 'WHAT PEOPLE ARE SAYING' ),
                self::r( 'row1', 'Primeira fileira', 'Depoimento', $quote, array(
                    array( 'quote' => 'Easy to fit into my morning coffee routine.', 'name' => 'Sarah K.' ),
                    array( 'quote' => 'Capsules are small and simple to swallow.', 'name' => 'James T.' ),
                    array( 'quote' => 'I like that the bottle ships fast and discreetly.', 'name' => 'Linda M.' ),
                    array( 'quote' => 'No weird aftertaste, just a quick daily habit.', 'name' => 'Robert P.' ),
                    array( 'quote' => 'Fits right into my pill organizer with no hassle.', 'name' => 'Karen W.' ),
                ) ),
                self::r( 'row2', 'Segunda fileira', 'Depoimento', $quote, array(
                    array( 'quote' => 'Simple label, clear instructions, easy to follow.', 'name' => 'David L.' ),
                    array( 'quote' => "Doesn't upset my stomach when taken with breakfast.", 'name' => 'Emily R.' ),
                    array( 'quote' => 'Packaging arrived well sealed and on time.', 'name' => 'Michael B.' ),
                    array( 'quote' => 'One capsule a day is easy to remember.', 'name' => 'Patricia H.' ),
                    array( 'quote' => 'Works well alongside my regular morning routine.', 'name' => 'Thomas G.' ),
                ) ),
            ) ),
            self::s( 'offer', 'Pacotes', array(
                self::t( 'headline', 'Título', 'Choose Your Package' ),
                self::t( 'sub', 'Subtítulo', "Lock in today's discounted pricing now" ),
                self::t( 'sub2', 'Segundo subtítulo', 'Special pricing while stock lasts' ),
                self::r( 'packs', 'Pacotes', 'Pacote', self::packs( true ), $packs ),
                self::t( 'payments', 'Formas de pagamento', 'Visa · Mastercard · Amex · Discover' ),
                self::t( 'secure', 'Texto de segurança', 'Secure 256-bit encrypted checkout' ),
                self::l( 'trust', 'Faixa de confiança', array( '🔒 Secure Checkout', '🛡️ 60-Day Guarantee', '🔁 Easy Returns', '🌿 Natural Formula' ) ),
            ), 'Os mesmos pacotes aparecem também na seção "Pacotes (repetição)".' ),
            self::s( 'guarantee', 'Faixa de garantia', array(
                self::t( 'days', 'Número no selo', '60' ),
                self::t( 'seal_unit', 'Unidade no selo', 'DAY' ),
                self::t( 'seal_label', 'Rótulo no selo', 'GUARANTEE' ),
                self::t( 'eyebrow', 'Rótulo', 'No Risk' ),
                self::t( 'title', 'Título', 'Try MemoHoney 100% Risk-Free for 60 Days' ),
                self::a( 'text', 'Texto', "Take MemoHoney daily for up to 60 days and see how it fits into your routine. If you don't feel it's right for you, or you're not satisfied for any reason, simply send the bottles back — even if they're empty — and you'll receive a full refund, no questions asked. Your order is backed by a complete 60-day money-back guarantee.", '', 4 ),
            ) ),
            self::s( 'pillars', 'Pilares', array(
                self::r( 'items', 'Pilares', 'Pilar', array( self::t( 'title', 'Título' ), self::t( 'text', 'Texto' ) ), array(
                    array( 'title' => 'Made in the USA', 'text' => 'Formulated and manufactured under strict USA quality standards.' ),
                    array( 'title' => '100% Natural', 'text' => 'Crafted from natural ingredients with no harsh stimulants.' ),
                    array( 'title' => 'GMP Certified', 'text' => 'Produced in a facility following Good Manufacturing Practices.' ),
                    array( 'title' => 'Non-GMO', 'text' => 'No genetically modified ingredients, ever.' ),
                ) ),
            ) ),
            self::s( 'shipping', 'Faixa de frete', array(
                self::t( 'title', 'Título', 'Free US Shipping on 3 & 6 Bottle Orders' ),
                self::t( 'text', 'Texto', 'Orders of 3 or more bottles ship free, fast and discreetly across the USA.' ),
            ) ),
            self::s( 'ritual', 'Ritual diário', array(
                self::t( 'eyebrow', 'Rótulo', 'A Simple Daily Habit' ),
                self::t( 'headline', 'Título', 'The Everyday Ritual Behind MemoHoney' ),
                self::p( 'paragraphs', 'Texto', array(
                    'MemoHoney was created around a simple daily ritual: one capsule each morning to support focus and steady energy throughout the day.',
                    "Instead of relying on harsh stimulants, MemoHoney is <strong>formulated to work gently</strong> with your body's natural rhythm, so you can feel clear-headed without the jitters.",
                ) ),
                self::r( 'stats', 'Números', 'Número', array( self::t( 'value', 'Número', '', 'Número inteiro anima de 0 até ele.' ), self::t( 'label', 'Legenda' ) ), array(
                    array( 'value' => '30', 'label' => 'Days In Every Bottle' ),
                    array( 'value' => '60', 'label' => 'Day Money-Back Guarantee' ),
                    array( 'value' => '100', 'label' => 'Natural Formulation' ),
                ) ),
            ) ),
            self::s( 'mechanism', 'Como funciona (caixa escura)', array(
                self::a( 'text', 'Texto', 'MemoHoney is formulated to support steady focus and cognitive well-being throughout your day. Each capsule is designed to work gradually, helping you feel clear and energized <strong>without a jittery crash</strong>.' ),
                self::l( 'flow', 'Etapas do fluxo', array( 'Take Capsule', 'Daily Support', 'Steady Focus', 'Clear Mind' ) ),
                self::t( 'caption', 'Legenda abaixo', 'From Mental Fog to Everyday Clarity — The Idea in One Line' ),
            ) ),
            self::s( 'about', 'O que é', array(
                self::t( 'number', 'Numeração', '01' ),
                self::t( 'headline', 'Título', 'What Is Memohoney?' ),
                self::p( 'paragraphs', 'Texto', array(
                    "MemoHoney is a dietary supplement in capsule form, made in the USA for daily oral use. It's formulated to provide targeted nutritional support for <strong>mental clarity, sustained energy, and overall cognitive well-being</strong>.",
                    'Unlike stimulant-heavy options, MemoHoney is designed to support focus without causing anxious energy, so you can feel sharp and calm at the same time. For the full ingredient list, see the official product page.',
                ) ),
                self::t( 'who_title', 'Título da lista', 'Who MemoHoney Is For' ),
                self::l( 'who', 'Para quem é', array( 'Anyone who feels mentally foggy by midafternoon', 'People who want steady energy without jitters', 'Those looking for daily cognitive support as they age', 'Anyone wanting focus support without harsh stimulants' ) ),
            ) ),
            self::s( 'benefits', 'Benefícios', array(
                self::t( 'number', 'Numeração', '02' ),
                self::t( 'headline', 'Título', 'Benefits of Memohoney' ),
                self::r( 'items', 'Benefícios', 'Benefício', array( self::t( 'icon', 'Ícone (emoji)' ), self::t( 'title', 'Título' ), self::t( 'text', 'Texto' ) ), array(
                    array( 'icon' => '🧠', 'title' => 'Mental Clarity', 'text' => 'Supports clear thinking throughout your day.' ),
                    array( 'icon' => '⚡', 'title' => 'Sustained Energy', 'text' => 'Helps maintain steady energy without a crash.' ),
                    array( 'icon' => '🌿', 'title' => 'Calm Focus', 'text' => 'Formulated to support focus without anxious energy.' ),
                    array( 'icon' => '💊', 'title' => 'Easy Daily Capsule', 'text' => 'One simple capsule fits into any routine.' ),
                    array( 'icon' => '🇺🇸', 'title' => 'Made in the USA', 'text' => 'Manufactured under strict quality standards.' ),
                    array( 'icon' => '🛡️', 'title' => 'Risk-Free Guarantee', 'text' => 'Backed by a full 60-day money-back guarantee.' ),
                ) ),
            ) ),
            self::s( 'offer_repeat', 'Pacotes (repetição)', array(
                self::t( 'eyebrow', 'Rótulo', 'Ready?' ),
                self::t( 'headline', 'Título', 'Pick Your Memohoney Package' ),
                self::t( 'cta', 'Botão abaixo dos pacotes', 'Claim My Discount' ),
            ), 'Mostra de novo os pacotes da seção "Pacotes".' ),
            self::s( 'faq', 'FAQ', array(
                self::t( 'headline', 'Título', 'Frequently Asked Questions' ),
                self::faq( array(
                    array( 'What is MemoHoney?', 'MemoHoney is a USA-made dietary supplement capsule formulated to support mental clarity, sustained energy, and overall cognitive well-being.' ),
                    array( 'How do I take MemoHoney?', 'Take one capsule daily as part of your everyday routine, following the directions on the official product page.' ),
                    array( 'Is there a guarantee?', 'Yes, every order is backed by a 60-day money-back guarantee, so you can try MemoHoney with no risk.' ),
                    array( 'Where is MemoHoney shipped from?', 'Orders are processed and shipped from the USA, with free shipping on 3 and 6 bottle packages.' ),
                ) ),
            ) ),
            self::s( 'final', 'Chamada final', array(
                self::t( 'eyebrow', 'Rótulo', 'Last Step' ),
                self::t( 'headline', 'Título', 'Start Supporting Your Mental Clarity Today' ),
                self::t( 'was', 'Preço riscado', '$179/bottle' ),
                self::t( 'now', 'Preço atual', 'From $49/bottle' ),
                self::a( 'text', 'Texto', 'While the current offer is available, MemoHoney ships with a full 60-day money-back guarantee. Choose the package that fits your routine and start supporting your daily focus today.' ),
                self::t( 'cta', 'Botão', 'Get My MemoHoney Now' ),
                self::l( 'trust', 'Selos', array( '60-Day Guarantee', 'Made in the USA', 'Free Shipping on 3+ Bottles' ) ),
            ) ),
            self::s( 'disclaimer', 'Aviso legal', array(
                self::a( 'text', 'Texto', 'These statements have not been evaluated by the Food and Drug Administration. This product is not intended to diagnose, treat, cure, or prevent any disease. The information provided on this website is for informational purposes only and is not a substitute for the advice of your doctor or other healthcare provider, or for the information on a product label or packaging. You should not use the information on this website to diagnose or treat a health problem or prescribe any medication or other treatment. This page may contain affiliate links; if you purchase through them, we may earn a commission at no additional cost to you.', '', 5 ),
            ) ),
            self::s( 'footer', 'Rodapé', array(
                self::links( 'links', 'Links', array( 'Terms Of Use', 'Disclaimer', 'Privacy Policy' ) ),
                self::t( 'copyright', 'Copyright', 'Copyright © {year} | All Rights Reserved.' ),
            ) ),
            self::s( 'sticky', 'Barra fixa e voltar ao topo', array(
                self::t( 'text', 'Botão da barra fixa', 'Order Now »' ),
                self::t( 'totop_label', 'Rótulo do botão "voltar ao topo" (leitores de tela)', 'Back to top' ),
            ) ),
        );
    }

    private static function spec_cookie() {
        $block = array( self::t( 'heading', 'Título' ), self::p( 'paragraphs', 'Texto' ), self::t( 'cta', 'Botão ao final', '', 'Vazio = sem botão.' ) );

        return array(
            self::s( 'header', 'Topo', array(
                self::t( 'brand', 'Marca', 'Memohoney', 'Vazio = nome da marca do passo 2.' ),
                self::t( 'disclosure', 'Aviso de publicidade', 'Advertising Disclosure' ),
            ) ),
            self::s( 'hero', 'Hero', array(
                self::t( 'rating', 'Avaliação', '★★★★☆ 4.8/5 · Thousands of satisfied customers' ),
                self::t( 'headline', 'Título', 'Support Daily Mental Clarity and Sustained Energy with Memohoney' ),
                self::a( 'lead', 'Texto de apoio', "Discover why so many people are turning to Memohoney for everyday focus — see today's official pricing with up to 73% off multi-bottle packages." ),
                self::t( 'cta', 'Botão', 'Buy Now · -73% Official Offer →' ),
                self::t( 'note', 'Nota abaixo do botão', '60-Day Money-Back Guarantee · Secure checkout on the official site' ),
            ) ),
            self::s( 'showcase', 'Card de garantia', array(
                self::t( 'seal_value', 'Selo — valor', '-73%' ),
                self::t( 'seal_label', 'Selo — rótulo', 'TODAY' ),
                self::t( 'title', 'Título', '60-Day Money-Back Guarantee' ),
                self::t( 'subtitle', 'Subtítulo', 'Try Memohoney 100% risk-free' ),
                self::l( 'chips', 'Etiquetas', array( '✓ Secure Checkout', '✓ No Subscription' ) ),
                self::t( 'stars', 'Estrelas', '★★★★★ 4.8/5' ),
            ) ),
            self::s( 'benefits', 'Benefícios', array(
                self::r( 'items', 'Benefícios', 'Benefício', array( self::t( 'title', 'Título' ), self::t( 'text', 'Texto' ) ), array(
                    array( 'title' => 'Daily Mental Clarity', 'text' => 'Formulated to help support clear, focused thinking throughout the day.' ),
                    array( 'title' => 'Sustained Energy', 'text' => 'Helps maintain steady energy levels without the jittery feeling some stimulants cause.' ),
                    array( 'title' => 'Calm Cognitive Support', 'text' => 'Designed to support overall cognitive well-being without triggering anxious feelings.' ),
                ) ),
            ) ),
            self::s( 'more', 'Conteúdo expansível', array(
                self::t( 'button', 'Botão que abre o conteúdo', 'Learn More About Memohoney ▾' ),
                self::r( 'blocks', 'Blocos', 'Bloco', $block, array(
                    array( 'heading' => 'Why People Choose Memohoney', 'paragraphs' => array( 'Memohoney is an easy-to-take capsule supplement made in the USA, formulated for people looking for everyday support for focus and mental energy.', 'Each package comes backed by a 60-day satisfaction guarantee, so new users can try it and decide for themselves whether it fits their daily routine.' ) ),
                    array( 'heading' => 'What Is Memohoney?', 'paragraphs' => array( 'Memohoney is a dietary supplement in capsule form intended for oral use, created to provide targeted nutritional support for daily mental clarity, sustained energy, and general cognitive well-being.', 'It is manufactured in the USA and is positioned as a daily-support option for people who want to feel mentally sharp without the anxious edge sometimes associated with other energy products.' ) ),
                    array( 'heading' => 'How It Works', 'paragraphs' => array( 'Take the suggested serving of Memohoney capsules with water as part of your daily routine.', 'Stay consistent with daily use so the formula can become part of your everyday nutritional support.', 'Pair with good sleep and hydration habits to help support the overall experience many users report.' ) ),
                    array( 'heading' => 'Key Features', 'paragraphs' => array( 'Memohoney is offered in multi-bottle packages, making it simple to choose a supply length that fits personal goals, from a 60-day to a 180-day supply.', 'Every package ships with the same 60-day money-back guarantee, giving buyers time to evaluate the product risk-free.' ), 'cta' => 'Get Memohoney -73% Today →' ),
                ) ),
            ), 'Depoimentos e FAQ ficam dentro do conteúdo expansível: desligar esta seção esconde os três na página (os depoimentos continuam no modal de review).' ),
            self::s( 'testimonials', 'Depoimentos', array(
                self::t( 'heading', 'Título', 'What Customers Say' ),
                self::t( 'badge', 'Selo dos depoimentos no review', 'Secure Checkout' ),
                self::r( 'items', 'Depoimentos', 'Depoimento', array( self::t( 'name', 'Nome' ), self::a( 'text', 'Texto', '', '', 2 ) ), array(
                    array( 'name' => 'Jessica M.', 'text' => "I started taking Memohoney a couple of months ago and I've noticed I feel more focused during my afternoon slump at work." ),
                    array( 'name' => 'David R.', 'text' => "The capsules are easy to take and I like that I don't get that jittery feeling I've had with other energy products." ),
                    array( 'name' => 'Amanda T.', 'text' => "It's become part of my morning routine. I feel like my head is clearer when I'm working through busy days." ),
                ) ),
            ), 'Aparecem no conteúdo expansível e no modal de review.' ),
            self::s( 'faq', 'FAQ', array(
                self::t( 'heading', 'Título', 'FAQ' ),
                self::faq( array(
                    array( 'What is Memohoney made for?', 'Memohoney is a dietary supplement formulated to provide targeted nutritional support for daily mental clarity, sustained energy, and overall cognitive well-being.' ),
                    array( 'How should I take Memohoney?', 'Memohoney is taken daily as a capsule with water, following the serving suggestion on the product label, as part of a consistent daily routine.' ),
                    array( "Is there a guarantee if Memohoney doesn't work for me?", 'Yes. Memohoney includes a 100% satisfaction, 60-day money-back guarantee, allowing customers to request a full refund if they are not happy with their results.' ),
                    array( 'Where is Memohoney manufactured?', 'Memohoney is manufactured in the USA according to the official product page.' ),
                    array( 'Which package offers the best value?', 'The official page lists three options — 2, 3, and 6 bottle packages — with the per-bottle price decreasing as the package size increases. Check the current offer on the official site for exact pricing.' ),
                ) ),
                self::t( 'cta', 'Botão ao final', 'Claim Your -73% Discount →' ),
            ) ),
            self::s( 'legal', 'Rodapé legal', array(
                self::a( 'text', 'Texto', 'This is a promotional page. It is not the official Memohoney website. We may earn a commission on purchases through the link on this page, at no extra cost to you.' ),
                self::links( 'links', 'Links', array( 'Cookie Policy', 'Privacy Policy', 'Continue to offer' ) ),
            ) ),
            self::s( 'cookie', 'Aviso de cookies', array(
                self::t( 'label', 'Rótulo', 'Privacy Preference' ),
                self::t( 'brand', 'Marca', 'Memohoney', 'Vazio = nome da marca do passo 2.' ),
                self::t( 'title', 'Título', 'Cookies & your experience' ),
                self::a( 'text', 'Texto', 'We use cookies to show you the current -73% discount and continue to the offer. Close this notice to remain on this page.' ),
                self::t( 'accept', 'Botão aceitar', 'Accept & View -73% Offer →' ),
                self::links( 'links', 'Links', array( 'Cookie Policy', 'Privacy Policy' ) ),
                self::t( 'review_link', 'Link que abre o review', 'Memohoney Review', 'Vazio = sem link. Desligar a seção "Modal de review" também o esconde.' ),
                self::t( 'close_label', 'Rótulo do × (leitores de tela)', 'Close' ),
            ), 'O × fecha o aviso e o visitante continua na página; aceitar e os links levam à oferta.' ),
            self::s( 'review', 'Modal de review', array(
                self::t( 'title', 'Título', 'Memohoney – Review {year}' ),
                self::t( 'sub', 'Linha abaixo do título', 'Advertising Disclosure · {year}' ),
                self::t( 'cta', 'Botão do topo', 'Check Official Price →' ),
                self::t( 'cta_small', 'Linha pequena do botão', '', 'Vazio = domínio da URL oficial do produto.' ),
                self::img( 'image', 'Imagem do topo' ),
                self::r( 'blocks', 'Blocos', 'Bloco', array(
                    self::t( 'heading', 'Título' ),
                    self::p( 'paragraphs', 'Texto' ),
                    self::l( 'list', 'Lista', array(), 'Um item por linha. Use "Nome – descrição" para o nome em negrito.' ),
                    self::t( 'cta', 'Botão ao final', '', 'Vazio = sem botão.' ),
                ), array(
                    array( 'heading' => 'What Is Memohoney? — How It Works', 'paragraphs' => array( 'Memohoney is a dietary supplement in capsule form intended for oral use, created to provide targeted nutritional support for daily mental clarity, sustained energy, and general cognitive well-being.', 'It is manufactured in the USA and is positioned as a daily-support option for people who want to feel mentally sharp without the anxious edge sometimes associated with other energy products.', 'Take the suggested serving of Memohoney capsules with water as part of your daily routine.', 'Stay consistent with daily use so the formula can become part of your everyday nutritional support.', 'Pair with good sleep and hydration habits to help support the overall experience many users report.' ) ),
                    array( 'heading' => 'Memohoney Ingredients', 'list' => array( 'Proprietary Botanical Blend – Included as part of the formula to help support daily mental clarity and focus.', 'Natural Energy Co-Factors – Formulated to help support sustained energy throughout the day.', 'Cognitive Support Complex – Intended to help support overall cognitive well-being.', 'Calming Support Elements – Included to help support focus without the jittery feeling some energy products can cause.' ) ),
                    array( 'heading' => 'Memohoney Side Effects', 'paragraphs' => array( 'Memohoney is formulated as a daily dietary supplement using a capsule format intended for general wellness support. As with any supplement, people with known sensitivities should review the full ingredient list on the official product page before starting.' ) ),
                    array( 'heading' => 'Memohoney Dosage', 'paragraphs' => array( 'Memohoney is taken daily as a capsule with water, following the serving suggestion listed on the product label. Consistent daily use over weeks or months is generally how dietary supplements like this are intended to be used.' ) ),
                    array( 'heading' => 'Memohoney – Refund Policy', 'paragraphs' => array( 'Memohoney comes with a 100% satisfaction, 60-day money-back guarantee. If a customer is not completely happy with their experience for any reason, they can contact support and receive a full refund, no questions asked.' ) ),
                    array( 'heading' => 'Memohoney – Where To Buy', 'paragraphs' => array( 'Memohoney is available on the official website only.' ), 'cta' => 'Go to the Official Website →' ),
                ) ),
                self::t( 'verdict_heading', 'Veredito — título', 'Is Memohoney a Scam or Legit?' ),
                self::a( 'verdict', 'Veredito — texto', 'This page is an independent review and is not the official Memohoney website. Memohoney is sold through BuyGoods, an established third-party retailer, and the product is backed by a clear 60-day refund policy, which is generally a sign of a legitimate, accountable offer. Readers are encouraged to purchase through the official site to confirm current pricing and terms.', '', 4 ),
                self::img( 'verdict_image', 'Veredito — imagem' ),
                self::t( 'verdict_cta', 'Veredito — botão', 'Go to the Official Website →' ),
                self::t( 'reviews_heading', 'Avaliações — título', 'Memohoney Customer Reviews' ),
                self::t( 'score', 'Avaliações — nota', '4.8' ),
                self::t( 'score_count', 'Avaliações — base', 'based on Thousands of satisfied customers' ),
                self::t( 'reviews_cta', 'Avaliações — botão', 'Get Memohoney From the Official Site →' ),
                self::a( 'disclaimer', 'Aviso legal', 'These statements have not been evaluated by the FDA. This product is not intended to diagnose, treat, cure, or prevent any disease. This is a promotional/review page. It is not the official Memohoney website. We may earn a commission, at no extra cost to you.' ),
                self::links( 'links', 'Links do rodapé', array( 'Terms', 'Disclaimer', 'Privacy' ) ),
                self::t( 'copyright', 'Copyright', 'Copyright © {year} | All Rights Reserved' ),
            ), 'Os depoimentos do modal vêm da seção "Depoimentos".' ),
        );
    }

    private static function spec_quiz() {
        $buybox = function ( $pill, $title, $price, $cta ) {
            return array(
                self::t( 'pill', 'Etiqueta', $pill ),
                self::t( 'title', 'Título', $title ),
                self::t( 'price', 'Preço', $price, 'Use <s>…</s> para o preço riscado.' ),
                self::t( 'cta', 'Botão', $cta ),
                self::t( 'note', 'Nota abaixo', 'Secure checkout on the official store' ),
                self::u( 'url', 'Link do botão' ),
            );
        };

        return array(
            self::s( 'header', 'Topo', array(
                self::t( 'brand', 'Marca', 'Memohoney', 'Vazio = nome da marca do passo 2.' ),
                self::t( 'tagline', 'Slogan', '🍯 Smart Focus, Naturally' ),
            ) ),
            self::s( 'quiz', 'Quiz', array(
                self::t( 'headline', 'Título', 'Is Your Mind <em>Foggy</em> When You Need It Most?', 'Use <em>…</em> para a palavra em destaque.' ),
                self::t( 'sub', 'Subtítulo', 'Answer 3 quick questions to see if Memohoney fits your daily routine.' ),
                self::t( 'counter', 'Contador', 'Question {n} of {total}', '{n} = número da pergunta, {total} = total.' ),
                self::r( 'questions', 'Perguntas', 'Pergunta', array( self::t( 'question', 'Pergunta' ), self::l( 'answers', 'Respostas', array(), 'Uma resposta por linha. Qualquer resposta avança.' ) ), array(
                    array( 'question' => 'Which best describes your daily mental focus?', 'answers' => array( 'I often feel foggy or distracted', "I'm sharp some days, foggy on others" ) ),
                    array( 'question' => 'How long have you been noticing this lack of clarity?', 'answers' => array( 'A few months', 'Over a year' ) ),
                    array( 'question' => 'Have you tried anything before to support your focus?', 'answers' => array( 'Yes, but nothing really stuck', 'No, this would be my first step' ) ),
                ) ),
                self::t( 'result_title', 'Resultado — título', 'Good news — Memohoney may be a great fit for you' ),
                self::a( 'result_text', 'Resultado — texto', 'Based on your answers, many people in a similar spot look for simple, daily support for clarity and steady energy.' ),
                self::t( 'cta', 'Resultado — botão', 'See My Personalized Match »' ),
                self::t( 'cta_note', 'Resultado — nota', 'Takes 10 seconds — no email required' ),
            ) ),
            self::s( 'scrollcue', 'Convite para rolar', array(
                self::t( 'text', 'Texto', 'Want to know how it works first?' ),
            ) ),
            self::s( 'guide', 'Guia', array(
                self::t( 'divider', 'Divisor', 'The Complete Memohoney Guide' ),
                self::r( 'blocks', 'Blocos', 'Bloco', array( self::t( 'heading', 'Título' ), self::p( 'paragraphs', 'Texto' ) ), array(
                    array( 'heading' => 'What Is Memohoney?', 'paragraphs' => array( "Memohoney is a <strong>daily capsule supplement</strong> made in the USA, formulated to provide targeted nutritional support for mental clarity, sustained energy, and overall cognitive well-being — without the jittery, anxious feeling some people associate with focus products.", "It's designed as a simple <strong>daily routine addition</strong>: no complicated regimen, no stimulant crash, just consistent support taken as part of your normal day." ) ),
                    array( 'heading' => 'How Does Memohoney Work?', 'paragraphs' => array( 'Memohoney is built around a blend formulated to <strong>support everyday mental clarity</strong> and <strong>steady energy levels</strong> throughout the day, taken consistently as part of a simple daily habit.', 'Rather than chasing a short, jittery spike, the formula is designed to work gradually, so many users report feeling more <strong>clear-headed and composed</strong> rather than wired or anxious.' ) ),
                ) ),
            ) ),
            self::s( 'ingredients', 'Ingredientes', array(
                self::t( 'heading', 'Título', 'Inside Memohoney — The Ingredients' ),
                self::r( 'items', 'Ingredientes', 'Ingrediente', array( self::t( 'title', 'Nome' ), self::t( 'text', 'Texto' ) ), array(
                    array( 'title' => 'Cognitive-Support Blend', 'text' => 'Formulated to help support daily mental clarity and focus' ),
                    array( 'title' => 'Energy-Sustaining Complex', 'text' => 'Included to help maintain steady, non-jittery energy' ),
                    array( 'title' => 'Calm-Focus Formula', 'text' => 'Designed to support concentration without added anxiousness' ),
                    array( 'title' => 'Full Ingredient Details', 'text' => 'See the official Memohoney page for the complete ingredient list and amounts' ),
                ) ),
            ) ),
            self::s( 'testimonials', 'Depoimentos', array(
                self::t( 'heading', 'Título', 'What People Are Saying' ),
                self::t( 'verified', 'Selo', '★★★★★ Verified' ),
                self::r( 'items', 'Depoimentos', 'Depoimento', array( self::t( 'name', 'Nome' ), self::a( 'text', 'Texto', '', '', 2 ) ), array(
                    array( 'name' => 'Karen M.', 'text' => '"I added this to my morning routine and noticed I felt a lot more <strong>clear-headed</strong> by midday, without feeling wired."' ),
                    array( 'name' => 'David T.', 'text' => '"Nothing dramatic, just a steady sense of <strong>focus</strong> that built up over a few weeks of taking it daily."' ),
                    array( 'name' => 'Angela R.', 'text' => '"What I liked most is that it didn\'t make me feel anxious or jittery, just more <strong>settled and alert</strong>."' ),
                ) ),
            ) ),
            self::s( 'photo', 'Imagem', array(
                self::img( 'image', 'Imagem do produto' ),
            ) ),
            self::s( 'guarantee', 'Garantia', array(
                self::t( 'icon', 'Ícone (emoji)', '🛡️' ),
                self::t( 'title', 'Título', '60-Day Money-Back Guarantee' ),
                self::a( 'text', 'Texto', "Every order is backed by a 100% satisfaction, 60-day money-back guarantee. Try Memohoney, and if you're not completely happy for any reason, request a full refund — no questions asked." ),
            ) ),
            self::s( 'offer', 'Caixa de compra', $buybox( 'READY TO TRY IT?', 'Get Memohoney Today', '3 Bottles — <s>$537</s> $207 total (+ Free Shipping)', 'Choose This Package »' ) ),
            self::s( 'faq', 'FAQ', array(
                self::t( 'heading', 'Título', 'Frequently Asked Questions' ),
                self::faq( array(
                    array( 'What is Memohoney?', 'Memohoney is a dietary supplement in capsule form, made in the USA, formulated to support daily mental clarity, sustained energy, and overall cognitive well-being.' ),
                    array( 'How should I take it?', 'Memohoney is designed to be taken daily as part of a simple routine. For exact serving instructions, check the label on the official product page.' ),
                    array( 'Is there a guarantee?', 'Yes. Every order comes with a 100% satisfaction, 60-day money-back guarantee, no questions asked.' ),
                    array( 'Where can I see current pricing and packages?', 'Pricing and package options can change, so check the current offer on the official site before ordering.' ),
                ) ),
            ) ),
            self::s( 'offer_final', 'Caixa de compra final', $buybox( 'LOWEST PRICE TODAY', 'Start Today', '6 Bottles — <s>$1074</s> $294 total (+ Free Shipping)', 'Get My Discount »' ) ),
            self::s( 'footer', 'Rodapé', array(
                self::l( 'trust', 'Selos', array( '🌿 Made in the USA', '🔒 Secure Checkout' ) ),
                self::a( 'disclaimer', 'Aviso legal', 'These statements have not been evaluated by the Food and Drug Administration. This product is not intended to diagnose, treat, cure, or prevent any disease. This page is for informational purposes only. This page may contain affiliate links; if you purchase through them, we may earn a commission at no additional cost to you.', '', 4 ),
                self::links( 'links', 'Links', array( 'Terms Of Use', 'Disclaimer', 'Privacy Policy' ) ),
                self::t( 'copyright', 'Copyright', 'Copyright © {year} | All Rights Reserved.' ),
            ) ),
        );
    }

    /** Countries the flag picker ships a flag for — the wizard's country list. */
    public static function flag_countries() {
        return array(
            'US' => 'Estados Unidos', 'GB' => 'Reino Unido', 'CA' => 'Canadá', 'AU' => 'Austrália',
            'BR' => 'Brasil', 'MX' => 'México', 'ES' => 'Espanha', 'AR' => 'Argentina',
            'CO' => 'Colômbia', 'CL' => 'Chile', 'PT' => 'Portugal', 'DE' => 'Alemanha',
            'FR' => 'França', 'IT' => 'Itália',
        );
    }

    private static function spec_flags() {
        $country = array(
            self::sel( 'country', 'País', self::flag_countries(), 'US' ),
            self::t( 'name', 'Nome exibido' ),
            self::t( 'currency', 'Moeda' ),
            self::u( 'url', 'Link deste país' ),
            self::img( 'flag', 'Bandeira personalizada', 'Vazio = bandeira do país escolhido.' ),
        );

        return array(
            self::s( 'header', 'Topo', array(
                self::t( 'brand', 'Marca', 'Memohoney · Regions', 'Vazio = nome da marca do passo 2.' ),
                self::t( 'label', 'Selo de anúncio', 'Advertisement' ),
                self::t( 'label_sub', 'Complemento do selo', ' · Independent affiliate', 'Some no celular.' ),
            ) ),
            self::s( 'hero', 'Hero', array(
                self::t( 'eyebrow', 'Rótulo', 'Select your region' ),
                self::t( 'headline', 'Título', 'Where are you ordering Memohoney from?' ),
                self::a( 'sub', 'Subtítulo', 'Pick your country below to see the offer, currency and delivery available where you live.' ),
                self::img( 'image', 'Imagem do produto' ),
            ) ),
            self::s( 'countries', 'Países', array(
                self::t( 'aria', 'Nome da lista (leitores de tela)', 'Select your region' ),
                self::t( 'suggested', 'Etiqueta do país sugerido', 'Suggested for you', 'Aparece no país detectado pelo fuso horário/idioma do visitante.' ),
                self::r( 'items', 'Países', 'País', $country, array(
                    array( 'country' => 'US', 'name' => 'United States', 'currency' => 'USD · $' ),
                    array( 'country' => 'GB', 'name' => 'United Kingdom', 'currency' => 'GBP · £' ),
                    array( 'country' => 'CA', 'name' => 'Canada', 'currency' => 'CAD · $' ),
                    array( 'country' => 'AU', 'name' => 'Australia', 'currency' => 'AUD · $' ),
                ) ),
                self::l( 'trust', 'Selos de confiança', array( 'Independent informational page', 'Links go to the official offer', '60-day guarantee noted on the official page' ) ),
            ) ),
            self::s( 'about', 'O produto', array(
                self::t( 'kicker', 'Rótulo', 'The product' ),
                self::t( 'headline', 'Título', 'What is Memohoney?' ),
                self::p( 'paragraphs', 'Texto', array(
                    'Memohoney is a dietary supplement in capsule form, made in the USA for oral use. It is formulated to support daily mental clarity, sustained energy and overall cognitive well-being.',
                    'The formula is designed to offer this support without the jittery feeling some people associate with stimulants, making it suited for everyday use.',
                ) ),
            ) ),
            self::s( 'steps', 'Por que o país importa', array(
                self::t( 'kicker', 'Rótulo', 'Why it matters' ),
                self::t( 'headline', 'Título', 'Why your country matters before you check out' ),
                self::a( 'text', 'Texto', 'Each region has its own official checkout page, so selecting the right country means you see pricing in local currency, delivery options that actually reach your address, and the refund terms that apply where you live.' ),
                self::r( 'items', 'Passos', 'Passo', array( self::t( 'title', 'Título' ), self::t( 'text', 'Texto' ) ), array(
                    array( 'title' => 'Pick your country', 'text' => 'Tap the flag that matches where you live.' ),
                    array( 'title' => 'Land on the official offer', 'text' => 'You are taken to the current page for that region.' ),
                    array( 'title' => 'Review details there', 'text' => 'Check pricing, delivery and guarantee terms on the official site.' ),
                ) ),
            ) ),
            self::s( 'faq', 'FAQ', array(
                self::t( 'kicker', 'Rótulo', 'Common questions' ),
                self::t( 'headline', 'Título', 'Frequently asked questions' ),
                self::faq( array(
                    array( 'My country is not listed, what do I do?', 'This page currently lists the United States, United Kingdom, Canada and Australia only. If you are elsewhere, start with the United States flag and look for region options on the official page.' ),
                    array( 'Will I pay in my own currency?', 'Pricing and currency are set on the official page for each region, and selecting your country here takes you to the version built for that market.' ),
                    array( 'Who handles my order and refunds?', 'Orders are processed by the official retailer listed on that checkout page, not by this informational page.' ),
                    array( 'Is there a money-back guarantee?', 'Terms are set by the seller and vary by region, so check the official page for the exact guarantee that applies to your order.' ),
                ) ),
                self::t( 'back', 'Botão de voltar aos países', 'Choose your country ↑' ),
            ) ),
            self::s( 'footer', 'Rodapé', array(
                self::p( 'paragraphs', 'Texto', array(
                    'This is an independent informational page, not the official Memohoney website, and it may earn a commission if you make a purchase at no extra cost to you.',
                    'Statements on this page have not been evaluated by the Food and Drug Administration. This product is not intended to diagnose, treat, cure or prevent any disease. Consult the official product page for full details before purchasing.',
                ) ),
                self::links( 'links', 'Links', array( 'Privacy Policy', 'Terms of Use', 'Disclaimer' ) ),
                self::t( 'copyright', 'Copyright', '© {year} Memohoney · Regions · All rights reserved.' ),
            ) ),
        );
    }

    private static function spec_review_editorial() {
        $cta  = function ( $default ) {
            return self::t( 'cta', 'Link de chamada ao final', $default, 'Vazio = sem link.' );
        };
        $item = array( self::t( 'title', 'Título' ), self::a( 'text', 'Texto', '', '', 2 ) );

        return array(
            self::s( 'header', 'Topo do portal', array(
                self::t( 'logo', 'Nome do portal', 'Clarity & Wellness Journal', 'Vazio = logo ou nome da marca do passo 2.' ),
                self::t( 'nav', 'Editoria', 'Health Reviews' ),
            ) ),
            self::s( 'article', 'Cabeçalho do artigo', array(
                self::t( 'breadcrumb', 'Trilha', 'Home > Health Reviews > Cognitive Health Supplements' ),
                self::t( 'headline', 'Título', 'Memohoney Review: Does This Cognitive Support Supplement Really Work in {year}?' ),
                self::t( 'by', 'Prefixo do autor', 'By' ),
                self::t( 'author', 'Autor', 'The Wellness Desk' ),
                self::t( 'updated', 'Prefixo da data', 'Updated on' ),
                self::t( 'date', 'Data', '', 'Vazio = data da última atualização da página, no idioma dela.' ),
                self::t( 'reading', 'Tempo de leitura', 'Estimated reading time: 8 minutes' ),
                self::img( 'image', 'Imagem do topo' ),
            ) ),
            self::s( 'intro', 'Introdução', array(
                self::p( 'paragraphs', 'Texto', array(
                    "You open your laptop at nine, ready to work, and the sentence you just read evaporates before you reach the end of it. You walk into the kitchen and forget why you went in, scroll past messages waiting for a reply, and the afternoon slump hits even though you only woke up seven hours ago. For a lot of adults, this isn't a bad week — it's the whole month.",
                    "Memohoney enters the field as a capsule supplement built around a different idea than a quick caffeine spike: it's positioned as a <strong>daily, cumulative support</strong> for mental clarity, steady energy and overall cognitive well-being, without the jittery edge some stimulant products carry. Manufactured in the USA, it's sold directly through the brand's official site in multi-bottle packages designed for ongoing use rather than a single trial run.",
                    "This review looked at what Memohoney claims to do, how it's meant to be taken, what the pricing and guarantee actually involve, and what real buyers tend to say once the first bottle is gone. We did not run a lab test — this is a read of the public offer, the stated guarantee, and the pattern of customer feedback, written for someone deciding whether it's worth the order.",
                ) ),
                $cta( "→ Check Today's Price" ),
            ) ),
            self::s( 'facts', 'Ficha técnica', array(
                self::t( 'heading', 'Título', 'Quick Facts' ),
                self::r( 'rows', 'Linhas', 'Linha', array( self::t( 'label', 'Rótulo' ), self::t( 'value', 'Valor' ) ), array(
                    array( 'label' => 'Product name', 'value' => 'Memohoney' ),
                    array( 'label' => 'Category', 'value' => 'Cognitive Health / Nootropic Supplement' ),
                    array( 'label' => 'Form', 'value' => 'Capsules' ),
                    array( 'label' => 'How to take', 'value' => 'Daily, as directed on the supplement label' ),
                    array( 'label' => 'Key focus', 'value' => 'Mental clarity, sustained energy, cognitive well-being' ),
                    array( 'label' => 'Formula', 'value' => 'Proprietary blend (see official label)' ),
                    array( 'label' => 'Price', 'value' => 'From $49 per bottle, depending on package' ),
                    array( 'label' => 'Guarantee', 'value' => '60-Day Money-Back Guarantee' ),
                    array( 'label' => 'Availability', 'value' => 'Official website only' ),
                ) ),
            ) ),
            self::s( 'what', 'O que é', array(
                self::t( 'heading', 'Título', 'What is Memohoney?' ),
                self::p( 'paragraphs', 'Texto', array(
                    'Memohoney is a <strong>dietary supplement sold in capsule form</strong>, made for oral use and manufactured in the USA. The brand positions it around daily mental clarity, sustained energy and general cognitive well-being, rather than around a single disease or symptom.',
                    "It's sold directly on the official product page, bundled into multi-bottle packages meant for ongoing, cumulative use — the brand is explicit that it's built for a 60-, 90- or 180-day stretch rather than a one-off dose.",
                    'Like most capsule-based cognitive-support products, the appeal is less about any single ingredient and more about a <strong>consistent daily habit</strong> — taken alongside, not instead of, normal sleep, hydration and diet.',
                ) ),
            ) ),
            self::s( 'how', 'Como funciona', array(
                self::t( 'heading', 'Título', 'How does Memohoney work?' ),
                self::p( 'paragraphs', 'Texto', array(
                    'Memohoney is formulated to be taken daily, as capsules, with the stated goal of supporting focus, steady energy and overall cognitive comfort <strong>without the anxious edge</strong> some stimulant-heavy products cause.',
                    "The brand frames it as a cumulative support product — meaning the expectation is less about an immediate jolt and more about a gradual shift noticed over weeks of regular use, which is also why it's sold in multi-month packages.",
                    "Because the official page does not publish a full ingredient breakdown with dosages on every panel, the most accurate account of what's actually in each capsule is the <strong>supplement label itself</strong>, which is worth checking on the official site before ordering.",
                ) ),
                $cta( "→ See Today's Official Pricing" ),
            ) ),
            self::s( 'ingredients', 'Ingredientes', array(
                self::t( 'heading', 'Título', 'Memohoney Ingredients (as described by the brand)' ),
                self::r( 'items', 'Ingredientes', 'Ingrediente', array( self::t( 'tag', 'Etiqueta' ), self::t( 'name', 'Nome' ), self::t( 'text', 'Texto' ) ), array(
                    array( 'tag' => 'Focus', 'name' => 'Proprietary Clarity Blend', 'text' => 'formulated to support daily mental clarity and focus' ),
                    array( 'tag' => 'Energy', 'name' => 'Sustained Energy Complex', 'text' => 'intended to help maintain steady energy through the day' ),
                    array( 'tag' => 'Calm', 'name' => 'Non-Jittery Support Blend', 'text' => 'formulated to support cognitive comfort without an anxious edge' ),
                    array( 'tag' => 'Cognitive', 'name' => 'Cognitive Wellness Complex', 'text' => 'intended to support overall cognitive well-being over time' ),
                ) ),
                self::a( 'note', 'Nota', 'The producer page does not publish a full ingredient-by-ingredient breakdown on every panel; for the complete, current list and amounts, check the supplement label on the official Memohoney site.' ),
            ) ),
            self::s( 'benefits', 'Benefícios', array(
                self::t( 'heading', 'Título', 'Memohoney Benefits' ),
                self::r( 'items', 'Benefícios', 'Benefício', $item, array(
                    array( 'title' => 'Daily mental clarity:', 'text' => '— formulated to help reduce the fog that makes focus hard to sustain.' ),
                    array( 'title' => 'Steady energy support:', 'text' => '— intended to help maintain energy levels through the day rather than a short spike.' ),
                    array( 'title' => 'Cognitive well-being:', 'text' => '— positioned to support overall brain comfort as part of a daily routine.' ),
                    array( 'title' => 'Non-jittery formulation:', 'text' => '— designed with the stated goal of supporting focus without the anxious edge some stimulants cause.' ),
                    array( 'title' => 'Simple daily routine:', 'text' => '— a capsule format meant to fit into an existing morning or daily habit.' ),
                ) ),
            ) ),
            self::s( 'scorecard', 'Nota, prós e contras', array(
                self::t( 'heading', 'Título', 'Pros and Cons' ),
                self::img( 'image', 'Imagem' ),
                self::t( 'score', 'Nota geral (0 a 10)', '9.4' ),
                self::t( 'score_label', 'Legenda da nota', 'OVERALL' ),
                self::r( 'bars', 'Barras', 'Barra', array( self::t( 'label', 'Rótulo' ), self::t( 'score', 'Nota (0 a 10)' ) ), array(
                    array( 'label' => 'Ingredient Quality', 'score' => '9.5' ),
                    array( 'label' => 'Customer Feedback', 'score' => '9.3' ),
                    array( 'label' => 'Guarantee & Support', 'score' => '9.6' ),
                ) ),
                self::t( 'pros_title', 'Título dos prós', '✓ Pros' ),
                self::l( 'pros', 'Prós', array( 'Formulated to support daily mental clarity and steady energy', 'Capsule form fits easily into an existing daily routine', 'Manufactured in the USA', 'Backed by a 60-day money-back guarantee', 'Multi-bottle packages reduce the per-bottle price', 'Sold directly through the official site, which simplifies the guarantee claim process' ) ),
                self::t( 'cons_title', 'Título dos contras', '✗ Cons' ),
                self::l( 'cons', 'Contras', array( 'Results are described as cumulative, so it is not built for an immediate same-day effect', 'The official page does not publish a full ingredient-and-dosage breakdown on every panel', 'Only available through the official website, not in retail stores' ) ),
                $cta( '→ Visit the Official Memohoney Site' ),
            ) ),
            self::s( 'usage', 'Como usar', array(
                self::t( 'heading', 'Título', 'How to Use Memohoney' ),
                self::p( 'paragraphs', 'Texto', array(
                    'Memohoney is taken as a <strong>daily capsule</strong>, following the exact serving instructions printed on the supplement label.',
                    "Consistency matters more than timing: the brand frames this as a <strong>cumulative support product</strong>, so skipping days is likely to blunt whatever gradual effect it's building toward.",
                    "Because the official page doesn't spell out dosage details for every ingredient, it's worth reading the label on the bottle itself and following it as written rather than guessing at a serving size.",
                ) ),
            ) ),
            self::s( 'audience', 'Para quem é', array(
                self::t( 'heading', 'Título', 'Who Should Consider Memohoney?' ),
                self::r( 'items', 'Perfis', 'Perfil', $item, array(
                    array( 'title' => 'Adults who notice afternoon fog:', 'text' => '— people whose focus reliably dips mid-day and who want a steady, non-jittery daily support rather than another coffee.' ),
                    array( 'title' => 'Anyone looking for a cumulative routine:', 'text' => '— this fits people willing to commit to a 60- to 180-day stretch rather than expecting a same-day change.' ),
                    array( 'title' => 'Buyers who want a guarantee attached:', 'text' => '— the 60-day money-back policy gives a way to try it without a permanent financial commitment.' ),
                ) ),
            ) ),
            self::s( 'safety', 'Segurança', array(
                self::t( 'heading', 'Título', 'Is Memohoney Safe? Side Effects' ),
                self::p( 'paragraphs', 'Texto', array(
                    'Memohoney is sold as an over-the-counter dietary capsule, and the brand states it is formulated to support focus and energy <strong>without the jittery edge</strong> often reported with stimulant-heavy products.',
                    "As with any ingested supplement, how it's experienced can differ from one person to the next, and the official label and packaging remain the most accurate source for serving size and any cautions before starting a new daily routine.",
                ) ),
                $cta( '→ Check the Current Offer on the Official Site' ),
            ) ),
            self::s( 'ratings', 'Resumo das avaliações', array(
                self::t( 'heading', 'Título', 'Customer Review Summary' ),
                self::r( 'rows', 'Notas', 'Nota', array( self::t( 'label', 'Rótulo' ), self::t( 'score', 'Nota (0 a 5)' ) ), array(
                    array( 'label' => 'Overall', 'score' => '4.7' ),
                    array( 'label' => 'Mental Clarity', 'score' => '4.6' ),
                    array( 'label' => 'Energy Levels', 'score' => '4.5' ),
                    array( 'label' => 'Would Recommend', 'score' => '4.8' ),
                    array( 'label' => 'Ease of Use', 'score' => '4.9' ),
                    array( 'label' => 'Value for Money', 'score' => '4.4' ),
                ) ),
            ) ),
            self::s( 'testimonials', 'Depoimentos', array(
                self::t( 'heading', 'Título', 'What Are Customers Saying?' ),
                self::t( 'verified', 'Selo', 'Verified Purchase' ),
                self::r( 'items', 'Depoimentos', 'Depoimento', array( self::t( 'name', 'Nome e cidade' ), self::a( 'text', 'Texto', '', '', 3 ) ), array(
                    array( 'name' => 'Rachel M., Austin, TX', 'text' => '"I take it first thing with coffee and by the second month the afternoon fog I used to fight through was just... quieter. Nothing dramatic, just steadier days."' ),
                    array( 'name' => 'David K., Columbus, OH', 'text' => '"Capsules are easy to work into my morning routine. I didn\'t notice anything the first week, but by week five I was finishing tasks without losing my train of thought as often."' ),
                    array( 'name' => 'Priya S., Tampa, FL', 'text' => '"What I liked is that it doesn\'t feel like a jolt of caffeine — more like a background steadiness over the weeks. I ordered the 3-bottle pack to give it a fair shot."' ),
                ) ),
            ) ),
            self::s( 'timeline', 'Linha do tempo', array(
                self::t( 'heading', 'Título', 'Results Timeline: What to Expect' ),
                self::r( 'items', 'Etapas', 'Etapa', $item, array(
                    array( 'title' => 'Weeks 1-2', 'text' => "The daily capsule habit is being established; most users report no dramatic change yet, which matches the brand's cumulative-support framing." ),
                    array( 'title' => 'Weeks 3-6', 'text' => 'Many customers describe a steadier afternoon focus and a less abrupt energy dip compared to before starting.' ),
                    array( 'title' => 'Months 2-3', 'text' => 'This is the stretch the brand designs the 90-day package around, with users reporting a more consistent sense of mental clarity across the day.' ),
                    array( 'title' => 'From 3 months on', 'text' => 'Ongoing use on the 6-bottle plan is positioned as the way to maintain whatever steadiness has built up, rather than restarting the process.' ),
                ) ),
            ) ),
            self::s( 'pricing', 'Preços', array(
                self::t( 'heading', 'Título', 'Memohoney Pricing and Packages' ),
                self::a( 'intro', 'Texto antes da tabela', "Memohoney is sold exclusively on the official site in three package sizes, with the per-bottle price dropping as the package size grows. Pricing below reflects what's listed on the official order page at the time of writing — see the official site for the current offer." ),
                self::l( 'columns', 'Colunas da tabela', array( 'Package', 'Price per bottle', 'Total', 'Shipping' ), 'Quatro linhas, na ordem das colunas.' ),
                self::r( 'rows', 'Linhas da tabela', 'Pacote', array(
                    self::t( 'package', 'Pacote' ), self::t( 'per_unit', 'Preço por unidade' ), self::t( 'total', 'Total' ), self::t( 'shipping', 'Frete' ),
                    self::sel( 'best', 'Destacar linha', array( 'no' => 'Não', 'yes' => 'Sim' ), 'no' ),
                ), array(
                    array( 'package' => '2 bottles (60-day supply)', 'per_unit' => '$79', 'total' => '$158', 'shipping' => 'Standard' ),
                    array( 'package' => '3 bottles (90-day supply) - Most popular', 'per_unit' => '$69', 'total' => '$207', 'shipping' => 'Free' ),
                    array( 'package' => '6 bottles (180-day supply) - Best value', 'per_unit' => '$49', 'total' => '$294', 'shipping' => 'Free', 'best' => 'yes' ),
                ) ),
                self::a( 'after', 'Texto depois da tabela', 'All packages are covered by the same 60-day money-back guarantee, and the 3- and 6-bottle packages ship free; the 2-bottle package adds a small shipping fee.' ),
                self::img( 'image', 'Imagem dos pacotes' ),
                self::t( 'guarantee_title', 'Garantia — título', '🛡️ 60-Day Money-Back Guarantee' ),
                self::a( 'guarantee_text', 'Garantia — texto', "The brand backs every package with a 100% satisfaction, 60-day money-back guarantee: if Memohoney isn't a fit for any reason, contacting the brand within that window is stated to get a full refund, no questions asked." ),
                $cta( '→ See Official Package Pricing' ),
            ) ),
            self::s( 'where', 'Onde comprar', array(
                self::t( 'heading', 'Título', 'Where to Buy Memohoney' ),
                self::a( 'text', 'Texto', 'Memohoney is only sold through its official website; it is not listed on general marketplaces or in physical stores. This page is an independent review and is not the official storefront — check the official site for the current packages and pricing.' ),
                self::t( 'alert_label', 'Alerta — rótulo', 'Scam alert:' ),
                self::a( 'alert_text', 'Alerta — texto', "Because Memohoney is sold only through its official site, duplicated or lookalike pages sometimes appear elsewhere. Ordering only from the official page is the simplest way to make sure the guarantee and the formula actually match what's described here." ),
            ) ),
            self::s( 'conclusion', 'Conclusão', array(
                self::t( 'heading', 'Título', 'Conclusion' ),
                self::p( 'paragraphs', 'Texto', array(
                    "Memohoney reads as a <strong>straightforward, cumulative cognitive-support capsule</strong> rather than a dramatic overnight fix, and the brand is upfront about that framing — it's sold in multi-month packages, not single-trial bottles.",
                    'The honest trade-off is patience: the people who report being satisfied generally gave it several weeks, not a few days. The lack of a full published ingredient-and-dosage table on every page is a fair point of caution worth noting.',
                    "For someone looking for a steady, non-jittery daily support for focus and energy, backed by a 60-day guarantee, Memohoney is reasonable to try at the official site; for someone wanting an immediate, dramatic change, it's probably not the right fit.",
                ) ),
                $cta( '→ While the Current Offer Is Available' ),
            ) ),
            self::s( 'faq', 'FAQ', array(
                self::t( 'heading', 'Título', 'Frequently Asked Questions' ),
                self::faq( array(
                    array( 'How long does it take to notice anything from Memohoney?', 'The brand frames it as a cumulative support product, and most customer feedback describes a gradual shift over several weeks rather than an immediate effect.' ),
                    array( 'Is Memohoney a stimulant?', "No — it's formulated to support focus and energy without the jittery edge associated with stimulant-heavy products, according to the brand." ),
                    array( 'How many capsules come in each bottle?', 'Each bottle is sold as a one-month supply; for the exact serving size and count, check the label on the official product page.' ),
                    array( "Can I return Memohoney if it doesn't work for me?", 'Yes, every package is covered by a 60-day, 100% satisfaction money-back guarantee as stated on the official site.' ),
                    array( 'Where can I buy Memohoney?', "Memohoney is sold exclusively through its official website; it isn't available in stores or on general marketplaces." ),
                    array( 'Which package offers the best value?', "The 6-bottle package has the lowest per-bottle price, while the 3-bottle package is listed as the brand's most popular option." ),
                ) ),
            ) ),
            self::s( 'author', 'Caixa do autor', array(
                self::t( 'initials', 'Iniciais', 'TW', 'Vazio = iniciais do autor.' ),
                self::a( 'text', 'Texto', 'This review was compiled independently by our editorial desk based on publicly available information from the official Memohoney product page and aggregated customer feedback.' ),
            ) ),
            self::s( 'disclaimer', 'Aviso legal e rodapé', array(
                self::a( 'text', 'Texto', 'These statements have not been evaluated by the Food and Drug Administration. This product is not intended to diagnose, treat, cure, or prevent any disease. The information provided on this website is for informational purposes only and is not a substitute for the advice of your doctor or other healthcare provider, or for the information on a product label or packaging. You should not use the information on this website to diagnose or treat a health problem or prescribe any medication or other treatment. This page may contain affiliate links; if you purchase through them, we may earn a commission at no additional cost to you.', '', 5 ),
                self::links( 'links', 'Links', array( 'Terms Of Use', 'Disclaimer', 'Privacy Policy' ) ),
                self::t( 'copyright', 'Copyright', 'Copyright © {year} | All Rights Reserved' ),
            ) ),
            self::s( 'sticky', 'Barra fixa', array(
                self::t( 'text', 'Texto', '→ Check the Current Offer on the Official Site →' ),
            ) ),
        );
    }

    private static function spec_review_personal() {
        $cta = function ( $default ) {
            return self::t( 'cta', 'Botão ao final', $default, 'Vazio = sem botão.' );
        };

        return array(
            self::s( 'header', 'Topo do portal', array(
                self::t( 'brand', 'Nome do portal', 'Vitality Insights · Independent Review', 'Vazio = nome da marca do passo 2.' ),
            ) ),
            self::s( 'article', 'Cabeçalho do artigo', array(
                self::t( 'breadcrumb', 'Trilha', 'Home > Cognitive Health > Memohoney Review' ),
                self::t( 'headline', 'Título', 'Memohoney Review {year}: Does This Focus Formula Really Live Up To The Hype?' ),
                self::t( 'by', 'Prefixo do autor', 'By' ),
                self::t( 'author', 'Autor', 'The Vitality Insights Team' ),
                self::t( 'updated', 'Prefixo da data', 'Updated:' ),
                self::t( 'date', 'Data', '', 'Vazio = data da última atualização da página, no idioma dela.' ),
                self::t( 'reading', 'Tempo de leitura', '7 min read' ),
            ) ),
            self::s( 'intro', 'Introdução', array(
                self::p( 'paragraphs', 'Texto', array(
                    "I spend most of my day juggling deadlines, and by mid-afternoon my focus used to fall off a cliff — I'd reach for coffee after coffee just to stay sharp, and it left me jittery instead of clear-headed.",
                    'A coworker mentioned <strong>Memohoney</strong> after noticing I was always dragging, so I looked into it myself and decided to actually buy a bottle and track how my energy and mental clarity felt over a couple of months.',
                ) ),
                self::img( 'image', 'Imagem' ),
                $cta( "See Today's Official Pricing" ),
            ) ),
            self::s( 'facts', 'Ficha rápida', array(
                self::r( 'rows', 'Linhas', 'Linha', array( self::t( 'label', 'Rótulo' ), self::t( 'value', 'Valor' ) ), array(
                    array( 'label' => 'Product', 'value' => 'Memohoney' ),
                    array( 'label' => 'Type', 'value' => 'Capsules / Dietary Supplement' ),
                    array( 'label' => 'Guarantee', 'value' => '60-Day Money Back' ),
                    array( 'label' => 'Price', 'value' => 'From $49 per bottle' ),
                    array( 'label' => 'Where to buy', 'value' => 'Official website only' ),
                ) ),
            ) ),
            self::s( 'what', 'O que é', array(
                self::t( 'heading', 'Título', 'What Is Memohoney And How Does It Work?' ),
                self::p( 'paragraphs', 'Texto', array(
                    'From what I read and then experienced, <strong>Memohoney</strong> is a daily capsule made in the USA, formulated to support mental clarity, sustained energy, and overall cognitive well-being without the jittery feeling I used to get from extra coffee.',
                    'I started taking it with breakfast, and within the first few weeks I noticed my afternoons felt a little less foggy — nothing dramatic, but a steadier kind of alertness.',
                    "It's positioned as a daily wellness routine rather than a quick fix, which matched my own experience of gradual, consistent change rather than an overnight switch.",
                ) ),
            ) ),
            self::s( 'ingredients', 'Ingredientes', array(
                self::t( 'heading', 'Título', 'Memohoney Ingredients' ),
                self::a( 'intro', 'Texto antes', 'The formula leans on plant-based and mineral ingredients commonly associated with everyday energy and mental clarity support.' ),
                self::r( 'items', 'Ingredientes', 'Ingrediente', array( self::t( 'name', 'Nome' ), self::t( 'text', 'Texto' ) ), array(
                    array( 'name' => 'Panax Ginseng', 'text' => 'Traditionally used to support steady energy and alertness.' ),
                    array( 'name' => 'L-Citrulline', 'text' => 'Supports healthy circulation, which may help nutrient delivery.' ),
                    array( 'name' => 'Ashwagandha', 'text' => 'An adaptogen many take to help the body manage everyday stress.' ),
                    array( 'name' => 'Zinc', 'text' => 'A mineral that helps support normal cognitive and immune function.' ),
                ) ),
                self::a( 'note', 'Texto depois', 'For the complete ingredient panel and exact amounts, check the official product label on the official site.' ),
            ) ),
            self::s( 'side_effects', 'Efeitos colaterais', array(
                self::t( 'heading', 'Título', 'Memohoney Side Effects' ),
                self::p( 'paragraphs', 'Texto', array(
                    "I didn't notice anything unusual while taking it, and the label lists it as formulated from natural ingredients without the jittery after-effects I get from too much caffeine.",
                    "As with any supplement, it's worth reviewing the full ingredient list on the official page before starting, especially if you're sensitive to specific plant extracts.",
                ) ),
            ) ),
            self::s( 'dosage', 'Dosagem', array(
                self::t( 'heading', 'Título', 'Memohoney Dosage' ),
                self::p( 'paragraphs', 'Texto', array(
                    'I took it once daily as directed on the bottle, with a meal, and kept it consistent at the same time each morning.',
                    'The official page is the best place to confirm the exact serving size and any specific usage instructions for your bottle.',
                ) ),
            ) ),
            self::s( 'proscons', 'Prós e contras', array(
                self::t( 'heading', 'Título', 'Pros & Cons' ),
                self::t( 'pros_title', 'Título dos prós', 'Pros' ),
                self::l( 'pros', 'Prós', array( 'Supports daily mental clarity and focus without feeling jittery', 'Made in the USA in a controlled facility', 'Backed by a 60-day money-back guarantee', 'Simple one-capsule daily routine', 'Bulk packages bring the per-bottle cost down significantly' ) ),
                self::t( 'cons_title', 'Título dos contras', 'Cons' ),
                self::l( 'cons', 'Contras', array( 'Only available through the official website, not in retail stores', 'Results felt gradual for me, not instant', 'Multi-bottle packs require a bigger upfront payment' ) ),
                $cta( 'Check The Current Offer On The Official Site' ),
            ) ),
            self::s( 'reviews', 'Avaliações de clientes', array(
                self::t( 'heading', 'Título', 'Memohoney Customer Reviews' ),
                self::a( 'intro', 'Texto antes', 'Beyond my own experience, here is how other buyers summed up their time with Memohoney.' ),
                self::r( 'ratings', 'Notas', 'Nota', array( self::t( 'label', 'Rótulo' ), self::t( 'score', 'Nota (0 a 5)' ) ), array(
                    array( 'label' => 'Energy & Stamina', 'score' => '4.7' ),
                    array( 'label' => 'Ease Of Use', 'score' => '4.9' ),
                    array( 'label' => 'Value For Money', 'score' => '4.5' ),
                    array( 'label' => 'Would Recommend', 'score' => '4.6' ),
                ) ),
                self::t( 'badge', 'Selo dos depoimentos', 'Verified' ),
                self::r( 'items', 'Depoimentos', 'Depoimento', array( self::t( 'name', 'Nome e local' ), self::a( 'text', 'Texto', '', '', 2 ) ), array(
                    array( 'name' => 'Daniel R. — Ohio', 'text' => "\"My afternoons feel steadier and I'm not reaching for a third coffee anymore.\"" ),
                    array( 'name' => 'Maria S. — Texas', 'text' => '"Simple routine, easy to stick with, and I noticed a gradual improvement in my focus at work."' ),
                    array( 'name' => 'James K. — Florida', 'text' => "\"Took about three weeks before I felt a real difference, but it's been worth sticking with.\"" ),
                ) ),
            ) ),
            self::s( 'pricing', 'Pacotes', array(
                self::t( 'heading', 'Título', 'Memohoney Pricing & Packages' ),
                self::r( 'packs', 'Pacotes', 'Pacote', self::packs( false ), array(
                    array( 'qty' => '2 Bottles', 'days' => '60 Day Supply', 'price' => '$79', 'was' => '$358', 'total' => 'Total $158 · + $9.99 Shipping' ),
                    array( 'highlight' => 'best', 'badge' => 'BEST VALUE', 'qty' => '6 Bottles', 'days' => '180 Day Supply', 'price' => '$49', 'was' => '$1074', 'total' => 'Total $294 · Save $780 · Free Shipping' ),
                    array( 'qty' => '3 Bottles', 'days' => '90 Day Supply', 'price' => '$69', 'was' => '$537', 'total' => 'Total $207 · Save $330 · Free Shipping' ),
                ) ),
                self::l( 'trust', 'Faixa de confiança', array( '🔒 Secure Checkout', '🛡️ 60-Day Guarantee', '🔁 Easy Refund Process', '🌿 Made From Natural Ingredients' ) ),
            ) ),
            self::s( 'refund', 'Reembolso', array(
                self::t( 'heading', 'Título', 'Memohoney – Refund Policy' ),
                self::p( 'paragraphs', 'Texto', array(
                    "Memohoney is covered by a 100% satisfaction, 60-day money-back guarantee — if you're not happy for any reason, the brand states it will refund every penny.",
                    'To request a refund, you simply reach out to their support team within the guarantee window and they walk you through the return process.',
                ) ),
                self::r( 'items', 'Lista', 'Item', array( self::t( 'label', 'Rótulo' ), self::t( 'text', 'Texto' ) ), array(
                    array( 'label' => 'Customer support:', 'text' => 'contact@customercs.com' ),
                    array( 'label' => 'Refund processing time:', 'text' => 'typically a few business days after your return is confirmed.' ),
                ) ),
                self::a( 'after', 'Texto depois', 'That window gave me enough time to actually test it before deciding, which is part of why I felt comfortable ordering in the first place.' ),
            ) ),
            self::s( 'where', 'Onde comprar', array(
                self::t( 'heading', 'Título', 'Memohoney – Where To Buy' ),
                self::a( 'text', 'Texto', "Memohoney isn't sold on Amazon or in retail stores — the official website is the only authorized source for ordering it." ),
                self::t( 'alert_label', 'Alerta — rótulo', 'Heads up:' ),
                self::a( 'alert_text', 'Alerta — texto', 'Be cautious of third-party listings claiming to sell Memohoney — unauthorized sellers may offer counterfeit or expired product with no guarantee attached.' ),
                self::a( 'after', 'Texto depois', 'Buying direct ensures you get the genuine formula, current pricing, and the 60-day guarantee that only applies to official purchases.' ),
                $cta( "See Today's Official Pricing" ),
            ) ),
            self::s( 'scam', 'É golpe?', array(
                self::t( 'heading', 'Título', 'Is Memohoney A Scam?' ),
                self::p( 'paragraphs', 'Texto', array(
                    "In my own experience, Memohoney didn't look or feel like a scam — I ordered it, received it quickly, and the capsules matched exactly what the label described.",
                    "It's manufactured in the USA, and from what other buyers report, the production and shipping process has been consistent and straightforward for most people.",
                    "The 60-day money-back guarantee is what gave me confidence to try it, and I'd say it's worth it for anyone looking for steady, gradual support for daily focus rather than an instant fix.",
                ) ),
            ) ),
            self::s( 'conclusion', 'Conclusão', array(
                self::t( 'heading', 'Título', 'Conclusion' ),
                self::t( 'score', 'Nota', '4.7' ),
                self::t( 'score_suffix', 'Escala', '/5' ),
                self::a( 'verdict', 'Veredito', 'A consistent daily formula for steady energy and mental clarity, best judged over several weeks of use.' ),
                self::p( 'paragraphs', 'Texto', array(
                    "Looking back at my own weeks using it, Memohoney didn't turn me into a different person overnight, but it did give me steadier focus and energy without the crash I used to get from too much coffee. If you go in with realistic expectations and give it time, I think it's a reasonable daily routine to try, backed by a guarantee that lets you test it risk-free.",
                ) ),
                $cta( 'Check The Current Offer On The Official Site' ),
            ) ),
            self::s( 'faq', 'FAQ', array(
                self::t( 'heading', 'Título', 'Frequently Asked Questions' ),
                self::faq( array(
                    array( 'How long until I notice a difference with Memohoney?', 'Many users, myself included, reported noticing changes in focus and energy gradually over a few weeks of consistent daily use.' ),
                    array( 'Is Memohoney safe to take daily?', "It's formulated from natural ingredients for daily use, but it's best to review the full label on the official site before starting." ),
                    array( 'Where can I buy Memohoney?', 'The official website is the only authorized place to purchase it, which also ensures you get the 60-day guarantee.' ),
                    array( "What if Memohoney doesn't work for me?", "The brand offers a 60-day money-back guarantee, so you can request a full refund if you're not satisfied." ),
                ) ),
            ) ),
            self::s( 'disclaimer', 'Aviso legal e rodapé', array(
                self::a( 'text', 'Texto', 'These statements have not been evaluated by the Food and Drug Administration. This product is not intended to diagnose, treat, cure, or prevent any disease. The information provided on this website is for informational purposes only and is not a substitute for the advice of your doctor or other healthcare provider, or for the information on a product label or packaging. You should not use the information on this website to diagnose or treat a health problem or prescribe any medication or other treatment. This page may contain affiliate links; if you purchase through them, we may earn a commission at no additional cost to you.', '', 5 ),
                self::links( 'links', 'Links', array( 'Terms Of Use', 'Disclaimer', 'Privacy Policy' ) ),
                self::t( 'copyright', 'Copyright', 'Copyright © {year} | All Rights Reserved.' ),
            ) ),
            self::s( 'sticky', 'Barra fixa', array(
                self::t( 'text', 'Texto', 'Check Official Price »' ),
            ) ),
        );
    }
}
