<?php
/**
 * Renders every frontend template outside WordPress and checks the output.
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
 *         php docs/tests/render-templates.php --dump robust-v2 full --design   (v2 in its own colours)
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
// Enough of wp_kses for the v2 inline allowlist: tags outside it are stripped,
// attributes on the allowed ones are dropped.
function wp_kses( $t, $allowed ) {
    $tags = '<' . implode( '><', array_keys( $allowed ) ) . '>';
    return preg_replace( '/<(\w+)\s[^>]*>/', '<$1>', strip_tags( (string) $t, $tags ) );
}
function wp_strip_all_tags( $t ) { return trim( strip_tags( (string) $t ) ); }
function get_post_modified_time( $f = 'U', $gmt = false, $post = null ) { return 1773446400; } // 2026-03-14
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
// Options: only the advertiser data is read by the templates. Tests pass it
// as JSON in PB_ADVERTISER (tests/compliance-deterministic.php does).
function get_option( $k, $d = false ) {
    if ( 'pagebolt_advertiser' === $k && getenv( 'PB_ADVERTISER' ) ) {
        return json_decode( getenv( 'PB_ADVERTISER' ), true );
    }
    return $d;
}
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
require PAGEBOLT_PLUGIN_DIR . 'includes/class-pagebolt-templates-v2.php';
require PAGEBOLT_PLUGIN_DIR . 'includes/class-pagebolt-cpt.php';
require PAGEBOLT_PLUGIN_DIR . 'includes/pagebolt-template-helpers.php';
require PAGEBOLT_PLUGIN_DIR . 'includes/class-pagebolt-utm.php';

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
            'guarantee_days'  => 60,
            'guarantee_text'  => 'Full refund within 60 days, empty bottles included.',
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

$templates = array_merge( array( 'simple', 'robust', 'cookie', 'age', 'review' ), PageBolt_Templates_V2::ids() );

// --dump <template> [full|partial|empty] prints one rendered page and exits.
$argv_dump = array_search( '--dump', $argv ?? array(), true );
if ( false !== $argv_dump && isset( $argv[ $argv_dump + 1 ] ) ) {
    $t    = $argv[ $argv_dump + 1 ];
    $case = $argv[ $argv_dump + 2 ] ?? 'full';
    $fn   = 'pb_meta_' . ( in_array( $case, array( 'full', 'partial', 'empty' ), true ) ? $case : 'full' );
    $meta = $fn( $t );
    // --design: drop the fixture's colours so a v2 page renders in the colours
    // it was designed in — the way to compare it with docs/paginas-v2.
    if ( in_array( '--design', $argv, true ) ) {
        unset( $meta['color_button'], $meta['color_button_text'], $meta['color_text'], $meta['color_bg'] );
    }
    $r    = pb_render( $t, $meta );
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

// --- CTA plan ----------------------------------------------------------------
//
// Every subset of the robust page's optional sections, planned around the
// fixed buttons (hero, both pricing tables): no two neighbours may share a
// format. Exhaustive on purpose — a rule that holds for the full page and
// breaks when the operator switches two sections off is the likely bug.

$robust_order = array( 'hero', 'problem', 'solution', 'trust', 'ingredients', 'checklist', 'bonuses', 'testimonials', 'pricing', 'guarantee', 'faq', 'pricing_end', 'references' );
$fixed        = array( 'hero' => 'button', 'pricing' => 'button', 'pricing_end' => 'button' );
$optional     = array_values( array_diff( $robust_order, array_keys( $fixed ) ) );
$plan_bad     = 0;

for ( $mask = 0; $mask < ( 1 << count( $optional ) ); $mask++ ) {
    foreach ( array( true, false ) as $with_pricing ) {
        $slots = array();
        foreach ( $robust_order as $key ) {
            if ( isset( $fixed[ $key ] ) ) {
                if ( 'hero' === $key || $with_pricing ) {
                    $slots[ $key ] = 'button';
                }
                continue;
            }
            if ( $mask & ( 1 << array_search( $key, $optional, true ) ) ) {
                $slots[ $key ] = null;
            }
        }

        $plan   = pagebolt_cta_plan( $slots );
        $keys   = array_keys( $plan );
        $checked++;
        for ( $i = 1; $i < count( $keys ); $i++ ) {
            // Two fixed buttons side by side (hero straight into pricing) are
            // the template's own structure, not a choice the plan made.
            if ( isset( $fixed[ $keys[ $i ] ] ) && isset( $fixed[ $keys[ $i - 1 ] ] ) ) {
                continue;
            }
            if ( $plan[ $keys[ $i ] ] === $plan[ $keys[ $i - 1 ] ] ) {
                $plan_bad++;
                break;
            }
        }
    }
}
if ( $plan_bad ) {
    $failures[] = sprintf( 'cta plan: %d combinações de seções com formato repetido entre vizinhos', $plan_bad );
}

// --- Targeted checks ----------------------------------------------------------

/** One extra assertion against one rendered page. */
function pb_expect( $label, $html, $ok, &$failures ) {
    global $checked;
    $checked++;
    if ( ! $ok ) {
        $failures[] = $label;
    }
}

