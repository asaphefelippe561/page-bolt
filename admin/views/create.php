<?php
if ( ! defined( 'ABSPATH' ) ) exit;
?>
<div class="pagebolt-wrap">
    <div class="pagebolt-header">
        <h1>PageBolt AI</h1>
        <p class="pagebolt-subtitle">Criar Página</p>
    </div>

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
                <div class="pagebolt-template-card" data-template="simple">
                    <div class="pagebolt-template-preview">
                        <div class="pagebolt-template-icon">&#9889;</div>
                    </div>
                    <h3>Presell Simples</h3>
                    <p>Página rápida de aquecimento com título, benefícios e CTA. Ideal para tráfego direto.</p>
                    <button type="button" class="pagebolt-btn pagebolt-btn-primary pagebolt-select-template">Usar este template</button>
                </div>

                <div class="pagebolt-template-card" data-template="cookie">
                    <div class="pagebolt-template-preview">
                        <div class="pagebolt-template-icon">&#127850;</div>
                    </div>
                    <h3>Consentimento de Cookies</h3>
                    <p>Página de consentimento de cookies com opções de aceitar, recusar e gerenciar. Para conformidade com LGPD/GDPR.</p>
                    <button type="button" class="pagebolt-btn pagebolt-btn-primary pagebolt-select-template">Usar este template</button>
                </div>

                <div class="pagebolt-template-card" data-template="age">
                    <div class="pagebolt-template-preview">
                        <div class="pagebolt-template-icon">&#128274;</div>
                    </div>
                    <h3>Verificação de Idade</h3>
                    <p>Página de verificação de idade para produtos que exigem confirmação de maioridade.</p>
                    <button type="button" class="pagebolt-btn pagebolt-btn-primary pagebolt-select-template">Usar este template</button>
                </div>

                <div class="pagebolt-template-card" data-template="robust">
                    <div class="pagebolt-template-preview">
                        <div class="pagebolt-template-icon">&#128196;</div>
                    </div>
                    <h3>Presell Robusta</h3>
                    <p>Página completa de aquecimento com problema, solução, benefícios, FAQ e mais. Para tráfego frio.</p>
                    <button type="button" class="pagebolt-btn pagebolt-btn-primary pagebolt-select-template">Usar este template</button>
                </div>

                <div class="pagebolt-template-card" data-template="review">
                    <div class="pagebolt-template-preview">
                        <div class="pagebolt-template-icon">&#11088;</div>
                    </div>
                    <h3>Review / Advertorial</h3>
                    <p>Página de review estilo editorial com prós, contras, comparação e veredito.</p>
                    <button type="button" class="pagebolt-btn pagebolt-btn-primary pagebolt-select-template">Usar este template</button>
                </div>
            </div>
        </div>

        <!-- Step 2: Offer Info -->
        <div class="pagebolt-step-content" data-step="2">
            <h2>Informações da oferta</h2>
            <p>Insira os detalhes do produto e seu link de afiliado.</p>

            <?php if ( PageBolt_License::can_use_premium() ) : ?>
            <div class="pagebolt-ai-import" data-state="idle">
                <div class="pagebolt-ai-import-header">
                    <span class="pagebolt-ai-import-icon">&#10024;</span>
                    <div>
                        <h3>Importar com IA</h3>
                        <p>Cole o link da oferta e a IA lê a página, escreve a copy e traz as imagens. Você revisa tudo antes de publicar.</p>
                    </div>
                </div>

                <div class="pagebolt-ai-import-fields">
                    <input type="url" id="pagebolt-ai-source-url" placeholder="https://link-da-oferta.com/...">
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
                        <span class="pagebolt-slug-prefix"><?php echo esc_html( home_url( '/' ) ); ?>presell/</span>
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
                    <li id="check-affiliate-link"><span class="pagebolt-check-icon">&#10060;</span> Link de afiliado configurado</li>
                    <li id="check-cta"><span class="pagebolt-check-icon">&#10060;</span> CTA configurado</li>
                    <li id="check-responsive"><span class="pagebolt-check-icon">&#9989;</span> Página responsiva</li>
                    <li id="check-disclosure"><span class="pagebolt-check-icon">&#10060;</span> Aviso de afiliado inserido</li>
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
