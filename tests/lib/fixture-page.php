<?php
/**
 * Turns an arbitrary saved HTML page into evaluator input — for the
 * consistency and calibration scripts, whose pages are real presells that
 * were approved or rejected, not PageBolt content.
 *
 *   titles       h1, h2, h3
 *   descriptions p, li, blockquote, td with 60+ characters
 *   other        every other visible line (buttons, prices, names, labels)
 *
 * The affiliate link is the most linked external URL unless the sidecar says
 * otherwise; the niche is detected with the same signals as the backend's
 * detectNiche() (most restrictive candidate) unless the sidecar names it.
 *
 * Sidecar: <page>.json next to <page>.html, all keys optional:
 *   { "niche": "health", "affiliate_link": "https://…", "page_url": "https://…", "note": "…" }
 */

// Test tooling only: tests/ never ships (.distignore / .gitattributes).

const PB_FIXTURE_MIN_DESCRIPTION = 60;

/** Same signals and order as detectNiche() in the backend (compliance-generate.ts). */
function pb_fixture_niche( $text ) {
    $signals = array(
        'sexual_health' => '~\b(erectile|erections?|libido|testosterone|male enhancement|sexual|sex drive|stamina in bed|premature ejaculation|impotence|potency|ere[cç][aã]o|ere[cç][oõ]es|disfun[cç][aã]o er[eé]til|desempenho sexual|pot[eê]ncia sexual|ejacula[cç][aã]o)\b~iu',
        'weight_loss'   => '~\b(weight[- ]loss|lose weight|losing weight|fat[- ]burn\w*|burn fat|slimming|belly fat|appetite|keto\w*|glp-?1|obesity|emagrec\w*|perda de peso|perder peso|queima de gordura|gordura abdominal|barriga|apetite|obesidade)\b~iu',
        'health'        => '~\b(supplements?|capsules?|vitamins?|probiotics?|blood sugar|blood pressure|joints?|memory|brain|sleep|immune|tinnitus|neuropathy|prostate|cholesterol|diabetes|gut health|suplementos?|c[aá]psulas?|vitaminas?|probi[oó]ticos?|glicose|press[aã]o arterial|articula[cç][oõ]es|mem[oó]ria|c[eé]rebro|sono|imunidade|zumbido|neuropatia|pr[oó]stata|colesterol)\b~iu',
        'finance'       => '~\b(make money|making money|passive income|extra income|side hustle|trading|forex|crypto\w*|bitcoin|invest(ment|ing|or|ors)?|profits?|day trading|ganhar dinheiro|renda extra|renda passiva|investimentos?|lucros?|criptomoedas?|apostas)\b~iu',
        'beauty'        => '~\b(skin ?care|wrinkles?|anti-?aging|hair (loss|growth)|collagen|serum|cosmetic\w*|teeth whitening|acne|cuidados com a pele|rugas|queda de cabelo|col[aá]geno|s[eé]rum|clareamento dental)\b~iu',
    );
    foreach ( $signals as $niche => $re ) {
        if ( preg_match( $re, $text ) ) {
            return $niche; // array order = most restrictive first
        }
    }
    return 'general';
}

/** The most linked external URL of a page (the offer, on a presell). */
function pb_fixture_affiliate( DOMDocument $dom, $page_host ) {
    $skip  = '~(facebook|instagram|twitter|x\.com|youtube|tiktok|linkedin|pinterest|google|whatsapp|wa\.me)~i';
    $count = array();
    foreach ( $dom->getElementsByTagName( 'a' ) as $a ) {
        $href = trim( $a->getAttribute( 'href' ) );
        $host = parse_url( $href, PHP_URL_HOST );
        if ( ! $host || ( $page_host && false !== stripos( $host, $page_host ) ) || preg_match( $skip, $host ) ) {
            continue;
        }
        $count[ $href ] = ( isset( $count[ $href ] ) ? $count[ $href ] : 0 ) + 1;
    }
    arsort( $count );
    return $count ? (string) key( $count ) : '';
}

/**
 * @return array Evaluator input: { blocks, other, html, niche, context, template }
 */
