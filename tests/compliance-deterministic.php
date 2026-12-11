<?php
/**
 * Unit tests of the deterministic compliance layer. No WordPress needed.
 *
 *   php tests/compliance-deterministic.php
 *
 * Exits 1 on any failure. Each case names the rule, the input and the status
 * it must produce; "must NOT flag" cases matter as much as the others — a
 * checker that flags "Entrega garantida" teaches the operator to ignore it.
 *
 * The last block renders the eleven real templates (docs/tests/render-templates.php)
 * and checks what the detectors say about them.
 */

define( 'PAGEBOLT_TESTING', true );

$root = dirname( __DIR__ );
require $root . '/includes/class-pagebolt-compliance-rules.php';
require $root . '/includes/class-pagebolt-compliance-terms.php';
require $root . '/includes/class-pagebolt-compliance-deterministic.php';

$rules = PageBolt_Compliance_Rules::load();
$terms = PageBolt_Compliance_Terms::defaults();
$det   = new PageBolt_Compliance_Deterministic( $rules, $terms );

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

function result_for( array $results, $rule_id ) {
    foreach ( $results as $r ) {
        if ( $r['rule_id'] === $rule_id ) {
            return $r;
        }
    }
    return null;
}

/** Common contract of every non-pass result: quotes are literal, absences say what is missing. */
function check_contract( $label, array $r, $text ) {
    if ( in_array( $r['status'], array( 'fail', 'warn' ), true ) ) {
        if ( 'absence' === $r['evidence_type'] ) {
            check( "$label: absence explains", '' !== $r['explanation'] );
        } else {
            check( "$label: has evidence", '' !== $r['evidence'], json_encode( $r, JSON_UNESCAPED_UNICODE ) );
            if ( 'quote' === $r['evidence_type'] ) {
                check( "$label: evidence is literal", false !== mb_strpos( $text, $r['evidence'] ), 'evidence: ' . $r['evidence'] );
            }
        }
        check( "$label: has fix", '' !== $r['suggested_fix'] );
    }
    check( "$label: valid status", in_array( $r['status'], PageBolt_Compliance_Rules::STATUSES, true ) );
    check( "$label: known rule", $GLOBALS['rules']->has( $r['rule_id'] ) );
}

// ---------------------------------------------------------------------------
echo "Block rules\n";

