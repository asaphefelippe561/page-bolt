<?php
/**
 * Consistency test: the same input evaluated N times (default 3) must not move
 * the score by more than 5 points.
 *
 * It needs the real evaluator — the model, through the backend — so it runs
 * inside WordPress, with an active license:
 *
 *   wp eval-file wp-content/plugins/page-bolt/tests/consistency.php <post_id|page.html> [runs]
 *
 *   <post_id>   a saved presell, rendered as it goes live
 *   <page.html> any saved page (e.g. from tests/fixtures/)
 *
 * Every run bypasses the cache (a cached verdict would make the test pass by
 * construction). The comparison uses the UNCAPPED score (score_raw): the cap
 * at 69 would hide variation above it. Exit code 1 when the page varies more
 * than MAX_DELTA, or when any run is incomplete.
 *
 * Offline self-check of the plumbing, no network, no WordPress:
 *   php tests/consistency.php --selftest
 */

require_once __DIR__ . '/lib/fixture-page.php';

const PB_MAX_DELTA = 5.0;

$args = isset( $args ) && is_array( $args ) ? $args : array_slice( isset( $argv ) ? $argv : array(), 1 ); // wp eval-file passes $args
$selftest = in_array( '--selftest', $args, true );
$args     = array_values( array_diff( $args, array( '--selftest' ) ) );

if ( ! $selftest && ! pb_fixture_in_wordpress() ) {
    fwrite( STDERR, "Rode dentro do WordPress: wp eval-file tests/consistency.php <post_id|page.html> [runs]\n(ou php tests/consistency.php --selftest para checar o script sem rede)\n" );
    exit( 2 );
}
pb_fixture_bootstrap();

$target = isset( $args[0] ) ? $args[0] : '';
$runs   = isset( $args[1] ) ? max( 2, (int) $args[1] ) : 3;

$rules = PageBolt_Compliance_Rules::load();
$terms = $selftest ? PageBolt_Compliance_Terms::defaults() : PageBolt_Compliance_Terms::current();
$det   = new PageBolt_Compliance_Deterministic( $rules, $terms );

// --- Input -------------------------------------------------------------------
if ( $selftest ) {
    $target = $target ? $target : dirname( __DIR__ ) . '/docs/paginas-v2';
    $files  = glob( rtrim( $target, '/' ) . '/*/index.html' ) ?: glob( rtrim( $target, '/' ) . '/*.html' );
    $target = $files ? $files[0] : '';
}

if ( ctype_digit( (string) $target ) ) {
    $post = get_post( (int) $target );
    if ( ! $post || 'pagebolt_presell' !== $post->post_type ) {
        fwrite( STDERR, "Presell $target não encontrada.\n" );
        exit( 2 );
    }
    $meta  = PageBolt_CPT::get_presell_meta( $post->ID );
    $input = array(
        'template' => (string) $meta['template'],
        'content'  => is_array( $meta['content'] ) ? $meta['content'] : array(),
        'meta'     => $meta,
        'html'     => PageBolt_Compliance_Evaluator::render_post_html( $post ),
        'niche'    => PageBolt_Compliance_Evaluator::niche_for( $post->ID ),
        'context'  => array(
            'affiliate_link' => (string) $meta['affiliate_link'],
            'page_url'       => (string) get_permalink( $post ),
            'product_name'   => (string) $meta['product_name'],
            'language'       => (string) $meta['language'],
        ),
    );
    $label = 'presell #' . $post->ID;
} elseif ( $target && is_readable( $target ) ) {
    $input = pb_fixture_input( $target, $det );
    $label = basename( $target );
} else {
    fwrite( STDERR, "Informe um post_id ou um arquivo .html.\n" );
    exit( 2 );
}

// --- Runs --------------------------------------------------------------------
if ( $selftest ) {
    // A deterministic stand-in: proves the plumbing, says nothing about the model.
    $ai = pb_fixture_no_ai();
} else {
    $ai = array(
        'ai_blocks' => array( 'PageBolt_Compliance_AI', 'evaluate_blocks' ),
        'ai_page'   => array( 'PageBolt_Compliance_AI', 'evaluate_page' ),
    );
}

