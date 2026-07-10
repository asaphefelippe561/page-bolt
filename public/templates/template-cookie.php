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
$btn_text  = pagebolt_text_contrast( $color_button );

$defaults = PageBolt_CPT::get_template_defaults( 'cookie' );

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

$consent_text      = $content['consent_text'] ?? '';
$accept_text       = $content['accept_text'] ?? 'Accept All Cookies';
$decline_text      = $content['decline_text'] ?? 'Decline';
$manage_text       = $content['manage_text'] ?? 'Manage Preferences';
$cookie_policy_url = $content['cookie_policy_url'] ?? '';
$footer_data       = $content['footer'] ?? array();
$disclosure_txt    = $content['disclosure'] ?? '';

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

.pb-cookie-bg {
    max-width: 1100px;
    margin: 0 auto;
    padding: 56px 32px;
    filter: blur(1px);
    opacity: 0.5;
    pointer-events: none;
}
.pb-cookie-bg-bar {
    height: 44px;
    width: 200px;
    border-radius: 10px;
    background: #e3e8e6;
    margin-bottom: 40px;
}
.pb-cookie-bg-hero {
    height: 320px;
    border-radius: 20px;
    background: #e3e8e6;
    margin-bottom: 32px;
}
.pb-cookie-bg-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 24px;
}
.pb-cookie-bg-card {
    height: 180px;
    border-radius: 16px;
    background: #e3e8e6;
}

.pb-cookie-overlay {
    position: fixed;
    inset: 0;
    background: rgba(17, 24, 20, 0.55);
    backdrop-filter: blur(2px);
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 24px;
    z-index: 9999;
    animation: pb-overlayFade 0.25s ease;
}

.pb-cookie-modal {
    position: relative;
    width: 100%;
    max-width: 620px;
    background: #ffffff;
    border-radius: 22px;
    box-shadow: 0 30px 80px rgba(0,0,0,0.35);
    overflow: hidden;
    animation: pb-cookiePop 0.3s cubic-bezier(0.16, 1, 0.3, 1);
}

