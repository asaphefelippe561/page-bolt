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

$content = pagebolt_merge_content( $meta, 'age' );

$badge_text       = $content['badge_text'] ?? '18+';
$title            = $content['title'] ?? '';
$description      = $content['description'] ?? '';
$confirm_text     = $content['confirm_text'] ?? pagebolt_ui_string( 'age_confirm', $language );
$decline_text     = $content['decline_text'] ?? pagebolt_ui_string( 'age_decline', $language );
$underage_message = $content['underage_message'] ?? '';
$terms_text       = $content['terms_text'] ?? '';
$footer_data      = $content['footer'] ?? array();
$disclosure_txt   = $content['disclosure'] ?? '';

$se = isset( $content['sections_enabled'] ) && is_array( $content['sections_enabled'] ) ? $content['sections_enabled'] : array();

// The age gate only reads as genuine when it sits on top of the site it claims
// to guard, so the destination page is embedded behind it (see template-cookie).
// Blocked by X-Frame-Options / CSP, it falls back to the placeholder skeleton.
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
    --color-accent-soft: <?php echo esc_attr( $accent['soft'] ); ?>;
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
    background: var(--color-band);
    margin-bottom: 40px;
}
.pb-age-bg-hero {
    height: 320px;
    border-radius: 20px;
    background: var(--color-band);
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
    background: var(--color-band);
}

.pb-age-frame-wrap {
    flex: 1 1 auto;
    position: relative;
    min-height: 100vh;
    overflow: hidden;
}
.pb-age-frame {
    display: block;
    width: 100%;
    height: 100%;
    min-height: 100vh;
    border: 0;
}
/* The overlay already swallows every click, but this keeps the embedded page
   inert even while the modal is dismissed mid-animation. */
.pb-age-frame-wrap::after {
    content: '';
    position: absolute;
    inset: 0;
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
    background: var(--color-surface);
    border-radius: 22px;
    box-shadow: 0 30px 80px rgba(0,0,0,0.4);
    overflow: hidden;
    animation: pb-agePop 0.3s cubic-bezier(0.16, 1, 0.3, 1);
    text-align: center;
}

.pb-age-accent {
    height: 5px;
    width: 100%;
    background: linear-gradient(90deg, var(--color-button-light) 0%, var(--color-accent) 100%);
}

.pb-age-body {
    padding: 44px 40px 12px;
}

.pb-age-badge {
    width: 72px;
    height: 72px;
    border-radius: 50%;
    background: var(--color-accent-soft);
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto 22px;
    font-size: 2rem;
    font-weight: 700;
    color: var(--color-accent-ink);
}

.pb-age-title {
    font-size: 1.6rem;
    font-weight: 700;
    color: var(--color-text);
    margin: 0 0 14px;
}

.pb-age-desc {
    font-size: 1rem;
    line-height: 1.6;
    color: var(--color-muted);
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
    color: var(--color-on-accent);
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
    color: var(--color-text);
    padding: 15px 36px;
    border-radius: 12px;
    background: var(--color-band);
    border: 1px solid var(--color-border);
    transition: background 0.15s ease;
    text-decoration: none;
    display: inline-block;
    line-height: 1.4;
}
.pb-age-btn-decline:hover {
    background: var(--color-border);
}

.pb-age-footer-modal {
    border-top: 1px solid var(--color-border);
    padding: 16px 40px 20px;
    text-align: center;
}
.pb-age-footer-modal p {
    margin: 0;
    font-size: 0.82rem;
    color: var(--color-muted);
}

.pb-age-disclosure {
    max-width: 720px;
    margin: 0 auto;
    padding: 16px 24px 0;
    font-size: 0.8rem;
    color: var(--color-muted);
    text-align: center;
}

.pb-age-page-footer {
    background: var(--color-band);
    padding: 20px 24px;
    text-align: center;
}
.pb-age-page-footer p {
    margin: 0;
    font-size: 0.85rem;
    color: var(--color-text);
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
    <?php pagebolt_custom_script( $post_id, 'head' ); ?>
</head>
<body>

<div class="pb-age-wrapper" style="position: relative; min-height: 100vh; display: flex; flex-direction: column;">

    <?php if ( $frame_url ) : ?>
    <div class="pb-age-frame-wrap">
        <iframe
            class="pb-age-frame"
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
    <div class="pb-age-bg">
        <div class="pb-age-bg-bar"></div>
        <div class="pb-age-bg-hero"></div>
        <div class="pb-age-bg-grid">
            <div class="pb-age-bg-card"></div>
            <div class="pb-age-bg-card"></div>
            <div class="pb-age-bg-card"></div>
        </div>
    </div>
    <?php endif; ?>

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

                <?php
                // The gate is useless without its confirm button, so an empty
                // generated label falls back to the wizard's CTA text. Decline
                // is optional and simply disappears when it has no label.
                $confirm_label = $confirm_text ?: $cta_text;
                ?>
                <?php if ( pagebolt_section_on( $se, 'buttons' ) && ( $confirm_label || $decline_text ) ) : ?>
                <div class="pb-age-actions">
                    <?php if ( $confirm_label ) : ?>
                        <a href="<?php echo esc_url( $affiliate_link ); ?>" class="pb-age-btn-confirm" id="pb-age-confirm"><?php echo esc_html( $confirm_label ); ?></a>
                    <?php endif; ?>
                    <?php if ( $decline_text ) : ?>
                        <button type="button" class="pb-age-btn-decline" id="pb-age-decline"><?php echo esc_html( $decline_text ); ?></button>
                    <?php endif; ?>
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
        <p>&copy; <?php echo date( 'Y' ); ?> <?php echo esc_html( $brand_name ); ?> | <?php echo esc_html( ( $footer_data['copyright'] ?? '' ) ?: pagebolt_ui_string( 'rights_reserved', $language ) ); ?></p>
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

    <?php pagebolt_custom_script( $post_id, 'body' ); ?>
</body>
</html>
