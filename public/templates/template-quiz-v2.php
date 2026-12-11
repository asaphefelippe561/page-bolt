<?php
/**
 * Quiz v2 — a few questions, a result, then a full product guide.
 *
 * Every answer advances (there is no scoring): the quiz exists to engage, and
 * every path ends on the same result and the same offer. The number of
 * questions and answers is whatever the operator lists. Markup follows
 * docs/paginas-v2/quiz-robusta.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

$pb       = pagebolt_v2_setup( 'quiz-v2' );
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

// Questions with at least one answer; a question with none would be a dead end.
$questions = array();
foreach ( pagebolt_v2_items( $g( 'quiz', 'questions' ) ) as $q ) {
    $answers = pagebolt_v2_lines( $q['answers'] ?? '' );
    if ( $answers ) {
        $questions[] = array( 'question' => $q['question'] ?? '', 'answers' => $answers );
    }
}
$total = count( $questions );
$steps = $total + 1;

$dots = function ( $lit ) use ( $steps ) {
    $out = '<div class="dots" aria-hidden="true">';
    for ( $i = 1; $i <= $steps; $i++ ) {
        $out .= $i <= $lit ? '<i class="on"></i>' : '<i></i>';
    }
    return $out . '</div>';
};

$buybox = function ( $section ) use ( $g, $h ) {
    ?>
        <div class="buybox reveal">
          <?php if ( pagebolt_v2_has( $g( $section, 'pill' ) ) ) : ?><span class="pill"><?php echo $h( $g( $section, 'pill' ) ); ?></span><?php endif; ?>
          <?php pagebolt_heading( 'h3', pagebolt_v2_tokens( $g( $section, 'title' ) ) ); ?>
          <?php if ( pagebolt_v2_has( $g( $section, 'price' ) ) ) : ?><p class="price"><?php echo $h( $g( $section, 'price' ) ); ?></p><?php endif; ?>
          <?php echo pagebolt_v2_a( $g( $section, 'cta' ), 'buy', $g( $section, 'url' ), true ); ?>
          <?php if ( pagebolt_v2_has( $g( $section, 'note' ) ) ) : ?><div class="buysmall"><?php echo $h( $g( $section, 'note' ) ); ?></div><?php endif; ?>
        </div>
    <?php
};

// Dark page (the default): the raised surfaces are tinted by the brand colour
// like the original, not just lightened to grey.
$raised  = $r['is_dark'] ? pagebolt_color_blend( $r['bg'], $r['accent'], 0.18 ) : $r['surface_alt'];
$surface = $r['is_dark'] ? pagebolt_color_blend( $r['bg'], $r['accent'], 0.32 ) : $r['surface'];
$line    = $r['is_dark'] ? pagebolt_color_blend( $r['bg'], $r['accent'], 0.36 ) : $r['border'];

$vars = array(
    'color-bg'           => $r['bg'],
    'color-bg-raised'    => $raised,
    'color-surface'      => $surface,
    'color-line'         => $line,
    'color-accent'       => $r['accent'],
    'color-accent-light' => pagebolt_readable_on( $r['accent_hi'], $surface, 3.0 ),
    'color-gold'         => pagebolt_readable_on( $r['accent'], $r['bg'], 3.0 ),
    'color-on-accent'    => $r['on_accent'],
    'color-ink'          => $r['text'],
    'color-soft'         => pagebolt_readable_on( $r['muted'], $surface, 4.5 ),
    'gradient-accent'    => 'linear-gradient(180deg, ' . $r['accent_hi'] . ', ' . $r['accent'] . ')',
);
?>
<!DOCTYPE html>
<html lang="<?php echo esc_attr( $language ); ?>" dir="<?php echo esc_attr( pagebolt_text_direction( $language ) ); ?>">
<head>
<?php pagebolt_v2_head( $meta, $product . ( pagebolt_v2_has( $g( 'header', 'tagline' ) ) ? ' – ' . $g( 'header', 'tagline' ) : '' ) ); ?>
<?php pagebolt_v2_style( 'quiz-v2', $vars ); ?>
</head>
<body>
  <div class="wrap">
    <?php if ( $on( 'header' ) ) : ?>
    <header>
      <div class="brand"><?php echo $h( $brand ); ?></div>
      <?php if ( pagebolt_v2_has( $g( 'header', 'tagline' ) ) ) : ?><div class="tagline"><?php echo $h( $g( 'header', 'tagline' ) ); ?></div><?php endif; ?>
    </header>
    <?php endif; ?>

    <main>
      <?php if ( $on( 'quiz' ) ) : ?>
      <div class="stage">
        <div class="center">
          <?php if ( pagebolt_v2_has( $g( 'quiz', 'headline' ) ) ) : ?><h1><?php echo $h( $g( 'quiz', 'headline' ) ); ?></h1><?php endif; ?>
          <?php if ( pagebolt_v2_has( $g( 'quiz', 'sub' ) ) ) : ?><p class="sub"><?php echo $h( $g( 'quiz', 'sub' ) ); ?></p><?php endif; ?>

          <div class="quiz">
            <?php foreach ( $questions as $i => $q ) : $n = $i + 1; ?>
            <div class="step<?php echo 1 === $n ? ' is-active' : ''; ?>" id="step-<?php echo (int) $n; ?>">
              <?php if ( pagebolt_v2_has( $g( 'quiz', 'counter' ) ) ) : ?><div class="qnum"><?php echo $h( str_replace( array( '{n}', '{total}' ), array( $n, $total ), $g( 'quiz', 'counter' ) ) ); ?></div><?php endif; ?>
              <?php if ( pagebolt_v2_has( $q['question'] ) ) : ?><div class="q"><?php echo $h( $q['question'] ); ?></div><?php endif; ?>
              <?php foreach ( $q['answers'] as $answer ) : ?>
              <button class="opt" type="button" data-next="<?php echo (int) ( $n + 1 ); ?>"><?php echo $h( $answer ); ?></button>
              <?php endforeach; ?>
              <?php echo $dots( $n ); // phpcs:ignore -- built from integers. ?>
            </div>
            <?php endforeach; ?>

            <div class="step result<?php echo 0 === $total ? ' is-active' : ''; ?>" id="step-<?php echo (int) $steps; ?>">
              <div class="check" aria-hidden="true">✓</div>
              <?php pagebolt_heading( 'h2', pagebolt_v2_tokens( $g( 'quiz', 'result_title' ) ) ); ?>
              <?php if ( pagebolt_v2_has( $g( 'quiz', 'result_text' ) ) ) : ?><p><?php echo $h( $g( 'quiz', 'result_text' ) ); ?></p><?php endif; ?>
              <?php echo pagebolt_v2_a( $g( 'quiz', 'cta' ), 'cta', '', true ); ?>
              <?php if ( pagebolt_v2_has( $g( 'quiz', 'cta_note' ) ) ) : ?><div class="sublink"><?php echo $h( $g( 'quiz', 'cta_note' ) ); ?></div><?php endif; ?>
              <?php echo $dots( $steps ); // phpcs:ignore -- built from integers. ?>
            </div>
          </div>
        </div>
      </div>
      <?php endif; ?>

      <?php if ( $on( 'scrollcue' ) && pagebolt_v2_has( $g( 'scrollcue', 'text' ) ) ) : ?>
      <div class="scrollcue"><?php echo $h( $g( 'scrollcue', 'text' ) ); ?><b aria-hidden="true">↓</b></div>
      <?php endif; ?>

      <article class="robust">
        <?php if ( $on( 'guide' ) ) : ?>
          <?php if ( pagebolt_v2_has( $g( 'guide', 'divider' ) ) ) : ?><div class="rdiv reveal"><?php echo $h( $g( 'guide', 'divider' ) ); ?></div><?php endif; ?>
          <?php foreach ( pagebolt_v2_items( $g( 'guide', 'blocks' ) ) as $block ) : ?>
            <?php pagebolt_heading( 'h2', pagebolt_v2_tokens( $block['heading'] ?? '' ), 'reveal' ); ?>
            <?php foreach ( pagebolt_v2_lines( $block['paragraphs'] ?? '' ) as $para ) : ?><p class="reveal"><?php echo $h( $para ); ?></p><?php endforeach; ?>
          <?php endforeach; ?>
        <?php endif; ?>

        <?php $ingredients = pagebolt_v2_items( $g( 'ingredients', 'items' ) ); if ( $on( 'ingredients' ) && $ingredients ) : ?>
          <?php pagebolt_heading( 'h2', pagebolt_v2_tokens( $g( 'ingredients', 'heading' ) ), 'reveal' ); ?>
          <?php foreach ( $ingredients as $item ) : $title = wp_strip_all_tags( (string) ( $item['title'] ?? '' ) ); ?>
          <div class="rcard reveal">
            <div class="badge" aria-hidden="true"><?php echo esc_html( function_exists( 'mb_substr' ) ? mb_substr( $title, 0, 2, 'UTF-8' ) : substr( $title, 0, 2 ) ); ?></div>
            <div><?php pagebolt_heading( 'h4', pagebolt_v2_tokens( $item['title'] ?? '' ) ); ?><?php if ( pagebolt_v2_has( $item['text'] ?? '' ) ) : ?><p><?php echo $h( $item['text'] ); ?></p><?php endif; ?></div>
          </div>
          <?php endforeach; ?>
        <?php endif; ?>

        <?php $testimonials = pagebolt_v2_items( $g( 'testimonials', 'items' ) ); if ( $on( 'testimonials' ) && $testimonials ) : ?>
          <?php pagebolt_heading( 'h2', pagebolt_v2_tokens( $g( 'testimonials', 'heading' ) ), 'reveal' ); ?>
          <?php foreach ( $testimonials as $t ) : ?>
          <div class="tcard reveal">
            <div class="th">
              <div class="av" aria-hidden="true"><?php echo esc_html( pagebolt_v2_initials( $t['name'] ?? '', 1 ) ); ?></div>
              <div><?php if ( pagebolt_v2_has( $t['name'] ?? '' ) ) : ?><p class="nm"><?php echo $h( $t['name'] ); ?></p><?php endif; ?><?php if ( pagebolt_v2_has( $g( 'testimonials', 'verified' ) ) ) : ?><div class="st"><?php echo $h( $g( 'testimonials', 'verified' ) ); ?></div><?php endif; ?></div>
            </div>
            <?php if ( pagebolt_v2_has( $t['text'] ?? '' ) ) : ?><p><?php echo $h( $t['text'] ); ?></p><?php endif; ?>
          </div>
          <?php endforeach; ?>
        <?php endif; ?>

        <?php if ( $on( 'photo' ) ) : ?>
        <div class="social-img reveal">
          <img src="<?php echo esc_url( pagebolt_v2_image( $g( 'photo', 'image' ) ) ); ?>" alt="<?php echo pagebolt_v2_plain( $product ); ?>" width="760" height="760" loading="lazy" decoding="async">
        </div>
        <?php endif; ?>

        <?php if ( $on( 'guarantee' ) && ( pagebolt_v2_has( $g( 'guarantee', 'title' ) ) || pagebolt_v2_has( $g( 'guarantee', 'text' ) ) ) ) : ?>
        <div class="guarantee reveal">
          <?php if ( pagebolt_v2_has( $g( 'guarantee', 'icon' ) ) ) : ?><div class="seal" aria-hidden="true"><?php echo $h( $g( 'guarantee', 'icon' ) ); ?></div><?php endif; ?>
          <?php pagebolt_heading( 'h3', pagebolt_v2_tokens( $g( 'guarantee', 'title' ) ) ); ?>
          <?php if ( pagebolt_v2_has( $g( 'guarantee', 'text' ) ) ) : ?><p><?php echo $h( $g( 'guarantee', 'text' ) ); ?></p><?php endif; ?>
        </div>
        <?php endif; ?>

        <?php if ( $on( 'offer' ) ) { $buybox( 'offer' ); } ?>

        <?php $faq = pagebolt_v2_items( $g( 'faq', 'items' ) ); if ( $on( 'faq' ) && $faq ) : ?>
          <?php pagebolt_heading( 'h2', pagebolt_v2_tokens( $g( 'faq', 'heading' ) ), 'reveal' ); ?>
          <div class="rfaq reveal">
            <?php foreach ( $faq as $item ) : ?>
            <details>
              <summary><?php echo $h( $item['question'] ?? '' ); ?></summary>
              <div class="a"><?php echo $h( $item['answer'] ?? '' ); ?></div>
            </details>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>

        <?php if ( $on( 'offer_final' ) ) { $buybox( 'offer_final' ); } ?>
      </article>
    </main>

    <?php if ( $on( 'footer' ) ) : ?>
    <footer>
      <?php $trust = pagebolt_v2_lines( $g( 'footer', 'trust' ) ); if ( $trust ) : ?>
      <ul class="trust">
        <?php foreach ( $trust as $line ) : ?><li><?php echo $h( $line ); ?></li><?php endforeach; ?>
      </ul>
      <?php endif; ?>
      <?php if ( pagebolt_v2_has( $g( 'footer', 'disclaimer' ) ) ) : ?><div class="disclaimer"><?php echo $h( $g( 'footer', 'disclaimer' ) ); ?></div><?php endif; ?>
      <div class="footlinks">
        <?php echo pagebolt_v2_links( $g( 'footer', 'links' ), " ·\n        " ); ?><?php if ( pagebolt_v2_has( $g( 'footer', 'copyright' ) ) ) : ?><br>
        <?php echo $h( $g( 'footer', 'copyright' ) ); ?><?php endif; ?>
      </div>
    </footer>
    <?php endif; ?>
  </div>

<?php pagebolt_v2_foot( 'quiz-v2', $meta ); ?>
</body>
</html>
