<?php
/**
 * Phase 4: the score formula, the block extraction and the evaluator wiring.
 * No WordPress, no network — the AI layer is a fixture.
 *
 *   php tests/compliance-score.php
 */

define( 'ABSPATH', __DIR__ . '/' );
define( 'PAGEBOLT_TESTING', true );

function wp_json_encode( $v ) {
    return json_encode( $v );
}

$root = dirname( __DIR__ );
require $root . '/includes/class-pagebolt-templates-v2.php';
require $root . '/includes/class-pagebolt-compliance-rules.php';
require $root . '/includes/class-pagebolt-compliance-terms.php';
require $root . '/includes/class-pagebolt-compliance-deterministic.php';
require $root . '/includes/class-pagebolt-compliance-blocks.php';
require $root . '/includes/class-pagebolt-compliance-score.php';
require $root . '/includes/class-pagebolt-compliance-cache.php';
require $root . '/includes/class-pagebolt-compliance-evaluator.php';

$rules = PageBolt_Compliance_Rules::load();
$det   = new PageBolt_Compliance_Deterministic( $rules, PageBolt_Compliance_Terms::defaults() );
$fails = 0;
$total = 0;

function check( $label, $ok, $detail = '' ) {
    global $fails, $total;
    $total++;
    if ( ! $ok ) {
        $fails++;
        echo "  FAIL  $label" . ( $detail ? "\n        $detail" : '' ) . "\n";
    }
}

function near( $a, $b ) {
    return null !== $a && abs( $a - $b ) < 0.051;
}

function r( $id, $status, $evidence = 'x' ) {
    return array( 'rule_id' => $id, 'status' => $status, 'evidence' => 'pass' === $status ? '' : $evidence, 'explanation' => '', 'suggested_fix' => '' );
}

// ---------------------------------------------------------------------------
echo "Formula\n";

// Weights: UC-001 blocking 10, UC-002 high 5, UC-013 medium 3, MR-005 low 1.
$t = PageBolt_Compliance_Score::tally( array( r( 'UC-001', 'pass' ), r( 'UC-002', 'warn' ), r( 'UC-013', 'fail' ), r( 'MR-005', 'not_applicable' ) ), $rules );
check( 'W excludes not_applicable', 18.0 === $t['W'], (string) $t['W'] );     // 10 + 5 + 3
check( 'E = pass + half warn', 12.5 === $t['E'], (string) $t['E'] );           // 10 + 2.5
check( 'score = 100·E/W', near( PageBolt_Compliance_Score::ratio( $t['E'], $t['W'] ), 69.4 ) );  // 69.44
check( 'counts', array( 'pass' => 1, 'warn' => 1, 'fail' => 1, 'not_applicable' => 1 ) === $t['counts'] );
check( 'no blocking fail → no seal', false === $t['high_risk'] );

$t = PageBolt_Compliance_Score::tally( array( r( 'UC-001', 'fail' ), r( 'UC-002', 'pass' ) ), $rules );
check( 'blocking fail → seal', true === $t['high_risk'] );
$t = PageBolt_Compliance_Score::tally( array( r( 'UC-001', 'warn' ) ), $rules );
check( 'blocking warn → no seal', false === $t['high_risk'] );

check( 'all n/a → null', null === PageBolt_Compliance_Score::ratio( 0, 0 ) );
check( 'unknown rule ignored', 0.0 === PageBolt_Compliance_Score::tally( array( r( 'ZZ-001', 'fail' ) ), $rules )['W'] );

// Bands from the displayed score.
foreach ( array( array( 100, 'green' ), array( 90, 'green' ), array( 89.5, 'green' ), array( 89.4, 'yellow' ), array( 70, 'yellow' ), array( 69.5, 'yellow' ), array( 69.4, 'red' ), array( 0, 'red' ), array( null, null ) ) as $c ) {
    check( "band({$c[0]}) = {$c[1]}", $c[1] === PageBolt_Compliance_Score::band( $c[0] ) );
}

// Merge: the worse status wins; unknown rules drop.
$m = PageBolt_Compliance_Score::merge( $rules, array( r( 'UC-011', 'pass' ) ), array( r( 'UC-011', 'warn' ), r( 'XX-1', 'fail' ) ) );
check( 'merge worse wins', 1 === count( $m ) && 'warn' === $m[0]['status'] );

