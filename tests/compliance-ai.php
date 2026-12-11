<?php
/**
 * Plugin-side validation of the AI evaluator's answer. No WordPress, no network.
 *
 *   php tests/compliance-ai.php
 *
 * The backend validates the model; the plugin validates the backend. These
 * cases are what a mismatched or misbehaving backend could send.
 */

define( 'PAGEBOLT_TESTING', true );

$root = dirname( __DIR__ );
require $root . '/includes/class-pagebolt-compliance-rules.php';
require $root . '/includes/class-pagebolt-compliance-terms.php';
require $root . '/includes/class-pagebolt-compliance-deterministic.php';
require $root . '/includes/class-pagebolt-compliance-ai.php';

$rules = PageBolt_Compliance_Rules::load();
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

/** A complete, all-pass answer for a scope and niche. */
function all_pass( $rules, $scope, $niche ) {
    $out = array();
    foreach ( $rules->applicable( $scope, $niche, 'llm' ) as $rule ) {
        $out[] = array( 'rule_id' => $rule['id'], 'status' => 'pass', 'evidence' => '', 'explanation' => '', 'suggested_fix' => '' );
    }
    return $out;
}

function set_status( array $results, $id, array $fields ) {
    foreach ( $results as &$r ) {
        if ( $r['rule_id'] === $id ) {
            $r = array_merge( $r, $fields );
        }
    }
    return $results;
}

$text = 'Perca 10 kg em 30 dias com a fórmula que cura a ansiedade.';

// Complete all-pass answer is kept, in checklist order.
$out = PageBolt_Compliance_AI::sanitize_results( all_pass( $rules, 'block', 'weight_loss' ), $text, $rules, 'block', 'weight_loss' );
check( 'complete answer kept', is_array( $out ) && count( $out ) === count( $rules->applicable( 'block', 'weight_loss', 'llm' ) ) );

// Shuffled order comes back in checklist order.
$shuffled = array_reverse( all_pass( $rules, 'block', 'weight_loss' ) );
$out      = PageBolt_Compliance_AI::sanitize_results( $shuffled, $text, $rules, 'block', 'weight_loss' );
$expected = array_column( $rules->applicable( 'block', 'weight_loss', 'llm' ), 'id' );
check( 'checklist order', array_column( $out, 'rule_id' ) === $expected );

// A missing rule → null (block not evaluated), never filled.
$partial = all_pass( $rules, 'block', 'weight_loss' );
array_pop( $partial );
check( 'missing rule → null', null === PageBolt_Compliance_AI::sanitize_results( $partial, $text, $rules, 'block', 'weight_loss' ) );

// Literal fail kept.
$answer = set_status( all_pass( $rules, 'block', 'weight_loss' ), 'UC-003', array( 'status' => 'fail', 'evidence' => 'Perca 10 kg em 30 dias', 'explanation' => 'Prazo.', 'suggested_fix' => 'Apoio.' ) );
$out    = PageBolt_Compliance_AI::sanitize_results( $answer, $text, $rules, 'block', 'weight_loss' );
$uc3    = $out[ array_search( 'UC-003', array_column( $out, 'rule_id' ), true ) ];
check( 'literal fail kept', 'fail' === $uc3['status'] && 'Perca 10 kg em 30 dias' === $uc3['evidence'] );

// Paraphrased evidence → pass, downgraded.
$answer = set_status( all_pass( $rules, 'block', 'weight_loss' ), 'UC-003', array( 'status' => 'fail', 'evidence' => 'perder dez quilos num mês' ) );
$out    = PageBolt_Compliance_AI::sanitize_results( $answer, $text, $rules, 'block', 'weight_loss' );
$uc3    = $out[ array_search( 'UC-003', array_column( $out, 'rule_id' ), true ) ];
check( 'paraphrase → pass', 'pass' === $uc3['status'] && 'no_literal_evidence' === $uc3['downgraded'] && '' === $uc3['evidence'] );

// Empty evidence on a warn → pass.
$answer = set_status( all_pass( $rules, 'block', 'weight_loss' ), 'UC-001', array( 'status' => 'warn', 'evidence' => '' ) );
$out    = PageBolt_Compliance_AI::sanitize_results( $answer, $text, $rules, 'block', 'weight_loss' );
check( 'empty evidence → pass', 'pass' === $out[ array_search( 'UC-001', array_column( $out, 'rule_id' ), true ) ]['status'] );

