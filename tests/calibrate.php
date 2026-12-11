<?php
/**
 * Calibration: does the score separate pages Google APPROVED from pages it
 * REJECTED?
 *
 *   php tests/calibrate.php --offline                 deterministic rules only, no network
 *   wp eval-file tests/calibrate.php [--no-cache]     full evaluation (license + backend)
 *
 * Pages: tests/fixtures/approved/*.html and tests/fixtures/rejected/*.html
 * (optional sidecar .json per page — see tests/fixtures/README.md).
 *
 * What it prints:
 *   - each page: score (uncapped and shown), seal, failing rules;
 *   - per group: mean, median, min, max;
 *   - AUC: chance that an approved page scores above a rejected one
 *     (0.5 = the score separates nothing, 1.0 = perfectly);
 *   - the best cut-off on the uncapped score, and how the current bands do
 *     (green ≥ 90, not red ≥ 70) and the red seal as a "rejected" predictor;
 *   - per rule: how often it fires on rejected vs approved pages — the rules
 *     that separate the groups, and the ones that fire on most approved pages
 *     (false-positive candidates: the first thing to recalibrate).
 *
 * The uncapped score (score_raw) is used for separation: the cap at 69 flattens
 * every sealed page to the same number.
 *
 * Writes the full result to tests/fixtures/calibration-report.json.
 */

require_once __DIR__ . '/lib/fixture-page.php';

$args    = isset( $args ) && is_array( $args ) ? $args : array_slice( isset( $argv ) ? $argv : array(), 1 );
$offline = in_array( '--offline', $args, true );
$nocache = in_array( '--no-cache', $args, true );

if ( ! $offline && ! pb_fixture_in_wordpress() ) {
    fwrite( STDERR, "Fora do WordPress só roda o modo --offline (regras determinísticas):\n  php tests/calibrate.php --offline\nAvaliação completa: wp eval-file tests/calibrate.php\n" );
    exit( 2 );
}
pb_fixture_bootstrap();

$rules = PageBolt_Compliance_Rules::load();
$terms = $offline ? PageBolt_Compliance_Terms::defaults() : PageBolt_Compliance_Terms::current();
$det   = new PageBolt_Compliance_Deterministic( $rules, $terms );

$deps = array( 'rules' => $rules, 'deterministic' => $det ) + ( $offline ? pb_fixture_no_ai() : array(
    'ai_blocks' => array( 'PageBolt_Compliance_AI', 'evaluate_blocks' ),
    'ai_page'   => array( 'PageBolt_Compliance_AI', 'evaluate_page' ),
    'cache'     => $nocache ? PageBolt_Compliance_Cache::none() : PageBolt_Compliance_Cache::for_page( 0 ),
) );

$dir   = __DIR__ . '/fixtures';
$pages = array();
foreach ( array( 'approved', 'rejected' ) as $group ) {
    foreach ( glob( "$dir/$group/*.{html,htm}", GLOB_BRACE ) ?: array() as $file ) {
        $pages[] = array( 'group' => $group, 'file' => $file );
    }
}

$count = array_count_values( array_column( $pages, 'group' ) );
if ( empty( $count['approved'] ) || empty( $count['rejected'] ) ) {
    printf( "Faltam páginas: %d aprovada(s) e %d reprovada(s) em tests/fixtures/. Coloque pelo menos uma de cada (ver tests/fixtures/README.md).\n",
        isset( $count['approved'] ) ? $count['approved'] : 0, isset( $count['rejected'] ) ? $count['rejected'] : 0 );
    exit( 0 );
}

echo $offline
    ? "MODO OFFLINE: só regras determinísticas — o número NÃO é o score de conformidade, é a parte do código dele.\n\n"
    : "Avaliação completa (código + IA).\n\n";