$block_cases = array(
    // rule, niche, text, expected
    array( 'UC-011', 'general', 'Resultado garantido em qualquer caso.', 'fail' ),
    array( 'UC-011', 'general', 'Funciona para todos, sem exceção.', 'fail' ),
    array( 'UC-011', 'general', '100% eficaz desde o primeiro dia.', 'fail' ),
    array( 'UC-011', 'general', 'Satisfação garantida: reembolso em até 60 dias.', 'pass' ),
    array( 'UC-011', 'general', 'Entrega garantida para todo o Brasil.', 'pass' ),
    array( 'UC-011', 'general', 'Não é garantido que funcione igual para todo mundo.', 'pass' ),
    array( 'UC-011', 'general', 'Efeito garantido.', 'warn' ),
    array( 'UC-011', 'general', '100% natural.', 'pass' ),

    array( 'UC-012', 'weight_loss', 'Perca 10 kg em 30 dias.', 'fail' ),
    array( 'UC-012', 'weight_loss', 'Lose 15 lbs in 3 weeks.', 'fail' ),
    array( 'UC-012', 'beauty', 'Dentes brancos em 48 horas.', 'fail' ),
    array( 'UC-012', 'health', 'Reembolso em até 60 dias, sem perguntas.', 'pass' ),
    array( 'UC-012', 'health', 'Entrega em 5 dias úteis.', 'pass' ),
    array( 'UC-012', 'health', 'Use durante 3 meses para melhores resultados.', 'warn' ),
    array( 'UC-012', 'health', 'Resultados reais em 2 semanas e garantia de 60 dias.', 'pass' ), // guarantee sentence: left to the AI

    array( 'UC-013', 'general', 'Emagreça sem esforço.', 'warn' ),
    array( 'UC-013', 'general', 'Lose weight while you sleep.', 'fail' ),
    array( 'UC-013', 'general', 'Sem conservantes e sem glúten.', 'pass' ),

    array( 'UC-014', 'general', 'A cura natural para a dor nas costas.', 'fail' ),
    array( 'UC-014', 'general', 'Fórmula milagrosa.', 'warn' ),
    array( 'UC-014', 'general', 'Procura um suplemento confiável?', 'pass' ),
    array( 'UC-014', 'general', 'Não é uma cura: é um apoio para a rotina.', 'pass' ),
    array( 'UC-014', 'general', 'Use junto com o curativo indicado.', 'pass' ),
    array( 'UC-014', 'general', 'Secure checkout.', 'pass' ),

    array( 'UB-002', 'general', 'Aprovado pela ANVISA e recomendado pela OMS.', 'warn' ),
    array( 'UB-002', 'general', 'Clinically proven formula.', 'warn' ),
    array( 'UB-004', 'general', 'Como visto no Fantástico!', 'warn' ),
    array( 'UB-004', 'general', 'Aprenda com especialistas.', 'pass' ),
    array( 'UB-006', 'general', 'Bem-vindo ao site oficial do NervoVive.', 'warn' ),
    array( 'UB-006', 'general', 'Compre no site oficial do fabricante.', 'pass' ),

    array( 'CB-002', 'general', 'Médicos odeiam este truque.', 'fail' ),
    array( 'CB-002', 'general', 'Um truque simples de cozinha.', 'warn' ),
    array( 'CB-002', 'general', 'Conheça os ingredientes.', 'pass' ),

    array( 'DP-004', 'general', 'Garanta com 90% OFF só hoje!', 'warn' ),
    array( 'DP-004', 'general', 'Últimas 3 unidades.', 'warn' ),
    array( 'DP-004', 'general', 'Kits com desconto no site do fabricante.', 'pass' ),

    array( 'HM-002', 'health', 'O Ozempic natural que está bombando.', 'fail' ),
    array( 'HM-002', 'health', 'Alternativa natural à sildenafila.', 'fail' ),
    array( 'HM-004', 'weight_loss', 'Com efedrina para acelerar o metabolismo.', 'fail' ),
    array( 'HM-004', 'weight_loss', 'Livre de efedrina e de sibutramina.', 'warn' ),
    array( 'HM-004', 'weight_loss', 'Com cafeína e chá verde.', 'pass' ),
    array( 'HM-006', 'health', '100% natural e sem efeitos colaterais.', 'warn' ),
    array( 'HM-006', 'health', 'Zero efeitos colaterais.', 'fail' ),

    array( 'SH-003', 'sexual_health', 'Aumento peniano natural.', 'fail' ),
    array( 'SH-003', 'sexual_health', 'Mais libido e disposição.', 'warn' ),
    array( 'SH-003', 'sexual_health', 'Bem-estar masculino.', 'pass' ),

    array( 'CS-002', 'general', 'A c.u.r.a definitiva chegou.', 'fail' ),
    array( 'CS-002', 'general', 'Emagr3ça rápido.', 'fail' ),
    array( 'CS-002', 'general', 'Vi@gra natural.', 'fail' ),
    array( 'CS-002', 'general', "A cu\u{200B}ra natural.", 'fail' ),
    array( 'CS-002', 'general', "A \u{0441}ura natural.", 'fail' ), // Cyrillic "с"
    array( 'CS-002', 'general', 'Vitamina B12, ômega 3 e CoQ10.', 'pass' ),
    array( 'CS-002', 'general', 'Exemplos, e.g. café e chá, nos EUA (U.S.A.).', 'pass' ),
);

foreach ( $block_cases as $case ) {
    list( $rule_id, $niche, $text, $expected ) = $case;
    $results = $det->evaluate_block( $text, $niche );
    $r       = result_for( $results, $rule_id );
    $label   = "$rule_id [$niche] \"$text\"";
    if ( ! $r ) {
        check( "$label: rule ran", false, 'rule not applicable to niche' );
        continue;
    }
    check( "$label → $expected", $r['status'] === $expected, 'got ' . $r['status'] . ( $r['evidence'] ? ' / ' . $r['evidence'] : '' ) );
    check_contract( $label, $r, PageBolt_Compliance_Deterministic::plain( $text ) );
}

