<?php
/**
 * Presell Robusta v2 — long sales page.
 *
 * Markup and class names follow the page it was built from
 * (docs/paginas-v2/robusta), so its stylesheet runs unchanged from
 * public/templates/v2/robust-v2/. Every text comes from the spec in
 * PageBolt_Templates_V2; every section can be switched off.
 *
 * The CTAs sit exactly where the original page put them.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

$pb       = pagebolt_v2_setup( 'robust-v2' );
$meta     = $pb['meta'];
$c        = $pb['content'];
$se       = $pb['se'];
$language = $pb['language'];
$r        = pagebolt_v2_roles( $meta );

$on = function ( $section ) use ( $se ) {
    return pagebolt_section_on( $se, $section );
};
$g = function ( $section, $key ) use ( $c ) {
    return pagebolt_v2_get( $c, $section, $key );
};
$h = 'pagebolt_v2_html';

$product = ! empty( $meta['product_name'] ) ? $meta['product_name'] : pagebolt_ui_string( 'product', $language );
$brand   = pagebolt_v2_has( $g( 'topbar', 'brand' ) ) ? $g( 'topbar', 'brand' ) : ( ! empty( $meta['brand_name'] ) ? $meta['brand_name'] : $product );

/** One package card; shared by both pricing blocks. */
$pack = function ( $p ) use ( $h, $product ) {
    $hl    = isset( $p['highlight'] ) ? $p['highlight'] : 'none';
    $badge = isset( $p['badge'] ) ? $p['badge'] : '';
    $class = 'best' === $hl ? 'pack best reveal zoom' : 'pack reveal d1';
    ob_start();
    ?>
          <div class="<?php echo esc_attr( $class ); ?>">
            <?php if ( pagebolt_v2_has( $badge ) ) : ?>
              <?php if ( 'best' === $hl ) : ?><div class="tag"><?php echo $h( $badge ); ?></div><?php else : ?><div class="pkg-flag"><?php echo $h( $badge ); ?></div><?php endif; ?>
            <?php endif; ?>
            <?php if ( pagebolt_v2_has( $p['name'] ?? '' ) ) : ?><div class="hd"><?php echo $h( $p['name'] ); ?></div><?php endif; ?>
            <?php if ( pagebolt_v2_has( $p['qty'] ?? '' ) ) : ?><div class="qty"><?php echo $h( $p['qty'] ); ?></div><?php endif; ?>
            <?php if ( pagebolt_v2_has( $p['days'] ?? '' ) ) : ?><div class="days"><?php echo $h( $p['days'] ); ?></div><?php endif; ?>
            <img class="bottleimg" src="<?php echo esc_url( pagebolt_v2_image( $p['image'] ?? '' ) ); ?>" alt="<?php echo pagebolt_v2_plain( trim( ( $p['qty'] ?? '' ) . ' ' . $product ) ); ?>" width="760" height="760" loading="lazy" decoding="async">
            <?php if ( pagebolt_v2_has( $p['price'] ?? '' ) ) : ?>
            <div class="price"><?php echo $h( $p['price'] ); ?><?php if ( pagebolt_v2_has( $p['unit'] ?? '' ) ) : ?><small> <?php echo $h( $p['unit'] ); ?></small><?php endif; ?></div>
            <?php endif; ?>
            <?php if ( pagebolt_v2_has( $p['was'] ?? '' ) || pagebolt_v2_has( $p['total'] ?? '' ) ) : ?>
            <div class="total"><?php if ( pagebolt_v2_has( $p['was'] ?? '' ) ) : ?><s><?php echo $h( $p['was'] ); ?></s> <?php endif; ?><?php echo $h( $p['total'] ?? '' ); ?></div>
            <?php endif; ?>
            <?php if ( pagebolt_v2_has( $p['save'] ?? '' ) ) : ?><div class="pkg-save"><?php echo $h( $p['save'] ); ?></div><?php endif; ?>
            <?php echo pagebolt_v2_a( $p['button'] ?? '', 'buy', $p['url'] ?? '', true ); ?>
          </div>
    <?php
    return ob_get_clean();
};

$packs = pagebolt_v2_items( $g( 'offer', 'packs' ) );

