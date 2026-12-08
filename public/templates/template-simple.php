<?php
if ( ! defined( 'ABSPATH' ) ) exit;

$post_id        = get_the_ID();
$meta           = PageBolt_CPT::get_presell_meta( $post_id );
$placeholder    = PAGEBOLT_PLUGIN_URL . 'assets/images/placeholder.png';
$product_name   = $meta['product_name'] ?: pagebolt_ui_string( 'product', $meta['language'] ?? '' );
$affiliate_link = $meta['affiliate_link'] ?: '#';
$brand_name     = $meta['brand_name'] ?: $product_name;
$brand_logo     = $meta['brand_logo'] ?: '';
$color_button   = $meta['color_button'] ?: '#16a34a';
$cta_text       = $meta['cta_text'] ?: pagebolt_ui_string( 'buy_now', $meta['language'] ?? '' );
$main_image     = $meta['main_image'] ?: $placeholder;
$language       = $meta['language'] ?: 'en';
$content        = is_array( $meta['content'] ) ? $meta['content'] : array();

// Theme palette: background/text come from the page settings (filled by the AI
// import or edited by hand) and drive the neutral surfaces below.
$palette = pagebolt_theme_palette( $meta, '#272727' );

// The button colour is the page's single brand colour; every other role is
// derived from it against the background.
$accent = pagebolt_accent_set( $meta, $palette, '#16a34a' );

$content = pagebolt_merge_content( $meta, 'simple' );

$hero          = $content['hero'];
$product_img   = ! empty( $content['product_image'] ) ? $content['product_image'] : $main_image;
$cta_data      = $content['cta'];
$badges        = $content['badges'];
$footer_data   = $content['footer'];
$disclosure_txt = $content['disclosure'] ?? '';

$se = isset( $content['sections_enabled'] ) && is_array( $content['sections_enabled'] ) ? $content['sections_enabled'] : array();

$cta_link = ! empty( $cta_data['link'] ) ? $cta_data['link'] : $affiliate_link;
$cta_btn_text = ! empty( $cta_data['text'] ) ? $cta_data['text'] : $cta_text;
$rating = isset( $hero['rating'] ) ? max( 0, min( 5, (int) $hero['rating'] ) ) : 5;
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
    --color-accent-ink: <?php echo esc_attr( $accent['ink'] ); ?>;
    --color-on-accent: <?php echo esc_attr( $accent['on_accent'] ); ?>;
    --color-bg: <?php echo esc_attr( $palette['bg'] ); ?>;
    --color-band: <?php echo esc_attr( $palette['surface_alt'] ); ?>;
    --color-border: <?php echo esc_attr( $palette['border'] ); ?>;
    --color-text: <?php echo esc_attr( $palette['text'] ); ?>;
    --color-muted: <?php echo esc_attr( $palette['muted'] ); ?>;
    --color-neutral-white: <?php echo esc_attr( $palette['surface'] ); ?>;
    --color-neutral-dark: <?php echo esc_attr( $palette['text'] ); ?>;
    --font-family-main: 'Quicksand', Roboto, 'Helvetica Neue', Arial, sans-serif;
    --shadow-md: 0 12px 28px 0 rgba(0, 0, 0, 0.42);
    /* The CTA keeps its radial depth, now built from the accent instead of a
       second brand colour that no longer exists. */
    --gradient-accent: radial-gradient(circle at 27% 50%, <?php echo esc_attr( $accent['light'] ); ?>, <?php echo esc_attr( $accent['light'] ); ?> 18%, <?php echo esc_attr( $accent['accent'] ); ?> 56%, <?php echo esc_attr( $accent['accent'] ); ?> 62%);
}
*, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
body {
    font-family: var(--font-family-main);
    font-size: 1.125rem;
    color: var(--color-text);
    background: var(--color-bg);
    scroll-behavior: smooth;
    -webkit-font-smoothing: antialiased;
}
img { max-width: 100%; height: auto; display: block; }

.pb-simple-wrapper {
    min-height: 100vh;
    display: flex;
    flex-direction: column;
    background: var(--color-bg);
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
    color: var(--color-text);
    margin: 0 0 8px;
}
.pb-simple-subtitle {
    font-size: 1.15rem;
    font-weight: 600;
    color: var(--color-muted);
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
    background: var(--gradient-accent);
    color: var(--color-on-accent);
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
    border: 2px solid var(--color-border);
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
    color: var(--color-muted);
    letter-spacing: 0.02em;
    line-height: 1.15;
}
.pb-simple-badge-line2 {
    font-size: 0.72rem;
    font-weight: 700;
    color: var(--color-text);
    margin: 2px 0;
    line-height: 1.05;
}
.pb-simple-disclosure {
    max-width: 720px;
    margin: 0 auto;
    padding: 16px 24px 0;
    font-size: 0.8rem;
    color: var(--color-muted);
    text-align: center;
}
.pb-simple-footer {
    background: var(--color-band);
    padding: 20px 24px;
    text-align: center;
}
.pb-simple-footer p {
    margin: 0;
    font-size: 0.85rem;
    color: var(--color-text);
    font-weight: 600;
}

@media (max-width: 600px) {
    .pb-simple-title { font-size: 2.2rem; }
    .pb-simple-cta { font-size: 1.4rem; padding: 18px 20px; }
    .pb-simple-badge { width: 80px; height: 80px; }
}
</style>
    <?php pagebolt_custom_script( $post_id, 'head' ); ?>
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
        <p>&copy; <?php echo date( 'Y' ); ?> <?php echo esc_html( $brand_name ); ?> | <?php echo esc_html( ( $footer_data['copyright'] ?? '' ) ?: pagebolt_ui_string( 'rights_reserved', $language ) ); ?></p>
        <p style="font-size:0.75rem;font-weight:400;margin-top:6px"><?php pagebolt_footer_legal_links( $language ); ?></p>
    </footer>
    <?php endif; ?>

</div>

    <?php pagebolt_advertiser_block( $meta ); ?>

    <?php pagebolt_tracking_script( $meta ); ?>

    <?php pagebolt_custom_script( $post_id, 'body' ); ?>
</body>
</html>
