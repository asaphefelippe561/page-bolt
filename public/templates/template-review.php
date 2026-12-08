<?php
/**
 * Review / Advertorial template.
 *
 * The odd one of the five: its content is FLAT. There are no sections, no
 * `sections_enabled` toggles and no repeatable groups — the wizard writes
 * `content_<key>` and the generator answers with the twelve keys in
 * docs/schema-review.md. So there is no `pagebolt_section_on()` here; a field
 * renders when it has something in it, and disappears when it does not.
 *
 * The lists arrive as TEXT, because the wizard holds them in textareas: `pros`
 * and `cons` are one item per line, `faq` is `P: question | R: answer` per
 * line. They can also arrive as real arrays when the import populates the page
 * without a round trip through the form, so both shapes are accepted.
 *
 * An advertorial only works while the reader believes it. That is why an empty
 * `cons` prints nothing at all rather than a heading with no drawbacks under
 * it — a review with an empty Cons column reads as an ad, which is worse than
 * a review with no Cons column.
 *
 * Every section closes on a CTA, and the format rotates (link in a sentence,
 * accent line, button) so neighbours never repeat — see pagebolt_cta_plan().
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

$post_id        = get_the_ID();
$meta           = PageBolt_CPT::get_presell_meta( $post_id );
$language       = $meta['language'] ?: 'en';
$product_name   = $meta['product_name'] ?: pagebolt_ui_string( 'product', $language );
$affiliate_link = $meta['affiliate_link'] ?: '#';
$brand_name     = $meta['brand_name'] ?: $product_name;
$brand_logo     = $meta['brand_logo'] ?: '';
// The wizard's Step 2 "main image". No placeholder: a review with no product
// shot prints no frame for one.
$main_image     = $meta['main_image'] ?: '';
$cta_fallback   = $meta['cta_text'] ?: pagebolt_ui_string( 'buy_now', $language );

// Same colour contract as the other four templates: the background drives the
// neutral surfaces, and the button colour is the page's one brand colour.
$palette = pagebolt_theme_palette( $meta, '#272727' );
$accent  = pagebolt_accent_set( $meta, $palette, '#16a34a' );

$content = pagebolt_merge_content( $meta, 'review' );

/**
 * One item per line, from either a textarea string or a real array.
 *
 * Blank lines are dropped: a trailing newline in the textarea must not become
 * an empty bullet on the page.
 */
$as_lines = function ( $value ) {
    if ( is_array( $value ) ) {
        $items = $value;
    } elseif ( is_string( $value ) && '' !== trim( $value ) ) {
        $items = preg_split( '/\r\n|\r|\n/', $value );
    } else {
        return array();
    }

    $out = array();
    foreach ( $items as $item ) {
        if ( is_array( $item ) ) {
            continue;
        }
        $item = trim( (string) $item );
        if ( '' !== $item ) {
            $out[] = $item;
        }
    }

    return $out;
};

/**
 * FAQ entries, from either the wizard's one-line format or the raw array.
 *
 * The separators are the ones the field's own placeholder documents. A line
 * that carries no separator is still worth printing, so it becomes a question
 * with no answer rather than being thrown away.
 */
$as_faq = function ( $value ) use ( $as_lines ) {
    $out = array();

    if ( is_array( $value ) ) {
        foreach ( $value as $entry ) {
            if ( ! is_array( $entry ) ) {
                continue;
            }
            $q = isset( $entry['question'] ) ? trim( (string) $entry['question'] ) : '';
            $a = isset( $entry['answer'] ) ? trim( (string) $entry['answer'] ) : '';
            if ( '' !== $q || '' !== $a ) {
                $out[] = array( 'q' => $q, 'a' => $a );
            }
        }
        return $out;
    }

    foreach ( $as_lines( $value ) as $line ) {
        // `P: question | R: answer`, with the prefixes optional.
        $parts = preg_split( '/\s*\|\s*(?:R:|A:)\s*/iu', $line, 2 );
        $q     = preg_replace( '/^\s*(?:P:|Q:)\s*/iu', '', $parts[0] );
        $a     = isset( $parts[1] ) ? $parts[1] : '';

        $q = trim( $q );
        $a = trim( $a );

        if ( '' !== $q || '' !== $a ) {
            $out[] = array( 'q' => $q, 'a' => $a );
        }
    }

    return $out;
};

