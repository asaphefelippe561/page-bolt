<?php
if ( ! defined( 'ABSPATH' ) ) exit;

$post_id        = get_the_ID();
$meta           = PageBolt_CPT::get_presell_meta( $post_id );
$product_name   = $meta['product_name'] ?: pagebolt_ui_string( 'product', $meta['language'] ?? '' );
$affiliate_link = $meta['affiliate_link'] ?: '#';
$brand_name     = $meta['brand_name'] ?: $product_name;
$brand_logo     = $meta['brand_logo'] ?: '';
$color_button   = $meta['color_button'] ?: '#16a34a';
$cta_text       = $meta['cta_text'] ?: pagebolt_ui_string( 'buy_now', $meta['language'] ?? '' );
$language       = $meta['language'] ?: 'en';
$content        = is_array( $meta['content'] ) ? $meta['content'] : array();

// Theme palette (see template-robust).
$palette = pagebolt_theme_palette( $meta, '#272727' );

// The button colour is the page's single brand colour (see pagebolt_accent_set).
$accent   = pagebolt_accent_set( $meta, $palette, '#16a34a' );
$btn_text = $accent['on_accent'];

$content = pagebolt_merge_content( $meta, 'cookie' );

$consent_text      = $content['consent_text'] ?? '';
$accept_text       = $content['accept_text'] ?? pagebolt_ui_string( 'accept_cookies', $language );
$decline_text      = $content['decline_text'] ?? pagebolt_ui_string( 'decline', $language );
$manage_text       = $content['manage_text'] ?? pagebolt_ui_string( 'manage_preferences', $language );
$cookie_policy_url = $content['cookie_policy_url'] ?? '';
$footer_data       = $content['footer'] ?? array();
$disclosure_txt    = $content['disclosure'] ?? '';

$se = isset( $content['sections_enabled'] ) && is_array( $content['sections_enabled'] ) ? $content['sections_enabled'] : array();

// The consent modal only reads as genuine when it sits on top of the site it
// claims to belong to, so the destination page is embedded behind it. Blocked
// by X-Frame-Options / CSP, it falls back to the placeholder skeleton.
$frame_url = pagebolt_frameable_url( $affiliate_link );
?>
<!DOCTYPE html>
<html lang="<?php echo esc_attr( $language ); ?>" dir="<?php echo esc_attr( pagebolt_text_direction( $language ) ); ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?php echo esc_html( $product_name ); ?></title>
<meta name="robots" content="noindex, nofollow">
<?php pagebolt_favicon_tag( $meta ); ?>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Quicksand:wght@400;600;700&display=swap" rel="stylesheet">
<style>
:root {
    --color-accent: <?php echo esc_attr( $accent['accent'] ); ?>;
    --color-accent-ink: <?php echo esc_attr( $accent['ink_strong'] ); ?>;
    --color-on-accent: <?php echo esc_attr( $accent['on_accent'] ); ?>;
    --color-button: <?php echo esc_attr( $accent['accent'] ); ?>;
    --color-button-dark: <?php echo esc_attr( $accent['dark'] ); ?>;
    --color-button-light: <?php echo esc_attr( $accent['light'] ); ?>;
    --color-band: <?php echo esc_attr( $palette['surface_alt'] ); ?>;
    --color-border: <?php echo esc_attr( $palette['border'] ); ?>;
    --font-family-main: 'Quicksand', Roboto, 'Helvetica Neue', Arial, sans-serif;
    --color-bg: <?php echo esc_attr( $palette['bg'] ); ?>;
    --color-text: <?php echo esc_attr( $palette['text'] ); ?>;
    --color-muted: <?php echo esc_attr( $palette['muted'] ); ?>;
    --color-surface: <?php echo esc_attr( $palette['surface'] ); ?>;
}
*, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
body {
    font-family: var(--font-family-main);
    font-size: 1.125rem;
    color: var(--color-text);
    background: var(--color-bg);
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
    background: var(--color-band);
    margin-bottom: 40px;
}
.pb-cookie-bg-hero {
    height: 320px;
    border-radius: 20px;
    background: var(--color-band);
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
    background: var(--color-band);
}

.pb-cookie-frame-wrap {
    flex: 1 1 auto;
    position: relative;
    min-height: 100vh;
    overflow: hidden;
}
.pb-cookie-frame {
    display: block;
    width: 100%;
    height: 100%;
    min-height: 100vh;
    border: 0;
}
/* The overlay already swallows every click, but this keeps the embedded page
   inert even while the modal is dismissed mid-animation. */