// Every format reaches the full robust and review pages.
foreach ( array( 'robust', 'review' ) as $template ) {
    $html = pb_render( $template, pb_meta_full( $template ) )['html'];
    foreach ( array( 'link', 'accent', 'button' ) as $format ) {
        pb_expect( "$template / full: CTA no formato $format", $html, false !== strpos( $html, 'pb-cta--' . $format ), $failures );
    }
    pb_expect( "$template / full: script de repasse de tracking", $html, false !== strpos( $html, '"utm_source"' ), $failures );
    pb_expect( "$template / full: CTAs marcados com data-pb-cta", $html, substr_count( $html, 'data-pb-cta' ) >= 4, $failures );
}

// Review: the guarantee seal prints the source's own window...
$html = pb_render( 'review', pb_meta_full( 'review' ) )['html'];
pb_expect( 'review: selo com o prazo extraído (60)', $html, (bool) preg_match( '/class="pb-seal-number"[^>]*>60</', $html ), $failures );
pb_expect( 'review: selo é SVG embutido', $html, false !== strpos( $html, '<svg class="pb-seal"' ), $failures );
pb_expect( 'review: imagem principal antes dos benefícios', $html, strpos( $html, 'pb-rv-figure' ) < strpos( $html, 'pb-rv-benefits' ), $failures );

// ...and without one it says "guaranteed" without inventing a number.
$meta = pb_meta_full( 'review' );
$meta['content']['guarantee_days'] = 0;
$html = pb_render( 'review', $meta )['html'];
pb_expect( 'review: sem prazo, selo genérico sem número', $html, false !== strpos( $html, 'class="pb-seal-check"' ) && false === strpos( $html, 'class="pb-seal-number"' ), $failures );

// No window and no text: the source offered no guarantee, so no section.
$meta['content']['guarantee_text'] = '';
$html = pb_render( 'review', $meta )['html'];
pb_expect( 'review: sem garantia na origem, sem seção', $html, false === strpos( $html, '<svg class="pb-seal"' ), $failures );

// Robust in German: the menu follows the page, not WordPress.
$meta = pb_meta_full( 'robust' );
$meta['language'] = 'de';
$html = pb_render( 'robust', $meta )['html'];
pb_expect( 'robust de: menu em alemão', $html, false !== strpos( $html, '>Inhaltsstoffe<' ) && false !== strpos( $html, '>Über NervoVive<' ), $failures );
pb_expect( 'robust de: nada de "Ingredientes"/"Sobre" no menu', $html, false === strpos( $html, '>Ingredientes<' ) && false === strpos( $html, '>Sobre NervoVive<' ), $failures );
pb_expect( 'robust de: rótulo de bônus traduzido', $html, false !== strpos( $html, 'Bonus #1' ) && false === strpos( $html, 'Bônus #' ), $failures );

// One testimonial is centred, not pinned to the left of an empty grid.
$meta = pb_meta_full( 'robust' );
$meta['content']['testimonials']['items'] = array_slice( $meta['content']['testimonials']['items'], 0, 1 );
$html = pb_render( 'robust', $meta )['html'];
pb_expect( 'robust: depoimento único com is-cols-1', $html, false !== strpos( $html, 'pagebolt-testimonials-grid is-cols-1' ), $failures );

// The trust photo is no longer cut into a circle.
pb_expect( 'robust: imagem de especialista sem border-radius 50%', $html, ! preg_match( '/\.pagebolt-trust img\s*\{[^}]*border-radius:\s*50%/', $html ), $failures );