// Unit: high score with a blocking fail keeps the number AND the seal.
$pass_all = array();
foreach ( $rules->applicable( 'block', 'health' ) as $rule ) {
    $pass_all[] = r( $rule['id'], 'pass' );
}
$with_fail = $pass_all;
$with_fail[0] = r( 'UC-001', 'fail', 'cura o diabetes' );
$u = PageBolt_Compliance_Score::unit( array(), array( 'evaluated' => true, 'results' => $with_fail ), $rules );
check( 'unit: seal caps the number at 69', $u['high_risk'] && 69.0 === $u['score'] && $u['score_raw'] > 80 && $u['capped'] && 'red' === $u['band'] && 'complete' === $u['state'], json_encode( array( $u['score'], $u['score_raw'], $u['band'] ) ) );
check( 'unit: issues listed worst first', 'UC-001' === $u['issues'][0]['rule_id'] && 'blocking' === $u['issues'][0]['severity'] && '' !== $u['issues'][0]['source_url'] );

// Unit: AI layer missing → no number, deterministic issues still shown.
$u = PageBolt_Compliance_Score::unit( array( r( 'UC-011', 'fail', 'Resultado garantido' ) ), array( 'evaluated' => false, 'error' => 'ai_invalid_json' ), $rules );
check( 'unit not evaluated → null', null === $u['score'] && 'not_evaluated' === $u['state'] && null === $u['band'] );
check( 'unit not evaluated keeps det issues', 1 === count( $u['issues'] ) && 'ai_invalid_json' === $u['ai_error'] );

// Unit without AI layer ("other" text).
$u = PageBolt_Compliance_Score::unit( array( r( 'DP-004', 'warn', 'só hoje' ), r( 'UC-011', 'pass' ) ), null, $rules );
check( 'other unit scored', 'complete' === $u['state'] && near( $u['score'], 100 * ( 5 + 1.5 ) / 8 ) ); // high 5 pass + medium 3 warn

// Cap: below 69 nothing changes; without the seal nothing changes.
$c = PageBolt_Compliance_Score::cap( 55.0, true );
check( 'cap leaves low scores', 55.0 === $c['score'] && false === $c['capped'] );
$c = PageBolt_Compliance_Score::cap( 95.0, false );
check( 'cap needs the seal', 95.0 === $c['score'] && false === $c['capped'] );
$c = PageBolt_Compliance_Score::cap( 69.4, true );
check( 'cap boundary (69.4 shows 69)', 69.0 === $c['score'] && true === $c['capped'] );

// Page: 0.5 × rules + 0.5 × pooled blocks.
$page_unit = array( 'state' => 'complete', 'score' => 60.0, 'W' => 50, 'E' => 30, 'high_risk' => false, 'ai_error' => null );
$b1 = array( 'state' => 'complete', 'W' => 20, 'E' => 20, 'high_risk' => false ); // 100
$b2 = array( 'state' => 'complete', 'W' => 60, 'E' => 30, 'high_risk' => false ); // 50
$p  = PageBolt_Compliance_Score::page( $page_unit, array( $b1, $b2 ) );
// pooled: 50 / 80 = 62.5 (not the plain mean 75); page = 0.5·60 + 0.5·62.5 = 61.25 → 61.3
check( 'page pooled blocks', near( $p['score_blocks'], 62.5 ), (string) $p['score_blocks'] );
check( 'page 50/50', near( $p['score'], 61.3 ) && 61 === $p['shown'] && 'red' === $p['band'], json_encode( $p ) );

$p = PageBolt_Compliance_Score::page( $page_unit, array( $b1, array( 'state' => 'nothing_applicable', 'W' => 0, 'E' => 0, 'high_risk' => false ) ) );
check( 'page ignores empty block mass', near( $p['score'], 0.5 * 60 + 0.5 * 100 ) );

$p = PageBolt_Compliance_Score::page( $page_unit, array() );
check( 'page without blocks = rules score', near( $p['score'], 60 ) );

$p = PageBolt_Compliance_Score::page( $page_unit, array( $b1, array( 'state' => 'not_evaluated', 'W' => 0, 'E' => 0, 'high_risk' => true ) ) );
check( 'page with a pending block → no number', null === $p['score'] && 1 === $p['pending_blocks'] && 'not_evaluated' === $p['state'] );
check( 'page seal from a pending block\'s det fail', true === $p['high_risk'] );

