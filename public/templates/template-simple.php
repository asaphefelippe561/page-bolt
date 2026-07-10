<?php
if ( ! defined( 'ABSPATH' ) ) exit;

$post_id        = get_the_ID();
$meta           = PageBolt_CPT::get_presell_meta( $post_id );
$placeholder    = PAGEBOLT_PLUGIN_URL . 'assets/images/placeholder.png';
$product_name   = $meta['product_name'] ?: 'Product';
$affiliate_link = $meta['affiliate_link'] ?: '#';
$brand_name     = $meta['brand_name'] ?: $product_name;
$brand_logo     = $meta['brand_logo'] ?: '';
$color_primary  = $meta['color_primary'] ?: '#007953';
$color_button   = $meta['color_button'] ?: '#16a34a';
$cta_text       = $meta['cta_text'] ?: 'Order Now';
$main_image     = $meta['main_image'] ?: $placeholder;
$language       = $meta['language'] ?: 'en';
$content        = is_array( $meta['content'] ) ? $meta['content'] : array();

if ( ! function_exists( 'pagebolt_color_mix' ) ) {
    function pagebolt_color_mix( $hex, $amount ) {
        $hex = ltrim( $hex, '#' );
        if ( strlen( $hex ) === 3 ) {
            $hex = $hex[0].$hex[0].$hex[1].$hex[1].$hex[2].$hex[2];
        }
        $r = hexdec( substr( $hex, 0, 2 ) );
        $g = hexdec( substr( $hex, 2, 2 ) );
        $b = hexdec( substr( $hex, 4, 2 ) );
        if ( $amount > 0 ) {
            $r += ( 255 - $r ) * $amount / 100;
            $g += ( 255 - $g ) * $amount / 100;
            $b += ( 255 - $b ) * $amount / 100;
        } else {
            $f = ( 100 + $amount ) / 100;
            $r *= $f; $g *= $f; $b *= $f;
        }
        return sprintf( '#%02x%02x%02x', max(0,min(255,(int)$r)), max(0,min(255,(int)$g)), max(0,min(255,(int)$b)) );
    }
}

if ( ! function_exists( 'pagebolt_text_contrast' ) ) {
    function pagebolt_text_contrast( $hex ) {
        $hex = ltrim( $hex, '#' );
        $r = hexdec( substr( $hex, 0, 2 ) );
        $g = hexdec( substr( $hex, 2, 2 ) );
        $b = hexdec( substr( $hex, 4, 2 ) );
        $lum = ( 0.299 * $r + 0.587 * $g + 0.114 * $b ) / 255;
        return $lum > 0.6 ? '#1a1a1a' : '#ffffff';
    }
}

$c_dark    = pagebolt_color_mix( $color_primary, -40 );
$c_light   = pagebolt_color_mix( $color_primary, 30 );
$c_lighter = pagebolt_color_mix( $color_primary, 85 );

$defaults = PageBolt_CPT::get_template_defaults( 'simple' );

if ( ! function_exists( 'pagebolt_deep_merge' ) ) {
    function pagebolt_deep_merge( $defaults, $overrides ) {
        $merged = $defaults;
        foreach ( $overrides as $key => $value ) {
            if ( is_array( $value ) && isset( $defaults[ $key ] ) && is_array( $defaults[ $key ] ) && ! isset( $value[0] ) ) {
                $merged[ $key ] = pagebolt_deep_merge( $defaults[ $key ], $value );
            } elseif ( $value !== '' && $value !== null ) {
                $merged[ $key ] = $value;
            }
        }
        return $merged;
    }
}

$content = pagebolt_deep_merge( $defaults, $content );

$hero          = $content['hero'];
$product_img   = ! empty( $content['product_image'] ) ? $content['product_image'] : $main_image;
$cta_data      = $content['cta'];
$badges        = $content['badges'];
$footer_data   = $content['footer'];
$disclosure_txt = $content['disclosure'] ?? '';

