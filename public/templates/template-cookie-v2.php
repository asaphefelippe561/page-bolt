<?php
/**
 * Cookies + Review v2.
 *
 * Unlike the original cookie template, this page has real content behind the
 * notice, so the × closes the notice and the visitor stays on the page; accept
 * and the notice's links go to the offer. A "review" link opens a full review
 * in a modal. Markup follows docs/paginas-v2/cookies-robusta.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

$pb       = pagebolt_v2_setup( 'cookie-v2' );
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

$product   = ! empty( $meta['product_name'] ) ? $meta['product_name'] : pagebolt_ui_string( 'product', $language );
$site_name = ! empty( $meta['brand_name'] ) ? $meta['brand_name'] : $product;
$brand     = pagebolt_v2_has( $g( 'header', 'brand' ) ) ? $g( 'header', 'brand' ) : $site_name;

$testimonials = $on( 'testimonials' ) ? pagebolt_v2_items( $g( 'testimonials', 'items' ) ) : array();
$review_on    = $on( 'review' );

// The small line under the modal's first button: the offer's own domain.
$cta_small = $g( 'review', 'cta_small' );
if ( ! pagebolt_v2_has( $cta_small ) ) {
    $host      = wp_parse_url( ! empty( $meta['product_url'] ) ? $meta['product_url'] : pagebolt_v2_link(), PHP_URL_HOST );
    $cta_small = $host ? preg_replace( '/^www\./', '', $host ) : '';
}

/** "Memohoney" → "Memoh<span>oney</span>", the two-tone wordmark of the modal. */
$two_tone = function ( $name ) {
    $name = trim( wp_strip_all_tags( pagebolt_v2_tokens( $name ) ) );
    $len  = function_exists( 'mb_strlen' ) ? mb_strlen( $name, 'UTF-8' ) : strlen( $name );
    if ( $len < 2 ) {
        return esc_html( $name );
    }
    $cut = (int) ceil( $len / 2 );
    $a   = function_exists( 'mb_substr' ) ? mb_substr( $name, 0, $cut, 'UTF-8' ) : substr( $name, 0, $cut );
    $b   = function_exists( 'mb_substr' ) ? mb_substr( $name, $cut, null, 'UTF-8' ) : substr( $name, $cut );
    return esc_html( $a ) . '<span>' . esc_html( $b ) . '</span>';
};

/** "Name – description" → <strong>Name</strong> – description. */
$named = function ( $line ) use ( $h ) {
    $parts = preg_split( '/\s+[–—-]\s+/u', $line, 2 );
    if ( 2 === count( $parts ) ) {
        return '<strong>' . $h( $parts[0] ) . '</strong> – ' . $h( $parts[1] );
    }
    return $h( $line );
};

$vars = array(
    'color-accent'         => $r['accent'],
    'color-accent-light'   => $r['accent_hi'],
    'color-accent-dark'    => $r['heading'],
    'color-bg'             => $r['bg'],
    'color-surface'        => $r['surface'],
    'color-surface-soft'   => $r['surface_alt'],
    'color-ink'            => $r['text'],
    'color-text'           => $r['text'],
    'color-muted'          => $r['muted'],
    'color-subtle'         => $r['muted'],
    'color-faint'          => $r['faint'],
    'color-line'           => $r['border'],
    'color-on-accent'      => $r['on_accent'],
    'pb-dark'              => $r['dark'],
    'gradient-showcase'    => 'linear-gradient(160deg, ' . $r['accent_hi'] . ', ' . $r['accent'] . ' 60%, ' . $r['dark'] . ')',
    'gradient-avatar'      => 'linear-gradient(135deg, ' . $r['accent'] . ', ' . $r['dark'] . ')',
);

// The dark brand colour is a heading on the page and a surface in the modal's
// header and pressed buttons — the heading token brightens on dark themes.
$extra = '.rv-top,.btn:active,.rv-cta:active{background:var(--pb-dark)}.rv-top{color:#fff}'
    . '.wordmark img{display:block;max-height:32px;width:auto}';
