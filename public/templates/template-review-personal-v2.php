<?php
/**
 * Review Relato Pessoal v2 — a first-person review.
 *
 * The writer bought the product and reports on it: quick facts, ingredients,
 * pros and cons, buyer ratings, packages, refund, verdict and FAQ. Markup
 * follows docs/paginas-v2/review-terceira-pessoa.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

$pb       = pagebolt_v2_setup( 'review-personal-v2' );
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
$brand   = pagebolt_v2_has( $g( 'header', 'brand' ) ) ? $g( 'header', 'brand' ) : ( ! empty( $meta['brand_name'] ) ? $meta['brand_name'] : $product );
$date    = pagebolt_v2_has( $g( 'article', 'date' ) ) ? $g( 'article', 'date' ) : pagebolt_v2_date( $ctx['timestamp'], $language );

$paras = function ( $section ) use ( $g, $h ) {
    foreach ( pagebolt_v2_lines( $g( $section, 'paragraphs' ) ) as $para ) {
        echo '<p class="reveal">' . $h( $para ) . '</p>';
    }
};
$cta = function ( $section, $class = 'cta' ) use ( $g ) {
    echo pagebolt_v2_a( $g( $section, 'cta' ), $class );
};

$vars = array(
    'color-primary'       => $r['heading'],
    'color-primary-2'     => $r['heading2'],
    'color-accent'        => $r['ink'],
    'color-accent-light'  => $r['accent_hi'],
    'color-cta-text'      => $r['on_accent'],
    'color-bg'            => $r['bg'],
    'color-page'          => $r['tint2'],
    'color-surface'       => $r['surface'],
    'color-ink'           => $r['text'],
    'color-muted'         => $r['muted'],
    'color-strike'        => $r['strike'],
    'color-line'          => $r['border'],
    'color-track'         => $r['surface_alt'],
    'pb-dark'             => $r['dark'],
    'pb-accent'           => $r['accent'],
    'gradient-avatar-1'   => 'linear-gradient(135deg, ' . $r['dark2'] . ', ' . $r['dark'] . ')',
    'gradient-avatar-2'   => 'linear-gradient(135deg, ' . $r['accent'] . ', ' . $r['dark3'] . ')',
    'gradient-avatar-3'   => 'linear-gradient(135deg, ' . $r['accent_hi'] . ', ' . $r['accent'] . ')',
    'gradient-cta'        => 'linear-gradient(180deg, ' . $r['accent_hi'] . ', ' . $r['accent'] . ')',
    'gradient-verdict'    => 'linear-gradient(135deg, ' . $r['dark'] . ', ' . $r['dark2'] . ')',
    'glow-a'              => 'rgb(' . $r['accent_rgb'] . ' / 0.3)',
    'glow-b'              => 'rgb(' . $r['accent_rgb'] . ' / 0.6)',
);

// Dark surfaces painted with the heading token keep the dark brand colour, and
// the package buttons follow the wizard's button colour like every other CTA.
$extra = 'header.site,.ing .b,.sticky{background:var(--pb-dark)}'
    . '.pack .buy{background:var(--pb-accent);color:var(--color-cta-text)}';
?>
<!DOCTYPE html>
<html lang="<?php echo esc_attr( $language ); ?>" dir="<?php echo esc_attr( pagebolt_text_direction( $language ) ); ?>">
<head>
<?php pagebolt_v2_head( $meta, pagebolt_v2_has( $g( 'article', 'headline' ) ) ? $g( 'article', 'headline' ) : $product ); ?>
<?php pagebolt_v2_style( 'review-personal-v2', $vars, $extra ); ?>
</head>
<body>
  <div id="progress"></div>
  <?php if ( $on( 'header' ) ) : ?>
  <header class="site">
    <div class="brand wrap"><?php echo $h( $brand ); ?></div>
  </header>
  <?php endif; ?>
  <main>
    <article>
      <div class="wrap">
        <?php if ( $on( 'article' ) ) : ?>
        <?php if ( pagebolt_v2_has( $g( 'article', 'breadcrumb' ) ) ) : ?><div class="breadcrumb"><?php echo $h( $g( 'article', 'breadcrumb' ) ); ?></div><?php endif; ?>
        <?php pagebolt_heading( 'h1', pagebolt_v2_tokens( $g( 'article', 'headline' ) ) ); ?>
        <div class="meta">
          <?php if ( pagebolt_v2_has( $g( 'article', 'author' ) ) ) : ?><span><?php echo $h( $g( 'article', 'by' ) ); ?> <b><?php echo $h( $g( 'article', 'author' ) ); ?></b></span><?php endif; ?><span><?php echo $h( trim( $g( 'article', 'updated' ) . ' ' . $date ) ); ?></span><?php if ( pagebolt_v2_has( $g( 'article', 'reading' ) ) ) : ?><span><?php echo $h( $g( 'article', 'reading' ) ); ?></span><?php endif; ?>
        </div>
        <?php endif; ?>

        <?php if ( $on( 'intro' ) ) : ?>
        <?php $paras( 'intro' ); ?>
        <img class="hero-img" src="<?php echo esc_url( pagebolt_v2_image( $g( 'intro', 'image' ) ) ); ?>" alt="<?php echo pagebolt_v2_plain( $product ); ?>" width="760" height="760" loading="lazy" decoding="async"><?php $cta( 'intro', 'cta pulse' ); ?>
        <?php endif; ?>

        <?php $rows = pagebolt_v2_items( $g( 'facts', 'rows' ) ); if ( $on( 'facts' ) && $rows ) : ?>
        <table class="quick reveal">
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

        <?php if ( $on( 'ingredients' ) ) : ?>
        <?php pagebolt_heading( 'h2', pagebolt_v2_tokens( $g( 'ingredients', 'heading' ) ) ); ?>
        <?php if ( pagebolt_v2_has( $g( 'ingredients', 'intro' ) ) ) : ?><p class="reveal"><?php echo $h( $g( 'ingredients', 'intro' ) ); ?></p><?php endif; ?>
        <?php foreach ( pagebolt_v2_items( $g( 'ingredients', 'items' ) ) as $item ) : ?>
        <div class="ing reveal">
          <div class="b"><?php echo esc_html( pagebolt_v2_initials( $item['name'] ?? '', 1 ) ); ?></div>
          <div>
            <?php pagebolt_heading( 'h4', pagebolt_v2_tokens( $item['name'] ?? '' ) ); ?>
            <?php if ( pagebolt_v2_has( $item['text'] ?? '' ) ) : ?><p><?php echo $h( $item['text'] ); ?></p><?php endif; ?>
          </div>
        </div>
        <?php endforeach; ?>
        <?php if ( pagebolt_v2_has( $g( 'ingredients', 'note' ) ) ) : ?><p class="reveal"><?php echo $h( $g( 'ingredients', 'note' ) ); ?></p><?php endif; ?>
        <?php endif; ?>

        <?php if ( $on( 'side_effects' ) ) : ?>
        <?php pagebolt_heading( 'h2', pagebolt_v2_tokens( $g( 'side_effects', 'heading' ) ) ); ?>
        <?php $paras( 'side_effects' ); ?>
        <?php endif; ?>

        <?php if ( $on( 'dosage' ) ) : ?>
        <?php pagebolt_heading( 'h2', pagebolt_v2_tokens( $g( 'dosage', 'heading' ) ) ); ?>
        <?php $paras( 'dosage' ); ?>
        <?php endif; ?>

        <?php if ( $on( 'proscons' ) ) :
            $pros = pagebolt_v2_lines( $g( 'proscons', 'pros' ) );
            $cons = pagebolt_v2_lines( $g( 'proscons', 'cons' ) );
        ?>
        <?php pagebolt_heading( 'h2', pagebolt_v2_tokens( $g( 'proscons', 'heading' ) ) ); ?>
        <?php if ( $pros || $cons ) : ?>
        <div class="scorecard">
          <?php if ( $pros ) : ?>
          <div class="col pros reveal">
            <?php pagebolt_heading( 'h3', pagebolt_v2_tokens( $g( 'proscons', 'pros_title' ) ) ); ?>
            <ul><?php foreach ( $pros as $line ) : ?><li><?php echo $h( $line ); ?></li><?php endforeach; ?></ul>
          </div>
          <?php endif; ?>
          <?php if ( $cons ) : ?>
          <div class="col cons reveal">
            <?php pagebolt_heading( 'h3', pagebolt_v2_tokens( $g( 'proscons', 'cons_title' ) ) ); ?>
            <ul><?php foreach ( $cons as $line ) : ?><li><?php echo $h( $line ); ?></li><?php endforeach; ?></ul>
          </div>
          <?php endif; ?>
        </div>
        <?php endif; ?>
        <?php $cta( 'proscons' ); ?>
        <?php endif; ?>

        <?php if ( $on( 'reviews' ) ) : ?>
        <?php pagebolt_heading( 'h2', pagebolt_v2_tokens( $g( 'reviews', 'heading' ) ) ); ?>
        <?php if ( pagebolt_v2_has( $g( 'reviews', 'intro' ) ) ) : ?><p class="reveal"><?php echo $h( $g( 'reviews', 'intro' ) ); ?></p><?php endif; ?>
        <?php $ratings = pagebolt_v2_items( $g( 'reviews', 'ratings' ) ); if ( $ratings ) : ?>
        <div class="ratingbox reveal">
          <?php foreach ( $ratings as $row ) : $width = max( 0, min( 100, round( pagebolt_v2_number( $row['score'] ?? '' ) / 5 * 100 ) ) ); ?>
          <div class="row">
            <span><?php echo $h( $row['label'] ?? '' ); ?></span>
            <div class="bar"><i style="--value:<?php echo (int) $width; ?>%"></i></div>
            <div class="score"><?php echo $h( $row['score'] ?? '' ); ?></div>
          </div>
          <?php endforeach; ?>
        </div>
        <?php endif; ?>
        <?php foreach ( pagebolt_v2_items( $g( 'reviews', 'items' ) ) as $i => $t ) : ?>
        <div class="review reveal">
          <div class="rhead">
            <span class="rav rav--<?php echo (int) ( $i % 3 + 1 ); ?>"><?php echo esc_html( pagebolt_v2_initials( $t['name'] ?? '' ) ); ?></span>
            <div>
              <p class="who"><?php echo $h( $t['name'] ?? '' ); ?><?php if ( pagebolt_v2_has( $g( 'reviews', 'badge' ) ) ) : ?> <span class="badge"><?php echo $h( $g( 'reviews', 'badge' ) ); ?></span><?php endif; ?></p>
              <div class="rev-stars">★★★★★</div>
            </div>
          </div>
          <?php if ( pagebolt_v2_has( $t['text'] ?? '' ) ) : ?><p><?php echo $h( $t['text'] ); ?></p><?php endif; ?>
        </div>
        <?php endforeach; ?>
        <?php endif; ?>

        <?php if ( $on( 'pricing' ) ) : ?>
        <?php pagebolt_heading( 'h2', pagebolt_v2_tokens( $g( 'pricing', 'heading' ) ) ); ?>
        <?php $packs = pagebolt_v2_items( $g( 'pricing', 'packs' ) ); if ( $packs ) : ?>
        <div class="packs">
          <?php foreach ( $packs as $p ) : $hl = $p['highlight'] ?? 'none'; ?>
          <div class="pack<?php echo 'best' === $hl ? ' best' : ''; ?> reveal">
            <?php if ( pagebolt_v2_has( $p['badge'] ?? '' ) ) : ?><div class="tag"><?php echo $h( $p['badge'] ); ?></div><?php endif; ?>
            <?php if ( pagebolt_v2_has( $p['qty'] ?? '' ) ) : ?><div class="qty"><?php echo $h( $p['qty'] ); ?></div><?php endif; ?>
            <?php if ( pagebolt_v2_has( $p['days'] ?? '' ) ) : ?><div class="days"><?php echo $h( $p['days'] ); ?></div><?php endif; ?>
            <div class="packpic">
              <img src="<?php echo esc_url( pagebolt_v2_image( $p['image'] ?? '' ) ); ?>" alt="<?php echo pagebolt_v2_plain( trim( ( $p['qty'] ?? '' ) . ' ' . $product ) ); ?>" width="760" height="760" loading="lazy" decoding="async">
            </div>
            <?php if ( pagebolt_v2_has( $p['price'] ?? '' ) ) : ?>
            <div class="price"><?php echo $h( $p['price'] ); ?><?php if ( pagebolt_v2_has( $p['unit'] ?? '' ) ) : ?><small> <?php echo $h( $p['unit'] ); ?></small><?php endif; ?></div>
            <?php endif; ?>
            <?php if ( pagebolt_v2_has( $p['was'] ?? '' ) || pagebolt_v2_has( $p['total'] ?? '' ) ) : ?>
            <div class="total"><?php if ( pagebolt_v2_has( $p['was'] ?? '' ) ) : ?><s><?php echo $h( $p['was'] ); ?></s> <?php endif; ?><?php echo $h( $p['total'] ?? '' ); ?></div>
            <?php endif; ?>
            <?php echo pagebolt_v2_a( $p['button'] ?? '', 'buy', $p['url'] ?? '', true ); ?>
          </div>
          <?php endforeach; ?>
        </div>
        <?php endif; ?>
        <?php $trust = pagebolt_v2_lines( $g( 'pricing', 'trust' ) ); if ( $trust ) : ?>
        <div class="trustbar reveal">
          <?php foreach ( $trust as $line ) : ?><span><?php echo $h( $line ); ?></span><?php endforeach; ?>
        </div>
        <?php endif; ?>
        <?php endif; ?>

        <?php if ( $on( 'refund' ) ) : ?>
        <?php pagebolt_heading( 'h2', pagebolt_v2_tokens( $g( 'refund', 'heading' ) ) ); ?>
        <?php $paras( 'refund' ); ?>
        <?php $items = pagebolt_v2_items( $g( 'refund', 'items' ) ); if ( $items ) : ?>
        <ul class="refund-list reveal">
          <?php foreach ( $items as $item ) : ?>
          <li><?php if ( pagebolt_v2_has( $item['label'] ?? '' ) ) : ?><strong><?php echo $h( $item['label'] ); ?></strong> <?php endif; ?><?php echo $h( $item['text'] ?? '' ); ?></li>
          <?php endforeach; ?>
        </ul>
        <?php endif; ?>
        <?php if ( pagebolt_v2_has( $g( 'refund', 'after' ) ) ) : ?><p class="reveal"><?php echo $h( $g( 'refund', 'after' ) ); ?></p><?php endif; ?>
        <?php endif; ?>

        <?php if ( $on( 'where' ) ) : ?>
        <?php pagebolt_heading( 'h2', pagebolt_v2_tokens( $g( 'where', 'heading' ) ) ); ?>
        <?php if ( pagebolt_v2_has( $g( 'where', 'text' ) ) ) : ?><p class="reveal"><?php echo $h( $g( 'where', 'text' ) ); ?></p><?php endif; ?>
        <?php if ( pagebolt_v2_has( $g( 'where', 'alert_text' ) ) ) : ?>
        <div class="alert reveal">
          <?php if ( pagebolt_v2_has( $g( 'where', 'alert_label' ) ) ) : ?><b><?php echo $h( $g( 'where', 'alert_label' ) ); ?></b> <?php endif; ?><?php echo $h( $g( 'where', 'alert_text' ) ); ?>
        </div>
        <?php endif; ?>
        <?php if ( pagebolt_v2_has( $g( 'where', 'after' ) ) ) : ?><p class="reveal"><?php echo $h( $g( 'where', 'after' ) ); ?></p><?php endif; ?>
        <?php $cta( 'where' ); ?>
        <?php endif; ?>

        <?php if ( $on( 'scam' ) ) : ?>
        <?php pagebolt_heading( 'h2', pagebolt_v2_tokens( $g( 'scam', 'heading' ) ) ); ?>
        <?php $paras( 'scam' ); ?>
        <?php endif; ?>

        <?php if ( $on( 'conclusion' ) ) : ?>
        <?php pagebolt_heading( 'h2', pagebolt_v2_tokens( $g( 'conclusion', 'heading' ) ) ); ?>
        <?php if ( pagebolt_v2_has( $g( 'conclusion', 'score' ) ) || pagebolt_v2_has( $g( 'conclusion', 'verdict' ) ) ) : ?>
        <div class="verdict reveal">
          <?php if ( pagebolt_v2_has( $g( 'conclusion', 'score' ) ) ) : ?>
          <div class="num"><?php echo $h( $g( 'conclusion', 'score' ) ); ?><?php if ( pagebolt_v2_has( $g( 'conclusion', 'score_suffix' ) ) ) : ?><small><?php echo $h( $g( 'conclusion', 'score_suffix' ) ); ?></small><?php endif; ?></div>
          <div class="st"><?php echo esc_html( pagebolt_v2_stars( $g( 'conclusion', 'score' ) ) ); ?></div>
          <?php endif; ?>
          <?php if ( pagebolt_v2_has( $g( 'conclusion', 'verdict' ) ) ) : ?><p><?php echo $h( $g( 'conclusion', 'verdict' ) ); ?></p><?php endif; ?>
        </div>
        <?php endif; ?>
        <?php $paras( 'conclusion' ); ?>
        <?php $cta( 'conclusion', 'cta pulse' ); ?>
        <?php endif; ?>

        <?php $faq = pagebolt_v2_items( $g( 'faq', 'items' ) ); if ( $on( 'faq' ) && $faq ) : ?>
        <?php pagebolt_heading( 'h2', pagebolt_v2_tokens( $g( 'faq', 'heading' ) ) ); ?>
        <div class="faq reveal">
          <?php foreach ( $faq as $item ) : ?>
          <details>
            <summary><?php echo $h( $item['question'] ?? '' ); ?></summary>
            <div class="a"><?php echo $h( $item['answer'] ?? '' ); ?></div>
          </details>
          <?php endforeach; ?>
        </div>
        <?php endif; ?>
      </div>
    </article>
  </main>

  <?php if ( $on( 'disclaimer' ) ) : ?>
  <?php if ( pagebolt_v2_has( $g( 'disclaimer', 'text' ) ) ) : ?>
  <div class="disclaimer">
    <div class="wrap"><?php echo $h( $g( 'disclaimer', 'text' ) ); ?></div>
  </div>
  <?php endif; ?>
  <div class="footlinks">
    <div class="wrap">
      <?php echo pagebolt_v2_links( $g( 'disclaimer', 'links' ) ); ?><?php if ( pagebolt_v2_has( $g( 'disclaimer', 'copyright' ) ) ) : ?><br><?php echo $h( $g( 'disclaimer', 'copyright' ) ); ?><?php endif; ?>
    </div>
  </div>
  <?php endif; ?>

  <?php if ( $on( 'sticky' ) ) : ?>
  <div class="sticky" id="sticky">
    <?php echo pagebolt_v2_a( $g( 'sticky', 'text' ), '', '', true ); ?>
  </div>
  <?php endif; ?>

<?php pagebolt_v2_foot( 'review-personal-v2', $meta ); ?>
</body>
</html>
