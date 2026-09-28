<?php
/**
 * Renders all five frontend templates outside WordPress and checks the output.
 *
 * The templates are standalone documents — no `wp_head()`, no theme — so they
 * only need a handful of WordPress functions stubbed to run. That makes it
 * cheap to catch the failures that a syntax check cannot see: a fatal from an
 * undefined helper, an orphan heading over an empty field, a raw button colour
 * used as text, a font weight the page never downloads.
 *
 * Two passes per template:
 *
 *   FULL   every field filled — nothing may be missing from the page
 *   EMPTY  an imported page whose copy never arrived — nothing may be framed
 *
 * The EMPTY pass is the one that matters. `content_source = 'ai'` means the
 * defaults are replaced by a blank skeleton, so every template has to survive
 * a page where almost every string is ''.
 *
 * Usage:  php docs/tests/render-templates.php        (exit 1 on any failure)
 *         php docs/tests/render-templates.php --dump simple > /tmp/simple.html
 */

define( 'ABSPATH', '/' );
define( 'PAGEBOLT_PLUGIN_DIR', dirname( __DIR__, 2 ) . '/' );
define( 'PAGEBOLT_PLUGIN_URL', 'https://example.test/wp-content/plugins/page-bolt/' );

// --- WordPress stubs ---------------------------------------------------------

// Time constants the helpers use for transient TTLs.
define( 'MINUTE_IN_SECONDS', 60 );
define( 'HOUR_IN_SECONDS', 3600 );
define( 'DAY_IN_SECONDS', 86400 );

function add_action() {}
function register_post_type() {}
function esc_attr( $t ) { return htmlspecialchars( (string) $t, ENT_QUOTES, 'UTF-8' ); }
function esc_html( $t ) { return htmlspecialchars( (string) $t, ENT_QUOTES, 'UTF-8' ); }
function esc_url( $u ) { return htmlspecialchars( (string) $u, ENT_QUOTES, 'UTF-8' ); }
function wp_kses_post( $t ) { return $t; }
function wp_json_encode( $d ) { return json_encode( $d ); }
function sanitize_text_field( $t ) { return trim( strip_tags( (string) $t ) ); }
function is_wp_error( $t ) { return false; }
function is_ssl() { return true; }
function wp_parse_url( $u, $c = -1 ) { return parse_url( $u, $c ); }
function wp_remote_head( $u, $a = array() ) { return array(); }
function wp_remote_get( $u, $a = array() ) { return array(); }
function wp_remote_retrieve_header() { return ''; }
function wp_remote_retrieve_response_code() { return 200; }

// The frameable-URL probe must not hit the network from a test run: a primed
// transient is exactly how the template avoids the request in production too.
$GLOBALS['pb_transients'] = array();
function get_transient( $k ) { return $GLOBALS['pb_transients'][ $k ] ?? false; }
function set_transient( $k, $v, $t = 0 ) { $GLOBALS['pb_transients'][ $k ] = $v; return true; }
/**
 * Serves the fixture through the same door the template uses.
 *
 * `PageBolt_CPT::get_presell_meta()` reads one `_pagebolt_*` meta per field, so
 * feeding it here exercises the real reader — including the JSON decode of
 * `content` — instead of faking the class.
 */
function get_post_meta( $id, $key = '', $single = false ) {
    $short = str_replace( '_pagebolt_', '', $key );
    $meta  = $GLOBALS['pb_meta'] ?? array();

    if ( ! array_key_exists( $short, $meta ) ) {
        return '';
    }

    $value = $meta[ $short ];

    // `content` is stored as JSON in the database; the reader decodes it.
    return ( 'content' === $short && is_array( $value ) ) ? wp_json_encode( $value ) : $value;
}
function get_the_ID() { return 1; }

require PAGEBOLT_PLUGIN_DIR . 'includes/pagebolt-i18n.php';
require PAGEBOLT_PLUGIN_DIR . 'includes/class-pagebolt-cpt.php';
require PAGEBOLT_PLUGIN_DIR . 'includes/pagebolt-template-helpers.php';

// --- Fixtures ----------------------------------------------------------------