function pb_fixture_input( $file, PageBolt_Compliance_Deterministic $det ) {
    $html    = (string) file_get_contents( $file );
    $sidecar = preg_replace( '~\.html?$~i', '.json', $file );
    $meta    = is_readable( $sidecar ) ? (array) json_decode( (string) file_get_contents( $sidecar ), true ) : array();

    $dom      = new DOMDocument();
    $previous = libxml_use_internal_errors( true );
    $dom->loadHTML( '<?xml encoding="UTF-8">' . $html, LIBXML_NOWARNING | LIBXML_NOERROR );
    libxml_clear_errors();
    libxml_use_internal_errors( $previous );

    foreach ( array( 'script', 'style', 'noscript', 'template', 'svg' ) as $tag ) {
        $nodes = array();
        foreach ( $dom->getElementsByTagName( $tag ) as $n ) {
            $nodes[] = $n;
        }
        foreach ( $nodes as $n ) {
            $n->parentNode->removeChild( $n );
        }
    }

    $page_url  = isset( $meta['page_url'] ) ? (string) $meta['page_url'] : 'https://fixture.test/' . basename( $file );
    $page_host = (string) parse_url( $page_url, PHP_URL_HOST );
    $xpath     = new DOMXPath( $dom );
    $blocks    = array();
    $seen      = array();
    $i         = 0;

    foreach ( $xpath->query( '//h1|//h2|//h3|//p|//li|//blockquote|//td' ) as $el ) {
        $text = trim( preg_replace( '~\s+~u', ' ', $el->textContent ) );
        $tag  = strtolower( $el->nodeName );
        $kind = in_array( $tag, array( 'h1', 'h2', 'h3' ), true ) ? 'title' : 'description';
        if ( '' === $text || isset( $seen[ $text ] ) || ( 'description' === $kind && mb_strlen( $text ) < PB_FIXTURE_MIN_DESCRIPTION ) ) {
            continue;
        }
        // A list item or cell that contains a paragraph is read through the paragraph.
        if ( 'description' === $kind && $xpath->query( './/p', $el )->length ) {
            continue;
        }
        $seen[ $text ] = true;
        $blocks[]      = array( 'id' => $tag . ':' . ( ++$i ), 'kind' => $kind, 'label' => mb_substr( $text, 0, 60 ), 'text' => $text );
    }

    $other = array();
    foreach ( explode( "\n", $det->page_text( $html ) ) as $line ) {
        $line = trim( $line );
        if ( '' !== $line && ! isset( $seen[ $line ] ) ) {
            $other[ $line ] = true;
        }
    }

    $text  = $det->page_text( $html );
    $niche = isset( $meta['niche'] ) ? (string) $meta['niche'] : pb_fixture_niche( $text );

    return array(
        'template' => 'fixture',
        'blocks'   => $blocks,
        'other'    => implode( "\n", array_keys( $other ) ),
        'html'     => $html,
        'niche'    => $niche,
        'context'  => array(
            'affiliate_link' => isset( $meta['affiliate_link'] ) ? (string) $meta['affiliate_link'] : pb_fixture_affiliate( $dom, $page_host ),
            'page_url'       => $page_url,
            'product_name'   => isset( $meta['product_name'] ) ? (string) $meta['product_name'] : '',
            'language'       => isset( $meta['language'] ) ? (string) $meta['language'] : '',
        ),
        'note'     => isset( $meta['note'] ) ? (string) $meta['note'] : '',
    );
}

/** Loads the compliance classes when running outside WordPress. */
function pb_fixture_bootstrap() {
    if ( class_exists( 'PageBolt_Compliance_Evaluator' ) ) {
        return;
    }
    if ( ! defined( 'PAGEBOLT_TESTING' ) ) {
        define( 'PAGEBOLT_TESTING', true );
    }
    $root = dirname( __DIR__, 2 );
    foreach ( array( 'rules', 'terms', 'deterministic', 'blocks', 'score', 'cache', 'evaluator' ) as $part ) {
        require_once $root . '/includes/class-pagebolt-compliance-' . $part . '.php';
    }
}

/** True when running inside WordPress with the plugin loaded (wp eval-file). */
function pb_fixture_in_wordpress() {
    return function_exists( 'add_action' ) && class_exists( 'PageBolt_Compliance_AI' );
}

/** A stand-in for the AI layer when there is none: "no AI layer", not "not evaluated". */
function pb_fixture_no_ai() {
    return array(
        'ai_blocks' => function ( $payload ) {
            $out = array( 'blocks' => array() );
            foreach ( $payload as $p ) {
                $out['blocks'][ $p['id'] ] = array( 'evaluated' => true, 'results' => array() );
            }
            return $out;
        },
        'ai_page'   => function () {
            return array( 'blocks' => array( 'page' => array( 'evaluated' => true, 'results' => array() ) ) );
        },
    );
}
