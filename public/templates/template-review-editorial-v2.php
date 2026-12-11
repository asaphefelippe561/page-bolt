<?php
/**
 * Review Editorial v2 — an impersonal portal review.
 *
 * Quick facts, a score ring with bars, pros and cons, ratings summary,
 * testimonials, a results timeline, a pricing table and FAQ, with a link-style
 * CTA between sections exactly where the original put one. The ring and bars
 * follow the scores typed in the wizard. Markup follows
 * docs/paginas-v2/review-advertorial.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

$pb       = pagebolt_v2_setup( 'review-editorial-v2' );
$meta     = $pb['meta'];
$c        = $pb['content'];
$se       = $pb['se'];
$language = $pb['language'];
$r        = pagebolt_v2_roles( $meta );
$ctx      = pagebolt_v2_ctx();

$on = function ( $section ) use ( $se ) {
    return pagebolt_section_on( $se, $section );
};
$g = function ( $section, $key ) use ( $c ) {
    return pagebolt_v2_get( $c, $section, $key );
};
$h = 'pagebolt_v2_html';

$product = ! empty( $meta['product_name'] ) ? $meta['product_name'] : pagebolt_ui_string( 'product', $language );
$logo    = pagebolt_v2_has( $g( 'header', 'logo' ) ) ? $g( 'header', 'logo' ) : ( ! empty( $meta['brand_name'] ) ? $meta['brand_name'] : $product );
$date    = pagebolt_v2_has( $g( 'article', 'date' ) ) ? $g( 'article', 'date' ) : pagebolt_v2_date( $ctx['timestamp'], $language );

$paras = function ( $section ) use ( $g, $h ) {
    foreach ( pagebolt_v2_lines( $g( $section, 'paragraphs' ) ) as $para ) {
        echo '<p>' . $h( $para ) . '</p>';
    }
};
$cta = function ( $section ) use ( $g ) {
    echo pagebolt_v2_a( $g( $section, 'cta' ), 'inline-cta' );
};
$titled = function ( $section ) use ( $g, $h ) {
    foreach ( pagebolt_v2_items( $g( $section, 'items' ) ) as $item ) {
        echo '<p>';
        if ( pagebolt_v2_has( $item['title'] ?? '' ) ) {
            echo '<strong>' . $h( $item['title'] ) . '</strong> ';
        }
        echo $h( $item['text'] ?? '' ) . '</p>';
    }
};
// Clamp a score to a bar width: "9.5" of 10 → 95%.
$pct = function ( $score, $max ) {
    return max( 0, min( 100, round( pagebolt_v2_number( $score ) / $max * 100 ) ) );
};

$vars = array(
    'color-primary'       => $r['heading'],
    'color-primary-light' => $r['accent'],
    'color-accent'        => $r['ink'],
    'color-cta'           => $r['accent'],
    'color-cta-shadow'    => pagebolt_color_blend( $r['accent'], '#000000', 0.12 ),
    'color-cta-text'      => $r['on_accent'],
    'color-bg'            => $r['bg'],
    'color-surface'       => $r['surface'],
    'color-surface-soft'  => $r['tint2'],
    'color-text'          => $r['text'],
    'color-text-body'     => $r['text'],
    'color-text-strong'   => $r['text'],
    'color-heading'       => $r['text'],
    'color-heading-alt'   => $r['text'],
    'color-muted'         => $r['muted'],
    'color-subtle'        => $r['muted'],
    'color-faint'         => $r['faint'],
    'color-icon-muted'    => $r['faint'],
    'color-border'        => $r['border'],
    'color-track'         => $r['surface_alt'],
    'color-ring-track'    => $r['surface_alt'],
    'color-table-head'    => $r['surface_alt'],
    'color-row-best'      => $r['tint'],
    'color-alert-bg'      => $r['tint'],
    'pb-dark'             => $r['dark'],
);

$extra = '.ingredient-card .dose,.timeline-item::before,.author-avatar{background:var(--pb-dark)}'
    . '.tava--1{background:linear-gradient(135deg,var(--pb-dark),var(--color-primary-light))}'
    . '.site-logo img{display:block;max-height:36px;width:auto}';
?>
<!DOCTYPE html>
<html lang="<?php echo esc_attr( $language ); ?>" dir="<?php echo esc_attr( pagebolt_text_direction( $language ) ); ?>">
<head>
<?php pagebolt_v2_head( $meta, pagebolt_v2_has( $g( 'article', 'headline' ) ) ? $g( 'article', 'headline' ) : $product ); ?>
<?php pagebolt_v2_style( 'review-editorial-v2', $vars, $extra ); ?>
</head>
<body>
  <?php if ( $on( 'header' ) ) : ?>
  <header class="site-header">
    <div class="site-logo"><?php if ( ! pagebolt_v2_has( $g( 'header', 'logo' ) ) && ! empty( $meta['brand_logo'] ) ) : ?><img src="<?php echo esc_url( $meta['brand_logo'] ); ?>" alt="<?php echo pagebolt_v2_plain( $logo ); ?>"><?php else : ?><?php echo $h( $logo ); ?><?php endif; ?></div>
    <?php if ( pagebolt_v2_has( $g( 'header', 'nav' ) ) ) : ?><nav class="site-nav"><span><?php echo $h( $g( 'header', 'nav' ) ); ?></span></nav><?php endif; ?>
  </header>
  <?php endif; ?>

  <div class="wrap">
    <?php if ( $on( 'article' ) ) : ?>
    <?php if ( pagebolt_v2_has( $g( 'article', 'breadcrumb' ) ) ) : ?><div class="breadcrumb"><?php echo $h( $g( 'article', 'breadcrumb' ) ); ?></div><?php endif; ?>
    <?php pagebolt_heading( 'h1', pagebolt_v2_tokens( $g( 'article', 'headline' ) ) ); ?>
    <div class="meta-row">
      <?php if ( pagebolt_v2_has( $g( 'article', 'author' ) ) ) : ?><span><?php echo $h( $g( 'article', 'by' ) ); ?> <strong><?php echo $h( $g( 'article', 'author' ) ); ?></strong></span><?php endif; ?><span><?php echo $h( trim( $g( 'article', 'updated' ) . ' ' . $date ) ); ?></span><?php if ( pagebolt_v2_has( $g( 'article', 'reading' ) ) ) : ?><span><?php echo $h( $g( 'article', 'reading' ) ); ?></span><?php endif; ?>
    </div>
    <img class="hero-img" src="<?php echo esc_url( pagebolt_v2_image( $g( 'article', 'image' ) ) ); ?>" alt="<?php echo pagebolt_v2_plain( $product ); ?>" width="760" height="760" loading="lazy" decoding="async">
    <?php endif; ?>

    <?php if ( $on( 'intro' ) ) : ?>
    <?php $paras( 'intro' ); ?>
    <?php $cta( 'intro' ); ?>
    <?php endif; ?>

    <?php $rows = pagebolt_v2_items( $g( 'facts', 'rows' ) ); if ( $on( 'facts' ) && $rows ) : ?>
    <?php pagebolt_heading( 'h2', pagebolt_v2_tokens( $g( 'facts', 'heading' ) ) ); ?>
    <table class="specs">
      <tbody>
        <?php foreach ( $rows as $row ) : ?>
        <tr>
          <td><?php echo $h( $row['label'] ?? '' ); ?></td>
          <td><?php echo $h( $row['value'] ?? '' ); ?></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
    <?php endif; ?>

    <?php if ( $on( 'what' ) ) : ?>
    <?php pagebolt_heading( 'h2', pagebolt_v2_tokens( $g( 'what', 'heading' ) ) ); ?>
    <?php $paras( 'what' ); ?>
    <?php endif; ?>

    <?php if ( $on( 'how' ) ) : ?>
    <?php pagebolt_heading( 'h2', pagebolt_v2_tokens( $g( 'how', 'heading' ) ) ); ?>
    <?php $paras( 'how' ); ?>
    <?php $cta( 'how' ); ?>
    <?php endif; ?>

    <?php if ( $on( 'ingredients' ) ) : ?>
    <?php pagebolt_heading( 'h2', pagebolt_v2_tokens( $g( 'ingredients', 'heading' ) ) ); ?>
    <?php foreach ( pagebolt_v2_items( $g( 'ingredients', 'items' ) ) as $item ) : ?>
    <div class="ingredient-card">
      <?php if ( pagebolt_v2_has( $item['tag'] ?? '' ) ) : ?><span class="dose"><?php echo $h( $item['tag'] ); ?></span><?php endif; ?>
      <?php pagebolt_heading( 'h4', pagebolt_v2_tokens( $item['name'] ?? '' ) ); ?>
      <?php if ( pagebolt_v2_has( $item['text'] ?? '' ) ) : ?><p><?php echo $h( $item['text'] ); ?></p><?php endif; ?>
    </div>
    <?php endforeach; ?>
    <?php if ( pagebolt_v2_has( $g( 'ingredients', 'note' ) ) ) : ?><p class="note"><?php echo $h( $g( 'ingredients', 'note' ) ); ?></p><?php endif; ?>
    <?php endif; ?>

    <?php if ( $on( 'benefits' ) ) : ?>
    <?php pagebolt_heading( 'h2', pagebolt_v2_tokens( $g( 'benefits', 'heading' ) ) ); ?>
    <?php $titled( 'benefits' ); ?>
    <?php endif; ?>

    <?php if ( $on( 'scorecard' ) ) :
        $score = pagebolt_v2_number( $g( 'scorecard', 'score' ) );
        $deg   = (int) round( max( 0, min( 10, $score ) ) / 10 * 360 );
        $pros  = pagebolt_v2_lines( $g( 'scorecard', 'pros' ) );
        $cons  = pagebolt_v2_lines( $g( 'scorecard', 'cons' ) );
    ?>
    <?php pagebolt_heading( 'h2', pagebolt_v2_tokens( $g( 'scorecard', 'heading' ) ) ); ?>
    <div class="rp-scorecard" id="scorecard" style="--ring-target: <?php echo (int) $deg; ?>deg">
      <div class="rp-score-top">
        <div class="rp-score-bottle">
          <img src="<?php echo esc_url( pagebolt_v2_image( $g( 'scorecard', 'image' ) ) ); ?>" alt="<?php echo pagebolt_v2_plain( $product ); ?>" width="230" height="230" loading="lazy" decoding="async">
        </div>
        <div>
          <?php if ( pagebolt_v2_has( $g( 'scorecard', 'score' ) ) ) : ?>
          <div class="rp-score-ring">
            <div class="rp-ring">
              <div class="rp-ring-inner">
                <b><?php echo $h( $g( 'scorecard', 'score' ) ); ?></b><?php if ( pagebolt_v2_has( $g( 'scorecard', 'score_label' ) ) ) : ?><small><?php echo $h( $g( 'scorecard', 'score_label' ) ); ?></small><?php endif; ?>
              </div>
            </div>
          </div>
          <?php endif; ?>
          <?php foreach ( pagebolt_v2_items( $g( 'scorecard', 'bars' ) ) as $bar ) : ?>
          <div class="rp-bar-row">
            <div class="rp-bar-label">
              <span><?php echo $h( $bar['label'] ?? '' ); ?></span><span><?php echo $h( $bar['score'] ?? '' ); ?></span>
            </div>
            <div class="rp-bar-track">
              <div class="rp-bar-fill" style="--value:<?php echo (int) $pct( $bar['score'] ?? '', 10 ); ?>%"></div>
            </div>
          </div>
          <?php endforeach; ?>
        </div>
      </div>
      <?php if ( $pros || $cons ) : ?>
      <div class="rp-proscons">
        <?php if ( $pros ) : ?>
        <div class="rp-pc-col rp-pros">
          <?php pagebolt_heading( 'h4', pagebolt_v2_tokens( $g( 'scorecard', 'pros_title' ) ) ); ?>
          <ul><?php foreach ( $pros as $line ) : ?><li><?php echo $h( $line ); ?></li><?php endforeach; ?></ul>
        </div>
        <?php endif; ?>
        <?php if ( $cons ) : ?>
        <div class="rp-pc-col rp-cons">
          <?php pagebolt_heading( 'h4', pagebolt_v2_tokens( $g( 'scorecard', 'cons_title' ) ) ); ?>
          <ul><?php foreach ( $cons as $line ) : ?><li><?php echo $h( $line ); ?></li><?php endforeach; ?></ul>
        </div>
        <?php endif; ?>
      </div>
      <?php endif; ?>
    </div>
    <?php $cta( 'scorecard' ); ?>
    <?php endif; ?>

    <?php if ( $on( 'usage' ) ) : ?>
    <?php pagebolt_heading( 'h2', pagebolt_v2_tokens( $g( 'usage', 'heading' ) ) ); ?>
    <?php $paras( 'usage' ); ?>
    <?php endif; ?>

    <?php if ( $on( 'audience' ) ) : ?>
    <?php pagebolt_heading( 'h2', pagebolt_v2_tokens( $g( 'audience', 'heading' ) ) ); ?>
    <?php $titled( 'audience' ); ?>
    <?php endif; ?>

    <?php if ( $on( 'safety' ) ) : ?>
    <?php pagebolt_heading( 'h2', pagebolt_v2_tokens( $g( 'safety', 'heading' ) ) ); ?>
    <?php $paras( 'safety' ); ?>
    <?php $cta( 'safety' ); ?>
    <?php endif; ?>

    <?php $ratings = pagebolt_v2_items( $g( 'ratings', 'rows' ) ); if ( $on( 'ratings' ) && $ratings ) : ?>
    <?php pagebolt_heading( 'h2', pagebolt_v2_tokens( $g( 'ratings', 'heading' ) ) ); ?>
    <div class="rating-summary">
      <?php foreach ( $ratings as $row ) : ?>
      <div class="rating-row">
        <span class="label"><?php echo $h( $row['label'] ?? '' ); ?></span><span class="stars"><?php echo esc_html( pagebolt_v2_stars( $row['score'] ?? '' ) ); ?><?php if ( pagebolt_v2_has( $row['score'] ?? '' ) ) : ?> <?php echo $h( $row['score'] ); ?>/5<?php endif; ?></span>
      </div>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <?php $testimonials = pagebolt_v2_items( $g( 'testimonials', 'items' ) ); if ( $on( 'testimonials' ) && $testimonials ) : ?>
    <?php pagebolt_heading( 'h2', pagebolt_v2_tokens( $g( 'testimonials', 'heading' ) ) ); ?>
    <?php foreach ( $testimonials as $i => $t ) : ?>
    <div class="testimonial">
      <div class="thead">
        <div class="tava tava--<?php echo (int) ( $i % 3 + 1 ); ?>"><?php echo esc_html( pagebolt_v2_initials( $t['name'] ?? '', 1 ) ); ?></div>
        <div class="stars">★★★★★<?php if ( pagebolt_v2_has( $g( 'testimonials', 'verified' ) ) ) : ?> <?php echo $h( $g( 'testimonials', 'verified' ) ); ?><?php endif; ?></div>
      </div>
      <?php echo $h( $t['text'] ?? '' ); ?><?php if ( pagebolt_v2_has( $t['name'] ?? '' ) ) : ?><span class="who">— <?php echo $h( $t['name'] ); ?></span><?php endif; ?>
    </div>
    <?php endforeach; ?>
    <?php endif; ?>

    <?php $timeline = pagebolt_v2_items( $g( 'timeline', 'items' ) ); if ( $on( 'timeline' ) && $timeline ) : ?>
    <?php pagebolt_heading( 'h2', pagebolt_v2_tokens( $g( 'timeline', 'heading' ) ) ); ?>
    <div class="timeline">
      <?php foreach ( $timeline as $item ) : ?>
      <div class="timeline-item">
        <?php pagebolt_heading( 'h4', pagebolt_v2_tokens( $item['title'] ?? '' ) ); ?>
        <?php if ( pagebolt_v2_has( $item['text'] ?? '' ) ) : ?><p><?php echo $h( $item['text'] ); ?></p><?php endif; ?>
      </div>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <?php if ( $on( 'pricing' ) ) :
        $columns = pagebolt_v2_lines( $g( 'pricing', 'columns' ) );
        $prices  = pagebolt_v2_items( $g( 'pricing', 'rows' ) );
    ?>
    <?php pagebolt_heading( 'h2', pagebolt_v2_tokens( $g( 'pricing', 'heading' ) ) ); ?>
    <?php if ( pagebolt_v2_has( $g( 'pricing', 'intro' ) ) ) : ?><p><?php echo $h( $g( 'pricing', 'intro' ) ); ?></p><?php endif; ?>
    <?php if ( $prices ) : ?>
    <table class="pricing-table">
      <tbody>
        <?php if ( $columns ) : ?>
        <tr>
          <?php for ( $i = 0; $i < 4; $i++ ) : ?><th><?php echo $h( $columns[ $i ] ?? '' ); ?></th><?php endfor; ?>
        </tr>
        <?php endif; ?>
        <?php foreach ( $prices as $row ) : ?>
        <tr<?php echo 'yes' === ( $row['best'] ?? '' ) ? ' class="best"' : ''; ?>>
          <td><?php echo $h( $row['package'] ?? '' ); ?></td>
          <td><?php echo $h( $row['per_unit'] ?? '' ); ?></td>
          <td><?php echo $h( $row['total'] ?? '' ); ?></td>
          <td><?php echo $h( $row['shipping'] ?? '' ); ?></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
    <?php endif; ?>
    <?php if ( pagebolt_v2_has( $g( 'pricing', 'after' ) ) ) : ?><p><?php echo $h( $g( 'pricing', 'after' ) ); ?></p><?php endif; ?>
    <img class="pack-img" src="<?php echo esc_url( pagebolt_v2_image( $g( 'pricing', 'image' ) ) ); ?>" alt="<?php echo pagebolt_v2_plain( $product ); ?>" width="420" height="420" loading="lazy" decoding="async">
    <?php if ( pagebolt_v2_has( $g( 'pricing', 'guarantee_title' ) ) || pagebolt_v2_has( $g( 'pricing', 'guarantee_text' ) ) ) : ?>
    <div class="guarantee-box">
      <?php pagebolt_heading( 'h4', pagebolt_v2_tokens( $g( 'pricing', 'guarantee_title' ) ) ); ?>
      <?php if ( pagebolt_v2_has( $g( 'pricing', 'guarantee_text' ) ) ) : ?><p><?php echo $h( $g( 'pricing', 'guarantee_text' ) ); ?></p><?php endif; ?>
    </div>
    <?php endif; ?>
    <?php $cta( 'pricing' ); ?>
    <?php endif; ?>

    <?php if ( $on( 'where' ) ) : ?>
    <?php pagebolt_heading( 'h2', pagebolt_v2_tokens( $g( 'where', 'heading' ) ) ); ?>
    <?php if ( pagebolt_v2_has( $g( 'where', 'text' ) ) ) : ?><p><?php echo $h( $g( 'where', 'text' ) ); ?></p><?php endif; ?>
    <?php if ( pagebolt_v2_has( $g( 'where', 'alert_text' ) ) ) : ?>
    <div class="alert-note">
      <?php if ( pagebolt_v2_has( $g( 'where', 'alert_label' ) ) ) : ?><strong><?php echo $h( $g( 'where', 'alert_label' ) ); ?></strong> <?php endif; ?><?php echo $h( $g( 'where', 'alert_text' ) ); ?>
    </div>
    <?php endif; ?>
    <?php endif; ?>

    <?php if ( $on( 'conclusion' ) ) : ?>
    <?php pagebolt_heading( 'h2', pagebolt_v2_tokens( $g( 'conclusion', 'heading' ) ) ); ?>
    <?php $paras( 'conclusion' ); ?>
    <?php $cta( 'conclusion' ); ?>
    <?php endif; ?>

    <?php $faq = pagebolt_v2_items( $g( 'faq', 'items' ) ); if ( $on( 'faq' ) && $faq ) : ?>
    <?php pagebolt_heading( 'h2', pagebolt_v2_tokens( $g( 'faq', 'heading' ) ) ); ?>
    <?php foreach ( $faq as $item ) : ?>
    <details class="faq-item">
      <summary><?php echo $h( $item['question'] ?? '' ); ?></summary>
      <p><?php echo $h( $item['answer'] ?? '' ); ?></p>
    </details>
    <?php endforeach; ?>
    <?php endif; ?>

    <?php if ( $on( 'author' ) && pagebolt_v2_has( $g( 'author', 'text' ) ) ) :
        $initials = pagebolt_v2_has( $g( 'author', 'initials' ) ) ? $g( 'author', 'initials' ) : pagebolt_v2_initials( $g( 'article', 'author' ) );
    ?>
    <div class="author-box">
      <?php if ( pagebolt_v2_has( $initials ) ) : ?><div class="author-avatar"><?php echo $h( $initials ); ?></div><?php endif; ?>
      <div><?php echo $h( $g( 'author', 'text' ) ); ?></div>
    </div>
    <?php endif; ?>

    <?php if ( $on( 'disclaimer' ) ) : ?>
    <div class="disclaimer">
      <?php echo $h( $g( 'disclaimer', 'text' ) ); ?>
      <div class="footer-links">
        <?php echo pagebolt_v2_links( $g( 'disclaimer', 'links' ) ); ?><?php if ( pagebolt_v2_has( $g( 'disclaimer', 'copyright' ) ) ) : ?><span class="copyright"><?php echo $h( $g( 'disclaimer', 'copyright' ) ); ?></span><?php endif; ?>
      </div>
    </div>
    <?php endif; ?>
  </div>

  <?php if ( $on( 'sticky' ) ) : ?>
  <div class="sticky-cta">
    <?php echo pagebolt_v2_a( $g( 'sticky', 'text' ), '', '', true ); ?>
  </div>
  <?php endif; ?>

<?php pagebolt_v2_foot( 'review-editorial-v2', $meta ); ?>
</body>
</html>