// Passthrough off means no script.
$meta = pb_meta_full( 'age' );
$meta['utm_passthrough'] = 'off';
$html = pb_render( 'age', $meta )['html'];
pb_expect( 'age: utm_passthrough=off não imprime o script', $html, false === strpos( $html, '"utm_source"' ), $failures );
$html = pb_render( 'age', pb_meta_full( 'age' ) )['html'];
pb_expect( 'age: CTA no modal em formato link e destaque', $html, false !== strpos( $html, 'pb-cta--link' ) && false !== strpos( $html, 'pb-cta--accent' ), $failures );

// --- v2: every field reaches the page --------------------------------------
//
// The v2 templates declare their fields once, in PageBolt_Templates_V2. Each
// field gets a unique marker here; a marker missing from the rendered page is
// a field the operator can edit and the visitor never sees. Then each section
// is switched off on its own, and its markers must disappear with it.

/** Content where every field holds a unique marker; returns [content, marker => path]. */
function pb_v2_marked( $template ) {
    $content = array();
    $markers = array();
    $n       = 0;

    $value = function ( $field, $path ) use ( &$n, &$markers ) {
        if ( 'select' === $field['type'] ) {
            // A select's value is a choice, not copy: pick the non-default one
            // so the option's effect is exercised, but do not expect it as text.
            $keys = array_keys( $field['options'] );
            return end( $keys );
        }
        $n++;
        $marker = 'PBX' . $n . 'Z';
        $markers[ $marker ] = $path;
        return in_array( $field['type'], array( 'image', 'url' ), true ) ? 'https://t.test/' . $marker . '.png' : $marker;
    };

    foreach ( PageBolt_Templates_V2::spec( $template ) as $section ) {
        foreach ( $section['fields'] as $field ) {
            $path = $section['name'] . '.' . $field['key'];
            if ( 'repeat' === $field['type'] ) {
                $rows = array();
                for ( $i = 0; $i < 2; $i++ ) {
                    $row = array();
                    foreach ( $field['fields'] as $sub ) {
                        $row[ $sub['key'] ] = $value( $sub, $path . '[' . $i . '].' . $sub['key'] );
                    }
                    $rows[] = $row;
                }
                $content[ $section['name'] ][ $field['key'] ] = $rows;
            } else {
                $content[ $section['name'] ][ $field['key'] ] = $value( $field, $path );
            }
        }
    }

    // Flags: a marker is not a country code; a real one keeps the flag path honest.
    if ( 'flags-v2' === $template ) {
        foreach ( $content['countries']['items'] as $i => $row ) {
            $content['countries']['items'][ $i ]['country'] = 0 === $i ? 'BR' : 'DE';
        }
    }

    return array( $content, $markers );
}

/**
 * Markers that legitimately outlive their own section, because another
 * section reuses the data: the robust repeat block prints the offer's
 * packages, and the cookie modal's × reuses the notice's close label.
 */
$pb_v2_shared = array(
    'robust-v2' => array( 'offer.packs', 'offer.payments', 'offer.secure' ),
    'cookie-v2' => array( 'cookie.close_label' ),
);