/** A page with every field an operator could fill. */
function pb_meta_full( $template ) {
    $content = PageBolt_CPT::get_template_defaults( $template );

    // The review has no defaults on purpose, so its full case is written here.
    if ( 'review' === $template ) {
        $content = array(
            'headline'        => 'NervoVive Review: Does It Actually Work?',
            'intro'           => "We spent three weeks with it.\nHere is what happened.",
            'methodology'     => 'We read the label, the studies it cites, and 40 buyer reports.',
            'target_audience' => 'Adults with occasional nerve discomfort.',
            'benefits'        => array( 'Calmer evenings', 'Better sleep', 'No stimulants' ),
            'pros'            => "Third-party tested\nClear label\n60-day guarantee",
            'cons'            => "Only sold online\nTakes 3 weeks to notice",
            'comparison'      => 'Cheaper per serving than the two brands we compared.',
            'price_guarantee' => "From \$49/bottle.\n60-day money-back guarantee.",
            'faq'             => "P: Is it safe? | R: Ask your doctor first.\nP: When does it ship? | R: Within two days.",
            'cta_text'        => 'Check Official Price',
            'disclosure'      => 'This page contains affiliate links.',
        );
    }

    return array(
        'product_name'   => 'NervoVive',
        'brand_name'     => 'NervoVive',
        'brand_logo'     => 'https://example.test/logo.png',
        'affiliate_link' => 'https://example.test/offer',
        'cta_text'       => 'Order Now',
        'main_image'     => 'https://example.test/bottle.jpg',
        'language'       => 'en',
        'color_bg'       => '#ffffff',
        'color_text'     => '#272727',
        'color_button'   => '#16a34a',
        'color_button_text' => '#ffffff',
        'content_source' => 'manual',
        'content'        => $content,
    );
}

/**
 * The realistic import: some fields filled, some not.
 *
 * This is the case the operator actually sees. A template that survives FULL
 * and EMPTY can still print a heading over nothing in between — a `Cons` card
 * with no list, a FAQ section with one blank entry.
 */
function pb_meta_partial( $template ) {
    $meta = pb_meta_full( $template );
    $meta['content_source'] = 'ai';

    $content = $meta['content'];
    if ( ! is_array( $content ) ) {
        return $meta;
    }

    // Blank every other top-level key, and every other key inside a section.
    $i = 0;
    foreach ( $content as $key => $value ) {
        if ( is_array( $value ) ) {
            $j = 0;
            foreach ( $value as $sub => $inner ) {
                if ( 0 === $j % 2 && ! is_array( $inner ) ) {
                    $content[ $key ][ $sub ] = '';
                }
                $j++;
            }
        } elseif ( 0 === $i % 2 ) {
            $content[ $key ] = '';
        }
        $i++;
    }

    $meta['content'] = $content;
    return $meta;
}

/** An imported page whose copy never arrived: every string blank. */
function pb_meta_empty( $template ) {
    $meta = pb_meta_full( $template );

    $meta['content_source'] = 'ai';
    $meta['content']        = array();
    $meta['brand_logo']     = '';
    $meta['main_image']     = '';
    $meta['cta_text']       = '';

    return $meta;
}

// --- Harness -----------------------------------------------------------------

$GLOBALS['pb_meta'] = array();

function pb_render( $template, $meta ) {
    $GLOBALS['pb_meta'] = $meta;

    ob_start();
    try {
        include PAGEBOLT_PLUGIN_DIR . 'public/templates/template-' . $template . '.php';
    } catch ( Throwable $e ) {
        ob_end_clean();
        return array( 'html' => '', 'error' => get_class( $e ) . ': ' . $e->getMessage() );
    }

    return array( 'html' => ob_get_clean(), 'error' => '' );
}

// --- Checks ------------------------------------------------------------------

$failures = array();
$checked  = 0;

function pb_check( $template, $case, $label, $ok, &$failures ) {
    global $checked;
    $checked++;
    if ( ! $ok ) {
        $failures[] = sprintf( '%s / %s: %s', $template, $case, $label );
    }
}

$templates = array( 'simple', 'robust', 'cookie', 'age', 'review' );

// --dump <template> [full|partial|empty] prints one rendered page and exits.
$argv_dump = array_search( '--dump', $argv ?? array(), true );
if ( false !== $argv_dump && isset( $argv[ $argv_dump + 1 ] ) ) {
    $t    = $argv[ $argv_dump + 1 ];
    $case = $argv[ $argv_dump + 2 ] ?? 'full';
    $fn   = 'pb_meta_' . ( in_array( $case, array( 'full', 'partial', 'empty' ), true ) ? $case : 'full' );
    $r    = pb_render( $t, $fn( $t ) );
    echo $r['error'] ? $r['error'] . "\n" : $r['html'];
    exit( $r['error'] ? 1 : 0 );
}

