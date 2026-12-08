<?php
if (! defined('ABSPATH')) exit;

$post_id        = get_the_ID();
$meta           = PageBolt_CPT::get_presell_meta($post_id);
$placeholder    = PAGEBOLT_PLUGIN_URL . 'assets/images/placeholder.png';
$product_name   = $meta['product_name'] ?: pagebolt_ui_string( 'product', $meta['language'] ?? '' );
$affiliate_link = $meta['affiliate_link'] ?: '#';
$brand_name     = $meta['brand_name'] ?: $product_name;
$brand_logo     = $meta['brand_logo'] ?: '';
$color_button   = $meta['color_button'] ?: '#16a34a';
$cta_text       = $meta['cta_text'] ?: pagebolt_ui_string( 'buy_now', $meta['language'] ?? '' );
$main_image     = $meta['main_image'] ?: $placeholder;
$language       = $meta['language'] ?: 'en';
$content        = is_array($meta['content']) ? $meta['content'] : array();
$disclosure_txt = $meta['content']['disclosure'] ?? '';

// Theme palette: background/text come from the page settings (filled by the AI
// import or edited by hand) and drive every neutral surface below.
$palette = pagebolt_theme_palette($meta, '#272727');

// One brand colour, expanded into roles. The button colour IS the accent: it
// paints buttons, icons and badges, and a contrast-corrected version of it
// (ink) is what headings and links use, so a lime CTA never becomes an
// unreadable heading on white.
$accent   = pagebolt_accent_set($meta, $palette, '#16a34a');
$btn_text = $accent['on_accent'];

$content = pagebolt_merge_content( $meta, 'robust' );

$hero         = $content['hero'];
$problem      = $content['problem'];
$solution     = $content['solution'];
$trust        = $content['trust'];
$ingredients  = $content['ingredients'];
$checklist    = $content['checklist'];
$bonuses      = $content['bonuses'];
$testimonials = $content['testimonials'];
$pricing      = $content['pricing'];
$guarantee    = $content['guarantee'];
$faq_items    = $content['faq'];
$references   = $content['references'];
$footer_data  = $content['footer'];

$se = isset( $content['sections_enabled'] ) && is_array( $content['sections_enabled'] ) ? $content['sections_enabled'] : array();

// Menu labels are UI furniture: they follow the page's language (the one the
// import detected), never the WordPress locale. They were hardcoded in
// Portuguese, so a German page opened on "Sobre … / Ingredientes".
$nav_links = array();
if ( pagebolt_section_on( $se, 'solution' ) && $solution['headline'] ) $nav_links[] = array( 'label' => sprintf( pagebolt_ui_string( 'nav_about', $language ), $product_name ), 'href' => '#about' );
if ( pagebolt_section_on( $se, 'ingredients' ) && ! empty( $ingredients['items'] ) ) $nav_links[] = array( 'label' => pagebolt_ui_string( 'nav_ingredients', $language ), 'href' => '#ingredients' );
if ( pagebolt_section_on( $se, 'faq' ) && ! empty( $faq_items ) ) $nav_links[] = array( 'label' => pagebolt_ui_string( 'nav_faq', $language ), 'href' => '#faq' );

$has_pricing = pagebolt_section_on( $se, 'pricing' ) && ! empty( $pricing['options'] );

// One CTA per section, rotating between an in-sentence link, an accent line
// and a button so neighbours never repeat (pagebolt_cta_plan). The hero and
// the two pricing tables keep the buttons they always had; the rest of the
// page plans around them. Only sections that render are listed.
$cta_plan = pagebolt_cta_plan( array_filter( array(
    'hero'         => pagebolt_section_on( $se, 'hero' ) ? 'button' : false,
    'problem'      => ( pagebolt_section_on( $se, 'problem' ) && $problem['text'] ) ? null : false,
    'solution'     => ( pagebolt_section_on( $se, 'solution' ) && $solution['headline'] ) ? null : false,
    'trust'        => ( pagebolt_section_on( $se, 'trust' ) && $trust['text'] ) ? null : false,
    'ingredients'  => ( pagebolt_section_on( $se, 'ingredients' ) && ! empty( $ingredients['items'] ) ) ? null : false,
    'checklist'    => ( pagebolt_section_on( $se, 'checklist' ) && ! empty( $checklist ) ) ? null : false,
    'bonuses'      => ( pagebolt_section_on( $se, 'bonuses' ) && ! empty( $bonuses['items'] ) ) ? null : false,
    'testimonials' => ( pagebolt_section_on( $se, 'testimonials' ) && ! empty( $testimonials['items'] ) ) ? null : false,
    'pricing'      => $has_pricing ? 'button' : false,
    'guarantee'    => ( pagebolt_section_on( $se, 'guarantee' ) && $guarantee['title'] ) ? null : false,
    'faq'          => ( pagebolt_section_on( $se, 'faq' ) && ! empty( $faq_items ) ) ? null : false,
    'pricing_end'  => $has_pricing ? 'button' : false,
    'references'   => ( pagebolt_section_on( $se, 'references' ) && ! empty( $references ) ) ? null : false,
), function ( $slot ) {
    return false !== $slot;
} ) );