foreach ( PageBolt_Templates_V2::ids() as $template ) {
    list( $content, $markers ) = pb_v2_marked( $template );

    $meta            = pb_meta_full( $template );
    $meta['content'] = $content;
    // The <title> is computed from fields, so it is not evidence that a field
    // reached the page body — or that a switched-off section is gone.
    $strip_title     = function ( $html ) {
        return preg_replace( '/<title>.*?<\/title>/s', '', $html );
    };
    $html            = $strip_title( pb_render( $template, $meta )['html'] );

    $missing = array();
    foreach ( $markers as $marker => $path ) {
        if ( false === strpos( $html, $marker ) ) {
            $missing[] = $path;
        }
    }
    pb_expect( "$template: todo campo da spec aparece na página — faltou: " . implode( ', ', $missing ), $html, empty( $missing ), $failures );
    pb_expect( "$template: sem heading vazio com tudo preenchido", $html, ! preg_match( '/<h[1-6][^>]*>\s*<\/h[1-6]>/', $html ), $failures );

    // Each section off on its own takes its markers with it.
    foreach ( PageBolt_Templates_V2::spec( $template ) as $section ) {
        $meta['content']                     = $content;
        $meta['content']['sections_enabled'] = array( $section['name'] => false );
        $off                                 = $strip_title( pb_render( $template, $meta )['html'] );

        $leaked = array();
        foreach ( $markers as $marker => $path ) {
            if ( 0 !== strpos( $path, $section['name'] . '.' ) || false === strpos( $off, $marker ) ) {
                continue;
            }
            $shared = false;
            foreach ( $pb_v2_shared[ $template ] ?? array() as $prefix ) {
                if ( 0 === strpos( $path, $prefix ) ) {
                    $shared = true;
                }
            }
            if ( ! $shared ) {
                $leaked[] = $path;
            }
        }
        pb_expect( "$template: seção {$section['name']} desligada some da página — vazou: " . implode( ', ', $leaked ), $off, empty( $leaked ), $failures );
    }

    // Every offer link carries the tracking hook.
    $full = pb_render( $template, pb_meta_full( $template ) )['html'];
    preg_match_all( '/<a\b[^>]*href="https:\/\/example\.test\/offer"[^>]*>/', $full, $offer_links );
    $untracked = array_filter( $offer_links[0], function ( $tag ) {
        return false === strpos( $tag, 'data-pb-cta' );
    } );
    pb_expect( "$template / full: todo link da oferta tem data-pb-cta", $full, ! empty( $offer_links[0] ) && empty( $untracked ), $failures );
    pb_expect( "$template / full: {year} substituído", $full, false === strpos( $full, '{year}' ), $failures );
    pb_expect( "$template / full: script de repasse de tracking", $full, false !== strpos( $full, '"utm_source"' ), $failures );
}

// v2 + AI: a page generated by the backend (schemas/spec.ts) carries every
// field except images and links. It must show all of the generated text, none
// of the MemoHoney sample copy, and the step-4 main image wherever an image
// field was left to it.
foreach ( PageBolt_Templates_V2::ids() as $template ) {
    $content = array();
    $markers = array();
    $n       = 0;
    $text    = function ( $field ) use ( &$n, &$markers ) {
        if ( 'select' === $field['type'] ) {
            $keys = array_keys( $field['options'] );
            return end( $keys );
        }
        $n++;
        $markers[] = 'AIX' . $n . 'Z';
        return 'AIX' . $n . 'Z';
    };

    foreach ( PageBolt_Templates_V2::spec( $template ) as $section ) {
        $content[ $section['name'] ] = array();
        foreach ( $section['fields'] as $field ) {
            if ( in_array( $field['type'], array( 'image', 'url' ), true ) ) {
                continue; // never generated
            }
            if ( 'repeat' === $field['type'] ) {
                $row = array();
                foreach ( $field['fields'] as $sub ) {
                    if ( ! in_array( $sub['type'], array( 'image', 'url' ), true ) ) {
                        $row[ $sub['key'] ] = $text( $sub );
                    }
                }
                $content[ $section['name'] ][ $field['key'] ] = $row ? array( $row ) : array();
                continue;
            }
            $content[ $section['name'] ][ $field['key'] ] = $text( $field );
        }
    }
    if ( 'flags-v2' === $template ) {
        $content['countries']['items'][0]['country'] = 'BR';
    }

    $meta                   = pb_meta_full( $template );
    $meta['content']        = $content;
    $meta['content_source'] = 'ai';
    $meta['main_image']     = 'https://example.test/ai-main.jpg';
    $html                   = preg_replace( '/<title>.*?<\/title>/s', '', pb_render( $template, $meta )['html'] );

    $missing = array_filter( $markers, function ( $m ) use ( $html ) {
        return false === strpos( $html, $m );
    } );
    pb_expect( "$template / IA: todo texto gerado aparece — faltaram " . count( $missing ), $html, empty( $missing ), $failures );

    // The sample copy is MemoHoney; nothing of it may survive on an AI page.
    pb_expect( "$template / IA: sem copy de exemplo (MemoHoney)", $html, false === stripos( preg_replace( '/<style>.*?<\/style>|<script>.*?<\/script>/s', '', $html ), 'memohoney' ), $failures );
    pb_expect( "$template / IA: imagens caem na imagem principal", $html, false !== strpos( $html, 'https://example.test/ai-main.jpg' ) && false === strpos( $html, 'placeholder-product.svg' ), $failures );
    pb_expect( "$template / IA: links gerados apontam para a oferta", $html, false !== strpos( $html, 'href="https://example.test/offer"' ), $failures );
}