// Page cap: a blocking fail anywhere caps the page; S_rules uses the raw score.
$capped_rules = array( 'state' => 'complete', 'score' => 69.0, 'score_raw' => 88.0, 'W' => 50, 'E' => 44, 'high_risk' => true, 'ai_error' => null );
$p = PageBolt_Compliance_Score::page( $capped_rules, array( $b1 ) );
check( 'page uses raw S_rules', near( $p['score_rules'], 88 ) );
check( 'page capped at 69', 69.0 === $p['score'] && near( $p['score_raw'], 94 ) && 'red' === $p['band'] && $p['capped'], json_encode( $p ) );

$p = PageBolt_Compliance_Score::page( array( 'state' => 'not_evaluated', 'score' => null, 'W' => 0, 'E' => 0, 'high_risk' => false, 'ai_error' => 'network' ), array( $b1 ) );
check( 'page AI missing → no number', null === $p['score'] && 'network' === $p['page_ai_error'] );

// ---------------------------------------------------------------------------
echo "Block extraction\n";

foreach ( PageBolt_Templates_V2::ids() as $tpl ) {
    $content = PageBolt_Templates_V2::defaults( $tpl );
    $x       = PageBolt_Compliance_Blocks::extract( $tpl, $content, array( 'cta_text' => 'Comprar agora' ) );
    $kinds   = array_count_values( array_column( $x['blocks'], 'kind' ) );
    $ids     = array_column( $x['blocks'], 'id' );

    check( "$tpl has titles", ! empty( $kinds['title'] ) );
    check( "$tpl has descriptions", ! empty( $kinds['description'] ) );
    check( "$tpl ids unique", count( $ids ) === count( array_unique( $ids ) ) );
    check( "$tpl other has the CTA", false !== strpos( $x['other'], 'Comprar agora' ) );
    foreach ( $x['blocks'] as $b ) {
        check( "$tpl {$b['id']} not empty", '' !== trim( $b['text'] ) );
        check( "$tpl {$b['id']} not a label", ! in_array( $b['key'], array( 'pros_title', 'cons_title' ), true ) && ! in_array( (string) $b['sub'], array( 'name', 'question', 'button', 'price' ), true ) );
    }
    printf( "  %-20s %2d títulos, %2d descrições, %4d chars de \"resto\"\n", $tpl, $kinds['title'] ?? 0, $kinds['description'] ?? 0, mb_strlen( $x['other'] ) );

    // Switching a section off removes its blocks.
    $first_section = $x['blocks'][0]['section'];
    $off           = $content;
    $off['sections_enabled'][ $first_section ] = false;
    $y = PageBolt_Compliance_Blocks::extract( $tpl, $off );
    check( "$tpl section off drops its blocks", ! in_array( $first_section, array_column( $y['blocks'], 'section' ), true ) );

    // The string 'false' is ON for the templates — and so here.
    $quirk = $content;
    $quirk['sections_enabled'][ $first_section ] = 'false';
    $z = PageBolt_Compliance_Blocks::extract( $tpl, $quirk );
    check( "$tpl 'false' string keeps section (as the template does)", in_array( $first_section, array_column( $z['blocks'], 'section' ), true ) );
}

// Testimonial names and FAQ questions are "other", their texts/answers are blocks.
$x = PageBolt_Compliance_Blocks::extract( 'robust-v2', PageBolt_Templates_V2::defaults( 'robust-v2' ) );
$faq = array_filter( $x['blocks'], function ( $b ) {
    return 'answer' === $b['sub'];
} );
check( 'FAQ answers are descriptions', count( $faq ) > 0 && 'description' === reset( $faq )['kind'] );

$x = PageBolt_Compliance_Blocks::extract( 'review-personal-v2', PageBolt_Templates_V2::defaults( 'review-personal-v2' ) );
check( 'item lists (pros) are other, not blocks', ! in_array( 'pros', array_column( $x['blocks'], 'key' ), true ) );

// Classic template: no blocks, all copy is "other".
$x = PageBolt_Compliance_Blocks::extract( 'simple', array( 'hero' => array( 'headline' => 'Perca 10 kg', 'image' => 'https://x.test/a.jpg' ), 'sections_enabled' => array() ) );
check( 'classic → no blocks', array() === $x['blocks'] && 'Perca 10 kg' === $x['other'] );

// ---------------------------------------------------------------------------
echo "Evaluator\n";

$content = PageBolt_Templates_V2::defaults( 'robust-v2' );
$content['hero']['headline'] = 'Perca 10 kg em 30 dias';
$extract = PageBolt_Compliance_Blocks::extract( 'robust-v2', $content );
$block_rules = $rules->applicable( 'block', 'weight_loss', 'llm' );
$page_rules  = $rules->applicable( 'page', 'weight_loss', 'llm' );