$cta_args = array(
    'link'         => $affiliate_link,
    'language'     => $language,
    'button_text'  => $cta_text,
    'button_class' => 'pagebolt-btn-cta',
);
$section_cta = function ( $section ) use ( $cta_plan, $cta_args ) {
    // Fixed sections print their own buttons; only the planned ones print here.
    if ( isset( $cta_plan[ $section ] ) && ! in_array( $section, array( 'hero', 'pricing', 'pricing_end' ), true ) ) {
        pagebolt_cta( $cta_plan[ $section ], $cta_args );
    }
};
?>
<!DOCTYPE html>
<html lang="<?php echo esc_attr($language); ?>" dir="<?php echo esc_attr(pagebolt_text_direction($language)); ?>">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?php echo esc_html($product_name); ?></title>
    <meta name="robots" content="noindex, nofollow">
    <?php pagebolt_favicon_tag( $meta ); ?>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Quicksand:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --color-accent: <?php echo esc_attr($accent['accent']); ?>;
            --color-accent-dark: <?php echo esc_attr($accent['dark']); ?>;
            --color-accent-light: <?php echo esc_attr($accent['light']); ?>;
            --color-accent-soft: <?php echo esc_attr($accent['soft']); ?>;
            /* The accent as TEXT on the page background, contrast-corrected. */
            --color-accent-ink: <?php echo esc_attr($accent['ink']); ?>;
            --color-accent-ink-strong: <?php echo esc_attr($accent['ink_strong']); ?>;
            --color-on-accent: <?php echo esc_attr($accent['on_accent']); ?>;
            /* Alternating section shading, so one background colour does not
               render as a single flat slab from header to footer. */
            --color-band: <?php echo esc_attr($palette['surface_alt']); ?>;
            --color-button: <?php echo esc_attr($accent['accent']); ?>;
            --color-button-text: <?php echo esc_attr($btn_text); ?>;
            --color-accent-red: #d54545;
            --color-bg: <?php echo esc_attr($palette['bg']); ?>;
            --color-text: <?php echo esc_attr($palette['text']); ?>;
            --color-muted: <?php echo esc_attr($palette['muted']); ?>;
            --color-surface: <?php echo esc_attr($palette['surface']); ?>;
            /* The neutral variables below already drive most of this stylesheet,
               so remapping them here themes the page without touching layout. */
            --color-neutral-white: <?php echo esc_attr($palette['surface']); ?>;
            --color-neutral-off-white: <?php echo esc_attr($palette['surface_alt']); ?>;
            --color-neutral-gray-lighter: <?php echo esc_attr($palette['surface_alt']); ?>;
            --color-neutral-gray: <?php echo esc_attr($palette['border']); ?>;
            /* gray-mid is used as TEXT colour (testimonial location, supply days,
               shipping line), so it must track the muted text colour, not the
               border colour — mapping it to a border would make those lines
               nearly invisible. */
            --color-neutral-gray-mid: <?php echo esc_attr($palette['muted']); ?>;
            --color-neutral-dark: <?php echo esc_attr($palette['text']); ?>;
            --font-main: 'Quicksand', 'Segoe UI', Roboto, sans-serif;
            --radius-sm: 5px;
            --radius-md: 10px;
            --radius-lg: 15px;
            --radius-xl: 20px;
            --shadow-sm: 0 2px 12px rgba(0, 0, 0, 0.08);
            --shadow-md: 0 8px 24px rgba(0, 0, 0, 0.12);
        }

        *,
        *::before,
        *::after {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: var(--font-main);
            font-size: 1.05rem;
            line-height: 1.6;
            color: var(--color-text);
            background: var(--color-bg);
            -webkit-font-smoothing: antialiased;
            scroll-behavior: smooth;
        }

        img {
            max-width: 100%;
            height: auto;
            display: block;
        }

        a {
            color: var(--color-accent-ink);
            text-decoration: none;
        }

        a:hover {
            text-decoration: underline;
        }

        .pagebolt-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 24px;
        }

        /* ── Navbar ── */
        .pagebolt-nav {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            z-index: 1000;
            background: var(--color-surface);
            backdrop-filter: blur(8px);
            box-shadow: 0 1px 8px rgba(0, 0, 0, 0.06);
            transition: box-shadow 0.3s;
        }

        .pagebolt-nav.scrolled {
            box-shadow: 0 2px 16px rgba(0, 0, 0, 0.1);
        }

        .pagebolt-nav-inner {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 24px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            height: 68px;
        }

        .pagebolt-nav-logo img {
            height: 36px;
            width: auto;
        }

        .pagebolt-nav-logo-text {
            font-size: 1.25rem;
            font-weight: 700;
            color: var(--color-accent-ink);
            text-decoration: none;
        }

        .pagebolt-nav-links {
            display: flex;
            align-items: center;
            gap: 28px;
            list-style: none;
        }

        .pagebolt-nav-links a {
            font-size: 0.92rem;
            font-weight: 600;
            color: var(--color-neutral-dark);
            text-decoration: none;
            transition: color 0.2s;
        }

        .pagebolt-nav-links a:hover {
            color: var(--color-accent-ink);
            text-decoration: none;
        }

        .pagebolt-nav-cta {
            display: inline-flex;
            align-items: center;
            padding: 10px 24px;
            background: var(--color-accent);
            color: var(--color-on-accent) !important;
            font-size: 0.9rem;
            font-weight: 700;
            border-radius: 40px;
            text-decoration: none !important;
            transition: transform 0.2s, box-shadow 0.2s;
        }

        .pagebolt-nav-cta:hover {
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
        }

        .pagebolt-nav-toggle {
            display: none;
            background: none;
            border: none;
            cursor: pointer;
            padding: 8px;
        }

        .pagebolt-nav-toggle span {
            display: block;
            width: 24px;
            height: 2px;
            background: var(--color-neutral-dark);
            margin: 5px 0;
            transition: 0.3s;
        }

        /* ── Buttons ── */
        .pagebolt-btn-cta {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 16px 40px;
            min-width: 220px;
            background: var(--color-button);
            color: var(--color-button-text);
            font-family: var(--font-main);
            font-size: 1.1rem;
            font-weight: 700;
            border: none;
            border-radius: 40px;
            cursor: pointer;
            text-decoration: none;
            transition: transform 0.2s, box-shadow 0.2s;
            box-shadow: 0 4px 16px rgba(0, 0, 0, 0.15);
        }

        .pagebolt-btn-cta:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 24px rgba(0, 0, 0, 0.2);
            text-decoration: none;
            color: var(--color-button-text);
        }

        .pagebolt-btn-order {
            display: block;
            width: 100%;
            padding: 14px 24px;
            margin-top: 12px;
            background: var(--color-button);
            color: var(--color-button-text);
            font-family: var(--font-main);
            font-size: 1rem;
            font-weight: 700;
            border: none;
            border-radius: var(--radius-md);
            cursor: pointer;
            text-decoration: none;
            text-align: center;
            transition: transform 0.2s, box-shadow 0.2s;
        }

        .pagebolt-btn-order:hover {
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
            text-decoration: none;
            color: var(--color-button-text);
        }

        /* ── Hero ── */
        .pagebolt-hero {
            position: relative;
            overflow: hidden;
            min-height: 90vh;
            display: flex;
            align-items: center;
            padding: 100px 24px 56px;
            /* The hero is the largest surface on the page, so it follows the
               chosen background — a full-height slab of brand colour is what
               kept a black page from actually reading as black. The gradient
               to --color-band keeps it from looking flat. */
            background: linear-gradient(160deg, var(--color-bg) 0%, var(--color-band) 100%);
        }

        .pagebolt-hero-inner {
            max-width: 1200px;
            margin: 0 auto;
            width: 100%;
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 24px;
            align-items: center;
        }

        .pagebolt-hero-badge {
            display: inline-block;
            background: var(--color-accent-soft);
            color: var(--color-accent-ink-strong);
            font-weight: 700;
            font-size: 0.85rem;
            letter-spacing: 0.04em;
            text-transform: uppercase;
            padding: 8px 18px;
            border-radius: 40px;
            margin-bottom: 20px;
        }

        .pagebolt-hero h1 {
            font-size: 2.8rem;
            line-height: 1.15;
            font-weight: 700;
            color: var(--color-text);
            margin: 0 0 20px;
        }

        .pagebolt-hero-sub {
            font-size: 1.15rem;
            line-height: 1.6;
            color: var(--color-muted);
            margin: 0 0 32px;
            max-width: 520px;
        }

        .pagebolt-hero-img {
            text-align: center;
        }

        .pagebolt-hero-img img {
            max-width: 100%;
            /* Portrait product shots (e.g. 934x1024) would otherwise fill the
               whole grid column and blow the hero up. Height is the dimension
               that actually needs the cap; width follows it. */
            max-height: 440px;
            width: auto;
            height: auto;
            filter: drop-shadow(0 20px 40px rgba(0, 0, 0, 0.25));
        }

        @keyframes fadeUp {
            from {
                opacity: 0;
                transform: translateY(16px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .pagebolt-hero-text {
            animation: fadeUp 0.8s ease-out;
        }

        .pagebolt-hero-img {
            animation: fadeUp 1s ease-out 0.2s both;
        }

        /* ── Section Shared ── */
        .pagebolt-section {
            padding: 56px 24px;
        }

        .pagebolt-section-inner {
            max-width: 1000px;
            margin: 0 auto;
        }

        .pagebolt-section-wide {
            max-width: 1200px;
            margin: 0 auto;
        }

        .pagebolt-section-center {
            text-align: center;
        }

        .pagebolt-section h2 {
            font-size: 1.9rem;
            font-weight: 700;
            color: var(--color-accent-ink-strong);
            margin: 0 0 16px;
        }

        .pagebolt-section-desc {
            font-size: 1.05rem;
            line-height: 1.6;
            color: var(--color-muted);
            margin: 0 0 20px;
        }

        /* Alternating shade. Applied from PHP (pagebolt_band) rather than
           :nth-of-type, because sections the user turned off are never printed
           and a CSS-only rhythm would then shade the wrong ones. */
        .pagebolt-band {
            background: var(--color-band);
        }

        /* ── Section Banner ── */
        .pagebolt-banner {
            text-align: center;
            padding: 32px 24px;
            font-size: 1.6rem;
            font-weight: 700;
            color: var(--color-on-accent);
        }

        .pagebolt-banner-forest {
            background: linear-gradient(135deg, var(--color-accent-dark) 0%, var(--color-accent) 100%);
        }

        .pagebolt-banner-gradient {
            background: linear-gradient(135deg, var(--color-accent) 0%, var(--color-accent-light) 100%);
        }

        /* ── Discovery / Problem ── */
        .pagebolt-discovery {
            text-align: center;
            padding: 40px 24px 64px;
        }

        .pagebolt-discovery-inner {
            max-width: 900px;
            margin: 0 auto;
        }

        .pagebolt-discovery-label {
            color: var(--color-accent-ink);
            font-weight: 700;
            font-size: 0.95rem;
            letter-spacing: 0.03em;
            text-transform: uppercase;
            margin-bottom: 14px;
        }

        .pagebolt-discovery p {
            font-size: 1.1rem;
            line-height: 1.6;
            color: var(--color-text);
            margin: 0 0 20px;
        }

        .pagebolt-discovery-hint {
            font-weight: 600;
            color: var(--color-accent-ink-strong) !important;
            font-size: 1.1rem;
        }

        /* ── About / Solution ── */
        .pagebolt-about {
            max-width: 1100px;
            margin: 0 auto;
            padding: 56px 24px;
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 48px;
            align-items: center;
        }

        .pagebolt-about img {
            width: auto;
            max-width: 100%;
            /* Never upscale: a 400px source stretched to the full column just
               looks blurry. Cap the height so tall shots don't dwarf the copy. */
            max-height: 380px;
            display: block;
            margin: 0 auto;
            border-radius: var(--radius-xl);
            object-fit: contain;
        }

        .pagebolt-about h2 {
            font-size: 1.8rem;
            font-weight: 700;
            color: var(--color-accent-ink-strong);
            margin: 0 0 18px;
        }

        .pagebolt-about p {
            font-size: 1.05rem;
            line-height: 1.6;
            color: var(--color-muted);
            margin: 0 0 18px;
        }

        /* ── Doctor Trust ── */
        .pagebolt-trust {
            max-width: 1000px;
            margin: 0 auto;
            padding: 0 24px 56px;
            display: flex;
            align-items: center;
            gap: 32px;
            justify-content: center;
        }

        /* Not a circle any more: a round crop cut the top and sides off
           whatever landed here, and the slot can receive a product shot as
           well as a portrait. Natural proportions, capped, soft corners —
           nothing is cropped, so no object-fit choice can cut it either. */
        .pagebolt-trust img {
            width: auto;
            height: auto;
            max-width: 180px;
            max-height: 220px;
            border-radius: 12px;
            object-fit: contain;
            flex-shrink: 0;
            box-shadow: var(--shadow-md);
        }

        .pagebolt-trust p {
            font-size: 1.1rem;
            line-height: 1.5;
            color: var(--color-text);
            font-weight: 600;
            max-width: 500px;
        }

        /* ── Ingredients ── */
        .pagebolt-ingredients {
            background: var(--color-accent-soft);
            padding: 64px 24px;
        }

        .pagebolt-ingredients-inner {
            max-width: 1200px;
            margin: 0 auto;
        }

        .pagebolt-ingredients-header {
            text-align: center;
            max-width: 720px;
            margin: 0 auto 48px;
        }

        .pagebolt-ingredients-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 24px;
            margin-bottom: 24px;
        }

        .pagebolt-ingredient-card {
            background: var(--color-surface);
            border-radius: var(--radius-lg);
            padding: 28px;
            box-shadow: var(--shadow-sm);
            transition: transform 0.2s;
        }

        .pagebolt-ingredient-card:hover {
            transform: translateY(-3px);
        }

        .pagebolt-ingredient-card h3 {
            font-size: 1.1rem;
            font-weight: 700;
            color: var(--color-accent-ink-strong);
            margin: 0 0 12px;
            padding-bottom: 12px;
            border-bottom: 2px solid var(--color-accent-soft);
        }

        .pagebolt-ingredient-card ul {
            list-style: none;
            padding: 0;
        }

        .pagebolt-ingredient-card li {
            font-size: 0.95rem;
            color: var(--color-muted);
            padding: 6px 0 6px 22px;
            position: relative;
        }

        .pagebolt-ingredient-card li::before {
            content: '✓';
            position: absolute;
            left: 0;
            color: var(--color-accent-ink);
            font-weight: 700;
        }

        /* ── Checklist ── */
        .pagebolt-checklist-section {
            padding: 56px 24px;
        }

        .pagebolt-checklist-grid {
            max-width: 1000px;
            margin: 0 auto;
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 16px;
        }

        .pagebolt-checklist-item {
            display: flex;
            align-items: center;
            gap: 10px;
            background: var(--color-neutral-gray-lighter);
            border-radius: var(--radius-md);
            padding: 14px 18px;
            font-weight: 600;
            font-size: 0.95rem;
            color: var(--color-accent-ink-strong);
        }

        .pagebolt-checklist-icon {
            width: 24px;
            height: 24px;
            border-radius: 50%;
            flex-shrink: 0;
            background: var(--color-accent);
            color: var(--color-on-accent);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.75rem;
            font-weight: 700;
        }

        /* ── Bonuses ── */
        .pagebolt-bonuses {
            padding: 24px 24px 64px;
        }

        .pagebolt-bonuses-inner {
            max-width: 1200px;
            margin: 0 auto;
        }

        .pagebolt-bonuses-header {
            text-align: center;
            max-width: 700px;
            margin: 0 auto 40px;
        }

        .pagebolt-bonuses-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 24px;
        }

        /* Short rows in a three-up grid.
           With fewer than three cards, `repeat(3, 1fr)` leaves them stretched
           over a third of the page each and pinned to the left. Capping the
           column width gives the row slack, and only then does
           justify-content have anything to centre. The count is emitted by PHP
           (is-cols-N): a CSS-only version needs :has(), and the template
           already knows how many items it is about to print. */
        .pagebolt-bonuses-grid.is-cols-1,
        .pagebolt-pricing-grid.is-cols-1 {
            grid-template-columns: minmax(0, 380px);
            justify-content: center;
        }

        .pagebolt-bonuses-grid.is-cols-2,
        .pagebolt-pricing-grid.is-cols-2 {
            grid-template-columns: repeat(2, minmax(0, 380px));
            justify-content: center;
        }

        .pagebolt-bonus-card {
            background: var(--color-surface);
            border-radius: var(--radius-lg);
            overflow: hidden;
            box-shadow: var(--shadow-sm);
            transition: transform 0.2s;
        }

        .pagebolt-bonus-card:hover {
            transform: translateY(-3px);
        }

        .pagebolt-bonus-top {
            background: linear-gradient(135deg, var(--color-accent) 0%, var(--color-accent-light) 100%);
            padding: 20px 24px;
            color: var(--color-on-accent);
        }

        .pagebolt-bonus-number {
            font-size: 0.8rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            opacity: 0.8;
            margin-bottom: 4px;
        }

        .pagebolt-bonus-top h3 {
            font-size: 1.05rem;
            font-weight: 700;
            margin: 0;
            color: var(--color-on-accent);
        }

        .pagebolt-bonus-body {
            padding: 20px 24px;
        }

        .pagebolt-bonus-body p {
            font-size: 0.92rem;
            line-height: 1.55;
            color: var(--color-muted);
            margin: 0 0 12px;
        }

        .pagebolt-bonus-price {
            font-size: 0.9rem;
            color: var(--color-neutral-gray-mid);
        }

        .pagebolt-bonus-price span {
            text-decoration: line-through;
        }

        .pagebolt-bonus-free {
            color: var(--color-accent-ink);
            font-weight: 700;
        }

        .pagebolt-bonuses-footer {
            text-align: center;
            margin-top: 32px;
            font-size: 1.05rem;
            color: var(--color-muted);
        }

        .pagebolt-bonuses-footer strong {
            color: var(--color-accent-ink-strong);
        }

        /* ── Testimonials ── */
        .pagebolt-testimonials {
            padding: 56px 24px;
        }

        .pagebolt-testimonials-inner {
            max-width: 1200px;
            margin: 0 auto;
        }

        .pagebolt-testimonials-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 24px;
        }

        /* One or two testimonials used to sit in the left of a three-column
           grid with the rest of the row empty. Same fix as the bonus and
           pricing grids above: the count comes from PHP. */
        .pagebolt-testimonials-grid.is-cols-1 {
            grid-template-columns: minmax(0, 560px);
            justify-content: center;
        }

        .pagebolt-testimonials-grid.is-cols-2 {
            grid-template-columns: repeat(2, minmax(0, 380px));
            justify-content: center;
        }

        .pagebolt-testimonial-card {
            background: var(--color-surface);
            border-radius: var(--radius-lg);
            padding: 28px;
            box-shadow: var(--shadow-sm);
            border: 1px solid var(--color-neutral-gray);
        }

        .pagebolt-testimonial-stars {
            color: #f0b429;
            font-size: 1.1rem;
            margin-bottom: 12px;
        }

        .pagebolt-testimonial-headline {
            font-size: 1rem;
            font-weight: 700;
            color: var(--color-accent-ink-strong);
            margin: 0 0 10px;
        }

        .pagebolt-testimonial-quote {
            font-size: 0.95rem;
            line-height: 1.55;
            color: var(--color-muted);
            margin: 0 0 16px;
            font-style: italic;
        }

        .pagebolt-testimonial-author {
            font-size: 0.9rem;
            font-weight: 600;
            color: var(--color-neutral-dark);
        }

        .pagebolt-testimonial-location {
            font-size: 0.85rem;
            color: var(--color-neutral-gray-mid);
        }

        /* ── Pricing ── */
        .pagebolt-pricing {
            background: var(--color-accent-soft);
            padding: 64px 24px;
        }

        .pagebolt-pricing-inner {
            max-width: 1200px;
            margin: 0 auto;
        }

        .pagebolt-pricing-header {
            text-align: center;
            max-width: 720px;
            margin: 0 auto 44px;
        }

        .pagebolt-pricing-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 24px;
            align-items: start;
        }

        .pagebolt-price-card {
            background: var(--color-surface);
            border-radius: var(--radius-lg);
            padding: 28px;
            text-align: center;
            box-shadow: var(--shadow-sm);
            position: relative;
            transition: transform 0.2s;
        }

        .pagebolt-price-card:hover {
            transform: translateY(-3px);
        }

        .pagebolt-price-card.best-value {
            border: 3px solid var(--color-accent);
            transform: scale(1.04);
            box-shadow: var(--shadow-md);
        }

        .pagebolt-price-card.best-value:hover {
            transform: scale(1.04) translateY(-3px);
        }

        .pagebolt-price-badge {
            position: absolute;
            top: -14px;
            left: 50%;
            transform: translateX(-50%);
            background: var(--color-accent);
            color: var(--color-on-accent);
            font-size: 0.8rem;
            font-weight: 700;
            padding: 5px 18px;
            border-radius: 20px;
            text-transform: uppercase;
            letter-spacing: 0.03em;
            white-space: nowrap;
        }

        .pagebolt-price-label {
            font-size: 1.15rem;
            font-weight: 700;
            color: var(--color-accent-ink-strong);
            margin: 10px 0 4px;
        }

        .pagebolt-price-supply {
            font-size: 0.85rem;
            color: var(--color-neutral-gray-mid);
            margin-bottom: 16px;
        }

        .pagebolt-price-img {
            width: 100%;
            height: auto;
            margin: 0 auto 16px;
        }

        .pagebolt-price-amount {
            font-size: 2.2rem;
            font-weight: 700;
            color: var(--color-accent-ink-strong);
            line-height: 1.1;
        }

        .pagebolt-price-amount small {
            font-size: 0.5em;
            font-weight: 600;
            color: var(--color-muted);
        }

        .pagebolt-price-total {
            font-size: 0.9rem;
            color: var(--color-muted);
            margin: 4px 0;
        }

        .pagebolt-price-original {
            text-decoration: line-through;
            color: var(--color-accent-red);
            font-size: 0.9rem;
        }

        .pagebolt-price-shipping {
            font-size: 0.85rem;
            color: var(--color-neutral-gray-mid);
            margin-top: 4px;
        }

        .pagebolt-pricing-footer {
            text-align: center;
            margin-top: 32px;
            font-size: 1.05rem;
            color: var(--color-muted);
        }

        /* ── Guarantee ── */
        .pagebolt-guarantee {
            padding: 64px 24px;
        }

        .pagebolt-guarantee-inner {
            max-width: 900px;
            margin: 0 auto;
            display: flex;
            align-items: center;
            gap: 40px;
            background: var(--color-neutral-gray-lighter);
            border-radius: var(--radius-xl);
            padding: 40px;
        }

        .pagebolt-guarantee-badge {
            flex-shrink: 0;
            width: 140px;
        }

        .pagebolt-guarantee-badge img {
            width: 100%;
        }

        .pagebolt-guarantee-badge-fallback {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            border: 4px solid var(--color-accent);
            display: flex;
            align-items: center;
            justify-content: center;
            text-align: center;
            font-weight: 700;
            font-size: 0.85rem;
            color: var(--color-accent-ink);
            padding: 12px;
            line-height: 1.2;
        }

        .pagebolt-guarantee h3 {
            font-size: 1.4rem;
            font-weight: 700;
            color: var(--color-accent-ink-strong);
            margin: 0 0 12px;
        }

        .pagebolt-guarantee p {
            font-size: 1rem;
            line-height: 1.6;
            color: var(--color-muted);
        }

        /* ── Section CTAs ── */