// --- Evaluate ------------------------------------------------------------------
$rows   = array();
$tokens = array( 'input_tokens' => 0, 'output_tokens' => 0, 'cached_tokens' => 0, 'calls' => 0 );
foreach ( $pages as $p ) {
    $input  = pb_fixture_input( $p['file'], $det );
    $report = PageBolt_Compliance_Evaluator::evaluate( $input, $deps );
    foreach ( $tokens as $k => $v ) {
        $tokens[ $k ] += (int) $report['usage'][ $k ];
    }

    $fired = array();
    $units = array_merge( array( $report['page']['rules'], $report['other'] ), array_values( $report['blocks'] ) );
    foreach ( $units as $u ) {
        foreach ( isset( $u['issues'] ) ? $u['issues'] : array() as $issue ) {
            $fired[ $issue['rule_id'] ] = 'fail' === $issue['status'] || ! isset( $fired[ $issue['rule_id'] ] ) ? $issue['status'] : $fired[ $issue['rule_id'] ];
        }
    }
    ksort( $fired );

    $row = array(
        'group'     => $p['group'],
        'file'      => basename( $p['file'] ),
        'niche'     => $input['niche'],
        'blocks'    => count( $input['blocks'] ),
        'state'     => $report['page']['state'],
        'score_raw' => $report['page']['score_raw'],
        'shown'     => $report['page']['shown'],
        'seal'      => (bool) $report['page']['high_risk'],
        'fired'     => $fired,
        'note'      => $input['note'],
    );
    $rows[] = $row;

    $fails = array_keys( array_filter( $fired, function ( $s ) {
        return 'fail' === $s;
    } ) );
    printf( "%-9s %-34s %-13s %6s (exibe %3s) %s  %s\n",
        $row['group'], mb_strimwidth( $row['file'], 0, 34, '…' ), $row['niche'],
        null === $row['score_raw'] ? '—' : number_format( $row['score_raw'], 1 ),
        null === $row['shown'] ? '—' : $row['shown'],
        $row['seal'] ? 'SELO' : '    ',
        $fails ? implode( ' ', $fails ) : ( 'complete' === $row['state'] ? '' : '(' . $row['state'] . ')' )
    );
}

// --- Separation -----------------------------------------------------------------
$scored = array_values( array_filter( $rows, function ( $r ) {
    return null !== $r['score_raw'];
} ) );
$by = array( 'approved' => array(), 'rejected' => array() );
foreach ( $scored as $r ) {
    $by[ $r['group'] ][] = $r['score_raw'];
}

$stats = function ( array $xs ) {
    if ( ! $xs ) {
        return null;
    }
    sort( $xs );
    $n   = count( $xs );
    $mid = intdiv( $n, 2 );
    return array(
        'n'      => $n,
        'mean'   => round( array_sum( $xs ) / $n, 1 ),
        'median' => round( $n % 2 ? $xs[ $mid ] : ( $xs[ $mid - 1 ] + $xs[ $mid ] ) / 2, 1 ),
        'min'    => round( $xs[0], 1 ),
        'max'    => round( $xs[ $n - 1 ], 1 ),
    );
};

$summary = array( 'approved' => $stats( $by['approved'] ), 'rejected' => $stats( $by['rejected'] ) );
$auc     = null;
$best    = null;
$bands   = array();

if ( $by['approved'] && $by['rejected'] ) {
    $wins = 0.0;
    foreach ( $by['approved'] as $a ) {
        foreach ( $by['rejected'] as $r ) {
            $wins += $a > $r ? 1 : ( $a == $r ? 0.5 : 0 );
        }
    }
    $auc = round( $wins / ( count( $by['approved'] ) * count( $by['rejected'] ) ), 3 );

    // Accuracy of "approved when score ≥ t".
    $accuracy = function ( $t ) use ( $by ) {
        $ok = 0;
        foreach ( $by['approved'] as $a ) {
            $ok += $a >= $t ? 1 : 0;
        }
        foreach ( $by['rejected'] as $r ) {
            $ok += $r < $t ? 1 : 0;
        }
        return $ok / ( count( $by['approved'] ) + count( $by['rejected'] ) );
    };
    $candidates = array_unique( array_merge( $by['approved'], $by['rejected'], array( 0, 101 ) ) );
    sort( $candidates );
    foreach ( $candidates as $t ) {
        $acc = $accuracy( $t );
        if ( ! $best || $acc > $best['accuracy'] ) {
            $best = array( 'threshold' => $t, 'accuracy' => round( $acc, 3 ) );
        }
    }
    $bands = array( 'green_90' => round( $accuracy( 90 ), 3 ), 'not_red_70' => round( $accuracy( 70 ), 3 ) );
}

// The seal as a "rejected" predictor.
$seal = array( 'rejected_with_seal' => 0, 'rejected' => 0, 'approved_with_seal' => 0, 'approved' => 0 );
foreach ( $rows as $r ) {
    $seal[ $r['group'] ]++;
    if ( $r['seal'] ) {
        $seal[ $r['group'] . '_with_seal' ]++;
    }
}