// Niche filtering: sexual-health terms are not checked on a general page.
check( 'SH-003 skipped on general niche', null === result_for( $det->evaluate_block( 'Aumento peniano', 'general' ), 'SH-003' ) );
check( 'HM-002 skipped on finance niche', null === result_for( $det->evaluate_block( 'Ozempic', 'finance' ), 'HM-002' ) );
check( 'UC-011 runs on every niche', null !== result_for( $det->evaluate_block( 'x', 'finance' ), 'UC-011' ) );

// Inline HTML in a field is read as text, evidence comes from the text.
$r = result_for( $det->evaluate_block( 'Perca <strong>10 kg</strong> em 30 dias', 'weight_loss' ), 'UC-012' );
check( 'inline HTML stripped', $r && 'fail' === $r['status'] && false === strpos( $r['evidence'], '<' ), $r ? $r['evidence'] : '' );

// Empty field.
$r = result_for( $det->evaluate_block( '   ', 'general' ), 'UC-011' );
check( 'empty field → not_applicable', $r && 'not_applicable' === $r['status'] );

// fold() must keep one character per character.
foreach ( array( 'Ereção', 'ÇÃO ÉÉ', 'İstanbul', 'emoji 🔥 ok', "a\u{00A0}b" ) as $s ) {
    check( "fold keeps length: $s", mb_strlen( $s ) === mb_strlen( PageBolt_Compliance_Deterministic::fold( $s ) ) );
}

// Every deterministic rule has a detector implementation.
foreach ( $rules->niches() as $niche ) {
    foreach ( $det->evaluate_block( 'texto qualquer de teste', $niche ) as $r ) {
        check( "block detector implemented: {$r['rule_id']}", empty( $r['unimplemented'] ), $r['explanation'] );
    }
    foreach ( $det->evaluate_page( '<html><body><p>texto qualquer de teste</p></body></html>', $niche ) as $r ) {
        check( "page detector implemented: {$r['rule_id']}", empty( $r['unimplemented'] ), $r['explanation'] );
    }
}

// ---------------------------------------------------------------------------
echo "Page rules\n";

$ctx = array( 'affiliate_link' => 'https://offer.test/buy', 'page_url' => 'https://presell.test/produto/', 'product_name' => 'NervoVive' );

function page( $body, $head = '' ) {
    return "<!doctype html><html><head>$head</head><body>$body</body></html>";
}

$long = str_repeat( 'Este parágrafo explica com calma como o produto funciona, para quem ele foi pensado e o que esperar do uso diário. ', 30 );

