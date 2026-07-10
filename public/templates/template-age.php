<?php
if ( ! defined( 'ABSPATH' ) ) exit;

$post_id        = get_the_ID();
$meta           = PageBolt_CPT::get_presell_meta( $post_id );
$product_name   = $meta['product_name'] ?: 'Product';
$affiliate_link = $meta['affiliate_link'] ?: '#';
$brand_name     = $meta['brand_name'] ?: $product_name;
$brand_logo     = $meta['brand_logo'] ?: '';
$color_primary  = $meta['color_primary'] ?: '#007953';
$color_button   = $meta['color_button'] ?: '#16a34a';
$cta_text       = $meta['cta_text'] ?: 'Order Now';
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

$c_dark    = pagebolt_color_mix( $color_button, -20 );
$c_light   = pagebolt_color_mix( $color_button, 15 );
$c_lighter = pagebolt_color_mix( $color_primary, 85 );
$btn_text  = pagebolt_text_contrast( $color_button );

$defaults = PageBolt_CPT::get_template_defaults( 'age' );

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

$badge_text       = $content['badge_text'] ?? '18+';
$title            = $content['title'] ?? '';
$description      = $content['description'] ?? '';
$confirm_text     = $content['confirm_text'] ?? 'Yes, I am 18+';
$decline_text     = $content['decline_text'] ?? 'No';
$underage_message = $content['underage_message'] ?? '';
$terms_text       = $content['terms_text'] ?? '';
$footer_data      = $content['footer'] ?? array();
$disclosure_txt   = $content['disclosure'] ?? '';

$se = isset( $content['sections_enabled'] ) && is_array( $content['sections_enabled'] ) ? $content['sections_enabled'] : array();
if ( ! function_exists( 'pagebolt_section_on' ) ) {
    function pagebolt_section_on( $se, $key ) {
        return ! isset( $se[ $key ] ) || (bool) $se[ $key ];
    }
}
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
    --color-primary-lighter: <?php echo esc_attr( $c_lighter ); ?>;
    --color-button: <?php echo esc_attr( $color_button ); ?>;
    --color-button-dark: <?php echo esc_attr( $c_dark ); ?>;
    --color-button-light: <?php echo esc_attr( $c_light ); ?>;
    --font-family-main: 'Quicksand', Roboto, 'Helvetica Neue', Arial, sans-serif;
}
*, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
body {
    font-family: var(--font-family-main);
    font-size: 1.125rem;
    color: #272727;
    background: #f4f6f5;
    -webkit-font-smoothing: antialiased;
}

.pb-age-bg {
    max-width: 1100px;
    margin: 0 auto;
    padding: 56px 32px;
    filter: blur(1px);
    opacity: 0.5;
    pointer-events: none;
}
.pb-age-bg-bar {
    height: 44px;
    width: 200px;
    border-radius: 10px;
    background: #e3e8e6;
    margin-bottom: 40px;
}
.pb-age-bg-hero {
    height: 320px;
    border-radius: 20px;
    background: #e3e8e6;
    margin-bottom: 32px;
}
.pb-age-bg-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 24px;
}
.pb-age-bg-card {
    height: 180px;
    border-radius: 16px;
    background: #e3e8e6;
}

.pb-age-overlay {
    position: fixed;
    inset: 0;
    background: rgba(17, 24, 20, 0.65);
    backdrop-filter: blur(3px);
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 24px;
    z-index: 9999;
    animation: pb-overlayFade 0.25s ease;
}

.pb-age-modal {
    position: relative;
    width: 100%;
    max-width: 460px;
    background: #ffffff;
    border-radius: 22px;
    box-shadow: 0 30px 80px rgba(0,0,0,0.4);
    overflow: hidden;
    animation: pb-agePop 0.3s cubic-bezier(0.16, 1, 0.3, 1);
    text-align: center;
}

.pb-age-accent {
    height: 5px;
    width: 100%;
    background: linear-gradient(90deg, var(--color-button-light) 0%, var(--color-primary) 100%);
}

.pb-age-body {
    padding: 44px 40px 12px;
}

.pb-age-badge {
    width: 72px;
    height: 72px;
    border-radius: 50%;
    background: var(--color-primary-lighter);
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto 22px;
    font-size: 2rem;
    font-weight: 800;
    color: var(--color-primary);
}

.pb-age-title {
    font-size: 1.6rem;
    font-weight: 700;
    color: #1c2b22;
    margin: 0 0 14px;
}

.pb-age-desc {
    font-size: 1rem;
    line-height: 1.6;
    color: #6a756f;
    margin: 0 0 30px;
}

.pb-age-underage {
    font-size: 0.95rem;
    font-weight: 700;
    color: #c93a4d;
    background: #fdecef;
    border-radius: 12px;
    padding: 14px 18px;
    margin: 0 0 24px;
    display: none;
}

.pb-age-actions {
    display: flex;
    gap: 14px;
    justify-content: center;
    padding-bottom: 32px;
}

.pb-age-btn-confirm {
    border: none;
    cursor: pointer;
    font-family: var(--font-family-main);
    font-size: 1.02rem;
    font-weight: 700;
    color: <?php echo esc_attr( $btn_text ); ?>;
    padding: 15px 36px;
    border-radius: 12px;
    background: linear-gradient(180deg, var(--color-button-light) 0%, var(--color-button) 100%);
    box-shadow: 0 8px 18px rgba(0,0,0,0.2);
    transition: transform 0.15s ease, box-shadow 0.15s ease;
    text-decoration: none;
    display: inline-block;
    line-height: 1.4;
}
.pb-age-btn-confirm:hover {
    transform: translateY(-2px);
    box-shadow: 0 12px 24px rgba(0,0,0,0.3);
}