$headline    = isset( $content['headline'] ) ? trim( (string) $content['headline'] ) : '';
$intro       = isset( $content['intro'] ) ? trim( (string) $content['intro'] ) : '';
$methodology = isset( $content['methodology'] ) ? trim( (string) $content['methodology'] ) : '';
$audience    = isset( $content['target_audience'] ) ? trim( (string) $content['target_audience'] ) : '';
$comparison  = isset( $content['comparison'] ) ? trim( (string) $content['comparison'] ) : '';
$price_guar  = isset( $content['price_guarantee'] ) ? trim( (string) $content['price_guarantee'] ) : '';
$disclosure  = isset( $content['disclosure'] ) ? trim( (string) $content['disclosure'] ) : '';

$benefits = $as_lines( isset( $content['benefits'] ) ? $content['benefits'] : array() );
$pros     = $as_lines( isset( $content['pros'] ) ? $content['pros'] : array() );
$cons     = $as_lines( isset( $content['cons'] ) ? $content['cons'] : array() );
$faq      = $as_faq( isset( $content['faq'] ) ? $content['faq'] : array() );

// The CTA is structural — it is the only thing the page is for — so it falls
// back to the page's own button text before the translated default.
$cta_text = isset( $content['cta_text'] ) ? trim( (string) $content['cta_text'] ) : '';
$cta_text = $cta_text ?: $cta_fallback;

// The title has to say something even on a page whose headline never arrived.
$page_title = $headline ?: $product_name;

$has_verdict = ( '' !== $price_guar );

// Guarantee. The window in days is copied off the source page by the brief —
// the copy call never writes it — so the seal can print it as a fact. No
// window and no text means the source offered no guarantee, and the section
// is left out rather than promising one the advertiser never made.
$guarantee_days = isset( $content['guarantee_days'] ) ? max( 0, (int) $content['guarantee_days'] ) : 0;
$guarantee_text = isset( $content['guarantee_text'] ) ? trim( (string) $content['guarantee_text'] ) : '';
if ( '' === $guarantee_text && $guarantee_days ) {
    $guarantee_text = sprintf( pagebolt_ui_string( 'guarantee_body_days', $language ), $guarantee_days );
}
$has_guarantee = ( '' !== $guarantee_text );

// One CTA per section, in a format that changes from one section to the next
// (see pagebolt_cta_plan). Only the sections that render are listed; the
// closing CTA block keeps its button, and its neighbours plan around it.
$cta_plan = pagebolt_cta_plan( array_filter( array(
    'article'     => ( $headline || $intro ) ? null : false,
    'methodology' => $methodology ? null : false,
    'audience'    => $audience ? null : false,
    'benefits'    => ! empty( $benefits ) ? null : false,
    'verdict'     => ( ! empty( $pros ) || ! empty( $cons ) ) ? null : false,
    'comparison'  => $comparison ? null : false,
    'price'       => $has_verdict ? null : false,
    'guarantee'   => $has_guarantee ? null : false,
    'cta'         => 'button',
    'faq'         => ! empty( $faq ) ? null : false,
), function ( $slot ) {
    return false !== $slot;
} ) );