<?php pagebolt_cta_styles(); ?>
        .pb-cta { text-align: center; }
        .pagebolt-trust .pb-cta,
        .pagebolt-about .pb-cta { text-align: start; }
        .pb-cta--button .pagebolt-btn-cta { min-width: 0; }

        /* ── FAQ ── */
        .pagebolt-faq {
            padding: 64px 24px;
        }

        .pagebolt-faq-inner {
            max-width: 800px;
            margin: 0 auto;
        }

        .pagebolt-faq h2 {
            text-align: center;
            margin-bottom: 32px;
        }

        .pagebolt-faq-item {
            border-bottom: 1px solid var(--color-neutral-gray);
            overflow: hidden;
        }

        .pagebolt-faq-question {
            width: 100%;
            padding: 18px 40px 18px 0;
            background: none;
            border: none;
            font-family: var(--font-main);
            font-size: 1.05rem;
            font-weight: 600;
            color: var(--color-accent-ink-strong);
            text-align: left;
            cursor: pointer;
            position: relative;
            transition: color 0.2s;
        }

        .pagebolt-faq-question:hover {
            color: var(--color-accent-ink);
        }

        .pagebolt-faq-question::after {
            content: '+';
            position: absolute;
            right: 0;
            top: 50%;
            transform: translateY(-50%);
            font-size: 1.4rem;
            font-weight: 400;
            color: var(--color-accent-ink);
            transition: transform 0.3s;
        }

        .pagebolt-faq-item.open .pagebolt-faq-question::after {
            content: '−';
        }

        .pagebolt-faq-answer {
            max-height: 0;
            overflow: hidden;
            transition: max-height 0.35s ease, padding 0.35s ease;
            font-size: 0.95rem;
            line-height: 1.6;
            color: var(--color-muted);
            padding: 0 0 0 0;
        }

        .pagebolt-faq-item.open .pagebolt-faq-answer {
            max-height: 500px;
            padding: 0 0 18px 0;
        }

        /* ── References ── */
        .pagebolt-references {
            padding: 40px 24px;
            background: var(--color-neutral-gray-lighter);
        }

        .pagebolt-references-inner {
            max-width: 900px;
            margin: 0 auto;
        }

        .pagebolt-references summary {
            font-size: 1rem;
            font-weight: 700;
            color: var(--color-accent-ink-strong);
            cursor: pointer;
            padding: 8px 0;
        }

        .pagebolt-references ol {
            margin: 16px 0 0 20px;
            font-size: 0.85rem;
            line-height: 1.7;
            color: var(--color-muted);
        }

        /* ── Disclosure ── */
        .pagebolt-disclosure {
            max-width: 900px;
            margin: 24px auto;
            padding: 16px 24px;
            background: var(--color-neutral-gray-lighter);
            border-radius: var(--radius-md);
            font-size: 0.85rem;
            line-height: 1.6;
            color: var(--color-muted);
            text-align: center;
        }

        /* ── Footer ── */
        .pagebolt-footer {
            background: var(--color-band);
            color: var(--color-muted);
            padding: 40px 24px 32px;
            text-align: center;
        }

        .pagebolt-footer-inner {
            max-width: 900px;
            margin: 0 auto;
        }

        .pagebolt-footer-disclaimer {
            font-size: 0.8rem;
            line-height: 1.6;
            color: var(--color-muted);
            opacity: 0.8;
            margin-bottom: 16px;
        }

        .pagebolt-footer-brand {
            font-size: 0.85rem;
            color: var(--color-muted);
            opacity: 0.7;
        }

        /* ── Responsive ── */
        @media (max-width: 968px) {
            .pagebolt-hero-inner {
                grid-template-columns: 1fr;
                text-align: center;
            }

            .pagebolt-hero h1 {
                font-size: 2.2rem;
            }

            .pagebolt-hero-sub {
                margin-left: auto;
                margin-right: auto;
            }

            .pagebolt-hero-img {
                order: -1;
            }

            .pagebolt-hero-img img {
                max-width: 260px;
                max-height: 300px;
                margin: 0 auto;
            }

            .pagebolt-about {
                grid-template-columns: 1fr;
                text-align: center;
            }

            .pagebolt-about img {
                max-width: 400px;
                margin: 0 auto;
            }

            .pagebolt-ingredients-grid {
                grid-template-columns: 1fr;
            }

            .pagebolt-checklist-grid {
                grid-template-columns: repeat(2, 1fr);
            }

            .pagebolt-bonuses-grid,
            .pagebolt-bonuses-grid.is-cols-1,
            .pagebolt-bonuses-grid.is-cols-2 {
                grid-template-columns: 1fr;
                max-width: 400px;
                margin: 0 auto;
            }

            .pagebolt-testimonials-grid,
            .pagebolt-testimonials-grid.is-cols-1,
            .pagebolt-testimonials-grid.is-cols-2 {
                grid-template-columns: 1fr;
                max-width: 500px;
                margin: 0 auto;
            }

            /* The count modifiers carry higher specificity than this rule, so
               they have to be reset here too or a two-package page would keep
               two columns on a phone. */
            .pagebolt-pricing-grid,
            .pagebolt-pricing-grid.is-cols-1,
            .pagebolt-pricing-grid.is-cols-2 {
                grid-template-columns: 1fr;
                max-width: 400px;
                margin: 0 auto;
            }

            .pagebolt-price-card.best-value {
                transform: none;
                order: -1;
            }

            .pagebolt-price-card.best-value:hover {
                transform: translateY(-3px);
            }

            .pagebolt-guarantee-inner {
                flex-direction: column;
                text-align: center;
            }

            .pagebolt-trust {
                flex-direction: column;
                text-align: center;
            }

            .pagebolt-nav-links {
                display: none;
            }

            .pagebolt-nav-toggle {
                display: block;
            }

            .pagebolt-nav-links.open {
                display: flex;
                flex-direction: column;
                position: absolute;
                top: 68px;
                left: 0;
                right: 0;
                background: var(--color-surface);
                padding: 16px 24px;
                gap: 16px;
                box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
            }
        }

        @media (max-width: 600px) {
            .pagebolt-hero {
                min-height: 70vh;
                padding: 88px 16px 40px;
            }

            .pagebolt-hero h1 {
                font-size: 1.8rem;
            }

            .pagebolt-checklist-grid {
                grid-template-columns: 1fr;
            }

            .pagebolt-section h2 {
                font-size: 1.5rem;
            }

            .pagebolt-banner {
                font-size: 1.3rem;
            }
        }
    </style>
    <?php pagebolt_custom_script( $post_id, 'head' ); ?>