.pb-age-btn-decline {
    cursor: pointer;
    font-family: var(--font-family-main);
    font-size: 1.02rem;
    font-weight: 700;
    color: #4a5560;
    padding: 15px 36px;
    border-radius: 12px;
    background: #eef1f0;
    border: 1px solid #e0e4e2;
    transition: background 0.15s ease;
    text-decoration: none;
    display: inline-block;
    line-height: 1.4;
}
.pb-age-btn-decline:hover {
    background: #e4e8e6;
}

.pb-age-footer-modal {
    border-top: 1px solid #eef1f0;
    padding: 16px 40px 20px;
    text-align: center;
}
.pb-age-footer-modal p {
    margin: 0;
    font-size: 0.82rem;
    color: #9aa39e;
}

.pb-age-disclosure {
    max-width: 720px;
    margin: 0 auto;
    padding: 16px 24px 0;
    font-size: 0.8rem;
    color: #999;
    text-align: center;
}

.pb-age-page-footer {
    background: #111111;
    padding: 20px 24px;
    text-align: center;
}
.pb-age-page-footer p {
    margin: 0;
    font-size: 0.85rem;
    color: #ffffff;
    font-weight: 600;
}

@keyframes pb-agePop {
    from { opacity: 0; transform: translateY(16px) scale(0.97); }
    to   { opacity: 1; transform: translateY(0) scale(1); }
}
@keyframes pb-overlayFade {
    from { opacity: 0; }
    to   { opacity: 1; }
}

@media (max-width: 600px) {
    .pb-age-body { padding: 28px 24px 8px; }
    .pb-age-title { font-size: 1.35rem; }
    .pb-age-desc { font-size: 0.95rem; }
    .pb-age-actions { flex-direction: column; }
    .pb-age-btn-confirm,
    .pb-age-btn-decline { width: 100%; text-align: center; }
    .pb-age-footer-modal { padding: 14px 24px 18px; }
    .pb-age-bg-grid { grid-template-columns: 1fr; }
    .pb-age-bg-hero { height: 180px; }
}
</style>
</head>
<body>

<div class="pb-age-wrapper" style="position: relative; min-height: 100vh; display: flex; flex-direction: column;">

    <div class="pb-age-bg">
        <div class="pb-age-bg-bar"></div>
        <div class="pb-age-bg-hero"></div>
        <div class="pb-age-bg-grid">
            <div class="pb-age-bg-card"></div>
            <div class="pb-age-bg-card"></div>
            <div class="pb-age-bg-card"></div>
        </div>
    </div>

    <div class="pb-age-overlay" id="pb-age-overlay">
        <div class="pb-age-modal" onclick="event.stopPropagation()">

            <div class="pb-age-accent"></div>

            <div class="pb-age-body">
                <?php if ( ! empty( $brand_logo ) ) : ?>
                    <img src="<?php echo esc_url( $brand_logo ); ?>" alt="<?php echo esc_attr( $brand_name ); ?>" style="max-height: 40px; margin: 0 auto 16px; display: block;">
                <?php endif; ?>

                <?php if ( pagebolt_section_on( $se, 'badge' ) && ! empty( $badge_text ) ) : ?>
                    <div class="pb-age-badge"><?php echo esc_html( $badge_text ); ?></div>
                <?php endif; ?>

                <?php if ( pagebolt_section_on( $se, 'modal_content' ) ) : ?>
                    <?php if ( ! empty( $title ) ) : ?>
                        <h2 class="pb-age-title"><?php echo esc_html( $title ); ?></h2>
                    <?php endif; ?>

                    <?php if ( ! empty( $description ) ) : ?>
                        <p class="pb-age-desc"><?php echo esc_html( $description ); ?></p>
                    <?php endif; ?>
                <?php endif; ?>

                <?php if ( pagebolt_section_on( $se, 'underage_message' ) && ! empty( $underage_message ) ) : ?>
                    <p class="pb-age-underage" id="pb-age-underage"><?php echo esc_html( $underage_message ); ?></p>
                <?php endif; ?>

                <?php if ( pagebolt_section_on( $se, 'buttons' ) ) : ?>
                <div class="pb-age-actions">
                    <a href="<?php echo esc_url( $affiliate_link ); ?>" class="pb-age-btn-confirm" id="pb-age-confirm"><?php echo esc_html( $confirm_text ); ?></a>
                    <button type="button" class="pb-age-btn-decline" id="pb-age-decline"><?php echo esc_html( $decline_text ); ?></button>
                </div>
                <?php endif; ?>
            </div>

            <?php if ( pagebolt_section_on( $se, 'terms' ) && ! empty( $terms_text ) ) : ?>
            <div class="pb-age-footer-modal">
                <p><?php echo esc_html( $terms_text ); ?></p>
            </div>
            <?php endif; ?>

        </div>
    </div>

    <?php if ( pagebolt_section_on( $se, 'disclosure' ) && $disclosure_txt ) : ?>
        <div class="pb-age-disclosure"><?php echo esc_html( $disclosure_txt ); ?></div>
    <?php endif; ?>

    <?php if ( pagebolt_section_on( $se, 'footer' ) ) : ?>
    <footer class="pb-age-page-footer">
        <p>&copy; <?php echo date( 'Y' ); ?> <?php echo esc_html( $brand_name ); ?> | <?php echo esc_html( $footer_data['copyright'] ?? 'All Rights Reserved' ); ?></p>
    </footer>
    <?php endif; ?>

</div>

<script>
(function() {
    var overlay = document.getElementById('pb-age-overlay');
    var underage = document.getElementById('pb-age-underage');
    var decline = document.getElementById('pb-age-decline');

    if (decline) {
        decline.addEventListener('click', function() {
            if (underage) {
                underage.style.display = 'block';
            }
        });
    }
})();
</script>

</body>
</html>