$cta_args = array(
    'link'         => $affiliate_link,
    'language'     => $language,
    'button_text'  => $cta_text,
    'button_class' => 'pb-rv-cta',
);
$section_cta = function ( $section ) use ( $cta_plan, $cta_args ) {
    if ( isset( $cta_plan[ $section ] ) ) {
        pagebolt_cta( $cta_plan[ $section ], $cta_args );
    }
};
?>
<!DOCTYPE html>
<html lang="<?php echo esc_attr( $language ); ?>" dir="<?php echo esc_attr( pagebolt_text_direction( $language ) ); ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?php echo esc_html( $page_title ); ?></title>
<meta name="robots" content="noindex, nofollow">
<?php pagebolt_favicon_tag( $meta ); ?>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Quicksand:wght@400;600;700&display=swap" rel="stylesheet">
<style>
:root {
    --color-accent: <?php echo esc_attr( $accent['accent'] ); ?>;
    --color-accent-ink: <?php echo esc_attr( $accent['ink'] ); ?>;
    --color-accent-ink-strong: <?php echo esc_attr( $accent['ink_strong'] ); ?>;
    --color-accent-soft: <?php echo esc_attr( $accent['soft'] ); ?>;
    --color-accent-dark: <?php echo esc_attr( $accent['dark'] ); ?>;
    --color-on-accent: <?php echo esc_attr( $accent['on_accent'] ); ?>;
    --color-bg: <?php echo esc_attr( $palette['bg'] ); ?>;
    --color-band: <?php echo esc_attr( $palette['surface_alt'] ); ?>;
    --color-surface: <?php echo esc_attr( $palette['surface'] ); ?>;
    --color-border: <?php echo esc_attr( $palette['border'] ); ?>;
    --color-text: <?php echo esc_attr( $palette['text'] ); ?>;
    --color-muted: <?php echo esc_attr( $palette['muted'] ); ?>;
    --font-family-main: 'Quicksand', Roboto, 'Helvetica Neue', Arial, sans-serif;
}
*, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
body {
    font-family: var(--font-family-main);
    font-size: 1.0625rem;
    line-height: 1.65;
    color: var(--color-text);
    background: var(--color-bg);
    -webkit-font-smoothing: antialiased;
}
img { max-width: 100%; height: auto; display: block; }

.pb-rv-wrap { max-width: 760px; margin: 0 auto; }
.pb-rv-inner { padding: 0 20px; }

/* Alternating shade, applied from PHP so disabled sections never shift it. */
.pagebolt-band { background: var(--color-band); }

/* --- Masthead ----------------------------------------------------------- */
.pb-rv-masthead {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 16px;
    flex-wrap: wrap;
    padding: 18px 20px;
    border-bottom: 1px solid var(--color-border);
}
.pb-rv-logo { max-height: 38px; width: auto; }
.pb-rv-brand {
    font-size: 1.125rem;
    font-weight: 700;
    letter-spacing: -0.01em;
}
.pb-rv-tag {
    font-size: 0.6875rem;
    text-transform: uppercase;
    letter-spacing: 0.08em;
    font-weight: 600;
    color: var(--color-muted);
}

/* --- Article ------------------------------------------------------------ */
.pb-rv-article { padding: 34px 0 10px; }
.pb-rv-headline {
    font-size: clamp(1.75rem, 5vw, 2.5rem);
    line-height: 1.18;
    font-weight: 700;
    letter-spacing: -0.02em;
    margin-bottom: 18px;
}
.pb-rv-intro {
    font-size: 1.1875rem;
    color: var(--color-muted);
    white-space: pre-line;
}

.pb-rv-section { padding: 28px 0; }
.pb-rv-h2 {
    font-size: 1.375rem;
    font-weight: 700;
    letter-spacing: -0.01em;
    margin-bottom: 14px;
    /* Never the raw button colour: `ink` is that colour corrected for text. */
    color: var(--color-accent-ink-strong);
}
.pb-rv-body { white-space: pre-line; }

/* --- Main image --------------------------------------------------------- */
.pb-rv-figure { padding: 28px 0; text-align: center; }
.pb-rv-figure a { display: block; }
.pb-rv-figure img {
    display: block;
    max-width: 100%;
    max-height: 460px;
    width: auto;
    height: auto;
    margin: 0 auto;
    border-radius: 12px;
}

/* --- Benefits ----------------------------------------------------------- */
.pb-rv-benefits { list-style: none; display: grid; gap: 10px; }
.pb-rv-benefits li {
    position: relative;
    padding-inline-start: 30px;
}
.pb-rv-benefits li::before {
    content: "";
    position: absolute;
    inset-inline-start: 0;
    top: 0.55em;
    width: 16px;
    height: 9px;
    border-inline-start: 2.5px solid var(--color-accent-ink);
    border-bottom: 2.5px solid var(--color-accent-ink);
    transform: rotate(-45deg);
}