$fake_blocks = function ( $payload, $niche ) use ( $block_rules ) {
    $out = array( 'ok' => true, 'blocks' => array(), 'usage' => array( 'calls' => 4, 'input_tokens' => 9000, 'output_tokens' => 3000, 'cached_tokens' => 6000 ), 'model' => 'gpt-5.5-2026-04-23' );
    foreach ( $payload as $b ) {
        $results = array();
        foreach ( $block_rules as $rule ) {
            $fail      = 'UC-003' === $rule['id'] && false !== strpos( $b['text'], '10 kg' );
            $results[] = $fail ? r( $rule['id'], 'fail', 'Perca 10 kg em 30 dias' ) : r( $rule['id'], 'pass' );
        }
        $out['blocks'][ $b['id'] ] = array( 'evaluated' => true, 'results' => $results );
    }
    return $out;
};
$fake_page = function () use ( $page_rules ) {
    $results = array();
    foreach ( $page_rules as $rule ) {
        $results[] = r( $rule['id'], 'pass' );
    }
    return array( 'ok' => true, 'blocks' => array( 'page' => array( 'evaluated' => true, 'results' => $results ) ), 'usage' => array( 'calls' => 1, 'input_tokens' => 4000, 'output_tokens' => 800, 'cached_tokens' => 2000 ), 'model' => 'gpt-5.5-2026-04-23' );
};

$html   = shell_exec( escapeshellarg( PHP_BINARY ) . ' ' . escapeshellarg( $root . '/docs/tests/render-templates.php' ) . ' --dump robust-v2 full 2>/dev/null' );
$deps   = array( 'rules' => $rules, 'deterministic' => $det, 'ai_blocks' => $fake_blocks, 'ai_page' => $fake_page );
$input  = array( 'template' => 'robust-v2', 'content' => $content, 'meta' => array( 'cta_text' => 'Buy now' ), 'html' => $html, 'niche' => 'weight_loss', 'context' => array( 'affiliate_link' => 'https://example.test/offer', 'page_url' => 'https://presell.test/p/', 'product_name' => 'MemoHoney' ) );
$report = PageBolt_Compliance_Evaluator::evaluate( $input, $deps );

check( 'every block reported', count( $report['blocks'] ) === count( $extract['blocks'] ) );
$hero = $report['blocks']['hero.headline'];
check( 'hero fails UC-003 (AI) and UC-012 (det)', in_array( 'UC-003', array_column( $hero['issues'], 'rule_id' ), true ) && in_array( 'UC-012', array_column( $hero['issues'], 'rule_id' ), true ), json_encode( array_column( $hero['issues'], 'rule_id' ) ) );
check( 'hero has seal (UC-003 is blocking)', true === $hero['high_risk'] );
check( 'page complete with a number', 'complete' === $report['page']['state'] && is_numeric( $report['page']['score'] ), json_encode( array_intersect_key( $report['page'], array_flip( array( 'state', 'score', 'pending_blocks', 'page_ai_error' ) ) ) ) );
check( 'page seal from the hero', true === $report['page']['high_risk'] );
check( 'page capped to 69, raw kept', 69 === $report['page']['shown'] && $report['page']['score_raw'] > 69 && 'red' === $report['page']['band'] );
check( 'page rules carry det structure fails (DE-005 from the footer links)', in_array( 'DE-005', array_column( $report['page']['rules']['issues'], 'rule_id' ), true ) );
check( 'usage summed', 5 === $report['usage']['calls'] && 13000 === $report['usage']['input_tokens'] );
check( 'model recorded', 'gpt-5.5-2026-04-23' === $report['model'] );
check( 'no AI percentage anywhere', ! preg_match( '~dentro das diretrizes~i', json_encode( $report, JSON_UNESCAPED_UNICODE ) ) );
printf( "  robust-v2 de exemplo: página %s%% (%s, calculado %s), regras de página %s, blocos %s, selo=%s\n",
    $report['page']['shown'], $report['page']['band'], $report['page']['score_raw'], $report['page']['score_rules'], $report['page']['score_blocks'], $report['page']['high_risk'] ? 'sim' : 'não' );