$reports = array();
$tokens  = array( 'input_tokens' => 0, 'output_tokens' => 0, 'cached_tokens' => 0, 'calls' => 0 );
for ( $i = 1; $i <= $runs; $i++ ) {
    $started = microtime( true );
    $report  = PageBolt_Compliance_Evaluator::evaluate( $input, $ai + array(
        'rules'         => $rules,
        'deterministic' => $det,
        'cache'         => PageBolt_Compliance_Cache::none(),
    ) );
    foreach ( $tokens as $k => $v ) {
        $tokens[ $k ] += (int) $report['usage'][ $k ];
    }
    $reports[] = $report;
    printf( "rodada %d: página %s (bruto %s) · regras %s · blocos %s · %s · %.1fs\n",
        $i,
        null === $report['page']['shown'] ? '—' : $report['page']['shown'] . '%',
        null === $report['page']['score_raw'] ? '—' : $report['page']['score_raw'],
        null === $report['page']['score_rules'] ? '—' : $report['page']['score_rules'],
        null === $report['page']['score_blocks'] ? '—' : $report['page']['score_blocks'],
        $report['page']['state'],
        microtime( true ) - $started
    );
}

// --- Variation ---------------------------------------------------------------
$incomplete = array_filter( $reports, function ( $r ) {
    return 'complete' !== $r['page']['state'];
} );

$page_scores = array_map( function ( $r ) {
    return $r['page']['score_raw'];
}, $reports );
$page_delta = $incomplete ? null : max( $page_scores ) - min( $page_scores );

$block_deltas = array();
foreach ( array_keys( $reports[0]['blocks'] ) as $id ) {
    $scores = array();
    foreach ( $reports as $r ) {
        if ( isset( $r['blocks'][ $id ]['score_raw'] ) && null !== $r['blocks'][ $id ]['score_raw'] ) {
            $scores[] = $r['blocks'][ $id ]['score_raw'];
        }
    }
    if ( count( $scores ) === count( $reports ) ) {
        $block_deltas[ $id ] = max( $scores ) - min( $scores );
    }
}
arsort( $block_deltas );

// Which rules changed status between runs — where the variation comes from.
$flips = array();
$collect = function ( $unit, $where ) use ( &$flips ) {
    foreach ( isset( $unit['issues'] ) ? $unit['issues'] : array() as $issue ) {
        $flips[ $where . ' ' . $issue['rule_id'] ][] = $issue['status'];
    }
};
foreach ( $reports as $n => $r ) {
    $collect( $r['page']['rules'], 'página' );
    foreach ( $r['blocks'] as $id => $b ) {
        $collect( $b, $id );
    }
}
$unstable = array();
foreach ( $flips as $key => $statuses ) {
    if ( count( $statuses ) !== count( $reports ) || count( array_unique( $statuses ) ) > 1 ) {
        $unstable[ $key ] = count( $statuses ) . '/' . count( $reports ) . ' rodadas (' . implode( ', ', array_count_values( $statuses ) === array() ? array() : array_map( function ( $s, $c ) {
            return "$s×$c";
        }, array_keys( array_count_values( $statuses ) ), array_count_values( $statuses ) ) ) . ')';
    }
}

echo "\n== $label · nicho {$input['niche']} · $runs rodadas" . ( $selftest ? ' · SELFTEST (sem IA)' : '' ) . "\n";
if ( $incomplete ) {
    echo "INCOMPLETO: " . count( $incomplete ) . " rodada(s) sem score — a avaliação não voltou inteira. Nada a comparar.\n";
} else {
    printf( "Variação da página: %.1f ponto(s) (limite %.0f) — %s\n", $page_delta, PB_MAX_DELTA, $page_delta <= PB_MAX_DELTA ? 'OK' : 'FALHOU' );
}
if ( $block_deltas ) {
    $worst = array_slice( $block_deltas, 0, 5, true );
    echo 'Maior variação por bloco: ' . implode( ', ', array_map( function ( $id, $d ) {
        return "$id " . round( $d, 1 );
    }, array_keys( $worst ), $worst ) ) . "\n";
}
echo $unstable ? "Regras que mudaram de status entre rodadas:\n  " . implode( "\n  ", array_map( function ( $k, $v ) {
    return "$k: $v";
}, array_keys( $unstable ), $unstable ) ) . "\n" : "Nenhuma regra mudou de status entre as rodadas.\n";
printf( "Tokens: %d entrada (%d em cache), %d saída, %d chamadas — estimativa US$ %.2f\n",
    $tokens['input_tokens'], $tokens['cached_tokens'], $tokens['output_tokens'], $tokens['calls'],
    class_exists( 'PageBolt_Compliance' ) ? PageBolt_Compliance::estimate_cost( $tokens ) : ( max( 0, $tokens['input_tokens'] - $tokens['cached_tokens'] ) * 5 + $tokens['cached_tokens'] * 0.5 + $tokens['output_tokens'] * 30 ) / 1000000
);

if ( ! $selftest || getenv( 'PB_STRICT' ) ) {
    exit( $incomplete || $page_delta > PB_MAX_DELTA ? 1 : 0 );
}