/* --- Pros / cons -------------------------------------------------------- */
.pb-rv-verdict-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
    gap: 16px;
}
.pb-rv-card {
    background: var(--color-surface);
    border: 1px solid var(--color-border);
    border-radius: 12px;
    padding: 20px;
}
.pb-rv-card h3 {
    font-size: 1rem;
    text-transform: uppercase;
    letter-spacing: 0.06em;
    margin-bottom: 12px;
}
.pb-rv-card ul { list-style: none; display: grid; gap: 9px; }
.pb-rv-card li { position: relative; padding-inline-start: 24px; }
.pb-rv-card li::before {
    position: absolute;
    inset-inline-start: 0;
    font-weight: 700;
    line-height: 1.5;
}
/* Semantic colours, like the gold stars elsewhere: they read in both themes. */
.pb-rv-pros h3 { color: #17864a; }
.pb-rv-pros li::before { content: "+"; color: #17864a; font-size: 1.15rem; }
.pb-rv-cons h3 { color: #c93a4d; }
.pb-rv-cons li::before { content: "\2212"; color: #c93a4d; font-size: 1.15rem; }

/* --- Price box ---------------------------------------------------------- */
.pb-rv-pricebox {
    background: var(--color-accent-soft);
    border: 1px solid var(--color-border);
    border-inline-start: 4px solid var(--color-accent);
    border-radius: 12px;
    padding: 22px;
    white-space: pre-line;
}

/* --- CTA ---------------------------------------------------------------- */
.pb-rv-cta-block { padding: 12px 0 34px; text-align: center; }
.pb-rv-cta {
    display: inline-block;
    max-width: 100%;
    padding: 17px 42px;
    background: var(--color-accent);
    color: var(--color-on-accent);
    font-size: 1.125rem;
    font-weight: 700;
    text-decoration: none;
    border-radius: 999px;
    transition: background 0.18s ease, transform 0.18s ease;
}
.pb-rv-cta:hover { background: var(--color-accent-dark); transform: translateY(-1px); }

/* --- Guarantee ---------------------------------------------------------- */
.pb-rv-guarantee {
    display: flex;
    align-items: center;
    gap: 26px;
    background: var(--color-surface);
    border: 1px solid var(--color-border);
    border-radius: 12px;
    padding: 24px;
}
.pb-rv-guarantee .pb-rv-h2 { margin-bottom: 8px; }
.pb-rv-seal-wrap { flex: 0 0 140px; }
.pb-seal { display: block; width: 140px; height: 140px; font-family: var(--font-family-main); }
.pb-seal-outer { fill: var(--color-accent); }
.pb-seal-ring { stroke: var(--color-on-accent); opacity: 0.55; }
.pb-seal-inner { fill: var(--color-surface); }
.pb-seal-ring-text,
.pb-seal-stars { fill: var(--color-on-accent); }
.pb-seal-number,
.pb-seal-unit { fill: var(--color-accent-ink-strong); }
.pb-seal-check { stroke: var(--color-accent-ink-strong); }

/* --- Section CTAs ------------------------------------------------------- */
<?php pagebolt_cta_styles(); ?>
.pb-cta--button .pb-rv-cta { font-size: 1rem; padding: 14px 34px; }

/* --- FAQ ---------------------------------------------------------------- */
.pb-rv-faq-item {
    border-bottom: 1px solid var(--color-border);
    padding: 16px 0;
}
.pb-rv-faq-item:last-child { border-bottom: 0; }
.pb-rv-faq-q { font-weight: 700; margin-bottom: 6px; }
.pb-rv-faq-a { color: var(--color-muted); white-space: pre-line; }

/* --- Footer ------------------------------------------------------------- */
.pb-rv-disclosure {
    font-size: 0.8125rem;
    line-height: 1.55;
    color: var(--color-muted);
    padding: 22px 0;
    border-top: 1px solid var(--color-border);
    white-space: pre-line;
}
.pb-rv-footer {
    padding: 20px 0 34px;
    font-size: 0.8125rem;
    color: var(--color-muted);
    text-align: center;
}

@media (max-width: 600px) {
    body { font-size: 1rem; }
    .pb-rv-section { padding: 22px 0; }
    .pb-rv-cta { display: block; padding: 16px 24px; }
    .pb-rv-guarantee { flex-direction: column; text-align: center; }
    .pb-rv-seal-wrap { flex-basis: auto; }
}
</style>
<?php pagebolt_custom_script( $post_id, 'head' ); ?>
</head>
<body>

<div class="pb-rv-wrap">

    <header class="pb-rv-masthead">
        <?php if ( $brand_logo ) : ?>
            <img src="<?php echo esc_url( $brand_logo ); ?>" alt="<?php echo esc_attr( $brand_name ); ?>" class="pb-rv-logo">
        <?php else : ?>
            <span class="pb-rv-brand"><?php echo esc_html( $brand_name ); ?></span>
        <?php endif; ?>
        <span class="pb-rv-tag"><?php echo esc_html( pagebolt_ui_string( 'review_disclosure', $language ) ); ?></span>
    </header>

    <?php if ( $headline || $intro ) : ?>
    <article class="pb-rv-article">
        <div class="pb-rv-inner">
            <?php if ( $headline ) : ?>
                <h1 class="pb-rv-headline"><?php echo esc_html( $headline ); ?></h1>
            <?php endif; ?>
            <?php if ( $intro ) : ?>
                <p class="pb-rv-intro"><?php echo esc_html( $intro ); ?></p>
            <?php endif; ?>
            <?php $section_cta( 'article' ); ?>
        </div>
    </article>
    <?php endif; ?>

    <?php if ( $methodology ) : ?>
    <section class="pb-rv-section <?php echo esc_attr( pagebolt_band() ); ?>">
        <div class="pb-rv-inner">
            <h2 class="pb-rv-h2"><?php echo esc_html( pagebolt_ui_string( 'review_methodology', $language ) ); ?></h2>
            <div class="pb-rv-body"><?php echo esc_html( $methodology ); ?></div>
            <?php $section_cta( 'methodology' ); ?>
        </div>
    </section>
    <?php endif; ?>

    <?php if ( $audience ) : ?>
    <section class="pb-rv-section <?php echo esc_attr( pagebolt_band() ); ?>">
        <div class="pb-rv-inner">
            <h2 class="pb-rv-h2"><?php echo esc_html( pagebolt_ui_string( 'review_audience', $language ) ); ?></h2>
            <div class="pb-rv-body"><?php echo esc_html( $audience ); ?></div>
            <?php $section_cta( 'audience' ); ?>
        </div>
    </section>
    <?php endif; ?>

    <?php
    // Above the benefits, so the reader sees the product before the list of
    // what it does. An image, not a section: it does not take a band.
    if ( $main_image ) :
    ?>
    <figure class="pb-rv-figure">
        <div class="pb-rv-inner">
            <a href="<?php echo esc_url( $affiliate_link ); ?>" data-pb-cta><img src="<?php echo esc_url( $main_image ); ?>" alt="<?php echo esc_attr( $product_name ); ?>"></a>
        </div>
    </figure>
    <?php endif; ?>

    <?php if ( ! empty( $benefits ) ) : ?>
    <section class="pb-rv-section <?php echo esc_attr( pagebolt_band() ); ?>">
        <div class="pb-rv-inner">
            <h2 class="pb-rv-h2"><?php echo esc_html( pagebolt_ui_string( 'review_benefits', $language ) ); ?></h2>
            <ul class="pb-rv-benefits">
                <?php foreach ( $benefits as $benefit ) : ?>
                    <li><?php echo esc_html( $benefit ); ?></li>
                <?php endforeach; ?>
            </ul>
            <?php $section_cta( 'benefits' ); ?>
        </div>
    </section>
    <?php endif; ?>

    <?php if ( ! empty( $pros ) || ! empty( $cons ) ) : ?>
    <section class="pb-rv-section <?php echo esc_attr( pagebolt_band() ); ?>">
        <div class="pb-rv-inner">
            <div class="pb-rv-verdict-grid">
                <?php if ( ! empty( $pros ) ) : ?>
                <div class="pb-rv-card pb-rv-pros">
                    <h3><?php echo esc_html( pagebolt_ui_string( 'review_pros', $language ) ); ?></h3>
                    <ul>
                        <?php foreach ( $pros as $item ) : ?>
                            <li><?php echo esc_html( $item ); ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
                <?php endif; ?>

                <?php if ( ! empty( $cons ) ) : ?>
                <div class="pb-rv-card pb-rv-cons">
                    <h3><?php echo esc_html( pagebolt_ui_string( 'review_cons', $language ) ); ?></h3>
                    <ul>
                        <?php foreach ( $cons as $item ) : ?>
                            <li><?php echo esc_html( $item ); ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
                <?php endif; ?>
            </div>
            <?php $section_cta( 'verdict' ); ?>
        </div>
    </section>
    <?php endif; ?>

    <?php if ( $comparison ) : ?>
    <section class="pb-rv-section <?php echo esc_attr( pagebolt_band() ); ?>">
        <div class="pb-rv-inner">
            <h2 class="pb-rv-h2"><?php echo esc_html( pagebolt_ui_string( 'review_comparison', $language ) ); ?></h2>
            <div class="pb-rv-body"><?php echo esc_html( $comparison ); ?></div>
            <?php $section_cta( 'comparison' ); ?>
        </div>
    </section>
    <?php endif; ?>

    <?php if ( $has_verdict ) : ?>
    <section class="pb-rv-section <?php echo esc_attr( pagebolt_band() ); ?>">
        <div class="pb-rv-inner">
            <h2 class="pb-rv-h2"><?php echo esc_html( pagebolt_ui_string( 'review_price', $language ) ); ?></h2>
            <div class="pb-rv-pricebox"><?php echo esc_html( $price_guar ); ?></div>
            <?php $section_cta( 'price' ); ?>
        </div>
    </section>
    <?php endif; ?>

    <?php if ( $has_guarantee ) : ?>
    <section class="pb-rv-section <?php echo esc_attr( pagebolt_band() ); ?>">
        <div class="pb-rv-inner">
            <div class="pb-rv-guarantee">
                <div class="pb-rv-seal-wrap"><?php pagebolt_guarantee_seal( $guarantee_days, $language ); ?></div>
                <div>
                    <h2 class="pb-rv-h2"><?php echo esc_html( pagebolt_ui_string( $guarantee_days ? 'guarantee_heading' : 'guarantee_seal_generic', $language ) ); ?></h2>
                    <div class="pb-rv-body"><?php echo esc_html( $guarantee_text ); ?></div>
                    <?php $section_cta( 'guarantee' ); ?>
                </div>
            </div>
        </div>
    </section>
    <?php endif; ?>

    <div class="pb-rv-cta-block">
        <div class="pb-rv-inner">
            <a href="<?php echo esc_url( $affiliate_link ); ?>" class="pb-rv-cta" data-pb-cta><?php echo esc_html( $cta_text ); ?></a>
        </div>
    </div>

    <?php if ( ! empty( $faq ) ) : ?>
    <section class="pb-rv-section <?php echo esc_attr( pagebolt_band() ); ?>">
        <div class="pb-rv-inner">
            <h2 class="pb-rv-h2"><?php echo esc_html( pagebolt_ui_string( 'faq_headline', $language ) ); ?></h2>
            <?php foreach ( $faq as $entry ) : ?>
                <div class="pb-rv-faq-item">
                    <?php if ( '' !== $entry['q'] ) : ?>
                        <div class="pb-rv-faq-q"><?php echo esc_html( $entry['q'] ); ?></div>
                    <?php endif; ?>
                    <?php if ( '' !== $entry['a'] ) : ?>
                        <div class="pb-rv-faq-a"><?php echo esc_html( $entry['a'] ); ?></div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
            <?php $section_cta( 'faq' ); ?>
        </div>
    </section>
    <?php endif; ?>

    <div class="pb-rv-inner">
        <?php if ( $disclosure ) : ?>
            <div class="pb-rv-disclosure"><?php echo esc_html( $disclosure ); ?></div>
        <?php endif; ?>

        <footer class="pb-rv-footer">
            &copy; <?php echo esc_html( date( 'Y' ) ); ?> <?php echo esc_html( $brand_name ); ?> &middot; <?php echo esc_html( pagebolt_ui_string( 'rights_reserved', $language ) ); ?>
            <br><?php pagebolt_footer_legal_links( $language ); ?>
        </footer>
    </div>

</div>

<?php pagebolt_advertiser_block( $meta ); ?>

<?php pagebolt_tracking_script( $meta ); ?>
<?php pagebolt_custom_script( $post_id, 'body' ); ?>
</body>
</html>