// Choice "b": every other text comes back one by one, automatic checks only.
$xf      = PageBolt_Compliance_Blocks::extract( 'robust-v2', $content );
$fieldsr = $report['fields'];
check( 'every short text reported', count( $fieldsr ) === count( $xf['fields'] ) && count( $fieldsr ) > 50, count( $fieldsr ) . ' vs ' . count( $xf['fields'] ) );
check( 'fields and blocks do not overlap', array() === array_intersect( array_keys( $fieldsr ), array_keys( $report['blocks'] ) ) );
check( 'field has no score', ! isset( reset( $fieldsr )['score'] ) && isset( reset( $fieldsr )['worst'] ) );
$cta_field = null;
foreach ( $xf['fields'] as $f ) {
    if ( 'cta' === $f['key'] && null === $f['row'] ) {
        $cta_field = $f['section'] . '.' . $f['key'];
        break;
    }
}
check( 'a cta field exists', null !== $cta_field );
$with_cta = $input;
$with_cta['content'][ explode( '.', $cta_field )[0] ]['cta'] = 'Garanta com 90% OFF só hoje';
$rc = PageBolt_Compliance_Evaluator::evaluate( $with_cta, $deps );
check( 'cta "90% OFF só hoje" flagged on its own', 'warn' === $rc['fields'][ $cta_field ]['worst'] && 'DP-004' === $rc['fields'][ $cta_field ]['issues'][0]['rule_id'], json_encode( $rc['fields'][ $cta_field ] ) );
check( 'page score unchanged by the per-field view', isset( $rc['other']['issues'] ) && in_array( 'DP-004', array_column( $rc['other']['issues'], 'rule_id' ), true ) );

// One block not evaluated → page has no number, block has none, others keep theirs.
$flaky = function ( $payload, $niche ) use ( $fake_blocks ) {
    $out = $fake_blocks( $payload, $niche );
    $out['blocks']['hero.headline'] = array( 'evaluated' => false, 'results' => array(), 'error' => 'ai_invalid_json' );
    return $out;
};
$report = PageBolt_Compliance_Evaluator::evaluate( $input, array( 'ai_blocks' => $flaky ) + $deps );
check( 'pending block → no block number', null === $report['blocks']['hero.headline']['score'] && 'not_evaluated' === $report['blocks']['hero.headline']['state'] );
check( 'pending block keeps det issue', in_array( 'UC-012', array_column( $report['blocks']['hero.headline']['issues'], 'rule_id' ), true ) );
check( 'pending block → no page number', null === $report['page']['score'] && 1 === $report['page']['pending_blocks'] );
$others = array_filter( $report['blocks'], function ( $b ) {
    return 'complete' === $b['state'];
} );
check( 'other blocks keep their number', count( $others ) === count( $report['blocks'] ) - 1 );

// Classic template: no block call at all, page still evaluated.
$called = false;
$spy    = function () use ( &$called ) {
    $called = true;
    return array( 'blocks' => array() );
};
$classic = PageBolt_Compliance_Evaluator::evaluate( array( 'template' => 'simple', 'content' => array( 'hero' => array( 'headline' => 'Resultado garantido' ) ), 'meta' => array(), 'html' => '<html><body><h1>Resultado garantido</h1></body></html>', 'niche' => 'general', 'context' => array() ), array( 'ai_blocks' => $spy ) + $deps );
check( 'classic: no block AI call', false === $called && array() === $classic['blocks'] );
check( 'classic: other text caught', in_array( 'UC-011', array_column( $classic['other']['issues'], 'rule_id' ), true ) );
check( 'classic: page scored', 'complete' === $classic['page']['state'] );

// ---------------------------------------------------------------------------
echo "Cache\n";

$clock   = 1000000;
$tick    = function () use ( &$clock ) {
    return $clock;
};
$stored  = null;
$cache   = new PageBolt_Compliance_Cache( array(), function ( $e ) use ( &$stored ) {
    $stored = $e;
}, $tick );
$calls   = array( 'blocks' => array(), 'page' => 0 );
$count_b = function ( $payload, $niche, $ctx ) use ( $fake_blocks, &$calls ) {
    $calls['blocks'][] = count( $payload );
    return $fake_blocks( $payload, $niche, $ctx );
};
$count_p = function ( $html, $niche, $ctx ) use ( $fake_page, &$calls ) {
    $calls['page']++;
    return $fake_page( $html, $niche, $ctx );
};
$cdeps   = array( 'ai_blocks' => $count_b, 'ai_page' => $count_p, 'cache' => $cache ) + $deps;

