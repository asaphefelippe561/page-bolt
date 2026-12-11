<?php
/**
 * Seletor de País v2 — clickable flags, one link per country.
 *
 * The visitor's likely country (time zone, then browser language) is
 * highlighted in the browser; it is never a redirect. Each row may carry its
 * own link — the regional checkout — and falls back to the affiliate link.
 * Flags ship with the plugin (public/flags/<cc>.svg) for the wizard's country
 * list; a row may upload its own instead. Markup follows docs/paginas-v2/bandeiras.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

$pb       = pagebolt_v2_setup( 'flags-v2' );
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
$brand   = pagebolt_v2_has( $g( 'header', 'brand' ) ) ? $g( 'header', 'brand' ) : ( ! empty( $meta['brand_name'] ) ? $meta['brand_name'] : $product );
$known   = PageBolt_Templates_V2::flag_countries();

$check = '<svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 8.5l3.2 3L13 5" /></svg>';
$arrow = '<svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 8h10M9 4l4 4-4 4" /></svg>';

$vars = array(
    'color-ink'         => $r['text'],
    'color-ink-soft'    => $r['muted'],
    'color-accent'      => $r['ink'],
    'color-bg'          => $r['bg'],
    'color-surface'     => $r['surface'],
    'color-line'        => $r['border'],
    'color-on-dark'     => '#ffffff',
    'color-placeholder' => $r['surface_alt'],
    'pb-dark'           => $r['dark'],
);

// The sheet paints buttons and the suggested tag with the text colour; on a
// dark theme that turns light, so those surfaces keep the dark brand colour.
$extra = '.tag,.step b,.again,.flag:hover .go{background:var(--pb-dark)}.flag:hover .go{border-color:var(--pb-dark)}'
    . '.flag.suggest .go{background:var(--color-accent);border-color:var(--color-accent)}'
    . '.pb-flags-fallback{text-align:center;margin:8px 0 24px}';
?>
<!DOCTYPE html>
<html lang="<?php echo esc_attr( $language ); ?>" dir="<?php echo esc_attr( pagebolt_text_direction( $language ) ); ?>">
<head>
<?php pagebolt_v2_head( $meta, $product . ( pagebolt_v2_has( $g( 'hero', 'eyebrow' ) ) ? ' – ' . $g( 'hero', 'eyebrow' ) : '' ) ); ?>
<?php pagebolt_v2_style( 'flags-v2', $vars, $extra ); ?>
</head>
<body>
  <div class="sky" aria-hidden="true"></div>

  <?php if ( $on( 'header' ) ) : ?>
  <header class="top" id="top">
    <div class="brand"><?php echo $h( $brand ); ?></div>
    <?php if ( pagebolt_v2_has( $g( 'header', 'label' ) ) ) : ?><div class="adlabel"><?php echo $h( $g( 'header', 'label' ) ); ?><?php if ( pagebolt_v2_has( $g( 'header', 'label_sub' ) ) ) : ?><i><?php echo $h( $g( 'header', 'label_sub' ) ); ?></i><?php endif; ?></div><?php endif; ?>
  </header>
  <?php else : ?>
  <span id="top"></span>
  <?php endif; ?>

  <main>
    <?php if ( $on( 'hero' ) ) : ?>
    <section class="hero">
      <svg class="globe" viewBox="0 0 54 54" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
        <circle cx="27" cy="27" r="24" />
        <path d="M3 27h48M7 15h40M7 39h40" opacity=".55" />
        <ellipse class="m" cx="27" cy="27" rx="11" ry="24" />
        <ellipse class="m m2" cx="27" cy="27" rx="11" ry="24" opacity=".45" />
      </svg>
      <?php if ( pagebolt_v2_has( $g( 'hero', 'eyebrow' ) ) ) : ?><span class="eyebrow"><?php echo $h( $g( 'hero', 'eyebrow' ) ); ?></span><?php endif; ?>
      <?php pagebolt_heading( 'h1', pagebolt_v2_tokens( $g( 'hero', 'headline' ) ) ); ?>
      <?php if ( pagebolt_v2_has( $g( 'hero', 'sub' ) ) ) : ?><p class="sub"><?php echo $h( $g( 'hero', 'sub' ) ); ?></p><?php endif; ?>
      <div class="product">
        <img src="<?php echo esc_url( pagebolt_v2_image( $g( 'hero', 'image' ) ) ); ?>" alt="<?php echo pagebolt_v2_plain( $product ); ?>" width="760" height="760" decoding="async" fetchpriority="high">
      </div>
    </section>
    <?php endif; ?>

    <?php $countries = pagebolt_v2_items( $g( 'countries', 'items' ) ); if ( $on( 'countries' ) ) : ?>
    <section class="picker" aria-label="<?php echo pagebolt_v2_plain( $g( 'countries', 'aria' ) ); ?>">
      <?php if ( ! $countries ) : ?>
      <?php // No country listed: the page still has to lead somewhere. ?>
      <div class="pb-flags-fallback"><?php echo pagebolt_v2_a( '', 'again', '', true ); ?></div>
      <?php endif; ?>
      <div class="grid">
        <?php foreach ( $countries as $row ) :
            $cc   = strtoupper( (string) ( $row['country'] ?? '' ) );
            $cc   = isset( $known[ $cc ] ) ? $cc : '';
            $flag = pagebolt_v2_has( $row['flag'] ?? '' ) ? $row['flag'] : ( $cc ? PAGEBOLT_PLUGIN_URL . 'public/flags/' . strtolower( $cc ) . '.svg' : '' );
        ?>
        <a class="flag"<?php echo $cc ? ' data-cc="' . esc_attr( $cc ) . '"' : ''; ?> href="<?php echo esc_url( pagebolt_v2_link( $row['url'] ?? '' ) ); ?>" rel="nofollow sponsored" data-pb-cta>
          <?php if ( pagebolt_v2_has( $g( 'countries', 'suggested' ) ) ) : ?><span class="tag"><?php echo $h( $g( 'countries', 'suggested' ) ); ?></span><?php endif; ?>
          <span class="cloth"><?php if ( $flag ) : ?><img src="<?php echo esc_url( $flag ); ?>" alt="" width="300" height="200"><?php endif; ?></span>
          <span class="row">
            <span class="name"><?php echo $h( pagebolt_v2_has( $row['name'] ?? '' ) ? $row['name'] : ( $cc ? $known[ $cc ] : '' ) ); ?><?php if ( pagebolt_v2_has( $row['currency'] ?? '' ) ) : ?><span class="cur"><?php echo $h( $row['currency'] ); ?></span><?php endif; ?></span>
            <span class="go" aria-hidden="true"><?php echo $arrow; // phpcs:ignore -- static markup. ?></span>
          </span>
        </a>
        <?php endforeach; ?>
      </div>

      <?php $trust = pagebolt_v2_lines( $g( 'countries', 'trust' ) ); if ( $trust ) : ?>
      <ul class="trust">
        <?php foreach ( $trust as $line ) : ?><li><?php echo $check; // phpcs:ignore -- static markup. ?> <?php echo $h( $line ); ?></li><?php endforeach; ?>
      </ul>
      <?php endif; ?>
    </section>
    <?php endif; ?>

    <div class="content">
      <?php if ( $on( 'about' ) ) : ?>
      <section class="sec">
        <?php if ( pagebolt_v2_has( $g( 'about', 'kicker' ) ) ) : ?><span class="kicker"><?php echo $h( $g( 'about', 'kicker' ) ); ?></span><?php endif; ?>
        <?php pagebolt_heading( 'h2', pagebolt_v2_tokens( $g( 'about', 'headline' ) ) ); ?>
        <?php foreach ( pagebolt_v2_lines( $g( 'about', 'paragraphs' ) ) as $para ) : ?><p><?php echo $h( $para ); ?></p><?php endforeach; ?>
      </section>
      <?php endif; ?>

      <?php if ( $on( 'steps' ) ) : ?>
      <section class="sec">
        <?php if ( pagebolt_v2_has( $g( 'steps', 'kicker' ) ) ) : ?><span class="kicker"><?php echo $h( $g( 'steps', 'kicker' ) ); ?></span><?php endif; ?>
        <?php pagebolt_heading( 'h2', pagebolt_v2_tokens( $g( 'steps', 'headline' ) ) ); ?>
        <?php if ( pagebolt_v2_has( $g( 'steps', 'text' ) ) ) : ?><p><?php echo $h( $g( 'steps', 'text' ) ); ?></p><?php endif; ?>
        <?php $steps = pagebolt_v2_items( $g( 'steps', 'items' ) ); if ( $steps ) : ?>
        <ol class="steps">
          <?php foreach ( $steps as $i => $step ) : ?>
          <li class="step"><b><?php echo (int) ( $i + 1 ); ?></b><?php pagebolt_heading( 'h3', pagebolt_v2_tokens( $step['title'] ?? '' ) ); ?><?php if ( pagebolt_v2_has( $step['text'] ?? '' ) ) : ?><p><?php echo $h( $step['text'] ); ?></p><?php endif; ?></li>
          <?php endforeach; ?>
        </ol>
        <?php endif; ?>
      </section>
      <?php endif; ?>

      <?php $faq = pagebolt_v2_items( $g( 'faq', 'items' ) ); if ( $on( 'faq' ) && ( $faq || pagebolt_v2_has( $g( 'faq', 'headline' ) ) ) ) : ?>
      <section class="sec">
        <?php if ( pagebolt_v2_has( $g( 'faq', 'kicker' ) ) ) : ?><span class="kicker"><?php echo $h( $g( 'faq', 'kicker' ) ); ?></span><?php endif; ?>
        <?php pagebolt_heading( 'h2', pagebolt_v2_tokens( $g( 'faq', 'headline' ) ) ); ?>
        <?php foreach ( $faq as $item ) : ?>
        <details>
          <summary><?php echo $h( $item['question'] ?? '' ); ?></summary>
          <p><?php echo $h( $item['answer'] ?? '' ); ?></p>
        </details>
        <?php endforeach; ?>
        <?php if ( pagebolt_v2_has( $g( 'faq', 'back' ) ) ) : ?><a class="again" href="#top"><?php echo $h( $g( 'faq', 'back' ) ); ?></a><?php endif; ?>
      </section>
      <?php endif; ?>
    </div>
  </main>

  <?php if ( $on( 'footer' ) ) : ?>
  <footer class="footer">
    <div class="footer-inner">
      <?php foreach ( pagebolt_v2_lines( $g( 'footer', 'paragraphs' ) ) as $para ) : ?><p><?php echo $h( $para ); ?></p><?php endforeach; ?>
      <?php $links = pagebolt_v2_links( $g( 'footer', 'links' ), "\n        ", 'nofollow sponsored' ); if ( '' !== $links ) : ?>
      <nav aria-label="Legal">
        <?php echo $links; ?>
      </nav>
      <?php endif; ?>
      <?php if ( pagebolt_v2_has( $g( 'footer', 'copyright' ) ) ) : ?><p><?php echo $h( $g( 'footer', 'copyright' ) ); ?></p><?php endif; ?>
    </div>
  </footer>
  <?php endif; ?>

<?php pagebolt_v2_foot( 'flags-v2', $meta ); ?>
</body>
</html>
