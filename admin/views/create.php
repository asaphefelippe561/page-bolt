<?php
if ( ! defined( 'ABSPATH' ) ) exit;
?>
<div class="pagebolt-wrap">
    <?php PageBolt_Admin::render_header( 'Criar Página' ); ?>

    <div class="pagebolt-create-wizard">
        <div class="pagebolt-steps-bar">
            <div class="pagebolt-step active" data-step="1">
                <span class="pagebolt-step-number">1</span>
                <span class="pagebolt-step-label">Template</span>
            </div>
            <div class="pagebolt-step" data-step="2">
                <span class="pagebolt-step-number">2</span>
                <span class="pagebolt-step-label">Info da Oferta</span>
            </div>
            <div class="pagebolt-step" data-step="3">
                <span class="pagebolt-step-number">3</span>
                <span class="pagebolt-step-label">Conteúdo</span>
            </div>
            <div class="pagebolt-step" data-step="4">
                <span class="pagebolt-step-number">4</span>
                <span class="pagebolt-step-label">Publicar</span>
            </div>
        </div>

        <!-- Step 1: Choose Template -->
        <div class="pagebolt-step-content active" data-step="1">
            <h2>Escolha um template</h2>
            <p>Selecione o tipo de página que deseja criar.</p>

            <div class="pagebolt-templates-grid">
                <?php foreach ( PageBolt_Admin::templates_catalog() as $key => $template ) : ?>
                    <div class="pagebolt-template-card" data-template="<?php echo esc_attr( $key ); ?>">
                        <div class="pagebolt-template-preview">
                            <div class="pagebolt-template-icon"><?php echo PageBolt_Admin::icon( $template['icon'], 22 ); ?></div>
                        </div>
                        <h3><?php echo esc_html( $template['name'] ); ?></h3>
                        <p><?php echo esc_html( $template['description'] ); ?></p>
                        <button type="button" class="pagebolt-btn pagebolt-btn-primary pagebolt-select-template">Usar este template</button>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Step 2: Offer Info -->
        <div class="pagebolt-step-content" data-step="2">
            <h2>Informações da oferta</h2>
            <p>Insira os detalhes do produto e seu link de afiliado.</p>

            <?php if ( PageBolt_License::can_use_premium() ) : ?>
            <div class="pagebolt-ai-import" data-state="idle">
                <div class="pagebolt-ai-import-header">
                    <span class="pagebolt-ai-import-icon"><?php echo PageBolt_Admin::icon( 'sparkles', 21 ); ?></span>
                    <div>
                        <h3>Importar com IA</h3>
                        <p>Cole o conteúdo da página da oferta e a IA escreve a copy, traz as imagens e monta tudo. Você revisa antes de publicar.</p>
                    </div>
                </div>

                <div class="pagebolt-ai-tabs">
                    <button type="button" class="pagebolt-ai-tab is-active" data-tab="paste">Colar conteúdo da página</button>
                    <button type="button" class="pagebolt-ai-tab" data-tab="url">Importar por link</button>
                </div>

                <div class="pagebolt-ai-tab-panel is-active" data-tab="paste">
                    <div class="pagebolt-ai-paste-block" id="pagebolt-ai-paste-block">
                        <div class="pagebolt-ai-paste-header">
                            <p class="pagebolt-ai-paste-hint">Abra a página da oferta, copie tudo (<kbd>Ctrl+A</kbd> → <kbd>Ctrl+C</kbd>) e cole aqui.</p>
                            <button type="button" class="pagebolt-ai-help-btn" id="pagebolt-ai-help-btn">Como fazer?</button>
                        </div>
                        <div class="pagebolt-ai-paste-area" id="pagebolt-ai-paste-area" contenteditable="true" data-placeholder="Cole aqui o conteúdo da página (Ctrl+V)…"></div>
                        <div class="pagebolt-ai-paste-actions">
                            <span class="pagebolt-ai-paste-status" id="pagebolt-ai-paste-status"></span>
                            <button type="button" class="pagebolt-btn pagebolt-btn-secondary pagebolt-btn-sm" id="pagebolt-ai-paste-clear">Limpar</button>
                        </div>
                    </div>
                </div>

                <div class="pagebolt-ai-tab-panel" data-tab="url">
                    <div class="pagebolt-ai-import-fields">
                        <input type="url" id="pagebolt-ai-source-url" placeholder="https://link-da-oferta.com/...">
                    </div>
                    <p class="pagebolt-ai-url-hint">A IA acessa a página automaticamente. Não funciona com páginas que exigem VPN — nesse caso, use a aba "Colar conteúdo".</p>
                </div>

                <div class="pagebolt-ai-generate-bar">
                    <button type="button" class="pagebolt-btn pagebolt-btn-primary" id="pagebolt-ai-import-btn">Gerar tudo com IA</button>
                    <button type="button" class="pagebolt-btn pagebolt-btn-secondary" id="pagebolt-ai-cancel-btn" style="display:none">Cancelar</button>
                </div>

                <div class="pagebolt-ai-options">
                    <label><input type="checkbox" class="pagebolt-ai-part" value="copy" checked> Textos</label>
                    <label><input type="checkbox" class="pagebolt-ai-part" value="images" checked> Imagens</label>
                    <label><input type="checkbox" class="pagebolt-ai-part" value="colors" checked> Cores</label>
                    <span class="pagebolt-ai-options-hint">Desmarque o que quiser preencher você mesmo.</span>
                </div>

                <p class="pagebolt-ai-status" id="pagebolt-ai-status" style="display:none"></p>

                <div class="pagebolt-ai-log-bar">
                    <button type="button" class="pagebolt-ai-log-toggle" id="pagebolt-ai-log-toggle" style="display:none">Ver etapas</button>
                    <button type="button" class="pagebolt-ai-log-toggle" id="pagebolt-ai-log-copy" style="display:none">Copiar log</button>
                    <span class="pagebolt-ai-job-id" id="pagebolt-ai-job-id" style="display:none"></span>
                </div>
                <div class="pagebolt-ai-log" id="pagebolt-ai-log" style="display:none"></div>

                <p class="pagebolt-ai-quota" id="pagebolt-ai-quota"></p>
                <p class="pagebolt-ai-note">A geração leva cerca de um minuto. O conteúdo é adaptado da página original — revise os preços e as afirmações antes de publicar.</p>
            </div>

            <!-- Help modal: how to copy & paste -->
            <div class="pagebolt-modal-overlay" id="pagebolt-ai-help-modal" hidden>
                <div class="pagebolt-modal">
                    <div class="pagebolt-modal-header">
                        <h3>Como copiar o conteúdo da página</h3>
                        <button type="button" class="pagebolt-modal-close" id="pagebolt-ai-help-close">&times;</button>
                    </div>
                    <div class="pagebolt-modal-body">
                        <ol class="pagebolt-help-steps">
                            <li>
                                <strong>Abra a página da oferta</strong>
                                <span>Acesse a página do produto no navegador. Se for restrita ao país, conecte a VPN antes.</span>
                            </li>
                            <li>
                                <strong>Selecione tudo</strong>
                                <span>Pressione <kbd>Ctrl+A</kbd> (ou <kbd>Cmd+A</kbd> no Mac) para selecionar todo o conteúdo.</span>
                            </li>
                            <li>
                                <strong>Copie</strong>
                                <span>Pressione <kbd>Ctrl+C</kbd> (ou <kbd>Cmd+C</kbd> no Mac).</span>
                            </li>
                            <li>
                                <strong>Cole aqui</strong>
                                <span>Clique na área de colagem e pressione <kbd>Ctrl+V</kbd> (ou <kbd>Cmd+V</kbd>). As imagens e a estrutura do texto são preservadas.</span>
                            </li>
                            <li>
                                <strong>Clique "Gerar tudo com IA"</strong>
                                <span>A IA lê o conteúdo, escreve a copy no idioma certo e importa as imagens.</span>
                            </li>
                        </ol>
                    </div>
                </div>
            </div>
            <?php endif; ?>


            <form class="pagebolt-form" id="pagebolt-offer-form">
                <div class="pagebolt-form-highlight">
                    <label for="pagebolt-affiliate-link">Cole seu link de afiliado</label>
                    <input type="url" id="pagebolt-affiliate-link" name="affiliate_link" placeholder="https://your-affiliate-link.com/..." required>
                </div>

                <div class="pagebolt-form-grid">
                    <div class="pagebolt-form-group">
                        <label for="pagebolt-product-name">Nome do produto</label>
                        <input type="text" id="pagebolt-product-name" name="product_name" placeholder="e.g. Keto Burn Pro" required>
                    </div>

                    <div class="pagebolt-form-group">
                        <label for="pagebolt-product-url">URL oficial do produto <span class="pagebolt-optional">(opcional)</span></label>
                        <input type="url" id="pagebolt-product-url" name="product_url" placeholder="https://official-product-page.com">
                    </div>

                    <div class="pagebolt-form-group">
                        <label for="pagebolt-country">País</label>
                        <select id="pagebolt-country" name="country">
                            <option value="US">Estados Unidos</option>
                            <option value="GB">Reino Unido</option>
                            <option value="CA">Canadá</option>
                            <option value="AU">Austrália</option>
                            <option value="BR">Brasil</option>
                            <option value="MX">México</option>
                            <option value="ES">Espanha</option>
                            <option value="AR">Argentina</option>
                            <option value="CO">Colômbia</option>
                            <option value="CL">Chile</option>
                            <option value="PT">Portugal</option>
                            <option value="DE">Alemanha</option>
                            <option value="FR">França</option>
                            <option value="IT">Itália</option>
                        </select>
                    </div>

                    <div class="pagebolt-form-group">
                        <label>Idioma <span class="pagebolt-optional">(detectado automaticamente)</span></label>
                        <div class="pagebolt-detected-field">
                            <span id="pagebolt-language-label">Será detectado na geração</span>
                            <input type="hidden" id="pagebolt-language" name="language" value="">
                        </div>
                    </div>

                    <?php if ( PageBolt_Compliance::enabled() ) : ?>
                    <div class="pagebolt-form-group">
                        <label for="pagebolt-niche">Nicho <span class="pagebolt-optional">(conformidade)</span></label>
                        <select id="pagebolt-niche" name="niche">
                            <option value="">Padrão (<?php echo esc_html( PageBolt_Compliance::niche_labels()[ PageBolt_Compliance::settings()['default_niche'] ] ); ?>)</option>
                            <?php foreach ( PageBolt_Compliance::niche_labels() as $pagebolt_niche => $pagebolt_niche_label ) : ?>
                                <option value="<?php echo esc_attr( $pagebolt_niche ); ?>"><?php echo esc_html( $pagebolt_niche_label ); ?></option>
                            <?php endforeach; ?>
                        </select>
                        <span class="pagebolt-field-hint">Define quais regras do checklist se aplicam. Saúde sexual e emagrecimento são os mais restritos.</span>
                    </div>
                    <?php endif; ?>

                    <div class="pagebolt-form-group">
                        <label for="pagebolt-brand-name">Nome da marca / site</label>
                        <input type="text" id="pagebolt-brand-name" name="brand_name" placeholder="e.g. HealthReviews">
                    </div>

                    <div class="pagebolt-form-group">
                        <label for="pagebolt-brand-logo">Logo <span class="pagebolt-optional">(opcional)</span></label>
                        <div class="pagebolt-upload-field">
                            <input type="hidden" id="pagebolt-brand-logo" name="brand_logo" value="">
                            <button type="button" class="pagebolt-btn pagebolt-btn-secondary pagebolt-upload-btn" data-target="pagebolt-brand-logo">Enviar logo</button>
                            <span class="pagebolt-upload-preview" id="pagebolt-brand-logo-preview"></span>
                        </div>
                    </div>

                    <div class="pagebolt-form-group">
                        <label for="pagebolt-favicon">Favicon <span class="pagebolt-optional">(opcional)</span></label>
                        <div class="pagebolt-upload-field">
                            <input type="hidden" id="pagebolt-favicon" name="favicon" value="">
                            <button type="button" class="pagebolt-btn pagebolt-btn-secondary pagebolt-upload-btn" data-target="pagebolt-favicon">Enviar favicon</button>
                            <span class="pagebolt-upload-preview" id="pagebolt-favicon-preview"></span>
                        </div>
                        <span class="pagebolt-field-hint">Ícone da aba do navegador. Na importação com IA, o ícone do site de origem entra aqui sozinho. Sem ele, a logo é usada.</span>
                    </div>

                    <div class="pagebolt-form-group">
                        <label for="pagebolt-color-button">Botões e destaques</label>
                        <input type="color" id="pagebolt-color-button" name="color_button" value="#16a34a">
                        <span class="pagebolt-field-hint">Usada nos botões, ícones, selos e títulos de destaque.</span>
                    </div>

                    <div class="pagebolt-form-group">
                        <label for="pagebolt-color-background">Fundo da página</label>
                        <input type="color" id="pagebolt-color-background" name="color_background" value="#ffffff">
                    </div>

                    <div class="pagebolt-form-group">
                        <label for="pagebolt-color-text">Cor do texto</label>
                        <input type="color" id="pagebolt-color-text" name="color_text" value="#272727">
                    </div>

                    <div class="pagebolt-form-group">
                        <label for="pagebolt-color-button-text">Texto do botão</label>
                        <input type="color" id="pagebolt-color-button-text" name="color_button_text" value="#ffffff">
                    </div>

                    <?php
                    // Ready-made palettes: one click fills the four colour fields above.
                    // Order: button, button text, background, text.
                    $pagebolt_palettes = array(
                        'Verde'    => array( '#16a34a', '#ffffff', '#ffffff', '#272727' ),
                        'Azul'     => array( '#2563eb', '#ffffff', '#ffffff', '#1e293b' ),
                        'Vermelho' => array( '#dc2626', '#ffffff', '#ffffff', '#1f2937' ),
                        'Laranja'  => array( '#ea580c', '#ffffff', '#fffaf5', '#292524' ),
                        'Amarelo'  => array( '#facc15', '#1c1917', '#fffdf5', '#1c1917' ),
                        'Roxo'     => array( '#7c3aed', '#ffffff', '#faf8ff', '#1e1b2e' ),
                        'Rosa'     => array( '#db2777', '#ffffff', '#fff7fa', '#2a1520' ),
                        'Turquesa' => array( '#0d9488', '#ffffff', '#f5fbfa', '#1f2a29' ),
                        'Preto'    => array( '#18181b', '#ffffff', '#ffffff', '#18181b' ),
                        'Escuro'   => array( '#22c55e', '#0a0a0a', '#0f172a', '#e2e8f0' ),
                    );
                    ?>
                    <div class="pagebolt-form-group pagebolt-form-group-full pagebolt-palettes">
                        <div>
                            <button type="button" class="pagebolt-btn pagebolt-btn-secondary" id="pagebolt-palettes-toggle" aria-expanded="false" aria-controls="pagebolt-palettes-list">Usar cor pré-definida</button>
                        </div>
                        <div class="pagebolt-palettes-list" id="pagebolt-palettes-list" hidden>
                            <?php foreach ( $pagebolt_palettes as $pagebolt_name => $pagebolt_c ) : ?>
                                <button type="button" class="pagebolt-palette"
                                    data-button="<?php echo esc_attr( $pagebolt_c[0] ); ?>"
                                    data-button-text="<?php echo esc_attr( $pagebolt_c[1] ); ?>"
                                    data-background="<?php echo esc_attr( $pagebolt_c[2] ); ?>"
                                    data-text="<?php echo esc_attr( $pagebolt_c[3] ); ?>">
                                    <span class="pagebolt-palette-preview" style="background:<?php echo esc_attr( $pagebolt_c[2] ); ?>">
                                        <span class="pagebolt-palette-line" style="background:<?php echo esc_attr( $pagebolt_c[3] ); ?>"></span>
                                        <span class="pagebolt-palette-line pagebolt-palette-line-short" style="background:<?php echo esc_attr( $pagebolt_c[3] ); ?>"></span>
                                        <span class="pagebolt-palette-cta" style="background:<?php echo esc_attr( $pagebolt_c[0] ); ?>;color:<?php echo esc_attr( $pagebolt_c[1] ); ?>">Aa</span>
                                    </span>
                                    <span class="pagebolt-palette-name"><?php echo esc_html( $pagebolt_name ); ?></span>
                                </button>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>

                <div class="pagebolt-form-actions">
                    <button type="button" class="pagebolt-btn pagebolt-btn-secondary pagebolt-prev-step">Voltar</button>
                    <button type="button" class="pagebolt-btn pagebolt-btn-primary pagebolt-next-step">Avançar</button>
                </div>
            </form>
        </div>

        <!-- Step 3: Content -->
        <div class="pagebolt-step-content" data-step="3">
            <h2>Conteúdo &amp; revisão</h2>
            <p>Preencha ou edite o conteúdo da sua página.</p>

            <?php // Shown by pagebolt-ai-import.js after a failed import, so the sample copy below is never mistaken for generated copy. ?>
            <div id="pagebolt-ai-failed-notice" class="pagebolt-ai-failed-notice" role="alert" style="display:none;">
                <strong>A importação com IA não foi concluída.</strong>
                Os campos abaixo mostram o conteúdo de exemplo do template, não o da sua oferta.
                <span class="pagebolt-ai-failed-reason"></span>
                <span class="pagebolt-ai-failed-retry">Volte ao passo 2 e tente importar de novo, ou edite os campos à mão.</span>
            </div>

            <?php if ( PageBolt_Compliance::enabled() ) : ?>
            <div class="pagebolt-compliance-bar" id="pagebolt-compliance-bar" data-state="idle">
                <div class="pagebolt-compliance-bar-head">
                    <div class="pagebolt-compliance-bar-title">
                        <strong><?php echo esc_html( PageBolt_Compliance::label() ); ?></strong>
                        <span><?php echo esc_html( PageBolt_Compliance::DISCLAIMER ); ?></span>
                    </div>
                    <button type="button" class="pagebolt-cbadge pagebolt-cbadge-page" id="pagebolt-compliance-page-badge" aria-expanded="false" aria-controls="pagebolt-compliance-page-panel" hidden></button>
                    <button type="button" class="pagebolt-btn pagebolt-btn-secondary" id="pagebolt-compliance-run">Avaliar conformidade</button>
                </div>
                <p class="pagebolt-compliance-bar-status" id="pagebolt-compliance-status" aria-live="polite">Avalie para ver o score de cada título e descrição e o da página inteira. Nada é salvo: a avaliação usa o que está na tela.</p>
                <div class="pagebolt-cpanel" id="pagebolt-compliance-page-panel" hidden></div>
                <div class="pagebolt-cchanges" id="pagebolt-compliance-changes" hidden></div>
            </div>
            <?php endif; ?>

            <div id="pagebolt-content-fields">
                <!-- Fields are dynamically injected by JS based on template type -->
            </div>

            <div class="pagebolt-form-actions">
                <button type="button" class="pagebolt-btn pagebolt-btn-secondary pagebolt-prev-step">Voltar</button>
                <button type="button" class="pagebolt-btn pagebolt-btn-primary pagebolt-next-step">Avançar</button>
            </div>
        </div>

        <!-- Step 4: Publish -->
        <div class="pagebolt-step-content" data-step="4">
            <h2>Revisar &amp; publicar</h2>

            <div class="pagebolt-form-grid">
                <div class="pagebolt-form-group pagebolt-form-group-full">
                    <label for="pagebolt-slug">Slug da URL</label>
                    <div class="pagebolt-slug-field">
                        <span class="pagebolt-slug-prefix"><?php echo esc_html( home_url( '/' ) ); ?></span>
                        <input type="text" id="pagebolt-slug" name="slug" placeholder="my-product-review">
                    </div>
                </div>

                <div class="pagebolt-form-group pagebolt-form-group-full">
                    <label>Texto do CTA</label>
                    <input type="text" id="pagebolt-cta-text" name="cta_text" placeholder="e.g. Get It Now, Buy Now, Learn More">
                </div>

                <div class="pagebolt-form-group pagebolt-form-group-full">
                    <label>Imagem principal <span class="pagebolt-optional">(opcional)</span></label>
                    <div class="pagebolt-upload-field">
                        <input type="hidden" id="pagebolt-main-image" name="main_image" value="">
                        <button type="button" class="pagebolt-btn pagebolt-btn-secondary pagebolt-upload-btn" data-target="pagebolt-main-image">Enviar imagem</button>
                        <span class="pagebolt-upload-preview" id="pagebolt-main-image-preview"></span>
                    </div>
                </div>
            </div>

            <?php if ( current_user_can( 'unfiltered_html' ) ) : ?>
            <div class="pagebolt-scripts-block">
                <h3>Scripts personalizados <span class="pagebolt-optional">(opcional)</span></h3>
                <p class="pagebolt-scripts-hint">Cole aqui pixels, tags de conversão ou qualquer script que precise rodar nesta página. Inclua as tags <code>&lt;script&gt;</code>.</p>

                <div class="pagebolt-form-group pagebolt-form-group-full">
                    <label for="pagebolt-custom-script-head">No &lt;head&gt;</label>
                    <textarea id="pagebolt-custom-script-head" name="custom_script_head" rows="5" spellcheck="false" placeholder="&lt;!-- Meta Pixel, GTM, verificação de domínio... --&gt;"></textarea>
                </div>

                <div class="pagebolt-form-group pagebolt-form-group-full">
                    <label for="pagebolt-custom-script-body">Antes do &lt;/body&gt;</label>
                    <textarea id="pagebolt-custom-script-body" name="custom_script_body" rows="5" spellcheck="false" placeholder="&lt;!-- Chat, remarketing, scripts que dependem do conteúdo carregado --&gt;"></textarea>
                </div>
            </div>
            <?php endif; ?>

            <div class="pagebolt-checklist" id="pagebolt-checklist">
                <h3>Checklist de pré-publicação</h3>
                <ul>
                    <li id="check-affiliate-link"><span class="pagebolt-check-icon"><?php echo PageBolt_Admin::icon( 'x', 12 ); ?></span> Link de afiliado configurado</li>
                    <li id="check-cta"><span class="pagebolt-check-icon"><?php echo PageBolt_Admin::icon( 'x', 12 ); ?></span> CTA configurado</li>
                    <li id="check-responsive"><span class="pagebolt-check-icon is-pass"><?php echo PageBolt_Admin::icon( 'check', 12 ); ?></span> Página responsiva</li>
                    <li id="check-disclosure"><span class="pagebolt-check-icon"><?php echo PageBolt_Admin::icon( 'x', 12 ); ?></span> Aviso de afiliado inserido</li>
                </ul>
            </div>

            <div class="pagebolt-form-actions">
                <button type="button" class="pagebolt-btn pagebolt-btn-secondary pagebolt-prev-step">Voltar</button>
                <button type="button" class="pagebolt-btn pagebolt-btn-secondary" id="pagebolt-save-draft">Salvar Rascunho</button>
                <button type="button" class="pagebolt-btn pagebolt-btn-primary" id="pagebolt-publish">Publicar Página</button>
            </div>
        </div>
    </div>
</div>