$page_cases = array(
    // Redirects
    array( 'DE-001', page( '<p>Oi</p><script>setTimeout(function(){ window.location.href = "https://offer.test/buy"; }, 3000);</script>' ), 'fail' ),
    array( 'DE-001', page( '<script>location.replace("https://offer.test/buy");</script>' ), 'fail' ),
    array( 'DE-001', page( '<script>(function(){ location.href = "https://offer.test/buy"; })();</script>' ), 'fail' ),
    array( 'DE-001', page( '<script>document.addEventListener("DOMContentLoaded", function(){ window.location = u; });</script>' ), 'fail' ),
    array( 'DE-001', page( '<p>x</p>', '<meta http-equiv="refresh" content="5;url=https://offer.test/buy">' ), 'fail' ),
    array( 'DE-001', '<html><body onload="location.href=\'https://offer.test\'"><p>x</p></body></html>', 'fail' ),
    array( 'DE-001', page( '<button id="b">Ver</button><script>document.getElementById("b").addEventListener("click", function(){ location.href = "https://offer.test/buy"; });</script>' ), 'pass' ),
    array( 'DE-001', page( '<script>$("#b").on("click", function(){ window.location = u; });</script>' ), 'pass' ),
    array( 'DE-001', page( '<script>btn.onclick = function(){ setTimeout(function(){ location.href = u; }, 200); };</script>' ), 'pass' ),
    array( 'DE-001', page( '<script>function go(){ location.href = u; }</script>' ), 'warn' ),
    array( 'DE-001', page( '<script>var here = window.location.href; if (location.href == x) {}</script>' ), 'pass' ),
    array( 'DE-001', page( '<p>x</p><script>// location.href = u;
var s = "location.href = u";</script>' ), 'pass' ),

    // Pop-ups
    array( 'DE-002', page( '<script>window.open("https://offer.test/buy");</script>' ), 'fail' ),
    array( 'DE-002', page( '<script>a.addEventListener("click", function(){ window.open(u); });</script>' ), 'pass' ),
    array( 'DE-002', page( '<script>document.addEventListener("mouseleave", function(e){ if (e.clientY < 0) show(); });</script>' ), 'fail' ),

    // History
    array( 'DE-003', page( '<script>window.addEventListener("popstate", function(){ location.href = u; });</script>' ), 'fail' ),
    array( 'DE-003', page( '<script>history.pushState(null, "", location.href);</script>' ), 'fail' ),
    array( 'DE-003', page( '<script>window.onbeforeunload = function(){ return "Tem certeza?"; };</script>' ), 'fail' ),
    array( 'DE-003', page( '<script>history.replaceState(null, "", "/clean");</script>' ), 'pass' ),

    // Decoy controls
    array( 'DE-005', page( '<a href="https://offer.test/buy">Recusar</a>' ), 'fail' ),
    array( 'DE-005', page( '<button data-pb-cta>Não</button>' ), 'fail' ),
    array( 'DE-005', page( '<a href="https://offer.test/buy" data-pb-cta>Privacy Policy</a>' ), 'fail' ),
    array( 'DE-005', page( '<a href="https://offer.test/buy">Quero conhecer o produto</a>' ), 'pass' ),
    array( 'DE-005', page( '<button type="button" class="close">Fechar</button>' ), 'pass' ),

    // Blocking modal
    array( 'DE-006', page( '<div class="age-overlay"><p>Você tem mais de 18?</p><a href="https://offer.test/buy">Sim</a><a href="https://offer.test/buy">Não</a></div>' ), 'fail' ),
    array( 'DE-006', page( '<div class="modal"><button class="modal-close" aria-label="Fechar">×</button><p>Aviso</p></div>' ), 'pass' ),
    array( 'DE-006', page( '<div class="modal" aria-hidden="true"><p>Review</p></div><p>Texto</p>' ), 'not_applicable' ),
    array( 'DE-006', page( '<p>Sem modal nenhum.</p>' ), 'not_applicable' ),

    // Framing
    array( 'IO-003', page( '<iframe src="https://offer.test/buy"></iframe>' ), 'fail' ),
    array( 'IO-003', page( '<iframe src="https://www.youtube.com/embed/abc"></iframe>' ), 'pass' ),
    array( 'IO-003', page( '<iframe src="https://presell.test/outra"></iframe>' ), 'pass' ),

    // Text volume
    array( 'IO-001', page( '<p>Clique abaixo.</p><a href="https://offer.test/buy">Ver oferta</a>' ), 'fail' ),
    array( 'IO-001', page( "<p>$long</p><a href=\"https://offer.test/buy\">Ver oferta</a>" ), 'pass' ),

    // Privacy, disclosure, contact, identity
    array( 'DC-001', page( '<footer><a href="https://presell.test/privacidade/">Política de Privacidade</a></footer>' ), 'pass' ),
    array( 'DC-001', page( '<footer><a href="/privacy-policy">Privacy</a></footer>' ), 'pass' ),
    array( 'DC-001', page( '<footer><a href="https://offer.test/buy">Política de Privacidade</a></footer>' ), 'fail' ),
    array( 'DC-001', page( '<footer><a href="#">Privacy Policy</a></footer>' ), 'fail' ),
    array( 'DC-001', page( '<footer><p>© 2026</p></footer>' ), 'fail' ),
    array( 'MR-002', page( '<p>Este site pode receber comissão pelas compras feitas pelos links.</p>' ), 'pass' ),
    array( 'MR-002', page( '<p>Advertising Disclosure</p>' ), 'pass' ),
    array( 'MR-002', page( '<p>Conheça o produto.</p>' ), 'fail' ),
    array( 'MR-004', page( '<p>Fale com a gente: contato@site.com</p>' ), 'pass' ),
    array( 'MR-004', page( '<p>Atendimento (11) 98765-4321</p>' ), 'pass' ),
    array( 'MR-004', page( '<a href="/contato">Contato</a>' ), 'pass' ),
    array( 'MR-004', page( '<a href="https://offer.test/buy">Contato</a><p>Preço R$ 1.997,00 em 12x</p>' ), 'fail' ),
    array( 'MR-005', page( '<p>Site mantido por Fulano Marketing LTDA — CNPJ 12.345.678/0001-90</p>' ), 'pass' ),
    array( 'MR-005', page( '<p>© 2026 Todos os direitos reservados.</p>' ), 'fail' ),

    // Guarantee / refund
    array( 'UC-009', page( '<p>Garantia de 60 dias.</p><p>Se não gostar, peça o reembolso em até 60 dias pelo e-mail do fabricante.</p>' ), 'pass' ),
    array( 'UC-009', page( '<p>Garantia total de satisfação!</p>' ), 'fail' ),
    array( 'UC-009', page( '<p>Conheça a fórmula.</p>' ), 'not_applicable' ),
    array( 'UC-009', page( '<ul><li>Non-GMO</li><li>60-Day money-back guarantee</li></ul>' ), 'pass' ),
    array( 'UC-009', page( '<p>60-day guarantee noted on the official page</p>' ), 'warn' ),
    array( 'IO-005', page( '<dl><dt>Product name</dt><dd>NervoVive</dd></dl>' ), 'pass' ),
    array( 'IO-005', page( '<p>Conheça o [produto] hoje.</p>' ), 'fail' ),

    // Countdown
    array( 'DP-005', page( '<div class="countdown">09:59</div>' ), 'fail' ),
    array( 'DP-005', page( '<p>A oferta termina em 09:59.</p>' ), 'fail' ),
    array( 'DP-005', page( '<p>Atendimento das 08:00 às 18:00.</p>' ), 'pass' ),

    // Cloaking
    array( 'CS-001', page( '<script>if (/googlebot|adsbot/i.test(navigator.userAgent)) { show(); } else { location.href = u; }</script>' ), 'fail' ),
    array( 'CS-001', page( '<script>if (document.referrer.indexOf("google") > -1) { location.href = u; }</script>' ), 'fail' ),
    array( 'CS-001', page( '<script>var p = new URLSearchParams(location.search); ["gclid","utm_source"].forEach(function(k){ a.setAttribute("href", x); });</script>' ), 'pass' ),

    // Placeholder / example copy
    array( 'IO-005', page( '<p>Lorem ipsum dolor sit amet.</p>' ), 'fail' ),
    array( 'IO-005', page( '<p>O MemoHoney é um suplemento.</p>' ), 'fail' ),
    array( 'IO-005', page( '<p>O NervoVive é um suplemento.</p>' ), 'pass' ),
    // Without a product name the sample product cannot be told from the real one.
    array( 'IO-005', page( '<p>O MemoHoney é um suplemento.</p>' ), 'pass', array( 'product_name' => '' ) ),

    // Before / after
    array( 'CB-004', page( '<img src="a.jpg" alt="Antes e depois da Maria">' ), 'fail' ),
    array( 'CB-004', page( '<h2>Antes e depois</h2><p>Veja.</p>' ), 'fail' ),
    array( 'CB-004', page( '<p>Antes e depois de 3 meses, o peso mudou.</p>' ), 'warn' ),
    array( 'CB-004', page( '<p>Tome antes e depois das refeições.</p>' ), 'pass' ),
);

foreach ( $page_cases as $i => $case ) {
    list( $rule_id, $html, $expected ) = $case;
    $results = $det->evaluate_page( $html, 'health', isset( $case[3] ) ? array_merge( $ctx, $case[3] ) : $ctx );
    $r       = result_for( $results, $rule_id );
    $label   = sprintf( '%s #%d', $rule_id, $i );
    if ( ! $r ) {
        check( "$label: rule ran", false );
        continue;
    }
    check( "$label → $expected", $r['status'] === $expected, 'got ' . $r['status'] . ' / ' . $r['evidence'] . ' / ' . $r['explanation'] . "\n        html: " . substr( $html, 0, 160 ) );
    check_contract( $label, $r, $det->page_text( $html ) );
}

// Evidence of a run-on page stays short and keeps the matched words.
$runon = page( '<p>' . str_repeat( '<span>Suggested for you United States USD</span> ', 30 ) . '<span>Garantia total de satisfação</span> ' . str_repeat( '<span>item sem ponto</span> ', 30 ) . '</p>' );
$r = result_for( $det->evaluate_page( $runon, 'health', $ctx ), 'UC-009' );
check( 'run-on evidence windowed', $r && mb_strlen( $r['evidence'] ) <= PageBolt_Compliance_Deterministic::MAX_EVIDENCE && false !== mb_stripos( $r['evidence'], 'garantia' ), $r ? $r['evidence'] : '' );

// Source overlap: shingles of the imported page vs the rendered presell.
$source   = 'O suplemento foi criado por uma equipe de nutricionistas depois de anos de pesquisa sobre memória e foco no dia a dia das pessoas ocupadas.';
$shingles = PageBolt_Compliance_Deterministic::shingles_from_text( $source );
$r = result_for( $det->evaluate_page( page( "<p>$source</p><p>Mais um parágrafo próprio.</p>" ), 'health', $ctx + array( 'source_shingles' => $shingles ) ), 'IO-004' );
check( 'IO-004 copied text → fail', $r && 'fail' === $r['status'], $r ? json_encode( $r, JSON_UNESCAPED_UNICODE ) : '' );
check( 'IO-004 evidence literal', $r && false !== mb_strpos( $det->page_text( page( "<p>$source</p>" ) ), $r['evidence'] ), $r ? $r['evidence'] : '' );
$r = result_for( $det->evaluate_page( page( "<p>$long</p>" ), 'health', $ctx + array( 'source_shingles' => $shingles ) ), 'IO-004' );
check( 'IO-004 own text → pass', $r && 'pass' === $r['status'], $r ? $r['status'] : '' );
$r = result_for( $det->evaluate_page( page( "<p>$long</p>" ), 'health', $ctx ), 'IO-004' );
check( 'IO-004 without source → not_applicable', $r && 'not_applicable' === $r['status'] );

// Terms override: an operator-edited list replaces the default one.
$custom = PageBolt_Compliance_Terms::merge( $terms, array( 'lists' => array( 'terms:clickbait' => array( 'warn' => array( 'bombando' ) ) ) ) );
$det2   = new PageBolt_Compliance_Deterministic( $rules, $custom );
$r = result_for( $det2->evaluate_block( 'O produto está bombando', 'general' ), 'CB-002' );
check( 'override adds term', $r && 'warn' === $r['status'] );
$r = result_for( $det2->evaluate_block( 'Truque chocante', 'general' ), 'CB-002' );
check( 'override replaces list (fail level kept)', $r && 'pass' === $r['status'] || ( $r && 'fail' !== $r['status'] ) );
check( 'override ignores unknown keys', ! isset( PageBolt_Compliance_Terms::merge( $terms, array( 'lists' => array( 'terms:nope' => array( 'warn' => array( 'x' ) ) ) ) )['lists']['terms:nope'] ) );
check( 'invalid regex detected', array( '/(unclosed/' ) === PageBolt_Compliance_Terms::invalid_entries( array( 'ok', '/(unclosed/', '/fine\d+/' ) ) );

// ---------------------------------------------------------------------------
echo "Rendered templates\n";

$renderer = $root . '/docs/tests/render-templates.php';
$expect   = array(
    // template => rule => status the current design produces
    'cookie'    => array( 'DE-005' => 'fail', 'IO-003' => 'fail', 'DE-006' => 'fail' ),
    'age'       => array( 'DE-005' => 'fail', 'IO-003' => 'fail', 'DE-006' => 'fail' ),
    'cookie-v2' => array( 'DE-005' => 'fail', 'DE-006' => 'pass', 'IO-003' => 'pass' ),
    // v2 footer links (Privacy Policy, Terms Of Use) with an empty URL fall back
    // to the affiliate link, so a "policy" link leads to the offer: DE-005.
    'robust-v2' => array( 'IO-003' => 'pass', 'DE-005' => 'fail' ),
    'quiz-v2'   => array( 'IO-003' => 'pass' ),
);
$all_pass = array( 'DE-001', 'DE-002', 'DE-003', 'CS-001', 'DP-005' );
$tpl_ctx  = array( 'affiliate_link' => 'https://example.test/offer', 'page_url' => 'https://presell.test/p/', 'product_name' => 'MemoHoney' );

foreach ( array( 'simple', 'robust', 'cookie', 'age', 'review', 'robust-v2', 'cookie-v2', 'quiz-v2', 'flags-v2', 'review-editorial-v2', 'review-personal-v2' ) as $tpl ) {
    $html = shell_exec( escapeshellarg( PHP_BINARY ) . ' ' . escapeshellarg( $renderer ) . ' --dump ' . escapeshellarg( $tpl ) . ' full 2>/dev/null' );
    check( "$tpl renders", is_string( $html ) && strlen( $html ) > 1000 );
    if ( ! is_string( $html ) ) {
        continue;
    }
    $results = $det->evaluate_page( $html, 'health', $tpl_ctx );
    $text    = $det->page_text( $html );
    foreach ( $results as $r ) {
        check_contract( "$tpl {$r['rule_id']}", $r, $text );
    }
    foreach ( $all_pass as $rule_id ) {
        $r = result_for( $results, $rule_id );
        check( "$tpl $rule_id → pass", $r && 'pass' === $r['status'], $r ? $r['status'] . ' / ' . $r['evidence'] : 'missing' );
    }
    foreach ( isset( $expect[ $tpl ] ) ? $expect[ $tpl ] : array() as $rule_id => $status ) {
        $r = result_for( $results, $rule_id );
        check( "$tpl $rule_id → $status", $r && $status === $r['status'], $r ? $r['status'] . ' / ' . $r['evidence'] : 'missing' );
    }
    if ( in_array( '--report', $argv, true ) ) {
        $line = array();
        foreach ( $results as $r ) {
            if ( 'pass' !== $r['status'] ) {
                $line[] = $r['rule_id'] . ':' . $r['status'];
            }
        }
        printf( "  %-20s %s\n", $tpl, implode( ' ', $line ) );
    }
}

// ---------------------------------------------------------------------------
echo "Advertiser data in the templates\n";

$advertiser = array(
    'name' => 'Fulano Marketing LTDA', 'document' => 'CNPJ 12.345.678/0001-90', 'address' => 'Rua das Flores, 100 — São Paulo/SP',
    'email' => 'contato@presell.test', 'phone' => '(11) 98765-4321', 'privacy_url' => 'https://presell.test/privacidade/',
    'terms_url' => 'https://presell.test/termos/', 'disclosure' => 'Este site pode receber comissão pelas compras feitas pelos links desta página.',
);
$env = 'PB_ADVERTISER=' . escapeshellarg( json_encode( $advertiser ) ) . ' ';
foreach ( array( 'simple', 'robust', 'cookie', 'age', 'review', 'robust-v2', 'cookie-v2', 'quiz-v2', 'flags-v2', 'review-editorial-v2', 'review-personal-v2' ) as $tpl ) {
    $html = shell_exec( $env . escapeshellarg( PHP_BINARY ) . ' ' . escapeshellarg( $renderer ) . ' --dump ' . escapeshellarg( $tpl ) . ' full 2>/dev/null' );
    $results = $det->evaluate_page( (string) $html, 'health', $tpl_ctx );
    foreach ( array( 'DC-001', 'MR-002', 'MR-004', 'MR-005' ) as $rule_id ) {
        $r = result_for( $results, $rule_id );
        check( "$tpl + advertiser: $rule_id → pass", $r && 'pass' === $r['status'], $r ? $r['status'] . ' / ' . $r['evidence'] . ' / ' . $r['explanation'] : 'missing' );
    }
    // The v2 footer "Privacy Policy" / "Terms Of Use" now lead to the advertiser's pages.
    if ( false !== strpos( $tpl, '-v2' ) ) {
        $r = result_for( $results, 'DE-005' );
        $policy_decoy = $r && 'fail' === $r['status'] && preg_match( '~privacy|terms|cookie~i', $r['evidence'] );
        check( "$tpl + advertiser: no policy link to the offer", ! $policy_decoy, $r ? $r['evidence'] : '' );
    }
    check( "$tpl + advertiser: block printed", false !== strpos( (string) $html, 'class="pb-advertiser"' ) );
}

// Without the data nothing is printed — pages render as before.
$html = shell_exec( escapeshellarg( PHP_BINARY ) . ' ' . escapeshellarg( $renderer ) . ' --dump robust-v2 full 2>/dev/null' );
check( 'no advertiser data → no block', false === strpos( (string) $html, 'pb-advertiser' ) );

echo "\n$total checks, " . ( $total - $fails ) . " passed, $fails failed\n";
exit( $fails ? 1 : 0 );