</head>

<body>

    <!-- Navbar -->
    <nav class="pagebolt-nav">
        <div class="pagebolt-nav-inner">
            <?php if ($brand_logo) : ?>
                <a href="#" class="pagebolt-nav-logo"><img src="<?php echo esc_url($brand_logo); ?>" alt="<?php echo esc_attr($brand_name); ?>"></a>
            <?php else : ?>
                <a href="#" class="pagebolt-nav-logo-text"><?php echo esc_html($brand_name); ?></a>
            <?php endif; ?>

            <button class="pagebolt-nav-toggle" aria-label="Menu">
                <span></span><span></span><span></span>
            </button>

            <ul class="pagebolt-nav-links">
                <?php foreach ($nav_links as $link) : ?>
                    <li><a href="<?php echo esc_attr($link['href']); ?>"><?php echo esc_html($link['label']); ?></a></li>
                <?php endforeach; ?>
                <?php if ( pagebolt_section_on( $se, 'pricing' ) && ! empty($pricing['options'])) : ?>
                    <li><a href="#pricing" class="pagebolt-nav-cta"><?php echo esc_html($cta_text); ?></a></li>
                <?php else : ?>
                    <li><a href="<?php echo esc_url($affiliate_link); ?>" class="pagebolt-nav-cta"><?php echo esc_html($cta_text); ?></a></li>
                <?php endif; ?>
            </ul>
        </div>
    </nav>

    <?php if ( pagebolt_section_on( $se, 'hero' ) ) : ?>
    <!-- Hero -->
    <section class="pagebolt-hero">
        <div class="pagebolt-hero-inner">
            <div class="pagebolt-hero-text">
                <?php if ($hero['badge']) : ?>
                    <div class="pagebolt-hero-badge"><?php echo esc_html($hero['badge']); ?></div>
                <?php endif; ?>
                <?php // A generated page may have no headline; the product name always exists. ?>
                <?php $hero_headline = $hero['headline'] ?: $product_name; ?>
                <?php if ($hero_headline) : ?>
                    <?php pagebolt_heading( 'h1', $hero_headline ); ?>
                <?php endif; ?>
                <?php if ($hero['subheadline']) : ?>
                    <p class="pagebolt-hero-sub"><?php echo esc_html($hero['subheadline']); ?></p>
                <?php endif; ?>
                <?php if ( pagebolt_section_on( $se, 'pricing' ) && ! empty($pricing['options'])) : ?>
                    <a href="#pricing" class="pagebolt-btn-cta"><?php echo esc_html($cta_text); ?></a>
                <?php else : ?>
                    <a href="<?php echo esc_url($affiliate_link); ?>" class="pagebolt-btn-cta"><?php echo esc_html($cta_text); ?></a>
                <?php endif; ?>
            </div>
            <?php if ($main_image) : ?>
                <div class="pagebolt-hero-img">
                    <img src="<?php echo esc_url($main_image); ?>" alt="<?php echo esc_attr($product_name); ?>">
                </div>
            <?php endif; ?>
        </div>
    </section>
    <?php endif; ?>

    <?php if ( pagebolt_section_on( $se, 'problem' ) && $problem['text']) : ?>
        <!-- Discovery / Problem -->
        <section class="pagebolt-discovery <?php echo esc_attr( pagebolt_band() ); ?>">
            <div class="pagebolt-discovery-inner">
                <?php if ($problem['label']) : ?>
                    <div class="pagebolt-discovery-label"><?php echo esc_html($problem['label']); ?></div>
                <?php endif; ?>
                <p><?php echo esc_html($problem['text']); ?></p>
                <?php if ($problem['hint']) : ?>
                    <p class="pagebolt-discovery-hint"><?php echo esc_html($problem['hint']); ?></p>
                <?php endif; ?>
                <?php if ($problem['detail']) : ?>
                    <p><?php echo esc_html($problem['detail']); ?></p>
                <?php endif; ?>
                <?php if (! empty($references) && ! empty($problem['ref_link_text'])) : ?>
                    <a href="#references"><?php echo esc_html($problem['ref_link_text']); ?></a>
                <?php endif; ?>
                <?php $section_cta( 'problem' ); ?>
            </div>
        </section>
    <?php endif; ?>

    <?php if ( pagebolt_section_on( $se, 'solution' ) && $solution['headline']) : ?>
        <!-- Solution Banner -->
        <?php if ($solution['banner']) : ?>
            <div class="pagebolt-banner pagebolt-banner-forest"><?php echo esc_html($solution['banner']); ?></div>
        <?php endif; ?>

        <!-- About / Solution -->
        <div id="about"></div>
        <section class="pagebolt-about <?php echo esc_attr( pagebolt_band() ); ?>">
            <?php if ($main_image) : ?>
                <img src="<?php echo esc_url($main_image); ?>" alt="<?php echo esc_attr($product_name); ?>">
            <?php endif; ?>
            <div>
                <?php pagebolt_heading( 'h2', $solution['headline'] ?? '' ); ?>
                <?php if ($solution['text']) : ?>
                    <p><?php echo esc_html($solution['text']); ?></p>
                <?php endif; ?>
                <?php if ($solution['extra']) : ?>
                    <p><?php echo esc_html($solution['extra']); ?></p>
                <?php endif; ?>
                <?php $section_cta( 'solution' ); ?>
            </div>
        </section>
    <?php endif; ?>

    <?php if ( pagebolt_section_on( $se, 'trust' ) && $trust['text']) : ?>
        <!-- Doctor Trust -->
        <section class="pagebolt-trust <?php echo esc_attr( pagebolt_band() ); ?>">
            <img src="<?php echo esc_url(( $trust['image'] ?? '' ) ?: $placeholder); ?>" alt="<?php echo esc_attr( pagebolt_ui_string( 'expert_alt', $language ) ); ?>">
            <div>
                <p><?php echo esc_html($trust['text']); ?></p>
                <?php $section_cta( 'trust' ); ?>
            </div>
        </section>
    <?php endif; ?>

    <?php if ( pagebolt_section_on( $se, 'ingredients' ) && ! empty($ingredients['items'])) : ?>
        <!-- Ingredients -->
        <div id="ingredients"></div>
        <section class="pagebolt-ingredients <?php echo esc_attr( pagebolt_band(true) ); ?>">
            <div class="pagebolt-ingredients-inner">
                <?php if ($ingredients['headline'] || $ingredients['description']) : ?>
                    <div class="pagebolt-ingredients-header">
                        <?php if ($ingredients['headline']) : ?>
                            <?php pagebolt_heading( 'h2', $ingredients['headline'] ?? '' ); ?>
                        <?php endif; ?>
                        <?php if ($ingredients['description']) : ?>
                            <p class="pagebolt-section-desc"><?php echo esc_html($ingredients['description']); ?></p>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
                <div class="pagebolt-ingredients-grid">
                    <?php foreach ($ingredients['items'] as $item) : ?>
                        <div class="pagebolt-ingredient-card">
                            <?php pagebolt_heading( 'h3', $item['name'] ?? '' ); ?>
                            <?php if (! empty($item['benefits'])) : ?>
                                <ul>
                                    <?php foreach ($item['benefits'] as $benefit) : ?>
                                        <li><?php echo esc_html($benefit); ?></li>
                                    <?php endforeach; ?>
                                </ul>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
                <?php $section_cta( 'ingredients' ); ?>
            </div>
        </section>
    <?php endif; ?>

    <?php if ( pagebolt_section_on( $se, 'checklist' ) && ! empty($checklist)) : ?>
        <!-- Checklist -->
        <section class="pagebolt-checklist-section <?php echo esc_attr( pagebolt_band() ); ?>">
            <div class="pagebolt-checklist-grid">
                <?php foreach ($checklist as $check_item) : ?>
                    <div class="pagebolt-checklist-item">
                        <span class="pagebolt-checklist-icon">&#10003;</span>
                        <?php echo esc_html($check_item); ?>
                    </div>
                <?php endforeach; ?>
            </div>
            <?php $section_cta( 'checklist' ); ?>
        </section>
    <?php endif; ?>

    <?php if ( pagebolt_section_on( $se, 'bonuses' ) && ! empty($bonuses['items'])) : ?>
        <!-- Bonuses -->
        <section class="pagebolt-bonuses <?php echo esc_attr( pagebolt_band() ); ?>">
            <div class="pagebolt-bonuses-inner">
                <?php if ($bonuses['headline']) : ?>
                    <div class="pagebolt-bonuses-header">
                        <?php pagebolt_heading( 'h2', $bonuses['headline'] ?? '' ); ?>
                    </div>
                <?php endif; ?>
                <div class="pagebolt-bonuses-grid<?php echo count($bonuses['items']) < 3 ? ' is-cols-' . count($bonuses['items']) : ''; ?>">
                    <?php foreach ($bonuses['items'] as $i => $bonus) : ?>
                        <div class="pagebolt-bonus-card">
                            <div class="pagebolt-bonus-top">
                                <div class="pagebolt-bonus-number"><?php echo esc_html( sprintf( pagebolt_ui_string( 'bonus_label', $language ), (int) ( $i + 1 ) ) ); ?></div>
                                <?php pagebolt_heading( 'h3', $bonus['title'] ?? '' ); ?>
                            </div>
                            <div class="pagebolt-bonus-body">
                                <?php if (! empty($bonus['description'])) : ?>
                                    <p><?php echo esc_html($bonus['description']); ?></p>
                                <?php endif; ?>
                                <?php if (! empty($bonus['original_price'])) : ?>
                                    <div class="pagebolt-bonus-price">
                                        <?php echo esc_html($bonuses['rrp_label'] ?? 'De'); ?> <span><?php echo esc_html($pricing['currency'] ?? '$'); ?><?php echo esc_html($bonus['original_price']); ?></span>
                                        &nbsp;<span class="pagebolt-bonus-free"><?php echo esc_html($bonuses['free_label'] ?? 'GRÁTIS'); ?></span>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                <?php if ($bonuses['footer']) : ?>
                    <p class="pagebolt-bonuses-footer"><?php echo wp_kses_post($bonuses['footer']); ?></p>
                <?php endif; ?>
                <?php $section_cta( 'bonuses' ); ?>
            </div>
        </section>
    <?php endif; ?>

    <?php if ( pagebolt_section_on( $se, 'testimonials' ) && ! empty($testimonials['items'])) : ?>
        <!-- Testimonials -->
        <?php if ($testimonials['banner']) : ?>
            <div class="pagebolt-banner pagebolt-banner-gradient"><?php echo esc_html($testimonials['banner']); ?></div>
        <?php endif; ?>
        <section class="pagebolt-testimonials <?php echo esc_attr( pagebolt_band() ); ?>">
            <div class="pagebolt-testimonials-inner">
                <div class="pagebolt-testimonials-grid<?php echo count($testimonials['items']) < 3 ? ' is-cols-' . count($testimonials['items']) : ''; ?>">
                    <?php foreach ($testimonials['items'] as $review) : ?>
                        <div class="pagebolt-testimonial-card">
                            <?php
                            $rating = isset($review['rating']) ? (int) $review['rating'] : 5;
                            echo '<div class="pagebolt-testimonial-stars">' . str_repeat('&#9733;', $rating) . '</div>';
                            ?>
                            <?php if (! empty($review['headline'])) : ?>
                                <div class="pagebolt-testimonial-headline"><?php echo esc_html($review['headline']); ?></div>
                            <?php endif; ?>
                            <?php if (! empty($review['quote'])) : ?>
                                <p class="pagebolt-testimonial-quote">"<?php echo esc_html($review['quote']); ?>"</p>
                            <?php endif; ?>
                            <div class="pagebolt-testimonial-author"><?php echo esc_html($review['name'] ?? ''); ?></div>
                            <?php if (! empty($review['location'])) : ?>
                                <div class="pagebolt-testimonial-location"><?php echo esc_html($review['location']); ?></div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
                <?php $section_cta( 'testimonials' ); ?>
            </div>
        </section>
    <?php endif; ?>

    <?php if ( pagebolt_section_on( $se, 'pricing' ) && ! empty($pricing['options'])) : ?>
        <!-- Pricing -->
        <div id="pricing"></div>
        <section class="pagebolt-pricing <?php echo esc_attr( pagebolt_band(true) ); ?>">
            <div class="pagebolt-pricing-inner">
                <?php if ($pricing['headline']) : ?>
                    <div class="pagebolt-pricing-header">
                        <?php pagebolt_heading( 'h2', $pricing['headline'] ?? '' ); ?>
                    </div>
                <?php endif; ?>
                <div class="pagebolt-pricing-grid<?php echo count($pricing['options']) < 3 ? ' is-cols-' . count($pricing['options']) : ''; ?>">
                    <?php foreach ($pricing['options'] as $option) : ?>
                        <?php
                        $variant = $option['variant'] ?? 'basic';
                        $card_class = 'pagebolt-price-card';
                        if ($variant === 'best-value') $card_class .= ' best-value';
                        ?>
                        <div class="<?php echo esc_attr($card_class); ?>">
                            <?php if ($variant === 'best-value') : ?>
                                <div class="pagebolt-price-badge"><?php echo esc_html($pricing['best_value_badge'] ?? 'Melhor Custo-Benefício'); ?></div>
                            <?php elseif ($variant === 'popular') : ?>
                                <div class="pagebolt-price-badge" style="background: var(--color-accent);"><?php echo esc_html($pricing['popular_badge'] ?? 'Mais Popular'); ?></div>
                            <?php endif; ?>

                            <div class="pagebolt-price-label"><?php echo esc_html($option['label'] ?? ''); ?></div>
                            <?php if (! empty($option['supply_days'])) : ?>
                                <div class="pagebolt-price-supply"><?php echo esc_html($option['supply_days']); ?> <?php echo esc_html($pricing['supply_label'] ?? 'Dias de Suprimento'); ?></div>
                            <?php endif; ?>

                            <img src="<?php echo esc_url(( $option['image'] ?? '' ) ?: $placeholder); ?>" alt="" class="pagebolt-price-img">

                            <?php if (isset($option['price_per_unit'])) : ?>
                                <div class="pagebolt-price-amount">
                                    <?php echo esc_html($pricing['currency'] ?? '$'); ?><?php echo esc_html($option['price_per_unit']); ?><small><?php echo esc_html($pricing['per_unit_label'] ?? '/frasco'); ?></small>
                                </div>
                            <?php endif; ?>

                            <?php if (! empty($option['total_price'])) : ?>
                                <div class="pagebolt-price-total"><?php echo esc_html($pricing['total_label'] ?? 'Total:'); ?> <?php echo esc_html($pricing['currency'] ?? '$'); ?><?php echo esc_html($option['total_price']); ?></div>
                            <?php endif; ?>

                            <?php if (! empty($option['original_price'])) : ?>
                                <div class="pagebolt-price-original"><?php echo esc_html($pricing['currency'] ?? '$'); ?><?php echo esc_html($option['original_price']); ?></div>
                            <?php endif; ?>

                            <?php if (! empty($option['shipping'])) : ?>
                                <div class="pagebolt-price-shipping"><?php echo esc_html($option['shipping']); ?></div>
                            <?php endif; ?>

                            <?php $btn_link = ! empty($option['link']) ? $option['link'] : $affiliate_link; ?>
                            <a href="<?php echo esc_url($btn_link); ?>" class="pagebolt-btn-order" data-pb-cta><?php echo esc_html($cta_text); ?></a>
                        </div>
                    <?php endforeach; ?>
                </div>
                <?php if ($pricing['reviews_text']) : ?>
                    <p class="pagebolt-pricing-footer"><?php echo wp_kses_post($pricing['reviews_text']); ?></p>
                <?php endif; ?>
            </div>
        </section>
    <?php endif; ?>

    <?php if ( pagebolt_section_on( $se, 'guarantee' ) && $guarantee['title']) : ?>
        <!-- Guarantee -->
        <section class="pagebolt-guarantee <?php echo esc_attr( pagebolt_band() ); ?>">
            <div class="pagebolt-guarantee-inner">
                <div class="pagebolt-guarantee-badge">
                    <img src="<?php echo esc_url(( $guarantee['image'] ?? '' ) ?: $placeholder); ?>" alt="<?php echo esc_attr( pagebolt_ui_string( 'guarantee_alt', $language ) ); ?>">
                </div>
                <div>
                    <?php pagebolt_heading( 'h3', $guarantee['title'] ?? '' ); ?>
                    <?php if ($guarantee['description']) : ?>
                        <p><?php echo esc_html($guarantee['description']); ?></p>
                    <?php endif; ?>
                    <?php $section_cta( 'guarantee' ); ?>
                </div>
            </div>
        </section>
    <?php endif; ?>

    <?php if ( pagebolt_section_on( $se, 'faq' ) && ! empty($faq_items)) : ?>
        <!-- FAQ -->
        <div id="faq"></div>
        <section class="pagebolt-faq <?php echo esc_attr( pagebolt_band() ); ?>">
            <div class="pagebolt-faq-inner">
                <?php pagebolt_heading( 'h2', $content['faq_headline'] ?? '' ); ?>
                <?php foreach ($faq_items as $faq) : ?>
                    <div class="pagebolt-faq-item">
                        <button class="pagebolt-faq-question" type="button">
                            <?php echo esc_html($faq['question'] ?? ''); ?>
                        </button>
                        <div class="pagebolt-faq-answer">
                            <?php echo esc_html($faq['answer'] ?? ''); ?>
                        </div>
                    </div>
                <?php endforeach; ?>
                <?php $section_cta( 'faq' ); ?>
            </div>
        </section>
    <?php endif; ?>

    <?php if ( pagebolt_section_on( $se, 'pricing' ) && ! empty($pricing['options'])) : ?>
        <!-- Final CTA (repeat pricing) -->
        <section class="pagebolt-pricing <?php echo esc_attr( pagebolt_band(true) ); ?>">
            <div class="pagebolt-pricing-inner">
                <?php if ($pricing['headline']) : ?>
                    <div class="pagebolt-pricing-header">
                        <?php pagebolt_heading( 'h2', $pricing['headline'] ?? '' ); ?>
                    </div>
                <?php endif; ?>
                <div class="pagebolt-pricing-grid<?php echo count($pricing['options']) < 3 ? ' is-cols-' . count($pricing['options']) : ''; ?>">
                    <?php foreach ($pricing['options'] as $option) : ?>
                        <?php
                        $variant = $option['variant'] ?? 'basic';
                        $card_class = 'pagebolt-price-card';
                        if ($variant === 'best-value') $card_class .= ' best-value';
                        ?>
                        <div class="<?php echo esc_attr($card_class); ?>">
                            <?php if ($variant === 'best-value') : ?>
                                <div class="pagebolt-price-badge"><?php echo esc_html($pricing['best_value_badge'] ?? 'Melhor Custo-Benefício'); ?></div>
                            <?php elseif ($variant === 'popular') : ?>
                                <div class="pagebolt-price-badge" style="background: var(--color-accent);"><?php echo esc_html($pricing['popular_badge'] ?? 'Mais Popular'); ?></div>
                            <?php endif; ?>
                            <div class="pagebolt-price-label"><?php echo esc_html($option['label'] ?? ''); ?></div>
                            <?php if (! empty($option['supply_days'])) : ?>
                                <div class="pagebolt-price-supply"><?php echo esc_html($option['supply_days']); ?> <?php echo esc_html($pricing['supply_label'] ?? 'Dias de Suprimento'); ?></div>
                            <?php endif; ?>
                            <img src="<?php echo esc_url(( $option['image'] ?? '' ) ?: $placeholder); ?>" alt="" class="pagebolt-price-img">
                            <?php if (isset($option['price_per_unit'])) : ?>
                                <div class="pagebolt-price-amount"><?php echo esc_html($pricing['currency'] ?? '$'); ?><?php echo esc_html($option['price_per_unit']); ?><small><?php echo esc_html($pricing['per_unit_label'] ?? '/frasco'); ?></small></div>
                            <?php endif; ?>
                            <?php if (! empty($option['total_price'])) : ?>
                                <div class="pagebolt-price-total"><?php echo esc_html($pricing['total_label'] ?? 'Total:'); ?> <?php echo esc_html($pricing['currency'] ?? '$'); ?><?php echo esc_html($option['total_price']); ?></div>
                            <?php endif; ?>
                            <?php if (! empty($option['original_price'])) : ?>
                                <div class="pagebolt-price-original"><?php echo esc_html($pricing['currency'] ?? '$'); ?><?php echo esc_html($option['original_price']); ?></div>
                            <?php endif; ?>
                            <?php if (! empty($option['shipping'])) : ?>
                                <div class="pagebolt-price-shipping"><?php echo esc_html($option['shipping']); ?></div>
                            <?php endif; ?>
                            <?php $btn_link = ! empty($option['link']) ? $option['link'] : $affiliate_link; ?>
                            <a href="<?php echo esc_url($btn_link); ?>" class="pagebolt-btn-order" data-pb-cta><?php echo esc_html($cta_text); ?></a>
                        </div>
                    <?php endforeach; ?>
                </div>
                <?php if ($pricing['reviews_text']) : ?>
                    <p class="pagebolt-pricing-footer"><?php echo wp_kses_post($pricing['reviews_text']); ?></p>
                <?php endif; ?>
            </div>
        </section>
    <?php endif; ?>

    <?php if ( pagebolt_section_on( $se, 'references' ) && ! empty($references)) : ?>
        <!-- References -->
        <div id="references"></div>
        <section class="pagebolt-references <?php echo esc_attr( pagebolt_band(true) ); ?>">
            <div class="pagebolt-references-inner">
                <details>
                    <summary><?php echo esc_html($content['references_title'] ?? 'Referências Científicas'); ?></summary>
                    <ol>
                        <?php foreach ($references as $ref) : ?>
                            <li><?php echo esc_html($ref); ?></li>
                        <?php endforeach; ?>
                    </ol>
                </details>
                <?php $section_cta( 'references' ); ?>
            </div>
        </section>
    <?php endif; ?>

    <?php if ( pagebolt_section_on( $se, 'disclosure' ) && $disclosure_txt) : ?>
        <!-- Affiliate Disclosure -->
        <div class="pagebolt-disclosure"><?php echo esc_html($disclosure_txt); ?></div>
    <?php endif; ?>

    <?php if ( pagebolt_section_on( $se, 'footer' ) ) : ?>
    <!-- Footer -->
    <footer class="pagebolt-footer">
        <div class="pagebolt-footer-inner">
            <?php if ($footer_data['disclaimer']) : ?>
                <p class="pagebolt-footer-disclaimer"><?php echo esc_html($footer_data['disclaimer']); ?></p>
            <?php endif; ?>
            <p class="pagebolt-footer-brand">&copy; <?php echo date('Y'); ?> <?php echo esc_html($brand_name); ?> | <?php echo esc_html(($footer_data['copyright'] ?? '') ?: pagebolt_ui_string('rights_reserved', $language)); ?></p>
            <p style="font-size:0.75rem;margin-top:6px;opacity:.85"><?php pagebolt_footer_legal_links( $language ); ?></p>
        </div>
    </footer>
    <?php endif; ?>

    <script>
        (function() {
            // Navbar scroll effect
            var nav = document.querySelector('.pagebolt-nav');
            if (nav) {
                window.addEventListener('scroll', function() {
                    nav.classList.toggle('scrolled', window.scrollY > 10);
                });
            }

            // Mobile menu toggle
            var toggle = document.querySelector('.pagebolt-nav-toggle');
            var links = document.querySelector('.pagebolt-nav-links');
            if (toggle && links) {
                toggle.addEventListener('click', function() {
                    links.classList.toggle('open');
                });
                links.addEventListener('click', function(e) {
                    if (e.target.tagName === 'A') links.classList.remove('open');
                });
            }

            // FAQ accordion
            document.querySelectorAll('.pagebolt-faq-question').forEach(function(btn) {
                btn.addEventListener('click', function() {
                    var item = btn.parentElement;
                    var isOpen = item.classList.contains('open');
                    document.querySelectorAll('.pagebolt-faq-item.open').forEach(function(el) {
                        el.classList.remove('open');
                    });
                    if (!isOpen) item.classList.add('open');
                });
            });

            // Smooth scroll for anchor links
            document.querySelectorAll('a[href^="#"]').forEach(function(a) {
                a.addEventListener('click', function(e) {
                    var target = document.querySelector(a.getAttribute('href'));
                    if (target) {
                        e.preventDefault();
                        var offset = 80;
                        var y = target.getBoundingClientRect().top + window.pageYOffset - offset;
                        window.scrollTo({
                            top: y,
                            behavior: 'smooth'
                        });
                    }
                });
            });
        })();
    </script>
    <?php pagebolt_advertiser_block( $meta ); ?>
    <?php pagebolt_tracking_script( $meta ); ?>
    <?php pagebolt_custom_script( $post_id, 'body' ); ?>
</body>

</html>