.pb-cookie-frame-wrap::after {
    content: '';
    position: absolute;
    inset: 0;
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
    background: var(--color-surface);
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
    color: var(--color-text);
    margin: 0 0 18px;
}

.pb-cookie-text {
    font-size: 1.02rem;
    line-height: 1.6;
    color: var(--color-muted);
    margin: 0 0 30px;
}
.pb-cookie-text a {
    color: var(--color-accent-ink);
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
    color: var(--color-on-accent);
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
    color: var(--color-text);
    padding: 15px 40px;
    border-radius: 12px;
    background: var(--color-band);
    border: 1px solid var(--color-border);
    transition: background 0.15s ease;
    text-decoration: none;
    display: inline-block;
    line-height: 1.4;
}
.pb-cookie-btn-decline:hover {
    background: var(--color-border);
}

.pb-cookie-manage {
    display: block;
    text-align: center;
    margin: 18px auto 0;
    font-size: 0.92rem;
    font-weight: 600;
    color: var(--color-muted);
    background: none;
    border: none;
    cursor: pointer;
    text-decoration: underline;
    font-family: var(--font-family-main);
    transition: color 0.15s ease;
}
.pb-cookie-manage:hover {
    color: var(--color-text);
}

.pb-cookie-footer-modal {
    border-top: 1px solid var(--color-border);
    padding: 18px 48px 22px;
    text-align: center;
}
.pb-cookie-footer-modal p {
    margin: 0;
    font-size: 0.9rem;
    font-style: italic;
    color: var(--color-muted);
}

.pb-cookie-close {
    position: absolute;
    top: 14px;
    inset-inline-end: 14px;
    width: 36px;
    height: 36px;
    border: none;
    background: var(--color-band);
    border-radius: 50%;
    font-size: 1.25rem;
    line-height: 1;
    color: var(--color-muted);
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: background 0.15s ease, color 0.15s ease;
    z-index: 1;
}
.pb-cookie-close:hover {
    background: var(--color-border);
    color: var(--color-text);
}

.pb-cookie-disclosure {
    max-width: 720px;
    margin: 0 auto;
    padding: 16px 24px 0;
    font-size: 0.8rem;
    color: var(--color-muted);
    text-align: center;
}