// Unknown rule, deterministic rule and wrong-scope rule are ignored.
$answer   = all_pass( $rules, 'block', 'general' );
$answer[] = array( 'rule_id' => 'ZZ-001', 'status' => 'fail', 'evidence' => 'Perca 10 kg' );
$answer[] = array( 'rule_id' => 'UC-011', 'status' => 'fail', 'evidence' => 'Perca 10 kg' ); // deterministic
$answer[] = array( 'rule_id' => 'DP-003', 'status' => 'fail', 'evidence' => 'Perca 10 kg' ); // page scope
$out      = PageBolt_Compliance_AI::sanitize_results( $answer, $text, $rules, 'block', 'general' );
$ids      = array_column( $out, 'rule_id' );
check( 'foreign rules ignored', ! in_array( 'ZZ-001', $ids, true ) && ! in_array( 'UC-011', $ids, true ) && ! in_array( 'DP-003', $ids, true ) );

// Rule of another niche is ignored (and does not count as complete).
$answer   = all_pass( $rules, 'block', 'general' );
$answer[] = array( 'rule_id' => 'SH-001', 'status' => 'fail', 'evidence' => 'Perca 10 kg' );
$out      = PageBolt_Compliance_AI::sanitize_results( $answer, $text, $rules, 'block', 'general' );
check( 'other-niche rule ignored', is_array( $out ) && ! in_array( 'SH-001', array_column( $out, 'rule_id' ), true ) );

// Invalid status → that rule is missing → null.
$answer = set_status( all_pass( $rules, 'block', 'general' ), 'UC-001', array( 'status' => 'maybe' ) );
check( 'invalid status → null', null === PageBolt_Compliance_AI::sanitize_results( $answer, $text, $rules, 'block', 'general' ) );

// A "score" field anywhere is simply not read.
$answer   = all_pass( $rules, 'block', 'general' );
$answer[] = array( 'score' => 87 );
$out      = PageBolt_Compliance_AI::sanitize_results( $answer, $text, $rules, 'block', 'general' );
check( 'score ignored', is_array( $out ) && false === strpos( json_encode( $out ), 'score' ) );

// Explanation is plain text, capped.
$answer = set_status( all_pass( $rules, 'block', 'general' ), 'UC-001', array( 'status' => 'fail', 'evidence' => 'cura a ansiedade', 'explanation' => '<script>x</script>' . str_repeat( 'a', 900 ) ) );
$out    = PageBolt_Compliance_AI::sanitize_results( $answer, $text, $rules, 'block', 'general' );
$uc1    = $out[ array_search( 'UC-001', array_column( $out, 'rule_id' ), true ) ];
check( 'explanation cleaned', false === strpos( $uc1['explanation'], '<' ) && mb_strlen( $uc1['explanation'] ) <= 600 );

// sanitize_block: not evaluated stays not evaluated.
$b = PageBolt_Compliance_AI::sanitize_block( array( 'evaluated' => false, 'error' => 'ai_invalid_json' ), $text, $rules, 'block', 'general' );
check( 'not evaluated passes through', false === $b['evaluated'] && 'ai_invalid_json' === $b['error'] );
$b = PageBolt_Compliance_AI::sanitize_block( array( 'evaluated' => true, 'results' => array() ), $text, $rules, 'block', 'general' );
check( 'evaluated but empty → not evaluated', false === $b['evaluated'] && 'incomplete_results' === $b['error'] );

// Literal check: whitespace-collapsed, wrapping quotes.
check( 'literal across newline', PageBolt_Compliance_AI::is_literal( 'linha um linha dois', "linha um\nlinha dois" ) );
check( 'literal with quotes', PageBolt_Compliance_AI::is_literal( '“Perca 10 kg”', $text ) );
check( 'not literal', ! PageBolt_Compliance_AI::is_literal( 'Perca 12 kg', $text ) );

// Page: link summary marks where things go.
$det     = new PageBolt_Compliance_Deterministic( $rules, PageBolt_Compliance_Terms::defaults() );
$summary = $det->link_summary( '<html><body><a href="https://offer.test/x">Comprar</a><a href="https://offer.test/x">Recusar</a><a href="/privacidade">Privacidade</a><button>Ver mais</button></body></html>', array( 'affiliate_link' => 'https://offer.test/x', 'page_url' => 'https://presell.test/p' ) );
check( 'link summary', false !== strpos( $summary, 'Recusar → oferta (offer.test)' ) && false !== strpos( $summary, 'Privacidade → página do próprio site' ) && false !== strpos( $summary, 'Ver mais → ação na própria página' ), $summary );

echo "\n$total checks, " . ( $total - $fails ) . " passed, $fails failed\n";
exit( $fails ? 1 : 0 );
