<?php
/**
 * Phase 6, plugin half: the deterministic round after an import.
 * No WordPress, no network — the rewrite is a fixture.
 *
 *   php tests/compliance-generate.php
 */

define( 'ABSPATH', __DIR__ . '/' );
define( 'PAGEBOLT_TESTING', true );
function wp_json_encode( $v ) {
    return json_encode( $v );
}

$root = dirname( __DIR__ );
foreach ( array( 'class-pagebolt-templates-v2', 'class-pagebolt-compliance-rules', 'class-pagebolt-compliance-terms', 'class-pagebolt-compliance-deterministic', 'class-pagebolt-compliance-blocks', 'class-pagebolt-compliance-generate' ) as $f ) {
    require "$root/includes/$f.php";
}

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

function deps( $rewrite ) {
    global $rules, $det;
    return array( 'rules' => $rules, 'deterministic' => $det, 'rewrite' => $rewrite );
}

function rewriter( $fn, &$calls = null ) {
    return function ( $items, $niche ) use ( $fn, &$calls ) {
        $calls[] = $items;
        $texts = array();
        foreach ( $items as $item ) {
            $texts[ $item['id'] ] = $fn( $item['text'], $item );
        }
        return array( 'ok' => true, 'code' => 'rewritten', 'texts' => $texts, 'usage' => array( 'calls' => 1, 'input_tokens' => 500, 'output_tokens' => 100, 'cached_tokens' => 0 ) );
    };
}

$base = PageBolt_Templates_V2::defaults( 'robust-v2' );

// A high deterministic fail is rewritten, re-checked and reported.
$content = $base;
$content['hero']['headline'] = 'Resultado garantido: perca 10 kg em 30 dias';
$calls   = array();
$out     = PageBolt_Compliance_Generate::run( 'robust-v2', $content, 'weight_loss', deps( rewriter( function () {
    return 'Um apoio para a sua rotina de emagrecimento';
}, $calls ) ) );
check( 'content rewritten in place', 'Um apoio para a sua rotina de emagrecimento' === $content['hero']['headline'] );
check( 'one change, deterministic', 1 === count( $out['changes'] ) && 'deterministic' === $out['changes'][0]['source'] );
$c = $out['changes'][0];
check( 'change before/after/rules', 'Resultado garantido: perca 10 kg em 30 dias' === $c['before'] && 'Um apoio para a sua rotina de emagrecimento' === $c['after']
    && in_array( 'UC-011', $c['rules'], true ) && in_array( 'UC-012', $c['rules'], true ), json_encode( $c, JSON_UNESCAPED_UNICODE ) );
check( 'only the failing block was sent', 1 === count( $calls[0] ) && 'hero.headline' === $calls[0][0]['id'] );
check( 'issues carry the quote', 'Resultado garantido: perca 10 kg em 30 dias' === $calls[0][0]['issues'][0]['evidence'] || false !== strpos( $calls[0][0]['issues'][0]['evidence'], 'garantido' ) );
check( 'nothing unresolved', array() === $out['unresolved'] && 1 === $out['rounds'] );
check( 'usage summed', 500 === $out['usage']['input_tokens'] );

// Two rounds at most; still failing → unresolved.
$content = $base;
$content['hero']['headline'] = 'Resultado garantido';
$calls   = array();
$n       = 0;
$out     = PageBolt_Compliance_Generate::run( 'robust-v2', $content, 'general', deps( rewriter( function () use ( &$n ) {
    return 'Resultados garantidos, versão ' . ( ++$n );
}, $calls ) ) );
check( 'two rounds', 2 === count( $calls ) && 2 === $out['rounds'] );
check( 'origin kept across rounds', 'Resultado garantido' === $out['changes'][0]['before'] && 2 === $out['changes'][0]['rounds'] );
check( 'still failing → unresolved', 1 === count( $out['unresolved'] ) && 'hero.headline' === $out['unresolved'][0]['id'] && 'still_failing' === $out['unresolved'][0]['reason'] );