foreach ( $templates as $template ) {
    $cases = array(
        'full'    => pb_meta_full( $template ),
        'partial' => pb_meta_partial( $template ),
        'empty'   => pb_meta_empty( $template ),
    );

    foreach ( $cases as $case => $meta ) {
        $result = pb_render( $template, $meta );
        $html   = $result['html'];

        // 1. It rendered at all.
        pb_check( $template, $case, 'renderizou sem erro fatal: ' . $result['error'], '' === $result['error'], $failures );
        if ( '' !== $result['error'] ) {
            continue;
        }

        // 2. It is a complete HTML document.
        pb_check( $template, $case, 'tem <!DOCTYPE html>', false !== stripos( $html, '<!DOCTYPE html>' ), $failures );
        pb_check( $template, $case, 'fecha </html>', false !== stripos( $html, '</html>' ), $failures );
        pb_check( $template, $case, 'declara lang', (bool) preg_match( '/<html[^>]+lang="[a-z-]+"/i', $html ), $failures );
        pb_check( $template, $case, 'declara dir', (bool) preg_match( '/<html[^>]+dir="(ltr|rtl)"/i', $html ), $failures );

        // 3. The page must not borrow the client site's favicon.
        //
        // Only when there is an icon to declare: `pagebolt_favicon_tag()` goes
        // `_pagebolt_favicon` -> `brand_logo` -> nothing, and the EMPTY case
        // deliberately has neither. See the note in the summary — a page with
        // no icon at all still falls back to the WordPress site's favicon.
        if ( ! empty( $meta['favicon'] ) || ! empty( $meta['brand_logo'] ) ) {
            pb_check( $template, $case, 'declara favicon', false !== stripos( $html, 'rel="icon"' ) || false !== stripos( $html, "rel='icon'" ), $failures );
        }

        // 4. Every font weight the CSS uses must be in the Google Fonts URL, or
        //    the browser synthesises it and the text looks wrong.
        if ( preg_match( '/family=Quicksand:wght@([0-9;]+)/', $html, $m ) ) {
            $loaded = explode( ';', $m[1] );
            preg_match_all( '/font-weight:\s*(\d{3})/', $html, $uses );
            $missing = array_diff( array_unique( $uses[1] ), $loaded );
            pb_check(
                $template,
                $case,
                'pesos de fonte usados mas não baixados: ' . implode( ',', $missing ),
                empty( $missing ),
                $failures
            );
        }

        // 5. No orphan frame: a heading or a link with nothing inside it.
        pb_check( $template, $case, 'sem heading vazio', ! preg_match( '/<h[1-6][^>]*>\s*<\/h[1-6]>/', $html ), $failures );
        pb_check( $template, $case, 'sem link vazio', ! preg_match( '/<a\b[^>]*>\s*<\/a>/', $html ), $failures );
        pb_check( $template, $case, 'sem <img src="">', ! preg_match( '/<img[^>]+src=""/', $html ), $failures );

        // 6. No unrendered PHP and no leaked placeholder.
        pb_check( $template, $case, 'sem PHP não processado', false === strpos( $html, '<?php' ), $failures );
        pb_check( $template, $case, 'sem Array vazado', false === strpos( $html, 'Array' ), $failures );

        // 7. The CTA has to point somewhere real.
        if ( 'full' !== $case ) {
            pb_check( $template, $case, 'CTA aponta para o affiliate_link', false !== strpos( $html, 'https://example.test/offer' ), $failures );
        }

        // 8. The sample copy must never reach an imported page.
        //
        // Only the EMPTY case: PARTIAL is built BY BLANKING the defaults, so the
        // half that survives still says ProDentim — that is the fixture, not a leak.
        if ( 'empty' === $case ) {
            pb_check( $template, $case, 'sem copy de exemplo (ProDentim)', false === stripos( $html, 'ProDentim' ), $failures );
        }
    }
}

// --- Report ------------------------------------------------------------------

echo "\n";
if ( empty( $failures ) ) {
    printf( "OK — %d verificações nos %d templates (full + partial + empty)\n", $checked, count( $templates ) );
    exit( 0 );
}

printf( "FALHOU — %d de %d verificações\n\n", count( $failures ), $checked );
foreach ( $failures as $f ) {
    echo '  - ' . $f . "\n";
}
echo "\n";
exit( 1 );
