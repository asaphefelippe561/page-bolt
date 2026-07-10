<?php
if (! defined('ABSPATH')) exit;

$post_id        = get_the_ID();
$meta           = PageBolt_CPT::get_presell_meta($post_id);
$placeholder    = PAGEBOLT_PLUGIN_URL . 'assets/images/placeholder.png';
$product_name   = $meta['product_name'] ?: 'Product';
$affiliate_link = $meta['affiliate_link'] ?: '#';
$brand_name     = $meta['brand_name'] ?: $product_name;
$brand_logo     = $meta['brand_logo'] ?: '';
$color_primary  = $meta['color_primary'] ?: '#007953';
$color_button   = $meta['color_button'] ?: '#eefe3c';
$cta_text       = $meta['cta_text'] ?: 'Order Now';
$main_image     = $meta['main_image'] ?: $placeholder;
$language       = $meta['language'] ?: 'en';
$content        = is_array($meta['content']) ? $meta['content'] : array();
$disclosure_txt = $meta['content']['disclosure'] ?? '';

if (! function_exists('pagebolt_color_mix')) {
    function pagebolt_color_mix($hex, $amount)
    {
        $hex = ltrim($hex, '#');
        if (strlen($hex) === 3) {
            $hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
        }
        $r = hexdec(substr($hex, 0, 2));
        $g = hexdec(substr($hex, 2, 2));
        $b = hexdec(substr($hex, 4, 2));
        if ($amount > 0) {
            $r += (255 - $r) * $amount / 100;
            $g += (255 - $g) * $amount / 100;
            $b += (255 - $b) * $amount / 100;
        } else {
            $f = (100 + $amount) / 100;
            $r *= $f;
            $g *= $f;
            $b *= $f;
        }
        return sprintf('#%02x%02x%02x', max(0, min(255, (int)$r)), max(0, min(255, (int)$g)), max(0, min(255, (int)$b)));
    }
}

if (! function_exists('pagebolt_text_contrast')) {
    function pagebolt_text_contrast($hex)
    {
        $hex = ltrim($hex, '#');
        $r = hexdec(substr($hex, 0, 2));
        $g = hexdec(substr($hex, 2, 2));
        $b = hexdec(substr($hex, 4, 2));
        return ($r * 299 + $g * 587 + $b * 114) / 1000 > 128 ? '#272727' : '#ffffff';
    }
}

$c_dark    = pagebolt_color_mix($color_primary, -40);
$c_light   = pagebolt_color_mix($color_primary, 30);
$c_lighter = pagebolt_color_mix($color_primary, 85);
$btn_text  = pagebolt_text_contrast($color_button);

$defaults = PageBolt_CPT::get_template_defaults('robust');

if (! function_exists('pagebolt_deep_merge')) {
    function pagebolt_deep_merge($defaults, $overrides)
    {
        $merged = $defaults;
        foreach ($overrides as $key => $value) {
            if (is_array($value) && isset($defaults[$key]) && is_array($defaults[$key]) && ! isset($value[0])) {
                $merged[$key] = pagebolt_deep_merge($defaults[$key], $value);
            } elseif ($value !== '' && $value !== null) {
                $merged[$key] = $value;
            }
        }
        return $merged;
    }
}

$content = pagebolt_deep_merge($defaults, $content);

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
if ( ! function_exists( 'pagebolt_section_on' ) ) {
    function pagebolt_section_on( $se, $key ) {
        return ! isset( $se[ $key ] ) || (bool) $se[ $key ];
    }
}