// v2: an image left empty falls back to the main image, then to the placeholder.
$meta = pb_meta_empty( 'robust-v2' );
$html = pb_render( 'robust-v2', $meta )['html'];
pb_expect( 'robust-v2 / empty: imagem cai no placeholder', $html, false !== strpos( $html, 'assets/images/placeholder-product.svg' ), $failures );
$meta['main_image'] = 'https://example.test/main.jpg';
$html = pb_render( 'robust-v2', $meta )['html'];
pb_expect( 'robust-v2: imagem vazia usa a imagem principal do passo 4', $html, false !== strpos( $html, 'https://example.test/main.jpg' ) && false === strpos( $html, 'placeholder-product.svg' ), $failures );

// v2 dates: {date} and the article date follow the page language.
$meta = pb_meta_full( 'review-editorial-v2' );
$html = pb_render( 'review-editorial-v2', $meta )['html'];
pb_expect( 'review-editorial-v2: data automática em inglês', $html, false !== strpos( $html, 'March 14, 2026' ), $failures );
$meta['language'] = 'pt-BR';
$html = pb_render( 'review-editorial-v2', $meta )['html'];
pb_expect( 'review-editorial-v2: data automática em português', $html, false !== strpos( $html, '14 de março de 2026' ), $failures );

// Quiz: N questions make N+1 steps, and the last answer lands on the result.
$meta = pb_meta_full( 'quiz-v2' );
$html = pb_render( 'quiz-v2', $meta )['html'];
pb_expect( 'quiz-v2: 3 perguntas → resultado em step-4', $html, false !== strpos( $html, 'id="step-4"' ) && false === strpos( $html, 'id="step-5"' ) && false !== strpos( $html, 'data-next="4"' ), $failures );
$meta['content']['quiz']['questions'] = array();
$html = pb_render( 'quiz-v2', $meta )['html'];
pb_expect( 'quiz-v2: sem perguntas, o resultado já abre ativo', $html, false !== strpos( $html, 'step result is-active' ), $failures );

// Flags: each row's own link wins over the affiliate link; the flag comes from the plugin.
$meta = pb_meta_full( 'flags-v2' );
$meta['content']['countries']['items'][1]['url'] = 'https://example.test/uk-offer';
$html = pb_render( 'flags-v2', $meta )['html'];
pb_expect( 'flags-v2: link próprio do país', $html, false !== strpos( $html, 'href="https://example.test/uk-offer"' ), $failures );
pb_expect( 'flags-v2: bandeira do plugin', $html, false !== strpos( $html, 'public/flags/gb.svg' ), $failures );
foreach ( array_keys( PageBolt_Templates_V2::flag_countries() ) as $cc ) {
    pb_expect( "flags-v2: existe public/flags/" . strtolower( $cc ) . '.svg', '', is_readable( PAGEBOLT_PLUGIN_DIR . 'public/flags/' . strtolower( $cc ) . '.svg' ), $failures );
}

// Review editorial: the ring follows the typed score.
$meta = pb_meta_full( 'review-editorial-v2' );
$meta['content']['scorecard']['score'] = '5';
$html = pb_render( 'review-editorial-v2', $meta )['html'];
pb_expect( 'review-editorial-v2: anel com 5/10 → 180deg', $html, false !== strpos( $html, '--ring-target: 180deg' ), $failures );

// Colours: a dark page gets light headings, not the dark brand colour.
$meta = pb_meta_full( 'robust-v2' );
$meta['color_background'] = '#0b0b0b';
$meta['color_text']       = '#f1f1f1';
$html = pb_render( 'robust-v2', $meta )['html'];
// The bridge comes after variables.css, so the LAST declaration is the live one.
preg_match_all( '/--color-primary: (#[0-9a-f]{6});/', $html, $m );
$primary = end( $m[1] );
pb_expect( 'robust-v2 escuro: título legível sobre o card (≥4.5:1)', $html, $primary && pagebolt_contrast_ratio( $primary, pagebolt_theme_palette( $meta )['surface'] ) >= 4.5, $failures );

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