.pb-cookie-page-footer {
    background: var(--color-band);
    padding: 20px 24px;
    text-align: center;
}
.pb-cookie-page-footer p {
    margin: 0;
    font-size: 0.85rem;
    color: var(--color-text);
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
    <?php pagebolt_custom_script( $post_id, 'head' ); ?>
</head>
<body>

<div class="pb-cookie-wrapper" style="position: relative; min-height: 100vh; display: flex; flex-direction: column;">

    <?php if ( $frame_url ) : ?>
    <div class="pb-cookie-frame-wrap">
        <iframe
            class="pb-cookie-frame"
            src="<?php echo esc_url( $frame_url ); ?>"
            title="<?php echo esc_attr( $product_name ); ?>"
            loading="eager"
            referrerpolicy="no-referrer-when-downgrade"
            sandbox="allow-same-origin allow-scripts allow-forms allow-popups"
            scrolling="no"
            tabindex="-1"
            aria-hidden="true"></iframe>
    </div>
    <?php else : ?>
    <div class="pb-cookie-bg">
        <div class="pb-cookie-bg-bar"></div>
        <div class="pb-cookie-bg-hero"></div>
        <div class="pb-cookie-bg-grid">
            <div class="pb-cookie-bg-card"></div>
            <div class="pb-cookie-bg-card"></div>
            <div class="pb-cookie-bg-card"></div>
        </div>
    </div>
    <?php endif; ?>

    <div class="pb-cookie-overlay" id="pb-cookie-overlay">
        <div class="pb-cookie-modal" onclick="event.stopPropagation()">

            <div class="pb-cookie-accent"></div>

            <button class="pb-cookie-close" data-pb-decline aria-label="Close">&times;</button>

            <div id="pb-cookie-consent">
            <div class="pb-cookie-body">
                <?php if ( ! empty( $brand_logo ) ) : ?>
                    <img src="<?php echo esc_url( $brand_logo ); ?>" alt="<?php echo esc_attr( $brand_name ); ?>" style="max-height: 40px; margin: 0 auto 16px; display: block;">
                <?php endif; ?>

                <h2 class="pb-cookie-title"><?php echo esc_html( $product_name ); ?></h2>

                <?php if ( pagebolt_section_on( $se, 'consent_text' ) && $consent_text ) : ?>
                <p class="pb-cookie-text">
                    <?php echo esc_html( $consent_text ); ?>
                    <?php if ( pagebolt_section_on( $se, 'cookie_policy' ) && ! empty( $cookie_policy_url ) ) : ?>
                        <br><a href="<?php echo esc_url( $cookie_policy_url ); ?>" target="_blank" rel="noopener"><?php echo esc_html( pagebolt_ui_string( 'cookie_policy', $language ) ); ?></a>
                    <?php endif; ?>
                </p>
                <?php endif; ?>

                <?php
                // Accept carries the click and falls back to the wizard's CTA
                // text. Decline and X show a neutral message instead of going
                // to the offer (Google Ads policy DE-005).
                $accept_label = $accept_text ?: $cta_text;
                ?>
                <?php if ( pagebolt_section_on( $se, 'buttons' ) && ( $accept_label || $decline_text ) ) : ?>
                <div class="pb-cookie-actions">
                    <?php if ( $accept_label ) : ?>
                        <a href="<?php echo esc_url( $affiliate_link ); ?>" class="pb-cookie-btn-accept" data-pb-cta><?php echo esc_html( $accept_label ); ?></a>
                    <?php endif; ?>
                    <?php if ( $decline_text ) : ?>
                        <button class="pb-cookie-btn-decline" data-pb-decline><?php echo esc_html( $decline_text ); ?></button>
                    <?php endif; ?>
                </div>

                <?php if ( ! empty( $manage_text ) ) : ?>
                    <button class="pb-cookie-manage" data-pb-decline><?php echo esc_html( $manage_text ); ?></button>
                <?php endif; ?>
                <?php endif; ?>
            </div>

            <div class="pb-cookie-footer-modal">
                <p><?php echo esc_html( pagebolt_ui_string( 'privacy_note', $language ) ); ?></p>
            </div>
            </div><!-- /#pb-cookie-consent -->

            <div id="pb-cookie-declined" style="display:none">
                <div class="pb-cookie-body">
                    <h2 class="pb-cookie-title"><?php echo esc_html( pagebolt_ui_string( 'declined_title', $language ) ); ?></h2>
                    <p class="pb-cookie-text"><?php echo esc_html( pagebolt_ui_string( 'declined_body', $language ) ); ?></p>
                    <a href="<?php echo esc_url( $affiliate_link ); ?>" class="pb-cookie-btn-accept" data-pb-cta><?php echo esc_html( pagebolt_ui_string( 'learn_more', $language ) ); ?></a>
                </div>
            </div>

        </div>
    </div>

    <?php if ( pagebolt_section_on( $se, 'disclosure' ) && $disclosure_txt ) : ?>
        <div class="pb-cookie-disclosure"><?php echo esc_html( $disclosure_txt ); ?></div>
    <?php endif; ?>

    <?php if ( pagebolt_section_on( $se, 'footer' ) ) : ?>
    <footer class="pb-cookie-page-footer">
        <p>&copy; <?php echo date( 'Y' ); ?> <?php echo esc_html( $brand_name ); ?> | <?php echo esc_html( ( $footer_data['copyright'] ?? '' ) ?: pagebolt_ui_string( 'rights_reserved', $language ) ); ?></p>
        <p style="font-size:0.75rem;font-weight:400;margin-top:6px"><?php pagebolt_footer_legal_links( $language ); ?></p>
    </footer>
    <?php endif; ?>

</div>

    <?php pagebolt_advertiser_block( $meta ); ?>

    <?php pagebolt_tracking_script( $meta ); ?>

    <script>
    (function(){
        var consent  = document.getElementById('pb-cookie-consent');
        var declined = document.getElementById('pb-cookie-declined');
        if (!consent || !declined) return;
        document.querySelectorAll('[data-pb-decline]').forEach(function(el){
            el.addEventListener('click', function(e){
                e.preventDefault();
                consent.style.display  = 'none';
                declined.style.display = 'block';
            });
        });
    })();
    </script>

    <?php pagebolt_custom_script( $post_id, 'body' ); ?>
</body>
</html>