$paybar = function () use ( $g, $h ) {
    if ( ! pagebolt_v2_has( $g( 'offer', 'payments' ) ) && ! pagebolt_v2_has( $g( 'offer', 'secure' ) ) ) {
        return;
    }
    ?>
        <div class="paybar">
          <?php echo $h( $g( 'offer', 'payments' ) ); ?><?php if ( pagebolt_v2_has( $g( 'offer', 'secure' ) ) ) : ?><span class="sec"><?php echo $h( $g( 'offer', 'secure' ) ); ?></span><?php endif; ?>
        </div>
    <?php
};

$quotes = function ( $rows, $reverse = false ) use ( $h ) {
    $rows  = array_values( pagebolt_v2_items( $rows ) );
    $count = count( $rows );
    if ( ! $count ) {
        return;
    }

    // The marquee slides the track by half its width and jumps back, so each
    // half has to be wider than the screen — otherwise the row shows an empty
    // strip, and the reverse row (which starts at -50%) opens on one. The
    // testimonials are repeated until a half holds at least 9 cards (~2,570px
    // at 286px per card), in whole rounds so the order stays readable.
    $per_half = (int) ceil( 9 / $count ) * $count;
    $track    = array();
    for ( $i = 0; $i < $per_half * 2; $i++ ) {
        $track[] = $rows[ $i % $count ];
    }

    // Same speed whatever the length: 3.4s per card, as the original 5-card 17s.
    $duration = round( $per_half * 3.4, 1 );
    ?>
      <div class="mq"><div class="mqt<?php echo $reverse ? ' rev' : ''; ?>" style="animation-duration:<?php echo esc_attr( $duration ); ?>s">
    <?php
    foreach ( $track as $i => $q ) {
        // Only the first round is read aloud; the rest exist for the loop.
        $dup = $i >= $count;
        ?>
          <div class="mqc<?php echo $dup ? ' dup' : ''; ?>"<?php echo $dup ? ' aria-hidden="true"' : ''; ?>>
            <div class="st">★★★★★</div>
            <?php if ( pagebolt_v2_has( $q['quote'] ?? '' ) ) : ?><p>“<?php echo $h( $q['quote'] ); ?>”</p><?php endif; ?>
            <?php if ( pagebolt_v2_has( $q['name'] ?? '' ) ) : ?><b>— <?php echo $h( $q['name'] ); ?></b><?php endif; ?>
          </div>
        <?php
    }
    ?>
      </div></div>
    <?php
};

$vars = array(
    'color-primary'         => $r['heading'],
    'color-primary-2'       => $r['heading2'],
    'color-primary-3'       => $r['dark3'],
    'color-accent'          => $r['ink'],
    'color-accent-light'    => $r['accent_hi'],
    'color-accent-lite'     => $r['accent_lite'],
    'color-tint'            => $r['tint'],
    'color-on-accent'       => $r['on_accent'],
    'color-sticky-text'     => $r['on_accent'],
    'color-page'            => $r['bg'],
    'color-surface'         => $r['surface'],
    'color-section-alt'     => $r['surface_alt'],
    'color-section-tinted'  => $r['surface_alt'],
    'color-disclaimer'      => $r['surface_alt'],
    'color-text'            => $r['text'],
    'color-muted'           => $r['muted'],
    'color-line'            => $r['border'],
    'color-strike'          => $r['strike'],
    'color-topbar-line'     => $r['border'],
    'color-topbar-link'     => $r['muted'],
    'color-heading-dark'    => $r['text'],
    'color-hero-title'      => $r['text'],
    'color-hero-text'       => $r['muted'],
    'color-hero-list'       => $r['text'],
    'color-hero-meta'       => $r['muted'],
    'color-hero-line'       => $r['border'],
    'color-hero-chip-line'  => $r['border'],
    'color-on-dark'         => $r['on_dark'],
    'color-on-dark-soft'    => $r['on_dark_soft'],
    'color-on-dark-muted'   => $r['on_dark_muted'],
    'color-on-dark-text'    => $r['on_dark_soft'],
    'color-on-dark-quote'   => $r['on_dark_soft'],
    'color-on-dark-strike'  => $r['on_dark_muted'],
    'color-success'         => $r['accent'],
    'color-success-dark'    => $r['dark3'],
    'color-success-bg'      => $r['tint2'],
    'color-success-line'    => $r['light'],
    'pb-dark'               => $r['dark'],
    'pb-ink'                => $r['ink_strong'],
    'gradient-gold'         => 'linear-gradient(180deg, ' . $r['accent_hi'] . ', ' . $r['accent'] . ')',
    'gradient-gold-hover'   => 'linear-gradient(180deg, ' . $r['dark3'] . ', ' . $r['dark'] . ')',
    'gradient-dark'         => 'linear-gradient(135deg, ' . $r['dark'] . ', ' . $r['dark2'] . ')',
    'gradient-hero'         => 'linear-gradient(180deg, ' . $r['surface'] . ' 0%, ' . $r['surface'] . ' 55%, ' . $r['surface_alt'] . ' 100%)',
    'gradient-light-hover'  => 'linear-gradient(180deg, ' . $r['surface'] . ', ' . $r['surface_alt'] . ')',
    'gradient-progress'     => 'linear-gradient(90deg, ' . $r['accent'] . ', ' . $r['accent_hi'] . ')',
    'glow-a'                => 'rgb(' . $r['accent_rgb'] . ' / 0.22)',
    'glow-b'                => 'rgb(' . $r['accent_rgb'] . ' / 0.42)',
);