$se = isset( $content['sections_enabled'] ) && is_array( $content['sections_enabled'] ) ? $content['sections_enabled'] : array();
if ( ! function_exists( 'pagebolt_section_on' ) ) {
    function pagebolt_section_on( $se, $key ) {
        return ! isset( $se[ $key ] ) || (bool) $se[ $key ];
    }
}

$cta_link = ! empty( $cta_data['link'] ) ? $cta_data['link'] : $affiliate_link;
$cta_btn_text = ! empty( $cta_data['text'] ) ? $cta_data['text'] : $cta_text;
$rating = isset( $hero['rating'] ) ? max( 0, min( 5, (int) $hero['rating'] ) ) : 5;
?>
<!DOCTYPE html>
<html lang="<?php echo esc_attr( $language ); ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?php echo esc_html( $product_name ); ?></title>
<meta name="robots" content="noindex, nofollow">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Quicksand:wght@400;500;600;700&display=swap" rel="stylesheet">
<style>
:root {
    --color-primary: <?php echo esc_attr( $color_primary ); ?>;
    --color-primary-dark: <?php echo esc_attr( $c_dark ); ?>;
    --color-primary-light: <?php echo esc_attr( $c_light ); ?>;
    --color-primary-lighter: <?php echo esc_attr( $c_lighter ); ?>;
    --color-neutral-white: #ffffff;
    --color-neutral-dark: #272727;
    --font-family-main: 'Quicksand', Roboto, 'Helvetica Neue', Arial, sans-serif;
    --shadow-md: 0 12px 28px 0 rgba(0, 0, 0, 0.42);
    --gradient-green: radial-gradient(circle at 27% 50%, <?php echo esc_attr( $c_lighter ); ?>, <?php echo esc_attr( $c_light ); ?> 18%, <?php echo esc_attr( $color_primary ); ?> 56%, <?php echo esc_attr( $color_primary ); ?> 62%);
}
*, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
body {
    font-family: var(--font-family-main);
    font-size: 1.125rem;
    color: var(--color-neutral-dark);
    background: var(--color-neutral-white);
    scroll-behavior: smooth;
    -webkit-font-smoothing: antialiased;
}
img { max-width: 100%; height: auto; display: block; }

.pb-simple-wrapper {
    min-height: 100vh;
    display: flex;
    flex-direction: column;
    background: #ffffff;
}
.pb-simple-main {
    flex: 1;
    max-width: 720px;
    width: 100%;
    margin: 0 auto;
    padding: 56px 24px 48px;
    display: flex;
    flex-direction: column;
    align-items: center;
    text-align: center;
}
.pb-simple-title {
    font-size: 3rem;
    font-weight: 700;
    color: #3a4a6b;
    margin: 0 0 8px;
}
.pb-simple-subtitle {
    font-size: 1.15rem;
    font-weight: 600;
    color: #7a8a80;
    margin: 0 0 18px;
    letter-spacing: 0.01em;
}
.pb-simple-stars {
    display: flex;
    gap: 6px;
    margin-bottom: 8px;
    font-size: 2rem;
    color: #f5a623;
    line-height: 1;
}
.pb-simple-img {
    width: 100%;
    max-width: 460px;
    height: auto;
    object-fit: contain;
    margin: 8px 0 32px;
}
.pb-simple-cta {
    display: block;
    width: 100%;
    max-width: 500px;
    background: var(--gradient-green);
    color: #ffffff;
    font-size: 1.9rem;
    font-weight: 700;
    text-align: center;
    padding: 22px 24px;
    border-radius: 50px;
    text-decoration: none;
    box-shadow: var(--shadow-md);
    transition: transform 0.15s ease, box-shadow 0.15s ease;
}
.pb-simple-cta:hover {
    transform: translateY(-2px);
    box-shadow: 0 12px 28px rgba(0,0,0,0.35);
    text-decoration: none;
}
.pb-simple-badges {
    display: flex;
    flex-wrap: wrap;
    justify-content: center;
    gap: 20px;
    margin-top: 40px;
}
.pb-simple-badge {
    width: 96px;
    height: 96px;
    border-radius: 50%;
    border: 2px solid #d7dbe0;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    padding: 8px;
    text-align: center;
}
.pb-simple-badge-line1,
.pb-simple-badge-line3 {
    font-size: 0.5rem;
    font-weight: 700;
    color: #8a919b;
    letter-spacing: 0.02em;
    line-height: 1.15;
}
.pb-simple-badge-line2 {
    font-size: 0.72rem;
    font-weight: 800;
    color: #4a5560;
    margin: 2px 0;
    line-height: 1.05;
}
.pb-simple-disclosure {
    max-width: 720px;
    margin: 0 auto;
    padding: 16px 24px 0;
    font-size: 0.8rem;
    color: #999;
    text-align: center;
}
.pb-simple-footer {
    background: #111111;
    padding: 20px 24px;
    text-align: center;
}
.pb-simple-footer p {
    margin: 0;
    font-size: 0.85rem;
    color: #ffffff;
    font-weight: 600;
}