$r1 = PageBolt_Compliance_Evaluator::evaluate( $input, $cdeps );
$n  = count( $r1['blocks'] );
check( 'first run calls the AI for every block and the page', array( $n ) === $calls['blocks'] && 1 === $calls['page'] && 0 === $r1['cache']['blocks_cached'] );
// Blocks with the same kind and text share one entry (robust-v2 repeats a few).
$unique = array();
foreach ( PageBolt_Compliance_Blocks::extract( 'robust-v2', $input['content'] )['blocks'] as $b ) {
    $unique[ $b['kind'] . '|' . trim( preg_replace( '~\s+~u', ' ', PageBolt_Compliance_Deterministic::plain( $b['text'] ) ) ) ] = true;
}
check( 'cache written once, one entry per distinct text', is_array( $stored ) && count( $stored ) === count( $unique ) + 1, count( (array) $stored ) . ' vs ' . ( count( $unique ) + 1 ) );

$r2 = PageBolt_Compliance_Evaluator::evaluate( $input, $cdeps );
check( 'second run: no AI call at all', array( $n ) === $calls['blocks'] && 1 === $calls['page'] && $n === $r2['cache']['blocks_cached'] && $r2['cache']['page_cached'] );
check( 'second run: same scores', $r1['page']['score'] === $r2['page']['score'] && $r1['blocks']['hero.headline']['score'] === $r2['blocks']['hero.headline']['score'] );
check( 'second run: zero tokens', 0 === $r2['usage']['calls'] && 0 === $r2['usage']['input_tokens'] );

// One block edited → only that block (and the page, whose text changed) goes again.
$edited = $input;
$edited['content']['hero']['headline'] = 'Um apoio para a sua rotina';
$edited['html'] = str_replace( 'MemoHoney', 'MemoHoney ', $edited['html'] ); // page text differs
$r3 = PageBolt_Compliance_Evaluator::evaluate( $edited, $cdeps );
check( 'edit: only the edited block is called', 1 === end( $calls['blocks'] ) && $n - 1 === $r3['cache']['blocks_cached'] );
check( 'edit: page called again', 2 === $calls['page'] );

// Same words, different inline markup → still a hit (the model reads plain text).
$markup = $edited;
$markup['content']['hero']['headline'] = 'Um apoio para a <strong>sua rotina</strong>';
$before = count( $calls['blocks'] );
PageBolt_Compliance_Evaluator::evaluate( $markup, $cdeps );
check( 'markup-only change: no block call', count( $calls['blocks'] ) === $before );

// Another niche or another checklist version → miss.
$k1 = PageBolt_Compliance_Cache::key( 'block', 'title', 'Texto', 'health', '1.0.0' );
check( 'key depends on niche', $k1 !== PageBolt_Compliance_Cache::key( 'block', 'title', 'Texto', 'finance', '1.0.0' ) );
check( 'key depends on checklist version', $k1 !== PageBolt_Compliance_Cache::key( 'block', 'title', 'Texto', 'health', '1.1.0' ) );
check( 'key depends on kind', $k1 !== PageBolt_Compliance_Cache::key( 'block', 'description', 'Texto', 'health', '1.0.0' ) );
check( 'key ignores whitespace runs', $k1 === PageBolt_Compliance_Cache::key( 'block', 'title', "  Texto \n", 'health', '1.0.0' ) );

// "Não avaliado" is never cached.
$c2 = new PageBolt_Compliance_Cache( array(), null, $tick );
$c2->set( 'x', array( 'evaluated' => false, 'results' => array(), 'error' => 'ai_invalid_json' ) );
check( 'not evaluated not cached', null === $c2->get( 'x' ) );

// TTL and size cap.
$c3 = new PageBolt_Compliance_Cache( array(), function ( $e ) use ( &$stored ) {
    $stored = $e;
}, $tick );
$c3->set( 'old', array( 'evaluated' => true, 'results' => array() ) );
$clock += PageBolt_Compliance_Cache::TTL + 1;
check( 'expired entry misses', null === $c3->get( 'old' ) );
for ( $i = 0; $i < PageBolt_Compliance_Cache::MAX_ENTRIES + 5; $i++ ) {
    $clock++;
    $c3->set( "k$i", array( 'evaluated' => true, 'results' => array() ) );
}
$c3->save();
check( 'cap keeps the newest', PageBolt_Compliance_Cache::MAX_ENTRIES === count( $stored ) && isset( $stored[ 'k' . ( PageBolt_Compliance_Cache::MAX_ENTRIES + 4 ) ] ) && ! isset( $stored['k0'] ) && ! isset( $stored['old'] ) );

echo "\n$total checks, " . ( $total - $fails ) . " passed, $fails failed\n";
exit( $fails ? 1 : 0 );
