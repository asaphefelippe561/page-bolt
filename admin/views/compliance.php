<?php
if ( ! defined( 'ABSPATH' ) ) exit;

$settings  = PageBolt_Compliance::settings();
$rules     = PageBolt_Compliance::rules();
$niches    = PageBolt_Compliance::niche_labels();
$terms     = PageBolt_Compliance_Terms::current();
$advertiser = pagebolt_advertiser();
$override  = get_option( PageBolt_Compliance_Terms::OPTION, array() );
$override  = is_array( $override ) ? $override : array();
$by_check  = array( 'deterministic' => 0, 'llm' => 0 );
$by_sev    = array( 'blocking' => 0, 'high' => 0, 'medium' => 0, 'low' => 0 );
foreach ( $rules->all() as $rule ) {
    $by_check[ $rule['check_type'] ]++;
    $by_sev[ $rule['severity'] ]++;
}
$level_labels = array(
    'fail'   => array( 'Reprova', 'Termo que, achado, reprova a regra.' ),
    'warn'   => array( 'Alerta', 'Termo que depende do contexto: vale meio ponto.' ),
    'except' => array( 'Exceções', 'Expressões que nunca contam, mesmo contendo um termo acima.' ),
);
$vocab_labels = array(
    'negations'         => 'Negações (anulam o termo que vem logo depois)',
    'result_words'      => 'Palavras de resultado (UC-012)',
    'guarantee_words'   => 'Palavras de garantia (UC-009)',
    'refund_words'      => 'Palavras de reembolso (UC-009)',
    'disclosure_words'  => 'Aviso de afiliado/publicidade (MR-002)',
    'contact_words'     => 'Contato (MR-004)',
    'identity_patterns' => 'Identificação do anunciante (MR-005)',
    'privacy_words'     => 'Privacidade (DC-001)',
    'before_after'      => 'Antes e depois (CB-004)',
    'body_words'        => 'Palavras de corpo (CB-004)',
    'decline_labels'    => 'Botões de recusa/fechar (DE-005)',
    'policy_labels'     => 'Links de política (DE-005)',
    'close_labels'      => 'Botões de fechar modal (DE-006)',
    'placeholder'       => 'Texto de preenchimento (IO-005)',
    'example_products'  => 'Produtos de exemplo dos templates (IO-005)',
    'video_hosts'       => 'Players de vídeo permitidos em iframe (IO-003)',
    'sensitive_words'   => 'Palavras sensíveis para grafia ofuscada (CS-002)',
);
?>
<div class="pagebolt-wrap pagebolt-compliance-screen">
    <?php PageBolt_Admin::render_header( 'Conformidade' ); ?>

    <div class="pagebolt-card" data-reveal>
        <h2>Checagem de conformidade com o Google Ads</h2>
        <p>Liga o score de conformidade no editor e a geração já em conformidade. Desligado, nada muda na geração nem nas páginas.</p>

        <form class="pagebolt-form" id="pagebolt-compliance-settings">
            <div class="pagebolt-compliance-switch-row">
                <label class="pagebolt-section-toggle">
                    <input type="checkbox" name="enabled" value="1" <?php checked( ! empty( $settings['enabled'] ) ); ?>>
                    <span class="pagebolt-toggle-slider"></span>
                </label>
                <span class="pagebolt-compliance-switch-label">Ativar checagem de conformidade</span>
            </div>

            <div class="pagebolt-form-grid">
                <div class="pagebolt-form-group">
                    <label for="pagebolt-compliance-niche">Nicho padrão</label>
                    <select id="pagebolt-compliance-niche" name="default_niche">
                        <?php foreach ( $niches as $value => $label ) : ?>
                            <option value="<?php echo esc_attr( $value ); ?>" <?php selected( $settings['default_niche'], $value ); ?>><?php echo esc_html( $label ); ?></option>
                        <?php endforeach; ?>
                    </select>
                    <small class="pagebolt-compliance-hint">Usado quando a página não tem nicho definido. Na importação com IA, o nicho é detectado e, na dúvida, fica o mais restrito.</small>
                </div>
            </div>

            <div class="pagebolt-form-actions">
                <button type="submit" class="pagebolt-btn pagebolt-btn-primary">Salvar</button>
            </div>
        </form>

        <div class="pagebolt-compliance-label">
            <strong><?php echo esc_html( PageBolt_Compliance::label() ); ?></strong>
            <span><?php echo esc_html( PageBolt_Compliance::DISCLAIMER ); ?></span>
            <span class="pagebolt-compliance-meta">
                <?php
                printf(
                    '%d regras: %d checadas por código, %d pela IA · %d bloqueantes, %d altas, %d médias, %d baixas',
                    count( $rules->all() ), $by_check['deterministic'], $by_check['llm'],
                    $by_sev['blocking'], $by_sev['high'], $by_sev['medium'], $by_sev['low']
                );
                ?>
            </span>
        </div>
    </div>

    <?php $pagebolt_usage = PageBolt_Compliance::usage_totals(); ?>
    <div class="pagebolt-card" data-reveal>
        <h2>Custo das avaliações</h2>
        <p>Tokens gastos pela checagem com IA neste site, por mês: avaliações no editor, reavaliação de blocos e a revisão feita na geração. O que já foi avaliado e não mudou é reaproveitado do cache, sem custo. O valor em dólar é uma estimativa pelos preços públicos do modelo padrão; a cobrança real é a do provedor.</p>
        <?php if ( ! $pagebolt_usage ) : ?>
            <p class="pagebolt-compliance-hint">Nenhuma avaliação com IA ainda.</p>
        <?php else : ?>
            <div class="pagebolt-compliance-table-wrap">
                <table class="pagebolt-compliance-table">
                    <thead><tr><th>Mês</th><th>Avaliações</th><th>Chamadas</th><th>Entrada</th><th>Em cache</th><th>Saída</th><th>Estimativa</th></tr></thead>
                    <tbody>
                    <?php foreach ( $pagebolt_usage as $pagebolt_month => $pagebolt_row ) : ?>
                        <tr>
                            <td><?php echo esc_html( $pagebolt_month ); ?></td>
                            <td><?php echo (int) $pagebolt_row['evaluations']; ?></td>
                            <td><?php echo (int) $pagebolt_row['calls']; ?></td>
                            <td><?php echo esc_html( number_format_i18n( (int) $pagebolt_row['input_tokens'] ) ); ?></td>
                            <td><?php echo esc_html( number_format_i18n( (int) $pagebolt_row['cached_tokens'] ) ); ?></td>
                            <td><?php echo esc_html( number_format_i18n( (int) $pagebolt_row['output_tokens'] ) ); ?></td>
                            <td>US$ <?php echo esc_html( number_format_i18n( PageBolt_Compliance::estimate_cost( $pagebolt_row ), 2 ) ); ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

    <div class="pagebolt-card" data-reveal>
        <h2>Dados do anunciante</h2>
        <p>Aparecem no rodapé de todas as páginas, no idioma de cada uma. O Google pede que a página de destino diga quem está por trás dela: contato, identificação e uma política de privacidade quando há tags do Google. Os links "Privacy Policy" e "Terms" dos templates v2 passam a apontar para as URLs abaixo. Com tudo em branco, nada é impresso.</p>

        <form class="pagebolt-form" id="pagebolt-compliance-advertiser">
            <div class="pagebolt-form-grid">
                <?php foreach ( PageBolt_Compliance::advertiser_fields() as $key => $field ) : ?>
                    <?php $value = isset( $advertiser[ $key ] ) ? $advertiser[ $key ] : ''; ?>
                    <div class="pagebolt-form-group<?php echo 'textarea' === $field[1] ? ' pagebolt-form-group-full' : ''; ?>">
                        <label for="pagebolt-adv-<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $field[0] ); ?></label>
                        <?php if ( 'textarea' === $field[1] ) : ?>
                            <textarea id="pagebolt-adv-<?php echo esc_attr( $key ); ?>" name="<?php echo esc_attr( $key ); ?>" rows="2" placeholder="<?php echo esc_attr( $field[2] ); ?>"><?php echo esc_textarea( $value ); ?></textarea>
                        <?php else : ?>
                            <input type="<?php echo esc_attr( $field[1] ); ?>" id="pagebolt-adv-<?php echo esc_attr( $key ); ?>" name="<?php echo esc_attr( $key ); ?>" value="<?php echo esc_attr( $value ); ?>" placeholder="<?php echo esc_attr( $field[2] ); ?>">
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
            <div class="pagebolt-form-actions">
                <button type="submit" class="pagebolt-btn pagebolt-btn-primary">Salvar dados do anunciante</button>
            </div>
        </form>
    </div>

    <div class="pagebolt-card" data-reveal>
        <h2>Testar um texto</h2>
        <p>Roda as regras determinísticas de bloco sobre um título ou descrição. Serve para conferir o efeito das listas abaixo. A avaliação com IA não roda aqui.</p>

        <form class="pagebolt-form" id="pagebolt-compliance-test">
            <div class="pagebolt-form-group pagebolt-form-group-full">
                <label for="pagebolt-compliance-test-text">Texto</label>
                <textarea id="pagebolt-compliance-test-text" name="text" rows="3" placeholder="Ex.: Perca 10 kg em 30 dias com a fórmula aprovada pela Anvisa"></textarea>
            </div>
            <div class="pagebolt-compliance-test-bar">
                <select name="niche" aria-label="Nicho">
                    <?php foreach ( $niches as $value => $label ) : ?>
                        <option value="<?php echo esc_attr( $value ); ?>" <?php selected( $settings['default_niche'], $value ); ?>><?php echo esc_html( $label ); ?></option>
                    <?php endforeach; ?>
                </select>
                <button type="submit" class="pagebolt-btn pagebolt-btn-secondary">Testar</button>
            </div>
        </form>
        <div class="pagebolt-compliance-test-results" id="pagebolt-compliance-test-results" aria-live="polite"></div>
    </div>

    <div class="pagebolt-card" data-reveal>
        <h2>Listas de termos</h2>
        <p>Um termo por linha, em português ou inglês. Acentos e maiúsculas não importam. Para regex, escreva entre barras: <code>/\d{2}% off/</code>. Salvar uma lista substitui a lista padrão dela.</p>

        <div class="pagebolt-compliance-lists">
            <?php foreach ( $terms['lists'] as $key => $list ) : ?>
                <?php $edited = isset( $override['lists'][ $key ] ); ?>
                <details class="pagebolt-compliance-list" data-group="lists" data-key="<?php echo esc_attr( $key ); ?>">
                    <summary>
                        <span class="pagebolt-compliance-list-name"><?php echo esc_html( $list['label'] ); ?></span>
                        <span class="pagebolt-compliance-list-count"><?php echo (int) ( count( $list['fail'] ) + count( $list['warn'] ) ); ?> termos</span>
                        <?php if ( $edited ) : ?><span class="pagebolt-compliance-edited">editada</span><?php endif; ?>
                    </summary>
                    <div class="pagebolt-compliance-levels">
                        <?php foreach ( $level_labels as $level => $meta ) : ?>
                            <div class="pagebolt-form-group">
                                <label><?php echo esc_html( $meta[0] ); ?></label>
                                <textarea rows="6" data-level="<?php echo esc_attr( $level ); ?>"><?php echo esc_textarea( implode( "\n", $list[ $level ] ) ); ?></textarea>
                                <small class="pagebolt-compliance-hint"><?php echo esc_html( $meta[1] ); ?></small>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <div class="pagebolt-form-actions">
                        <button type="button" class="pagebolt-btn pagebolt-btn-secondary pagebolt-compliance-reset">Restaurar padrão</button>
                        <button type="button" class="pagebolt-btn pagebolt-btn-primary pagebolt-compliance-save">Salvar lista</button>
                    </div>
                </details>
            <?php endforeach; ?>
        </div>

        <h3 class="pagebolt-compliance-subhead">Vocabulário das checagens estruturais</h3>
        <p class="pagebolt-compliance-hint">Palavras que as checagens da página inteira procuram (aviso de afiliado, privacidade, contato…). Mexa só se uma checagem estiver errando com o seu conteúdo.</p>

        <div class="pagebolt-compliance-lists">
            <?php foreach ( $vocab_labels as $key => $label ) : ?>
                <?php if ( ! isset( $terms['vocab'][ $key ] ) ) continue; ?>
                <?php $edited = isset( $override['vocab'][ $key ] ); ?>
                <details class="pagebolt-compliance-list" data-group="vocab" data-key="<?php echo esc_attr( $key ); ?>">
                    <summary>
                        <span class="pagebolt-compliance-list-name"><?php echo esc_html( $label ); ?></span>
                        <span class="pagebolt-compliance-list-count"><?php echo (int) count( $terms['vocab'][ $key ] ); ?> itens</span>
                        <?php if ( $edited ) : ?><span class="pagebolt-compliance-edited">editada</span><?php endif; ?>
                    </summary>
                    <div class="pagebolt-form-group pagebolt-form-group-full">
                        <textarea rows="6" data-level="list"><?php echo esc_textarea( implode( "\n", $terms['vocab'][ $key ] ) ); ?></textarea>
                    </div>
                    <div class="pagebolt-form-actions">
                        <button type="button" class="pagebolt-btn pagebolt-btn-secondary pagebolt-compliance-reset">Restaurar padrão</button>
                        <button type="button" class="pagebolt-btn pagebolt-btn-primary pagebolt-compliance-save">Salvar lista</button>
                    </div>
                </details>
            <?php endforeach; ?>
        </div>
    </div>
</div>