@media (max-width: 600px) {
    .pb-simple-title { font-size: 2.2rem; }
    .pb-simple-cta { font-size: 1.4rem; padding: 18px 20px; }
    .pb-simple-badge { width: 80px; height: 80px; }
}
</style>
</head>
<body>

<div class="pb-simple-wrapper">

    <?php if ( pagebolt_section_on( $se, 'hero' ) ) : ?>
    <section class="pb-simple-main">

        <?php if ( ! empty( $hero['title'] ) ) : ?>
            <h1 class="pb-simple-title"><?php echo esc_html( $hero['title'] ); ?></h1>
        <?php endif; ?>

        <?php if ( ! empty( $hero['subtitle'] ) ) : ?>
            <p class="pb-simple-subtitle"><?php echo esc_html( $hero['subtitle'] ); ?></p>
        <?php endif; ?>

        <?php if ( $rating > 0 ) : ?>
            <div class="pb-simple-stars">
                <?php echo str_repeat( '<span>&#9733;</span>', $rating ); ?>
            </div>
        <?php endif; ?>

        <?php if ( pagebolt_section_on( $se, 'product_image' ) ) : ?>
            <img src="<?php echo esc_url( $product_img ); ?>" alt="<?php echo esc_attr( $product_name ); ?>" class="pb-simple-img">
        <?php endif; ?>

        <?php if ( pagebolt_section_on( $se, 'cta' ) ) : ?>
            <a href="<?php echo esc_url( $cta_link ); ?>" class="pb-simple-cta"><?php echo esc_html( $cta_btn_text ); ?></a>
        <?php endif; ?>

        <?php if ( pagebolt_section_on( $se, 'badges' ) && ! empty( $badges ) ) : ?>
        <div class="pb-simple-badges">
            <?php foreach ( $badges as $badge ) : ?>
                <div class="pb-simple-badge">
                    <?php if ( ! empty( $badge['line1'] ) ) : ?>
                        <div class="pb-simple-badge-line1"><?php echo esc_html( $badge['line1'] ); ?></div>
                    <?php endif; ?>
                    <?php if ( ! empty( $badge['line2'] ) ) : ?>
                        <div class="pb-simple-badge-line2"><?php echo esc_html( $badge['line2'] ); ?></div>
                    <?php endif; ?>
                    <?php if ( ! empty( $badge['line3'] ) ) : ?>
                        <div class="pb-simple-badge-line3"><?php echo esc_html( $badge['line3'] ); ?></div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

    </section>
    <?php endif; ?>

    <?php if ( pagebolt_section_on( $se, 'disclosure' ) && $disclosure_txt ) : ?>
        <div class="pb-simple-disclosure"><?php echo esc_html( $disclosure_txt ); ?></div>
    <?php endif; ?>

    <?php if ( pagebolt_section_on( $se, 'footer' ) ) : ?>
    <footer class="pb-simple-footer">
        <p>&copy; <?php echo date( 'Y' ); ?> <?php echo esc_html( $brand_name ); ?> | <?php echo esc_html( $footer_data['copyright'] ?? 'All Rights Reserved' ); ?></p>
    </footer>
    <?php endif; ?>

</div>

</body>
</html>