// Where the sheet paints a SURFACE with the heading token, the surface has to
// stay the dark brand colour — the heading token brightens on dark themes.
$extra = '.pkg-flag,.stat,.sticky,.totop,.topbar .nbtn:focus-visible{background:var(--pb-dark)}'
    . '.pack .buy{color:var(--color-on-accent)}.pkg-save{color:var(--pb-ink)}'
    . '.seal .seal-bg{fill:var(--color-success)}.seal .seal-fg{fill:var(--color-on-accent);stroke:var(--color-on-accent)}'
    . '.topbar .lg img{display:block;max-height:40px;width:auto}'
    // The original had the <h4> inside the <ul>; valid markup keeps the grid
    // by letting the list's items sit directly in the .whofor grid.
    . '.whofor-list{display:contents;list-style:none}';
?>
<!DOCTYPE html>
<html lang="<?php echo esc_attr( $language ); ?>" dir="<?php echo esc_attr( pagebolt_text_direction( $language ) ); ?>">
<head>
<?php pagebolt_v2_head( $meta, $product . ' – ' . $brand ); ?>
<?php pagebolt_v2_style( 'robust-v2', $vars, $extra ); ?>
</head>
<body>
  <div id="progress"></div>

  <?php if ( $on( 'topbar' ) ) : ?>
  <nav class="topbar">
    <div class="in">
      <div class="lg">
        <?php if ( ! pagebolt_v2_has( $g( 'topbar', 'brand' ) ) && ! empty( $meta['brand_logo'] ) ) : ?>
          <img src="<?php echo esc_url( $meta['brand_logo'] ); ?>" alt="<?php echo pagebolt_v2_plain( $brand ); ?>">
        <?php else : ?>
          <?php echo $h( $brand ); ?><?php if ( pagebolt_v2_has( $g( 'topbar', 'tagline' ) ) ) : ?><small><?php echo $h( $g( 'topbar', 'tagline' ) ); ?></small><?php endif; ?>
        <?php endif; ?>
      </div>
      <div class="lks"><?php echo pagebolt_v2_links( $g( 'topbar', 'links' ), '', 'nofollow sponsored' ); ?></div>
      <?php echo pagebolt_v2_a( $g( 'topbar', 'button' ), 'nbtn', '', true ); ?>
    </div>
  </nav>
  <?php endif; ?>

  <?php if ( $on( 'hero' ) ) : ?>
  <section class="hero">
    <div class="wrap">
      <div class="hero-grid">
        <div class="hero-copy">
          <?php if ( pagebolt_v2_has( $g( 'hero', 'eyebrow' ) ) ) : ?><div class="pill-eyebrow"><?php echo $h( $g( 'hero', 'eyebrow' ) ); ?></div><?php endif; ?>
          <?php if ( pagebolt_v2_has( $g( 'hero', 'headline' ) ) ) : ?><h1><?php echo $h( $g( 'hero', 'headline' ) ); ?></h1><?php endif; ?>
          <?php if ( pagebolt_v2_has( $g( 'hero', 'lead' ) ) ) : ?><p class="lead"><?php echo $h( $g( 'hero', 'lead' ) ); ?></p><?php endif; ?>
          <?php $checks = pagebolt_v2_lines( $g( 'hero', 'checks' ) ); if ( $checks ) : ?>
          <ul class="checks">
            <?php foreach ( $checks as $line ) : ?><li><?php echo $h( $line ); ?></li><?php endforeach; ?>
          </ul>
          <?php endif; ?>
          <?php echo pagebolt_v2_a( $g( 'hero', 'cta' ), 'cta pulse', '', true ); ?>
          <?php $trust = pagebolt_v2_lines( $g( 'hero', 'trust' ) ); if ( $trust ) : ?>
          <div class="herotrust">
            <?php foreach ( $trust as $line ) : ?><span><?php echo $h( $line ); ?></span><?php endforeach; ?>
          </div>
          <?php endif; ?>
        </div>
        <div class="hero-visual">
          <span class="glow"></span><img src="<?php echo esc_url( pagebolt_v2_image( $g( 'hero', 'image' ) ) ); ?>" alt="<?php echo pagebolt_v2_plain( $product ); ?>" width="420" height="420" decoding="async" fetchpriority="high"><?php if ( pagebolt_v2_has( $g( 'hero', 'caption' ) ) ) : ?><div class="hero-cap"><?php echo $h( $g( 'hero', 'caption' ) ); ?></div><?php endif; ?><?php if ( pagebolt_v2_has( $g( 'hero', 'rated' ) ) ) : ?><div class="hero-rated"><b>★★★★★</b> <?php echo $h( $g( 'hero', 'rated' ) ); ?></div><?php endif; ?>
        </div>
      </div>
    </div>
  </section>
  <?php endif; ?>

  <main>
    <?php if ( $on( 'wall' ) && ( pagebolt_v2_items( $g( 'wall', 'row1' ) ) || pagebolt_v2_items( $g( 'wall', 'row2' ) ) ) ) : ?>
    <div class="mural">
      <?php if ( pagebolt_v2_has( $g( 'wall', 'title' ) ) ) : ?><div class="mt"><?php echo $h( $g( 'wall', 'title' ) ); ?></div><?php endif; ?>
      <?php $quotes( $g( 'wall', 'row1' ) ); ?>
      <?php $quotes( $g( 'wall', 'row2' ), true ); ?>
    </div>
    <?php endif; ?>

    <?php if ( $on( 'offer' ) ) : ?>
    <section class="blk" id="offer">
      <div class="wrap">
        <?php pagebolt_heading( 'h2', pagebolt_v2_tokens( $g( 'offer', 'headline' ) ), 'reveal' ); ?>
        <?php if ( pagebolt_v2_has( $g( 'offer', 'sub' ) ) ) : ?><p class="sub reveal"><?php echo $h( $g( 'offer', 'sub' ) ); ?></p><?php endif; ?>
        <?php if ( pagebolt_v2_has( $g( 'offer', 'sub2' ) ) ) : ?><p class="sub sub2 reveal"><?php echo $h( $g( 'offer', 'sub2' ) ); ?></p><?php endif; ?>
        <?php if ( $packs ) : ?>
        <div class="packs">
          <?php foreach ( $packs as $p ) { echo $pack( $p ); } ?>
        </div>
        <?php endif; ?>
        <?php $paybar(); ?>
        <?php $trust = pagebolt_v2_lines( $g( 'offer', 'trust' ) ); if ( $trust ) : ?>
        <div class="trustbar reveal d1">
          <?php foreach ( $trust as $line ) : ?><span><?php echo $h( $line ); ?></span><?php endforeach; ?>
        </div>
        <?php endif; ?>
      </div>
    </section>
    <?php endif; ?>

    <?php if ( $on( 'guarantee' ) ) : ?>
    <section class="guarband">
      <div class="wrap">
        <?php if ( pagebolt_v2_has( $g( 'guarantee', 'days' ) ) ) : ?>
        <svg class="seal" viewBox="0 0 100 100" role="img" aria-label="<?php echo pagebolt_v2_plain( $g( 'guarantee', 'days' ) . ' ' . $g( 'guarantee', 'seal_unit' ) . ' ' . $g( 'guarantee', 'seal_label' ) ); ?>">
          <circle class="seal-bg" cx="50" cy="50" r="46"></circle><circle class="seal-fg" cx="50" cy="50" r="38" fill="none" stroke-width="2" style="fill:none"></circle><text class="seal-fg" x="50" y="44" text-anchor="middle" font-family="Arial" font-weight="800" font-size="20" stroke-width="0"><?php echo esc_html( wp_strip_all_tags( pagebolt_v2_tokens( $g( 'guarantee', 'days' ) ) ) ); ?></text><text class="seal-fg" x="50" y="60" text-anchor="middle" font-family="Arial" font-weight="700" font-size="10" stroke-width="0"><?php echo esc_html( wp_strip_all_tags( $g( 'guarantee', 'seal_unit' ) ) ); ?></text><text class="seal-fg" x="50" y="74" text-anchor="middle" font-family="Arial" font-size="7" stroke-width="0" opacity=".85"><?php echo esc_html( wp_strip_all_tags( $g( 'guarantee', 'seal_label' ) ) ); ?></text>
        </svg>
        <?php endif; ?>
        <?php if ( pagebolt_v2_has( $g( 'guarantee', 'eyebrow' ) ) ) : ?><div class="eyebrow"><?php echo $h( $g( 'guarantee', 'eyebrow' ) ); ?></div><?php endif; ?>
        <?php pagebolt_heading( 'h3', pagebolt_v2_tokens( $g( 'guarantee', 'title' ) ) ); ?>
        <?php if ( pagebolt_v2_has( $g( 'guarantee', 'text' ) ) ) : ?><p><?php echo $h( $g( 'guarantee', 'text' ) ); ?></p><?php endif; ?>
      </div>
    </section>
    <?php endif; ?>

    <?php $pillars = pagebolt_v2_items( $g( 'pillars', 'items' ) ); if ( $on( 'pillars' ) && $pillars ) : ?>
    <section class="blk">
      <div class="wrap">
        <div class="pillars">
          <?php foreach ( $pillars as $item ) : ?>
          <div class="pillar reveal">
            <b><?php echo $h( $item['title'] ?? '' ); ?></b><span><?php echo $h( $item['text'] ?? '' ); ?></span>
          </div>
          <?php endforeach; ?>
        </div>
      </div>
    </section>
    <?php endif; ?>

    <?php if ( $on( 'shipping' ) && ( pagebolt_v2_has( $g( 'shipping', 'title' ) ) || pagebolt_v2_has( $g( 'shipping', 'text' ) ) ) ) : ?>
    <section class="blk">
      <div class="wrap">
        <div class="ship reveal zoom">
          <b><?php echo $h( $g( 'shipping', 'title' ) ); ?></b><span><?php echo $h( $g( 'shipping', 'text' ) ); ?></span>
        </div>
      </div>
    </section>
    <?php endif; ?>

    <?php if ( $on( 'ritual' ) ) : ?>
    <section class="blk tinted">
      <div class="wrap">
        <?php if ( pagebolt_v2_has( $g( 'ritual', 'eyebrow' ) ) ) : ?><p class="reveal"><span class="eyebrow"><?php echo $h( $g( 'ritual', 'eyebrow' ) ); ?></span></p><?php endif; ?>
        <?php pagebolt_heading( 'h2', pagebolt_v2_tokens( $g( 'ritual', 'headline' ) ), 'reveal' ); ?>
        <?php foreach ( pagebolt_v2_lines( $g( 'ritual', 'paragraphs' ) ) as $para ) : ?>
        <p class="reveal d1"><?php echo $h( $para ); ?></p>
        <?php endforeach; ?>
        <?php $stats = pagebolt_v2_items( $g( 'ritual', 'stats' ) ); if ( $stats ) : ?>
        <div class="stats reveal zoom d2">
          <?php foreach ( $stats as $stat ) : $value = trim( wp_strip_all_tags( (string) ( $stat['value'] ?? '' ) ) ); ?>
          <div class="stat">
            <?php if ( ctype_digit( $value ) ) : ?>
            <div class="n" data-count="<?php echo esc_attr( $value ); ?>"><?php echo esc_html( $value ); ?></div>
            <?php else : ?>
            <div class="n"><?php echo $h( $value ); ?></div>
            <?php endif; ?>
            <div class="l"><?php echo $h( $stat['label'] ?? '' ); ?></div>
          </div>
          <?php endforeach; ?>
        </div>
        <?php endif; ?>
      </div>
    </section>
    <?php endif; ?>

    <?php if ( $on( 'mechanism' ) ) : ?>
    <section class="blk">
      <div class="wrap">
        <?php $flow = pagebolt_v2_lines( $g( 'mechanism', 'flow' ) ); if ( pagebolt_v2_has( $g( 'mechanism', 'text' ) ) || $flow ) : ?>
        <div class="expert reveal zoom">
          <?php if ( pagebolt_v2_has( $g( 'mechanism', 'text' ) ) ) : ?><p><?php echo $h( $g( 'mechanism', 'text' ) ); ?></p><?php endif; ?>
          <?php if ( $flow ) : ?>
          <div class="mech-flow">
            <?php foreach ( $flow as $i => $step ) : ?><?php if ( $i ) : ?><u>→</u><?php endif; ?><i><?php echo $h( $step ); ?></i><?php endforeach; ?>
          </div>
          <?php endif; ?>
        </div>
        <?php endif; ?>
        <?php if ( pagebolt_v2_has( $g( 'mechanism', 'caption' ) ) ) : ?><p class="sub reveal d1"><?php echo $h( $g( 'mechanism', 'caption' ) ); ?></p><?php endif; ?>
      </div>
    </section>
    <?php endif; ?>

    <?php if ( $on( 'about' ) ) : ?>
    <section class="blk">
      <div class="wrap">
        <?php if ( pagebolt_v2_has( $g( 'about', 'headline' ) ) ) : ?>
        <h2 class="reveal"><?php if ( pagebolt_v2_has( $g( 'about', 'number' ) ) ) : ?><span class="num"><?php echo $h( $g( 'about', 'number' ) ); ?></span><?php endif; ?><?php echo $h( $g( 'about', 'headline' ) ); ?></h2>
        <?php endif; ?>
        <?php foreach ( pagebolt_v2_lines( $g( 'about', 'paragraphs' ) ) as $para ) : ?>
        <p class="reveal d1"><?php echo $h( $para ); ?></p>
        <?php endforeach; ?>
        <?php $who = pagebolt_v2_lines( $g( 'about', 'who' ) ); if ( $who ) : ?>
        <div class="whofor reveal d1">
          <?php pagebolt_heading( 'h4', pagebolt_v2_tokens( $g( 'about', 'who_title' ) ) ); ?>
          <ul class="whofor-list">
            <?php foreach ( $who as $line ) : ?><li><?php echo $h( $line ); ?></li><?php endforeach; ?>
          </ul>
        </div>
        <?php endif; ?>
      </div>
    </section>
    <?php endif; ?>

    <?php $benefits = pagebolt_v2_items( $g( 'benefits', 'items' ) ); if ( $on( 'benefits' ) ) : ?>
    <section class="blk tinted">
      <div class="wrap">
        <?php if ( pagebolt_v2_has( $g( 'benefits', 'headline' ) ) ) : ?>
        <h2 class="reveal"><?php if ( pagebolt_v2_has( $g( 'benefits', 'number' ) ) ) : ?><span class="num"><?php echo $h( $g( 'benefits', 'number' ) ); ?></span><?php endif; ?><?php echo $h( $g( 'benefits', 'headline' ) ); ?></h2>
        <?php endif; ?>
        <?php if ( $benefits ) : ?>
        <div class="grid">
          <?php foreach ( $benefits as $i => $item ) : ?>
          <div class="feat reveal zoom<?php echo $i % 3 ? ' d' . ( $i % 3 ) : ''; ?>">
            <?php if ( pagebolt_v2_has( $item['icon'] ?? '' ) ) : ?><div class="ico"><?php echo $h( $item['icon'] ); ?></div><?php endif; ?>
            <?php pagebolt_heading( 'h4', pagebolt_v2_tokens( $item['title'] ?? '' ) ); ?>
            <?php if ( pagebolt_v2_has( $item['text'] ?? '' ) ) : ?><p><?php echo $h( $item['text'] ); ?></p><?php endif; ?>
          </div>
          <?php endforeach; ?>
        </div>
        <?php endif; ?>
      </div>
    </section>
    <?php endif; ?>

    <?php if ( $on( 'offer_repeat' ) && $packs ) : ?>
    <section class="blk">
      <div class="wrap">
        <?php if ( pagebolt_v2_has( $g( 'offer_repeat', 'eyebrow' ) ) ) : ?><p class="reveal"><span class="eyebrow"><?php echo $h( $g( 'offer_repeat', 'eyebrow' ) ); ?></span></p><?php endif; ?>
        <?php pagebolt_heading( 'h2', pagebolt_v2_tokens( $g( 'offer_repeat', 'headline' ) ), 'reveal' ); ?>
        <div class="packs">
          <?php foreach ( $packs as $p ) { echo $pack( $p ); } ?>
        </div>
        <?php $paybar(); ?>
        <?php echo pagebolt_v2_a( $g( 'offer_repeat', 'cta' ), 'cta block pulse' ); ?>
      </div>
    </section>
    <?php endif; ?>

    <?php $faq = pagebolt_v2_items( $g( 'faq', 'items' ) ); if ( $on( 'faq' ) && $faq ) : ?>
    <section class="blk tinted">
      <div class="wrap">
        <?php pagebolt_heading( 'h2', pagebolt_v2_tokens( $g( 'faq', 'headline' ) ), 'reveal' ); ?>
        <div class="faq reveal d1">
          <?php foreach ( $faq as $item ) : ?>
          <details>
            <summary><?php echo $h( $item['question'] ?? '' ); ?></summary>
            <div class="a"><?php echo $h( $item['answer'] ?? '' ); ?></div>
          </details>
          <?php endforeach; ?>
        </div>
      </div>
    </section>
    <?php endif; ?>

    <?php if ( $on( 'final' ) ) : ?>
    <section class="blk">
      <div class="wrap">
        <div class="finalbox reveal zoom">
          <?php if ( pagebolt_v2_has( $g( 'final', 'eyebrow' ) ) ) : ?><div class="eyebrow"><?php echo $h( $g( 'final', 'eyebrow' ) ); ?></div><?php endif; ?>
          <?php pagebolt_heading( 'h2', pagebolt_v2_tokens( $g( 'final', 'headline' ) ) ); ?>
          <?php if ( pagebolt_v2_has( $g( 'final', 'was' ) ) || pagebolt_v2_has( $g( 'final', 'now' ) ) ) : ?>
          <div class="pr">
            <?php if ( pagebolt_v2_has( $g( 'final', 'was' ) ) ) : ?><s><?php echo $h( $g( 'final', 'was' ) ); ?></s><?php endif; ?><?php if ( pagebolt_v2_has( $g( 'final', 'now' ) ) ) : ?><b><?php echo $h( $g( 'final', 'now' ) ); ?></b><?php endif; ?>
          </div>
          <?php endif; ?>
          <?php if ( pagebolt_v2_has( $g( 'final', 'text' ) ) ) : ?><p><?php echo $h( $g( 'final', 'text' ) ); ?></p><?php endif; ?>
          <?php echo pagebolt_v2_a( $g( 'final', 'cta' ), 'cta block pulse', '', true ); ?>
          <?php $trust = pagebolt_v2_lines( $g( 'final', 'trust' ) ); if ( $trust ) : ?>
          <div class="final-trust">
            <?php foreach ( $trust as $line ) : ?><span><?php echo $h( $line ); ?></span><?php endforeach; ?>
          </div>
          <?php endif; ?>
        </div>
      </div>
    </section>
    <?php endif; ?>
  </main>

  <?php if ( $on( 'disclaimer' ) && pagebolt_v2_has( $g( 'disclaimer', 'text' ) ) ) : ?>
  <div class="disclaimer">
    <div class="wrap"><?php echo $h( $g( 'disclaimer', 'text' ) ); ?></div>
  </div>
  <?php endif; ?>

  <?php if ( $on( 'footer' ) ) : ?>
  <div class="footlinks">
    <div class="wrap">
      <?php echo pagebolt_v2_links( $g( 'footer', 'links' ) ); ?><?php if ( pagebolt_v2_has( $g( 'footer', 'copyright' ) ) ) : ?><br><?php echo $h( $g( 'footer', 'copyright' ) ); ?><?php endif; ?>
    </div>
  </div>
  <?php endif; ?>

  <?php if ( $on( 'sticky' ) ) : ?>
  <div class="sticky" id="sticky">
    <div class="in">
      <?php echo pagebolt_v2_a( $g( 'sticky', 'text' ), '', '', true ); ?>
    </div>
  </div>
  <div class="totop" id="totop" role="button" tabindex="0" aria-label="<?php echo pagebolt_v2_plain( $g( 'sticky', 'totop_label' ) ); ?>">↑</div>
  <?php endif; ?>

<?php pagebolt_v2_foot( 'robust-v2', $meta ); ?>
</body>
</html>