$nav_links = array();
if ( pagebolt_section_on( $se, 'solution' ) && $solution['headline'] ) $nav_links[] = array( 'label' => sprintf( 'About %s', $product_name ), 'href' => '#about' );
if ( pagebolt_section_on( $se, 'ingredients' ) && ! empty( $ingredients['items'] ) ) $nav_links[] = array( 'label' => 'Ingredients', 'href' => '#ingredients' );
if ( pagebolt_section_on( $se, 'faq' ) && ! empty( $faq_items ) ) $nav_links[] = array( 'label' => 'FAQ', 'href' => '#faq' );
?>
<!DOCTYPE html>
<html lang="<?php echo esc_attr($language); ?>">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?php echo esc_html($product_name); ?></title>
    <meta name="robots" content="noindex, nofollow">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Quicksand:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --color-primary: <?php echo esc_attr($color_primary); ?>;
            --color-primary-dark: <?php echo esc_attr($c_dark); ?>;
            --color-primary-light: <?php echo esc_attr($c_light); ?>;
            --color-primary-lighter: <?php echo esc_attr($c_lighter); ?>;
            --color-button: <?php echo esc_attr($color_button); ?>;
            --color-button-text: <?php echo esc_attr($btn_text); ?>;
            --color-accent-red: #d54545;
            --color-neutral-white: #ffffff;
            --color-neutral-off-white: #f9f8da;
            --color-neutral-gray-lighter: #f5f5f5;
            --color-neutral-gray: #efefef;
            --color-neutral-gray-mid: #c1c4ca;
            --color-neutral-dark: #272727;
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
            color: var(--color-neutral-dark);
            background: var(--color-neutral-white);
            -webkit-font-smoothing: antialiased;
            scroll-behavior: smooth;
        }

        img {
            max-width: 100%;
            height: auto;
            display: block;
        }

        a {
            color: var(--color-primary);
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
            background: rgba(255, 255, 255, 0.97);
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
            color: var(--color-primary);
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
            color: var(--color-primary);
            text-decoration: none;
        }

        .pagebolt-nav-cta {
            display: inline-flex;
            align-items: center;
            padding: 10px 24px;
            background: var(--color-primary);
            color: #fff !important;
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
            background: linear-gradient(135deg, var(--color-primary) 0%, var(--color-primary-light) 100%);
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
            background: rgba(255, 255, 255, 0.2);
            color: #fff;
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
            color: #fff;
            margin: 0 0 20px;
        }

        .pagebolt-hero-sub {
            font-size: 1.15rem;
            line-height: 1.6;
            color: rgba(255, 255, 255, 0.9);
            margin: 0 0 32px;
            max-width: 520px;
        }

        .pagebolt-hero-img {
            text-align: center;
        }

        .pagebolt-hero-img img {
            max-width: 100%;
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
            color: var(--color-primary-dark);
            margin: 0 0 16px;
        }

        .pagebolt-section-desc {
            font-size: 1.05rem;
            line-height: 1.6;
            color: #4a5b52;
            margin: 0 0 20px;
        }

        /* ── Section Banner ── */
        .pagebolt-banner {
            text-align: center;
            padding: 32px 24px;
            font-size: 1.6rem;
            font-weight: 700;
            color: #fff;
        }

        .pagebolt-banner-forest {
            background: linear-gradient(135deg, var(--color-primary-dark) 0%, var(--color-primary) 100%);
        }

        .pagebolt-banner-gradient {
            background: linear-gradient(135deg, var(--color-primary) 0%, var(--color-primary-light) 100%);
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
            color: var(--color-primary);
            font-weight: 700;
            font-size: 0.95rem;
            letter-spacing: 0.03em;
            text-transform: uppercase;
            margin-bottom: 14px;
        }

        .pagebolt-discovery p {
            font-size: 1.1rem;
            line-height: 1.6;
            color: #2a3b32;
            margin: 0 0 20px;
        }

        .pagebolt-discovery-hint {
            font-weight: 600;
            color: var(--color-primary-dark) !important;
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
            width: 100%;
            border-radius: var(--radius-xl);
            object-fit: contain;
        }

        .pagebolt-about h2 {
            font-size: 1.8rem;
            font-weight: 700;
            color: var(--color-primary-dark);
            margin: 0 0 18px;
        }

        .pagebolt-about p {
            font-size: 1.05rem;
            line-height: 1.6;
            color: #4a5b52;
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

        .pagebolt-trust img {
            width: 140px;
            height: 140px;
            border-radius: 50%;
            object-fit: cover;
            box-shadow: var(--shadow-md);
        }

        .pagebolt-trust p {
            font-size: 1.1rem;
            line-height: 1.5;
            color: #2a3b32;
            font-weight: 600;
            max-width: 500px;
        }

        /* ── Ingredients ── */
        .pagebolt-ingredients {
            background: var(--color-primary-lighter);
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
            background: #fff;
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
            color: var(--color-primary-dark);
            margin: 0 0 12px;
            padding-bottom: 12px;
            border-bottom: 2px solid var(--color-primary-lighter);
        }

        .pagebolt-ingredient-card ul {
            list-style: none;
            padding: 0;
        }

        .pagebolt-ingredient-card li {
            font-size: 0.95rem;
            color: #4a5b52;
            padding: 6px 0 6px 22px;
            position: relative;
        }

        .pagebolt-ingredient-card li::before {
            content: '✓';
            position: absolute;
            left: 0;
            color: var(--color-primary);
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
            color: var(--color-primary-dark);
        }

        .pagebolt-checklist-icon {
            width: 24px;
            height: 24px;
            border-radius: 50%;
            flex-shrink: 0;
            background: var(--color-primary);
            color: #fff;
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

        .pagebolt-bonus-card {
            background: #fff;
            border-radius: var(--radius-lg);
            overflow: hidden;
            box-shadow: var(--shadow-sm);
            transition: transform 0.2s;
        }

        .pagebolt-bonus-card:hover {
            transform: translateY(-3px);
        }

        .pagebolt-bonus-top {
            background: linear-gradient(135deg, var(--color-primary) 0%, var(--color-primary-light) 100%);
            padding: 20px 24px;
            color: #fff;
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
            color: #fff;
        }

        .pagebolt-bonus-body {
            padding: 20px 24px;
        }

        .pagebolt-bonus-body p {
            font-size: 0.92rem;
            line-height: 1.55;
            color: #4a5b52;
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
            color: var(--color-primary);
            font-weight: 700;
        }

        .pagebolt-bonuses-footer {
            text-align: center;
            margin-top: 32px;
            font-size: 1.05rem;
            color: #4a5b52;
        }

        .pagebolt-bonuses-footer strong {
            color: var(--color-primary-dark);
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

        .pagebolt-testimonial-card {
            background: #fff;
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
            color: var(--color-primary-dark);
            margin: 0 0 10px;
        }

        .pagebolt-testimonial-quote {
            font-size: 0.95rem;
            line-height: 1.55;
            color: #4a5b52;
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
            background: var(--color-primary-lighter);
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
            background: #fff;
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
            border: 3px solid var(--color-primary);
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
            background: var(--color-primary);
            color: #fff;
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
            color: var(--color-primary-dark);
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
            color: var(--color-primary-dark);
            line-height: 1.1;
        }

        .pagebolt-price-amount small {
            font-size: 0.5em;
            font-weight: 600;
            color: #4a5b52;
        }

        .pagebolt-price-total {
            font-size: 0.9rem;
            color: #4a5b52;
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
            color: #4a5b52;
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
            border: 4px solid var(--color-primary);
            display: flex;
            align-items: center;
            justify-content: center;
            text-align: center;
            font-weight: 700;
            font-size: 0.85rem;
            color: var(--color-primary);
            padding: 12px;
            line-height: 1.2;
        }

        .pagebolt-guarantee h3 {
            font-size: 1.4rem;
            font-weight: 700;
            color: var(--color-primary-dark);
            margin: 0 0 12px;
        }

        .pagebolt-guarantee p {
            font-size: 1rem;
            line-height: 1.6;
            color: #4a5b52;
        }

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
            color: var(--color-primary-dark);
            text-align: left;
            cursor: pointer;
            position: relative;
            transition: color 0.2s;
        }

        .pagebolt-faq-question:hover {
            color: var(--color-primary);
        }

        .pagebolt-faq-question::after {
            content: '+';
            position: absolute;
            right: 0;
            top: 50%;
            transform: translateY(-50%);
            font-size: 1.4rem;
            font-weight: 300;
            color: var(--color-primary);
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
            color: #4a5b52;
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
            color: var(--color-primary-dark);
            cursor: pointer;
            padding: 8px 0;
        }

        .pagebolt-references ol {
            margin: 16px 0 0 20px;
            font-size: 0.85rem;
            line-height: 1.7;
            color: #4a5b52;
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
            color: #777;
            text-align: center;
        }

        /* ── Footer ── */
        .pagebolt-footer {
            background: var(--color-neutral-dark);
            color: rgba(255, 255, 255, 0.7);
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
            color: rgba(255, 255, 255, 0.5);
            margin-bottom: 16px;
        }

        .pagebolt-footer-brand {
            font-size: 0.85rem;
            color: rgba(255, 255, 255, 0.4);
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
                max-width: 320px;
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

            .pagebolt-bonuses-grid {
                grid-template-columns: 1fr;
                max-width: 400px;
                margin: 0 auto;
            }

            .pagebolt-testimonials-grid {
                grid-template-columns: 1fr;
                max-width: 500px;
                margin: 0 auto;
            }

            .pagebolt-pricing-grid {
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
                background: #fff;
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
                <h1><?php echo esc_html($hero['headline']); ?></h1>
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
        <section class="pagebolt-discovery">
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
        <section class="pagebolt-about">
            <?php if ($main_image) : ?>
                <img src="<?php echo esc_url($main_image); ?>" alt="<?php echo esc_attr($product_name); ?>">
            <?php endif; ?>
            <div>
                <h2><?php echo esc_html($solution['headline']); ?></h2>
                <?php if ($solution['text']) : ?>
                    <p><?php echo esc_html($solution['text']); ?></p>
                <?php endif; ?>
                <?php if ($solution['extra']) : ?>
                    <p><?php echo esc_html($solution['extra']); ?></p>
                <?php endif; ?>
            </div>
        </section>
    <?php endif; ?>

    <?php if ( pagebolt_section_on( $se, 'trust' ) && $trust['text']) : ?>
        <!-- Doctor Trust -->
        <section class="pagebolt-trust">
            <img src="<?php echo esc_url($trust['image'] ?: $placeholder); ?>" alt="Expert recommendation">
            <p><?php echo esc_html($trust['text']); ?></p>
        </section>
    <?php endif; ?>

    <?php if ( pagebolt_section_on( $se, 'ingredients' ) && ! empty($ingredients['items'])) : ?>
        <!-- Ingredients -->
        <div id="ingredients"></div>
        <section class="pagebolt-ingredients">
            <div class="pagebolt-ingredients-inner">
                <?php if ($ingredients['headline'] || $ingredients['description']) : ?>
                    <div class="pagebolt-ingredients-header">
                        <?php if ($ingredients['headline']) : ?>
                            <h2><?php echo esc_html($ingredients['headline']); ?></h2>
                        <?php endif; ?>
                        <?php if ($ingredients['description']) : ?>
                            <p class="pagebolt-section-desc"><?php echo esc_html($ingredients['description']); ?></p>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
                <div class="pagebolt-ingredients-grid">
                    <?php foreach ($ingredients['items'] as $item) : ?>
                        <div class="pagebolt-ingredient-card">
                            <h3><?php echo esc_html($item['name'] ?? ''); ?></h3>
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
            </div>
        </section>
    <?php endif; ?>

    <?php if ( pagebolt_section_on( $se, 'checklist' ) && ! empty($checklist)) : ?>
        <!-- Checklist -->
        <section class="pagebolt-checklist-section">
            <div class="pagebolt-checklist-grid">
                <?php foreach ($checklist as $check_item) : ?>
                    <div class="pagebolt-checklist-item">
                        <span class="pagebolt-checklist-icon">&#10003;</span>
                        <?php echo esc_html($check_item); ?>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>

    <?php if ( pagebolt_section_on( $se, 'bonuses' ) && ! empty($bonuses['items'])) : ?>
        <!-- Bonuses -->
        <section class="pagebolt-bonuses">
            <div class="pagebolt-bonuses-inner">
                <?php if ($bonuses['headline']) : ?>
                    <div class="pagebolt-bonuses-header">
                        <h2><?php echo esc_html($bonuses['headline']); ?></h2>
                    </div>
                <?php endif; ?>
                <div class="pagebolt-bonuses-grid">
                    <?php foreach ($bonuses['items'] as $i => $bonus) : ?>
                        <div class="pagebolt-bonus-card">
                            <div class="pagebolt-bonus-top">
                                <div class="pagebolt-bonus-number">Bonus #<?php echo (int) ($i + 1); ?></div>
                                <h3><?php echo esc_html($bonus['title'] ?? ''); ?></h3>
                            </div>
                            <div class="pagebolt-bonus-body">
                                <?php if (! empty($bonus['description'])) : ?>
                                    <p><?php echo esc_html($bonus['description']); ?></p>
                                <?php endif; ?>
                                <?php if (! empty($bonus['original_price'])) : ?>
                                    <div class="pagebolt-bonus-price">
                                        <?php echo esc_html($bonuses['rrp_label'] ?? 'RRP'); ?> <span><?php echo esc_html($pricing['currency'] ?? '$'); ?><?php echo esc_html($bonus['original_price']); ?></span>
                                        &nbsp;<span class="pagebolt-bonus-free"><?php echo esc_html($bonuses['free_label'] ?? 'FREE'); ?></span>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                <?php if ($bonuses['footer']) : ?>
                    <p class="pagebolt-bonuses-footer"><?php echo wp_kses_post($bonuses['footer']); ?></p>
                <?php endif; ?>
            </div>
        </section>
    <?php endif; ?>

    <?php if ( pagebolt_section_on( $se, 'testimonials' ) && ! empty($testimonials['items'])) : ?>
        <!-- Testimonials -->
        <?php if ($testimonials['banner']) : ?>
            <div class="pagebolt-banner pagebolt-banner-gradient"><?php echo esc_html($testimonials['banner']); ?></div>
        <?php endif; ?>
        <section class="pagebolt-testimonials">
            <div class="pagebolt-testimonials-inner">
                <div class="pagebolt-testimonials-grid">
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
            </div>
        </section>
    <?php endif; ?>

    <?php if ( pagebolt_section_on( $se, 'pricing' ) && ! empty($pricing['options'])) : ?>
        <!-- Pricing -->
        <div id="pricing"></div>
        <section class="pagebolt-pricing">
            <div class="pagebolt-pricing-inner">
                <?php if ($pricing['headline']) : ?>
                    <div class="pagebolt-pricing-header">
                        <h2><?php echo esc_html($pricing['headline']); ?></h2>
                    </div>
                <?php endif; ?>
                <div class="pagebolt-pricing-grid">
                    <?php foreach ($pricing['options'] as $option) : ?>
                        <?php
                        $variant = $option['variant'] ?? 'basic';
                        $card_class = 'pagebolt-price-card';
                        if ($variant === 'best-value') $card_class .= ' best-value';
                        ?>
                        <div class="<?php echo esc_attr($card_class); ?>">
                            <?php if ($variant === 'best-value') : ?>
                                <div class="pagebolt-price-badge"><?php echo esc_html($pricing['best_value_badge'] ?? 'Best Value'); ?></div>
                            <?php elseif ($variant === 'popular') : ?>
                                <div class="pagebolt-price-badge" style="background: var(--color-primary-light);"><?php echo esc_html($pricing['popular_badge'] ?? 'Most Popular'); ?></div>
                            <?php endif; ?>

                            <div class="pagebolt-price-label"><?php echo esc_html($option['label'] ?? ''); ?></div>
                            <?php if (! empty($option['supply_days'])) : ?>
                                <div class="pagebolt-price-supply"><?php echo esc_html($option['supply_days']); ?> <?php echo esc_html($pricing['supply_label'] ?? 'Day Supply'); ?></div>
                            <?php endif; ?>

                            <img src="<?php echo esc_url($option['image'] ?: $placeholder); ?>" alt="" class="pagebolt-price-img">

                            <?php if (isset($option['price_per_unit'])) : ?>
                                <div class="pagebolt-price-amount">
                                    <?php echo esc_html($pricing['currency'] ?? '$'); ?><?php echo esc_html($option['price_per_unit']); ?><small><?php echo esc_html($pricing['per_unit_label'] ?? '/bottle'); ?></small>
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
                            <a href="<?php echo esc_url($btn_link); ?>" class="pagebolt-btn-order"><?php echo esc_html($cta_text); ?></a>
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
        <section class="pagebolt-guarantee">
            <div class="pagebolt-guarantee-inner">
                <div class="pagebolt-guarantee-badge">
                    <img src="<?php echo esc_url($guarantee['image'] ?: $placeholder); ?>" alt="Guarantee">
                </div>
                <div>
                    <h3><?php echo esc_html($guarantee['title']); ?></h3>
                    <?php if ($guarantee['description']) : ?>
                        <p><?php echo esc_html($guarantee['description']); ?></p>
                    <?php endif; ?>
                </div>
            </div>
        </section>
    <?php endif; ?>

    <?php if ( pagebolt_section_on( $se, 'faq' ) && ! empty($faq_items)) : ?>
        <!-- FAQ -->
        <div id="faq"></div>
        <section class="pagebolt-faq">
            <div class="pagebolt-faq-inner">
                <h2><?php echo esc_html($content['faq_headline'] ?? 'Frequently Asked Questions'); ?></h2>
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
            </div>
        </section>
    <?php endif; ?>

    <?php if ( pagebolt_section_on( $se, 'pricing' ) && ! empty($pricing['options'])) : ?>
        <!-- Final CTA (repeat pricing) -->
        <section class="pagebolt-pricing">
            <div class="pagebolt-pricing-inner">
                <?php if ($pricing['headline']) : ?>
                    <div class="pagebolt-pricing-header">
                        <h2><?php echo esc_html($pricing['headline']); ?></h2>
                    </div>
                <?php endif; ?>
                <div class="pagebolt-pricing-grid">
                    <?php foreach ($pricing['options'] as $option) : ?>
                        <?php
                        $variant = $option['variant'] ?? 'basic';
                        $card_class = 'pagebolt-price-card';
                        if ($variant === 'best-value') $card_class .= ' best-value';
                        ?>
                        <div class="<?php echo esc_attr($card_class); ?>">
                            <?php if ($variant === 'best-value') : ?>
                                <div class="pagebolt-price-badge"><?php echo esc_html($pricing['best_value_badge'] ?? 'Best Value'); ?></div>
                            <?php elseif ($variant === 'popular') : ?>
                                <div class="pagebolt-price-badge" style="background: var(--color-primary-light);"><?php echo esc_html($pricing['popular_badge'] ?? 'Most Popular'); ?></div>
                            <?php endif; ?>
                            <div class="pagebolt-price-label"><?php echo esc_html($option['label'] ?? ''); ?></div>
                            <?php if (! empty($option['supply_days'])) : ?>
                                <div class="pagebolt-price-supply"><?php echo esc_html($option['supply_days']); ?> <?php echo esc_html($pricing['supply_label'] ?? 'Day Supply'); ?></div>
                            <?php endif; ?>
                            <img src="<?php echo esc_url($option['image'] ?: $placeholder); ?>" alt="" class="pagebolt-price-img">
                            <?php if (isset($option['price_per_unit'])) : ?>
                                <div class="pagebolt-price-amount"><?php echo esc_html($pricing['currency'] ?? '$'); ?><?php echo esc_html($option['price_per_unit']); ?><small><?php echo esc_html($pricing['per_unit_label'] ?? '/bottle'); ?></small></div>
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
                            <a href="<?php echo esc_url($btn_link); ?>" class="pagebolt-btn-order"><?php echo esc_html($cta_text); ?></a>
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
        <section class="pagebolt-references">
            <div class="pagebolt-references-inner">
                <details>
                    <summary><?php echo esc_html($content['references_title'] ?? 'Scientific References'); ?></summary>
                    <ol>
                        <?php foreach ($references as $ref) : ?>
                            <li><?php echo esc_html($ref); ?></li>
                        <?php endforeach; ?>
                    </ol>
                </details>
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
            <p class="pagebolt-footer-brand">&copy; <?php echo date('Y'); ?> <?php echo esc_html($brand_name); ?> | <?php echo esc_html($footer_data['copyright'] ?? 'All Rights Reserved'); ?></p>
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
</body>

</html>