?>
<!DOCTYPE html>
<html lang="<?php echo esc_attr( $language ); ?>" dir="<?php echo esc_attr( pagebolt_text_direction( $language ) ); ?>">
<head>
<?php pagebolt_v2_head( $meta, $product ); ?>
<?php pagebolt_v2_style( 'cookie-v2', $vars, $extra ); ?>
</head>
<body>
  <div class="wrap">
    <?php if ( $on( 'header' ) ) : ?>
    <header class="top">
      <div class="brand"><span class="dot"></span><span class="wordmark"><?php if ( ! pagebolt_v2_has( $g( 'header', 'brand' ) ) && ! empty( $meta['brand_logo'] ) ) : ?><img src="<?php echo esc_url( $meta['brand_logo'] ); ?>" alt="<?php echo pagebolt_v2_plain( $brand ); ?>"><?php else : ?><?php echo $h( $brand ); ?><?php endif; ?></span></div>
      <?php if ( pagebolt_v2_has( $g( 'header', 'disclosure' ) ) ) : ?><div class="disclosure"><?php echo $h( $g( 'header', 'disclosure' ) ); ?></div><?php endif; ?>
    </header>
    <?php endif; ?>

    <main>
      <?php if ( $on( 'hero' ) ) : ?>
      <?php if ( pagebolt_v2_has( $g( 'hero', 'rating' ) ) ) : ?><div class="rating"><?php echo $h( $g( 'hero', 'rating' ) ); ?></div><?php endif; ?>
      <?php pagebolt_heading( 'h1', pagebolt_v2_tokens( $g( 'hero', 'headline' ) ) ); ?>
      <?php if ( pagebolt_v2_has( $g( 'hero', 'lead' ) ) ) : ?><p class="lead"><?php echo $h( $g( 'hero', 'lead' ) ); ?></p><?php endif; ?>
      <?php echo pagebolt_v2_a( $g( 'hero', 'cta' ), 'btn btn--hero', '', true ); ?>
      <?php if ( pagebolt_v2_has( $g( 'hero', 'note' ) ) ) : ?><p class="note"><?php echo $h( $g( 'hero', 'note' ) ); ?></p><?php endif; ?>
      <?php endif; ?>

      <?php if ( $on( 'showcase' ) ) : ?>
      <div class="showcase">
        <?php if ( pagebolt_v2_has( $g( 'showcase', 'seal_value' ) ) ) : ?><div class="seal"><b><?php echo $h( $g( 'showcase', 'seal_value' ) ); ?></b><span><?php echo $h( $g( 'showcase', 'seal_label' ) ); ?></span></div><?php endif; ?>
        <svg class="showcase-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
          <path d="M12 3l7 3v5c0 4.6-3 7.8-7 9-4-1.2-7-4.4-7-9V6l7-3z" />
          <path d="M8.5 12l2.2 2.2 4.3-4.4" />
        </svg>
        <?php if ( pagebolt_v2_has( $g( 'showcase', 'title' ) ) ) : ?><div class="showcase-title"><?php echo $h( $g( 'showcase', 'title' ) ); ?></div><?php endif; ?>
        <?php if ( pagebolt_v2_has( $g( 'showcase', 'subtitle' ) ) ) : ?><div class="showcase-sub"><?php echo $h( $g( 'showcase', 'subtitle' ) ); ?></div><?php endif; ?>
        <?php $chips = pagebolt_v2_lines( $g( 'showcase', 'chips' ) ); if ( $chips ) : ?>
        <div class="chips"><?php foreach ( $chips as $chip ) : ?><span><?php echo $h( $chip ); ?></span><?php endforeach; ?></div>
        <?php endif; ?>
        <?php if ( pagebolt_v2_has( $g( 'showcase', 'stars' ) ) ) : ?><div class="showcase-stars"><?php echo $h( $g( 'showcase', 'stars' ) ); ?></div><?php endif; ?>
      </div>
      <?php endif; ?>

      <?php $benefits = pagebolt_v2_items( $g( 'benefits', 'items' ) ); if ( $on( 'benefits' ) && $benefits ) : ?>
      <ul class="benefits">
        <?php foreach ( $benefits as $item ) : ?>
        <li class="benefit"><b><?php echo $h( $item['title'] ?? '' ); ?></b><span><?php echo $h( $item['text'] ?? '' ); ?></span></li>
        <?php endforeach; ?>
      </ul>
      <?php endif; ?>

      <?php
      // The expandable is the 'more' section: switched off, nothing inside it
      // prints — its testimonials still feed the review modal.
      $blocks    = pagebolt_v2_items( $g( 'more', 'blocks' ) );
      $faq       = $on( 'faq' ) ? pagebolt_v2_items( $g( 'faq', 'items' ) ) : array();
      $page_revs = $testimonials;
      if ( $on( 'more' ) && ( $blocks || $page_revs || $faq ) ) :
          $toggle = pagebolt_v2_has( $g( 'more', 'button' ) ) ? $g( 'more', 'button' ) : '▾';
      ?>
      <div class="more-wrap">
        <button class="more-btn" type="button" data-more-toggle aria-expanded="false" aria-controls="more"><?php echo $h( $toggle ); ?></button>

        <div class="more" id="more">
          <?php foreach ( $blocks as $block ) : ?>
            <?php pagebolt_heading( 'h2', pagebolt_v2_tokens( $block['heading'] ?? '' ) ); ?>
            <?php foreach ( pagebolt_v2_lines( $block['paragraphs'] ?? '' ) as $para ) : ?><p><?php echo $h( $para ); ?></p><?php endforeach; ?>
            <?php echo pagebolt_v2_a( $block['cta'] ?? '', 'btn btn--inline' ); ?>
          <?php endforeach; ?>

          <?php if ( $page_revs ) : ?>
            <?php pagebolt_heading( 'h2', pagebolt_v2_tokens( $g( 'testimonials', 'heading' ) ) ); ?>
            <?php foreach ( $page_revs as $t ) : ?>
            <div class="review"><span class="avatar"><?php echo esc_html( pagebolt_v2_initials( $t['name'] ?? '' ) ); ?></span><?php echo $h( $t['text'] ?? '' ); ?><?php if ( pagebolt_v2_has( $t['name'] ?? '' ) ) : ?> — <b><?php echo $h( $t['name'] ); ?></b><?php endif; ?></div>
            <?php endforeach; ?>
          <?php endif; ?>

          <?php if ( $faq ) : ?>
            <?php pagebolt_heading( 'h2', pagebolt_v2_tokens( $g( 'faq', 'heading' ) ) ); ?>
            <?php foreach ( $faq as $item ) : ?>
            <div class="faq"><b><?php echo $h( $item['question'] ?? '' ); ?></b><p><?php echo $h( $item['answer'] ?? '' ); ?></p></div>
            <?php endforeach; ?>
            <?php echo pagebolt_v2_a( $g( 'faq', 'cta' ), 'btn btn--inline' ); ?>
          <?php endif; ?>
        </div>
      </div>
      <?php endif; ?>
    </main>

    <?php if ( $on( 'legal' ) ) : ?>
    <footer class="legal">
      <?php echo $h( $g( 'legal', 'text' ) ); ?>
      <?php $links = pagebolt_v2_links( $g( 'legal', 'links' ), " ·\n      ", 'nofollow sponsored' ); if ( '' !== $links ) : ?><br>
      <?php echo $links; ?>
      <?php endif; ?>
    </footer>
    <?php endif; ?>
  </div>

  <?php if ( $on( 'cookie' ) ) : ?>
  <div class="scrim" id="cookie-notice">
    <div class="cookie" role="dialog" aria-labelledby="cookie-title">
      <button class="cookie-close" type="button" data-cookie-close aria-label="<?php echo pagebolt_v2_plain( $g( 'cookie', 'close_label' ) ); ?>">×</button>
      <?php if ( pagebolt_v2_has( $g( 'cookie', 'label' ) ) ) : ?><div class="cookie-label"><?php echo $h( $g( 'cookie', 'label' ) ); ?></div><?php endif; ?>
      <div class="cookie-brand"><?php echo $h( pagebolt_v2_has( $g( 'cookie', 'brand' ) ) ? $g( 'cookie', 'brand' ) : $site_name ); ?></div>
      <?php if ( pagebolt_v2_has( $g( 'cookie', 'title' ) ) ) : ?><h3 id="cookie-title"><?php echo $h( $g( 'cookie', 'title' ) ); ?></h3><?php endif; ?>
      <?php if ( pagebolt_v2_has( $g( 'cookie', 'text' ) ) ) : ?><p><?php echo $h( $g( 'cookie', 'text' ) ); ?></p><?php endif; ?>
      <?php echo pagebolt_v2_a( $g( 'cookie', 'accept' ), 'btn', '', true ); ?>
      <div class="mini">
        <?php echo pagebolt_v2_links( $g( 'cookie', 'links' ), "\n        ", 'nofollow sponsored' ); ?>
        <?php if ( $review_on && pagebolt_v2_has( $g( 'cookie', 'review_link' ) ) ) : ?>
        <button class="link-button review-link" type="button" data-review-open><?php echo $h( $g( 'cookie', 'review_link' ) ); ?></button>
        <?php endif; ?>
      </div>
    </div>
  </div>
  <?php endif; ?>

  <?php if ( $review_on ) : ?>
  <div class="rmodal" id="review-modal" role="dialog" aria-modal="true" aria-labelledby="review-title" aria-hidden="true">
    <div class="rbox">
      <button class="rbox-close" type="button" data-review-close aria-label="<?php echo pagebolt_v2_plain( $g( 'cookie', 'close_label' ) ); ?>">×</button>

      <div class="rv-top"><div class="rv-brand"><?php echo $two_tone( $site_name ); ?></div></div>

      <div class="rv-wrap">
        <div class="rv-intro">
          <?php if ( pagebolt_v2_has( $g( 'review', 'title' ) ) ) : ?><h1 id="review-title"><?php echo $h( $g( 'review', 'title' ) ); ?></h1><?php endif; ?>
          <?php if ( pagebolt_v2_has( $g( 'review', 'sub' ) ) ) : ?><div class="rv-sub"><?php echo $h( $g( 'review', 'sub' ) ); ?></div><?php endif; ?>
          <?php if ( pagebolt_v2_has( $g( 'review', 'cta' ) ) ) : ?>
          <a class="rv-cta" href="<?php echo esc_url( pagebolt_v2_link() ); ?>" rel="nofollow sponsored" data-pb-cta><?php echo $h( $g( 'review', 'cta' ) ); ?><?php if ( $cta_small ) : ?><small><?php echo $h( $cta_small ); ?></small><?php endif; ?></a>
          <?php endif; ?>
        </div>

        <div class="rv-hero"><img src="<?php echo esc_url( pagebolt_v2_image( $g( 'review', 'image' ) ) ); ?>" alt="<?php echo pagebolt_v2_plain( $product ); ?>" width="760" height="760" loading="lazy" decoding="async"></div>

        <?php foreach ( pagebolt_v2_items( $g( 'review', 'blocks' ) ) as $block ) : ?>
        <section class="rv-block">
          <?php pagebolt_heading( 'h2', pagebolt_v2_tokens( $block['heading'] ?? '' ) ); ?>
          <?php foreach ( pagebolt_v2_lines( $block['paragraphs'] ?? '' ) as $para ) : ?><p><?php echo $h( $para ); ?></p><?php endforeach; ?>
          <?php $list = pagebolt_v2_lines( $block['list'] ?? '' ); if ( $list ) : ?>
          <ul class="rv-ing">
            <?php foreach ( $list as $line ) : ?><li><?php echo $named( $line ); ?></li><?php endforeach; ?>
          </ul>
          <?php endif; ?>
          <?php if ( pagebolt_v2_has( $block['cta'] ?? '' ) ) : ?><div class="rv-center"><?php echo pagebolt_v2_a( $block['cta'], 'rv-cta' ); ?></div><?php endif; ?>
        </section>
        <?php endforeach; ?>

        <?php if ( pagebolt_v2_has( $g( 'review', 'verdict_heading' ) ) || pagebolt_v2_has( $g( 'review', 'verdict' ) ) ) : ?>
        <section class="rv-block">
          <?php pagebolt_heading( 'h2', pagebolt_v2_tokens( $g( 'review', 'verdict_heading' ) ) ); ?>
          <?php if ( pagebolt_v2_has( $g( 'review', 'verdict' ) ) ) : ?><div class="rv-verdict"><p><?php echo $h( $g( 'review', 'verdict' ) ); ?></p></div><?php endif; ?>
          <div class="rv-photo"><img src="<?php echo esc_url( pagebolt_v2_image( $g( 'review', 'verdict_image' ) ) ); ?>" alt="<?php echo pagebolt_v2_plain( $product ); ?>" width="760" height="760" loading="lazy" decoding="async"></div>
          <?php if ( pagebolt_v2_has( $g( 'review', 'verdict_cta' ) ) ) : ?><div class="rv-center"><?php echo pagebolt_v2_a( $g( 'review', 'verdict_cta' ), 'rv-cta' ); ?></div><?php endif; ?>
        </section>
        <?php endif; ?>

        <section class="rv-block">
          <?php pagebolt_heading( 'h2', pagebolt_v2_tokens( $g( 'review', 'reviews_heading' ) ) ); ?>
          <?php if ( pagebolt_v2_has( $g( 'review', 'score' ) ) ) : ?>
          <div class="rv-ratebox">
            <div class="num"><?php echo $h( $g( 'review', 'score' ) ); ?></div>
            <div class="stars"><?php echo esc_html( pagebolt_v2_stars( $g( 'review', 'score' ) ) ); ?></div>
            <?php if ( pagebolt_v2_has( $g( 'review', 'score_count' ) ) ) : ?><div class="count"><?php echo $h( $g( 'review', 'score_count' ) ); ?></div><?php endif; ?>
          </div>
          <?php endif; ?>

          <?php foreach ( $testimonials as $t ) : ?>
          <div class="rv-rev">
            <div class="avatar"><?php echo esc_html( pagebolt_v2_initials( $t['name'] ?? '' ) ); ?></div>
            <div>
              <?php if ( pagebolt_v2_has( $t['name'] ?? '' ) ) : ?><div class="who"><?php echo $h( $t['name'] ); ?></div><?php endif; ?>
              <?php if ( pagebolt_v2_has( $g( 'testimonials', 'badge' ) ) ) : ?><span class="badge"><?php echo $h( $g( 'testimonials', 'badge' ) ); ?></span><?php endif; ?>
              <div class="stars">★★★★★</div>
              <?php if ( pagebolt_v2_has( $t['text'] ?? '' ) ) : ?><p>"<?php echo $h( $t['text'] ); ?>"</p><?php endif; ?>
            </div>
          </div>
          <?php endforeach; ?>

          <?php if ( pagebolt_v2_has( $g( 'review', 'reviews_cta' ) ) ) : ?><div class="rv-center"><?php echo pagebolt_v2_a( $g( 'review', 'reviews_cta' ), 'rv-cta' ); ?></div><?php endif; ?>
        </section>

        <?php if ( pagebolt_v2_has( $g( 'review', 'disclaimer' ) ) ) : ?><div class="rv-disc"><?php echo $h( $g( 'review', 'disclaimer' ) ); ?></div><?php endif; ?>

        <div class="rv-foot">
          <?php echo pagebolt_v2_links( $g( 'review', 'links' ), " ·\n          ", 'nofollow sponsored' ); ?>
          <?php if ( pagebolt_v2_has( $g( 'review', 'copyright' ) ) ) : ?><span class="copyright"><?php echo $h( $g( 'review', 'copyright' ) ); ?></span><?php endif; ?>
        </div>
      </div>
    </div>
  </div>
  <?php endif; ?>

<?php pagebolt_v2_foot( 'cookie-v2', $meta ); ?>
</body>
</html>