.pb-cookie-accent {
    height: 5px;
    width: 100%;
    background: linear-gradient(90deg, #3a5bd9 0%, #1fa463 50%, #e23d6e 100%);
}

.pb-cookie-body {
    padding: 40px 48px 28px;
    text-align: center;
}

.pb-cookie-title {
    font-size: 1.9rem;
    font-weight: 700;
    color: #1c2b22;
    margin: 0 0 18px;
}

.pb-cookie-text {
    font-size: 1.02rem;
    line-height: 1.6;
    color: #6a756f;
    margin: 0 0 30px;
}
.pb-cookie-text a {
    color: var(--color-primary);
    text-decoration: underline;
}

.pb-cookie-actions {
    display: flex;
    gap: 16px;
    justify-content: center;
    flex-wrap: wrap;
}

.pb-cookie-btn-accept {
    border: none;
    cursor: pointer;
    font-family: var(--font-family-main);
    font-size: 1.05rem;
    font-weight: 700;
    color: <?php echo esc_attr( $btn_text ); ?>;
    padding: 15px 40px;
    border-radius: 12px;
    background: linear-gradient(180deg, var(--color-button-light) 0%, var(--color-button) 100%);
    box-shadow: 0 8px 18px rgba(0,0,0,0.2);
    transition: transform 0.15s ease, box-shadow 0.15s ease;
    text-decoration: none;
    display: inline-block;
    line-height: 1.4;
}
.pb-cookie-btn-accept:hover {
    transform: translateY(-2px);
    box-shadow: 0 12px 24px rgba(0,0,0,0.3);
}

.pb-cookie-btn-decline {
    cursor: pointer;
    font-family: var(--font-family-main);
    font-size: 1.05rem;
    font-weight: 700;
    color: #4a5560;
    padding: 15px 40px;
    border-radius: 12px;
    background: #eef1f0;
    border: 1px solid #e0e4e2;
    transition: background 0.15s ease;
    text-decoration: none;
    display: inline-block;
    line-height: 1.4;
}
.pb-cookie-btn-decline:hover {
    background: #e4e8e6;
}

.pb-cookie-manage {
    display: block;
    margin: 18px auto 0;
    font-size: 0.92rem;
    font-weight: 600;
    color: #7a8580;
    background: none;
    border: none;
    cursor: pointer;
    text-decoration: underline;
    font-family: var(--font-family-main);
    transition: color 0.15s ease;
}
.pb-cookie-manage:hover {
    color: #4a5560;
}

.pb-cookie-footer-modal {
    border-top: 1px solid #eef1f0;
    padding: 18px 48px 22px;
    text-align: center;
}
.pb-cookie-footer-modal p {
    margin: 0;
    font-size: 0.9rem;
    font-style: italic;
    color: #9aa39e;
}

.pb-cookie-disclosure {
    max-width: 720px;
    margin: 0 auto;
    padding: 16px 24px 0;
    font-size: 0.8rem;
    color: #999;
    text-align: center;
}

.pb-cookie-page-footer {
    background: #111111;
    padding: 20px 24px;
    text-align: center;
}
.pb-cookie-page-footer p {
    margin: 0;
    font-size: 0.85rem;
    color: #ffffff;
    font-weight: 600;
}

@keyframes pb-cookiePop {
    from { opacity: 0; transform: translateY(16px) scale(0.97); }
    to   { opacity: 1; transform: translateY(0) scale(1); }
}
@keyframes pb-overlayFade {
    from { opacity: 0; }
    to   { opacity: 1; }
}

@media (max-width: 600px) {
    .pb-cookie-body { padding: 28px 24px 20px; }
    .pb-cookie-title { font-size: 1.5rem; }
    .pb-cookie-text { font-size: 0.95rem; }
    .pb-cookie-actions { flex-direction: column; }
    .pb-cookie-btn-accept,
    .pb-cookie-btn-decline { width: 100%; text-align: center; }
    .pb-cookie-footer-modal { padding: 14px 24px 18px; }
    .pb-cookie-bg-grid { grid-template-columns: 1fr; }
    .pb-cookie-bg-hero { height: 180px; }
}
</style>
</head>
<body>

<div class="pb-cookie-wrapper" style="position: relative; min-height: 100vh; display: flex; flex-direction: column;">

    <div class="pb-cookie-bg">
        <div class="pb-cookie-bg-bar"></div>
        <div class="pb-cookie-bg-hero"></div>
        <div class="pb-cookie-bg-grid">
            <div class="pb-cookie-bg-card"></div>
            <div class="pb-cookie-bg-card"></div>
            <div class="pb-cookie-bg-card"></div>
        </div>
    </div>

    <div class="pb-cookie-overlay" id="pb-cookie-overlay">
        <div class="pb-cookie-modal" onclick="event.stopPropagation()">

            <div class="pb-cookie-accent"></div>

            <div class="pb-cookie-body">
                <?php if ( ! empty( $brand_logo ) ) : ?>
                    <img src="<?php echo esc_url( $brand_logo ); ?>" alt="<?php echo esc_attr( $brand_name ); ?>" style="max-height: 40px; margin: 0 auto 16px; display: block;">
                <?php endif; ?>

                <h2 class="pb-cookie-title"><?php echo esc_html( $product_name ); ?></h2>

                <?php if ( pagebolt_section_on( $se, 'consent_text' ) && $consent_text ) : ?>
                <p class="pb-cookie-text">
                    <?php echo esc_html( $consent_text ); ?>
                    <?php if ( pagebolt_section_on( $se, 'cookie_policy' ) && ! empty( $cookie_policy_url ) ) : ?>
                        <br><a href="<?php echo esc_url( $cookie_policy_url ); ?>" target="_blank" rel="noopener"><?php echo $language === 'pt' ? 'Política de Cookies' : 'Cookie Policy'; ?></a>
                    <?php endif; ?>
                </p>
                <?php endif; ?>

                <?php if ( pagebolt_section_on( $se, 'buttons' ) ) : ?>
                <div class="pb-cookie-actions">
                    <a href="<?php echo esc_url( $affiliate_link ); ?>" class="pb-cookie-btn-accept"><?php echo esc_html( $accept_text ); ?></a>
                    <button type="button" class="pb-cookie-btn-decline" onclick="document.getElementById('pb-cookie-overlay').style.display='none'"><?php echo esc_html( $decline_text ); ?></button>
                </div>

                <?php if ( ! empty( $manage_text ) ) : ?>
                    <button type="button" class="pb-cookie-manage" onclick="document.getElementById('pb-cookie-overlay').style.display='none'"><?php echo esc_html( $manage_text ); ?></button>
                <?php endif; ?>
                <?php endif; ?>
            </div>

            <div class="pb-cookie-footer-modal">
                <p><?php echo $language === 'pt' ? 'Sua privacidade é importante para nós' : 'Your privacy is important to us'; ?></p>
            </div>

        </div>
    </div>

    <?php if ( pagebolt_section_on( $se, 'disclosure' ) && $disclosure_txt ) : ?>
        <div class="pb-cookie-disclosure"><?php echo esc_html( $disclosure_txt ); ?></div>
    <?php endif; ?>

    <?php if ( pagebolt_section_on( $se, 'footer' ) ) : ?>
    <footer class="pb-cookie-page-footer">
        <p>&copy; <?php echo date( 'Y' ); ?> <?php echo esc_html( $brand_name ); ?> | <?php echo esc_html( $footer_data['copyright'] ?? 'All Rights Reserved' ); ?></p>
    </footer>
    <?php endif; ?>

</div>

</body>
</html>