// Rules: fire rate per group.
$rule_rates = array();
foreach ( $rules->all() as $rule ) {
    $rate = array();
    foreach ( array( 'approved', 'rejected' ) as $g ) {
        $in    = array_filter( $rows, function ( $r ) use ( $g ) {
            return $r['group'] === $g;
        } );
        $hit   = array_filter( $in, function ( $r ) use ( $rule ) {
            return isset( $r['fired'][ $rule['id'] ] ) && 'fail' === $r['fired'][ $rule['id'] ];
        } );
        $rate[ $g ] = $in ? count( $hit ) / count( $in ) : 0;
    }
    if ( $rate['approved'] || $rate['rejected'] ) {
        $rule_rates[ $rule['id'] ] = array(
            'severity' => $rule['severity'],
            'approved' => round( $rate['approved'], 2 ),
            'rejected' => round( $rate['rejected'], 2 ),
            'lift'     => round( $rate['rejected'] - $rate['approved'], 2 ),
        );
    }
}
uasort( $rule_rates, function ( $a, $b ) {
    return $b['lift'] <=> $a['lift'];
} );

// --- Print -------------------------------------------------------------------------
$fmt = function ( $s ) {
    return $s ? sprintf( 'n=%d média %.1f mediana %.1f faixa %.1f–%.1f', $s['n'], $s['mean'], $s['median'], $s['min'], $s['max'] ) : 'sem score';
};
echo "\n== Separação (score sem teto)\n";
echo 'Aprovadas: ' . $fmt( $summary['approved'] ) . "\n";
echo 'Reprovadas: ' . $fmt( $summary['rejected'] ) . "\n";
if ( null !== $auc ) {
    $verdict = $auc >= 0.9 ? 'separa bem' : ( $auc >= 0.75 ? 'separa razoavelmente' : ( $auc > 0.6 ? 'separa pouco' : 'não separa' ) );
    printf( "AUC: %.3f — %s (0,5 = acaso; 1,0 = perfeito)\n", $auc, $verdict );
    printf( "Melhor corte: aprovada se score ≥ %s → acerto de %.0f%%\n", $best['threshold'], 100 * $best['accuracy'] );
    printf( "Faixas atuais: \"verde\" (≥ 90) acerta %.0f%%; \"não vermelho\" (≥ 70) acerta %.0f%%\n", 100 * $bands['green_90'], 100 * $bands['not_red_70'] );
}
printf( "Selo vermelho: %d de %d reprovadas tinham selo; %d de %d aprovadas também tinham (falsos alarmes).\n",
    $seal['rejected_with_seal'], $seal['rejected'], $seal['approved_with_seal'], $seal['approved'] );
if ( count( $scored ) < count( $rows ) ) {
    printf( "%d página(s) sem score (avaliação incompleta) ficaram fora da separação.\n", count( $rows ) - count( $scored ) );
}
if ( count( $rows ) < 10 ) {
    echo "Atenção: com menos de 10 páginas no total, esses números variam muito de uma página para outra.\n";
}

echo "\n== Regras que mais separam (reprovação em reprovadas − em aprovadas)\n";
foreach ( array_slice( array_filter( $rule_rates, function ( $r ) {
    return $r['lift'] > 0;
} ), 0, 10, true ) as $id => $r ) {
    printf( "  %-7s %-8s reprovadas %3.0f%% · aprovadas %3.0f%%\n", $id, $r['severity'], 100 * $r['rejected'], 100 * $r['approved'] );
}
$noisy = array_filter( $rule_rates, function ( $r ) {
    return $r['approved'] >= 0.5;
} );
if ( $noisy ) {
    echo "\n== Possíveis falsos positivos (reprovam metade ou mais das páginas APROVADAS)\n";
    foreach ( $noisy as $id => $r ) {
        printf( "  %-7s %-8s aprovadas %3.0f%% · reprovadas %3.0f%%\n", $id, $r['severity'], 100 * $r['approved'], 100 * $r['rejected'] );
    }
}
if ( ! $offline ) {
    printf( "\nTokens: %d entrada (%d em cache), %d saída, %d chamadas — estimativa US$ %.2f\n",
        $tokens['input_tokens'], $tokens['cached_tokens'], $tokens['output_tokens'], $tokens['calls'], PageBolt_Compliance::estimate_cost( $tokens ) );
}

$out = array(
    'generated_at'  => gmdate( 'c' ),
    'mode'          => $offline ? 'offline_deterministic' : 'full',
    'rules_version' => $rules->version(),
    'pages'         => $rows,
    'summary'       => $summary,
    'auc'           => $auc,
    'best_cut'      => $best,
    'bands'         => $bands,
    'seal'          => $seal,
    'rules'         => $rule_rates,
    'usage'         => $tokens,
);
file_put_contents( "$dir/calibration-report.json", json_encode( $out, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) );
echo "\nRelatório completo: tests/fixtures/calibration-report.json\n";