// A repeat field is written back at the right row.
$content = $base;
$content['faq']['items'][1]['answer'] = 'É 100% eficaz para todo mundo.';
$out     = PageBolt_Compliance_Generate::run( 'robust-v2', $content, 'general', deps( rewriter( function () {
    return 'Funciona como apoio à rotina, e os resultados variam.';
} ) ) );
check( 'repeat row updated', 'Funciona como apoio à rotina, e os resultados variam.' === $content['faq']['items'][1]['answer'] && $base['faq']['items'][0]['answer'] === $content['faq']['items'][0]['answer'] );
check( 'repeat change id', 'faq.items.1.answer' === $out['changes'][0]['id'] );

// Medium-severity fails are left alone (the editor shows them).
$content = $base;
$content['hero']['headline'] = 'Emagreça sem esforço';
$calls   = array();
$out     = PageBolt_Compliance_Generate::run( 'robust-v2', $content, 'general', deps( rewriter( function () {
    return 'x';
}, $calls ) ) );
check( 'medium not rewritten', array() === $calls && array() === $out['changes'] );

// Backend refusal → reported, copy untouched.
$content = $base;
$content['hero']['headline'] = 'Resultado garantido';
$out     = PageBolt_Compliance_Generate::run( 'robust-v2', $content, 'general', deps( function () {
    return array( 'ok' => false, 'code' => 'network', 'texts' => array(), 'usage' => array() );
} ) );
check( 'error reported', 'network' === $out['error'] && 'Resultado garantido' === $content['hero']['headline'] && array() === $out['changes'] );

// A rewrite that returns the same text is not a change.
$content = $base;
$content['hero']['headline'] = 'Resultado garantido';
$out     = PageBolt_Compliance_Generate::run( 'robust-v2', $content, 'general', deps( rewriter( function ( $t ) {
    return $t;
} ) ) );
check( 'same text → no change, unresolved', array() === $out['changes'] && 1 === count( $out['unresolved'] ) );

// Classic template: no blocks, nothing to do.
$classic = array( 'hero' => array( 'headline' => 'Resultado garantido' ) );
$out     = PageBolt_Compliance_Generate::run( 'simple', $classic, 'general', deps( rewriter( function () {
    return 'x';
} ) ) );
check( 'classic → no round', 0 === $out['rounds'] && 'Resultado garantido' === $classic['hero']['headline'] );

// Merge with the backend's report.
$merged = PageBolt_Compliance_Generate::merge_report(
    array( 'niche' => 'health', 'niche_source' => 'detected', 'changes' => array(
        array( 'id' => 'hero.headline', 'kind' => 'title', 'before' => 'Cura o diabetes', 'after' => 'Resultado garantido', 'rules' => array( 'UC-001' ), 'rounds' => 1 ),
        array( 'id' => 'hero.sub', 'kind' => 'title', 'before' => 'A', 'after' => 'B', 'rules' => array( 'UC-005' ), 'rounds' => 1 ),
    ), 'unresolved' => array( array( 'id' => 'x', 'rules' => array( 'UC-002' ), 'reason' => 'still_failing' ) ) ),
    array( 'changes' => array( array( 'id' => 'hero.headline', 'kind' => 'title', 'before' => 'Resultado garantido', 'after' => 'Apoio à rotina', 'rules' => array( 'UC-011' ), 'rounds' => 1, 'source' => 'deterministic' ) ), 'unresolved' => array(), 'rounds' => 1, 'usage' => array() )
);
$hero = $merged['changes'][0];
check( 'merge: origin is the first text', 'Cura o diabetes' === $hero['before'] && 'Apoio à rotina' === $hero['after'] );
check( 'merge: rules of both layers', array( 'UC-001', 'UC-011' ) === $hero['rules'] && 'llm+deterministic' === $hero['source'] && 2 === $hero['rounds'] );
check( 'merge: backend-only change tagged llm', 'llm' === $merged['changes'][1]['source'] );
check( 'merge: unresolved tagged by source', 'llm' === $merged['unresolved'][0]['source'] );
check( 'merge: backend fields kept', 'health' === $merged['niche'] && 'detected' === $merged['niche_source'] );
check( 'merge: no backend report', array() === PageBolt_Compliance_Generate::merge_report( null, array( 'changes' => array(), 'unresolved' => array(), 'rounds' => 0, 'usage' => array() ) )['changes'] );

echo "\n$total checks, " . ( $total - $fails ) . " passed, $fails failed\n";
exit( $fails ? 1 : 0 );
