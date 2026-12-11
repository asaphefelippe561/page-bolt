/**
 * PageBolt admin — dynamic form builder module.
 *
 * Builds, collects and repopulates the step-3 content fields for each template
 * (simple, cookie, age, robust, review). The v2 templates are built from their
 * spec by pagebolt-form-v2.js and only dispatched from here. Loaded only on the create screen and
 * consumed by pagebolt-create.js. Extends the shared PageBoltAdmin namespace.
 */
(function($) {
    'use strict';

    var PageBoltAdmin = window.PageBoltAdmin = window.PageBoltAdmin || {};

    $.extend(PageBoltAdmin, {

        /**
         * Default content for a template — unless the AI just generated this
         * page, in which case there is none.
         *
         * The builders seed every field with the ProDentim sample copy, which
         * is right for a page started from scratch and wrong for an imported
         * one: whatever the model had nothing to say about would silently keep
         * the sample text and go live with it. When the content came from the
         * AI the fields start empty and only what was actually generated fills
         * them in.
         */
        templateDefaults: function(name) {
            if (this._contentFromAi) return {};
            return (pagebolt.template_defaults && pagebolt.template_defaults[name]) || {};
        },

        // ── Repeatable item templates ──
        repeatTemplates: {
            ingredient: function(idx) {
                return '<div class="pagebolt-repeat-item">' +
                    '<div class="pagebolt-repeat-item-header">' +
                        '<strong>Ingrediente ' + (idx + 1) + '</strong>' +
                        '<button type="button" class="pagebolt-repeat-remove">&times;</button>' +
                    '</div>' +
                    '<input type="text" data-key="name" placeholder="Nome do ingrediente" class="pagebolt-content-field">' +
                    '<textarea data-key="benefits" placeholder="Um benefício por linha" class="pagebolt-content-field" rows="3"></textarea>' +
                '</div>';
            },
            bonus: function(idx) {
                return '<div class="pagebolt-repeat-item">' +
                    '<div class="pagebolt-repeat-item-header">' +
                        '<strong>Bônus ' + (idx + 1) + '</strong>' +
                        '<button type="button" class="pagebolt-repeat-remove">&times;</button>' +
                    '</div>' +
                    '<input type="text" data-key="title" placeholder="Título do bônus" class="pagebolt-content-field">' +
                    '<textarea data-key="description" placeholder="Descrição do bônus" class="pagebolt-content-field" rows="2"></textarea>' +
                    '<input type="number" data-key="original_price" placeholder="Preço original (ex: 55)" class="pagebolt-content-field" style="max-width:160px">' +
                '</div>';
            },
            testimonial: function(idx) {
                return '<div class="pagebolt-repeat-item">' +
                    '<div class="pagebolt-repeat-item-header">' +
                        '<strong>Depoimento ' + (idx + 1) + '</strong>' +
                        '<button type="button" class="pagebolt-repeat-remove">&times;</button>' +
                    '</div>' +
                    '<div class="pagebolt-repeat-row">' +
                        '<input type="text" data-key="name" placeholder="Nome" class="pagebolt-content-field">' +
                        '<input type="text" data-key="location" placeholder="Localização" class="pagebolt-content-field">' +
                    '</div>' +
                    '<input type="text" data-key="headline" placeholder="Título curto" class="pagebolt-content-field">' +
                    '<textarea data-key="quote" placeholder="Texto do depoimento" class="pagebolt-content-field" rows="2"></textarea>' +
                '</div>';
            },
            pricing: function(idx) {
                return '<div class="pagebolt-repeat-item">' +
                    '<div class="pagebolt-repeat-item-header">' +
                        '<strong>Opção de Preço ' + (idx + 1) + '</strong>' +
                        '<button type="button" class="pagebolt-repeat-remove">&times;</button>' +
                    '</div>' +
                    '<div class="pagebolt-repeat-row">' +
                        '<select data-key="variant" class="pagebolt-content-field">' +
                            '<option value="basic">Básico</option>' +
                            '<option value="popular">Mais Popular</option>' +
                            '<option value="best-value">Melhor Custo-Benefício</option>' +
                        '</select>' +
                        '<input type="text" data-key="label" placeholder="ex: 2 FRASCOS" class="pagebolt-content-field">' +
                    '</div>' +
                    '<div class="pagebolt-repeat-row">' +
                        '<input type="number" data-key="supply_days" placeholder="Dias de suprimento" class="pagebolt-content-field">' +
                        '<input type="number" data-key="price_per_unit" placeholder="Preço/unidade" class="pagebolt-content-field">' +
                        '<input type="number" data-key="total_price" placeholder="Preço total" class="pagebolt-content-field">' +
                    '</div>' +
                    '<div class="pagebolt-repeat-row">' +
                        '<input type="number" data-key="original_price" placeholder="Preço original" class="pagebolt-content-field">' +
                        '<input type="text" data-key="shipping" placeholder="Frete (ex: GRÁTIS)" class="pagebolt-content-field">' +
                    '</div>' +
                    '<div class="pagebolt-form-group"><label>Link</label>' +
                        '<input type="url" data-key="link" placeholder="https://..." class="pagebolt-content-field">' +
                    '</div>' +
                    '<div class="pagebolt-form-group"><label>Imagem do produto</label>' +
                        '<div class="pagebolt-image-upload">' +
                            '<input type="hidden" data-key="image" class="pagebolt-image-input pagebolt-content-field" value="">' +
                            '<div class="pagebolt-image-thumb"></div>' +
                            '<button type="button" class="pagebolt-btn pagebolt-btn-secondary pagebolt-upload-img-btn">Enviar Imagem</button>' +
                            '<button type="button" class="pagebolt-remove-img-btn" style="display:none">&times; Remover</button>' +
                        '</div>' +
                    '</div>' +
                '</div>';
            },
            faq: function(idx) {
                return '<div class="pagebolt-repeat-item">' +
                    '<div class="pagebolt-repeat-item-header">' +
                        '<strong>FAQ ' + (idx + 1) + '</strong>' +
                        '<button type="button" class="pagebolt-repeat-remove">&times;</button>' +
                    '</div>' +
                    '<input type="text" data-key="question" placeholder="Pergunta" class="pagebolt-content-field">' +
                    '<textarea data-key="answer" placeholder="Resposta" class="pagebolt-content-field" rows="2"></textarea>' +
                '</div>';
            },
            badge: function(idx) {
                return '<div class="pagebolt-repeat-item">' +
                    '<div class="pagebolt-repeat-item-header">' +
                        '<strong>Selo ' + (idx + 1) + '</strong>' +
                        '<button type="button" class="pagebolt-repeat-remove">&times;</button>' +
                    '</div>' +
                    '<input type="text" data-key="line1" placeholder="Linha superior" class="pagebolt-content-field">' +
                    '<input type="text" data-key="line2" placeholder="Texto principal (negrito)" class="pagebolt-content-field">' +
                    '<input type="text" data-key="line3" placeholder="Linha inferior" class="pagebolt-content-field">' +
                '</div>';
            }
        },

        getTemplateFields: function(template) {
            // v2 templates render from their spec (pagebolt-form-v2.js).
            if (this.isV2 && this.isV2(template)) {
                return this.buildV2Fields(template, this._loadedContent);
            }

            var aiBadge = '<span class="pagebolt-ai-badge" title="Este campo é preenchido pela importação com IA">IA</span>';
            var html = '';

            switch (template) {
                case 'simple':
                    html += this.buildSimplePresellFields();
                    break;

                case 'cookie':
                    html += this.buildCookieFields();
                    break;

                case 'age':
                    html += this.buildAgeFields();
                    break;

                case 'robust':
                    html += this.buildRobustFields();
                    break;

                case 'review':
                    html += this.buildSection('Título da Review', 'headline', 'input', 'ex: Review do Produto X: Vale a Pena?', aiBadge);
                    html += this.buildSection('Introdução', 'intro', 'textarea', 'Apresente a review', aiBadge);
                    html += this.buildSection('Como a Review foi Feita', 'methodology', 'textarea', 'Explique sua metodologia de avaliação', aiBadge);
                    html += this.buildSection('Para Quem É', 'target_audience', 'textarea', 'Descreva o usuário ideal', aiBadge);
                    html += this.buildSection('Principais Benefícios', 'benefits', 'benefits', '', aiBadge);
                    html += this.buildSection('Prós', 'pros', 'textarea', 'Um pró por linha', aiBadge);
                    html += this.buildSection('Contras', 'cons', 'textarea', 'Um contra por linha', aiBadge);
                    html += this.buildSection('Comparação com Alternativas', 'comparison', 'textarea', 'Como se compara a produtos similares', aiBadge);
                    html += this.buildSection('Preço e Garantia', 'price_guarantee', 'textarea', 'Detalhes de preço e informações de garantia', aiBadge);
                    // The seal prints the window as a number, read off the
                    // source by the import. 0 or empty: a seal without a number.
                    html += this.buildSection('Garantia — prazo em dias', 'guarantee_days', 'number', 'ex: 30 (deixe vazio se a oferta não diz)', aiBadge);
                    html += this.buildSection('Garantia — texto da seção', 'guarantee_text', 'textarea', 'Como a garantia funciona. Vazio + sem prazo = a página não mostra a seção', aiBadge);
                    html += this.buildSection('FAQ', 'faq', 'textarea', 'Insira FAQ no formato: P: pergunta | R: resposta (uma por linha)', aiBadge);
                    html += this.buildSection('Texto do CTA', 'cta_text', 'input', 'ex: Ver Preço Oficial', aiBadge);
                    html += this.buildSection('Aviso de Afiliado', 'disclosure', 'textarea', 'ex: Esta página contém links de afiliados...', aiBadge);
                    break;
            }

            return html;
        },

        // ── Simple Presell template: product CTA page ──
        buildSimplePresellFields: function() {
            var d = PageBoltAdmin.templateDefaults('simple');
            var aiBadge = '<span class="pagebolt-ai-badge" title="Este campo é preenchido pela importação com IA">IA</span>';
            var html = '';

            function esc(val) {
                if (!val) return '';
                var div = document.createElement('div');
                div.appendChild(document.createTextNode(val));
                return div.innerHTML;
            }

            function imgUpload(sectionAttr, keyName, currentVal) {
                var dataAttrs = keyName ? 'data-key="' + keyName + '"' : '';
                if (sectionAttr) dataAttrs = 'data-section="' + sectionAttr + '" ' + dataAttrs;
                var hasImg = currentVal && currentVal.length > 0;
                var thumb = hasImg ? '<img src="' + esc(currentVal) + '" alt="">' : '';
                return '<div class="pagebolt-image-upload">' +
                    '<input type="hidden" ' + dataAttrs + ' class="pagebolt-image-input pagebolt-content-field" value="' + esc(currentVal) + '">' +
                    '<div class="pagebolt-image-thumb">' + thumb + '</div>' +
                    '<button type="button" class="pagebolt-btn pagebolt-btn-secondary pagebolt-upload-img-btn">Enviar Imagem</button>' +
                    '<button type="button" class="pagebolt-remove-img-btn"' + (hasImg ? '' : ' style="display:none"') + '>&times; Remover</button>' +
                '</div>';
            }

            var se = (PageBoltAdmin._loadedContent && PageBoltAdmin._loadedContent.sections_enabled) || (d.sections_enabled || {});
            function sectionToggle(name) {
                var on = se[name] !== undefined ? !!se[name] : true;
                return '<label class="pagebolt-section-toggle" title="Mostrar/ocultar na página"><input type="checkbox" data-toggle-section="' + name + '"' + (on ? ' checked' : '') + '><span class="pagebolt-toggle-slider"></span></label>';
            }

            // Hero
            html += '<div class="pagebolt-field-group' + (se.hero === false ? ' section-disabled' : '') + '" data-section-name="hero">';
            html += '<div class="pagebolt-group-header">' + sectionToggle('hero') + '<span class="pagebolt-group-toggle">▾</span> Hero ' + aiBadge + '</div>';
            html += '<div class="pagebolt-group-body">';
            html += '<div class="pagebolt-form-group"><label>Título</label><input type="text" data-section="hero" data-key="title" value="' + esc(d.hero && d.hero.title) + '" class="pagebolt-content-field" placeholder="Nome do produto"></div>';
            html += '<div class="pagebolt-form-group"><label>Subtítulo</label><input type="text" data-section="hero" data-key="subtitle" value="' + esc(d.hero && d.hero.subtitle) + '" class="pagebolt-content-field" placeholder="Tagline curta"></div>';
            html += '<div class="pagebolt-form-group"><label>Avaliação em estrelas (1-5)</label><input type="number" data-section="hero" data-key="rating" value="' + (d.hero && d.hero.rating || 5) + '" class="pagebolt-content-field" min="0" max="5" style="max-width:80px"></div>';
            html += '</div></div>';

            // Product Image
            html += '<div class="pagebolt-field-group' + (se.product_image === false ? ' section-disabled' : '') + '" data-section-name="product_image">';
            html += '<div class="pagebolt-group-header">' + sectionToggle('product_image') + '<span class="pagebolt-group-toggle">▾</span> Imagem do Produto</div>';
            html += '<div class="pagebolt-group-body">';
            html += '<div class="pagebolt-form-group"><label>Imagem principal do produto</label>' + imgUpload('product_image', '_value', (d.product_image) || '') + '</div>';
            html += '</div></div>';

            // CTA
            html += '<div class="pagebolt-field-group' + (se.cta === false ? ' section-disabled' : '') + '" data-section-name="cta">';
            html += '<div class="pagebolt-group-header">' + sectionToggle('cta') + '<span class="pagebolt-group-toggle">▾</span> Botão CTA</div>';
            html += '<div class="pagebolt-group-body">';
            html += '<div class="pagebolt-field-cols pagebolt-field-cols-2">';
            html += '<div class="pagebolt-form-group"><label>Texto do botão</label><input type="text" data-section="cta" data-key="text" value="' + esc(d.cta && d.cta.text) + '" class="pagebolt-content-field" placeholder="Click here now to access"></div>';
            html += '<div class="pagebolt-form-group"><label>Link do botão</label><input type="url" data-section="cta" data-key="link" value="' + esc(d.cta && d.cta.link) + '" class="pagebolt-content-field" placeholder="Vazio = link de afiliado"></div>';
            html += '</div>';
            html += '</div></div>';

            // Trust Badges
            var badgeItems = d.badges || [];
            html += '<div class="pagebolt-field-group' + (se.badges === false ? ' section-disabled' : '') + '" data-section-name="badges">';
            html += '<div class="pagebolt-group-header">' + sectionToggle('badges') + '<span class="pagebolt-group-toggle">▾</span> Selos de Confiança</div>';
            html += '<div class="pagebolt-group-body">';
            html += '<div class="pagebolt-repeat-wrapper" data-section="badges" data-key="_array">';
            html += '<div class="pagebolt-repeat-list">';
            for (var b = 0; b < badgeItems.length; b++) {
                html += '<div class="pagebolt-repeat-item">';
                html += '<div class="pagebolt-repeat-item-header"><strong>Selo ' + (b+1) + '</strong><button type="button" class="pagebolt-repeat-remove">&times;</button></div>';
                html += '<input type="text" data-key="line1" value="' + esc(badgeItems[b].line1) + '" class="pagebolt-content-field" placeholder="Linha superior">';
                html += '<input type="text" data-key="line2" value="' + esc(badgeItems[b].line2) + '" class="pagebolt-content-field" placeholder="Texto principal (negrito)">';
                html += '<input type="text" data-key="line3" value="' + esc(badgeItems[b].line3) + '" class="pagebolt-content-field" placeholder="Linha inferior">';
                html += '</div>';
            }
            html += '</div>';
            html += '<button type="button" class="pagebolt-btn pagebolt-btn-secondary pagebolt-repeat-add" data-template="badge">+ Adicionar selo</button>';
            html += '</div>';
            html += '</div></div>';

            // Disclosure
            html += '<div class="pagebolt-field-group' + (se.disclosure === false ? ' section-disabled' : '') + '" data-section-name="disclosure">';
            html += '<div class="pagebolt-group-header">' + sectionToggle('disclosure') + '<span class="pagebolt-group-toggle">▾</span> Aviso de Afiliado</div>';
            html += '<div class="pagebolt-group-body">';
            html += '<div class="pagebolt-form-group"><label>Texto do aviso</label><textarea data-section="disclosure" data-key="_value" class="pagebolt-content-field" rows="2">' + esc(d.disclosure) + '</textarea></div>';
            html += '</div></div>';

            // Footer
            html += '<div class="pagebolt-field-group' + (se.footer === false ? ' section-disabled' : '') + '" data-section-name="footer">';
            html += '<div class="pagebolt-group-header">' + sectionToggle('footer') + '<span class="pagebolt-group-toggle">▾</span> Rodapé</div>';
            html += '<div class="pagebolt-group-body">';
            html += '<div class="pagebolt-form-group"><label>Texto de copyright</label><input type="text" data-section="footer" data-key="copyright" value="' + esc(d.footer && d.footer.copyright) + '" class="pagebolt-content-field" placeholder="Todos os Direitos Reservados"></div>';
            html += '</div></div>';

            return html;
        },

        // ── Cookie Consent template: accordion fields with toggles ──
        buildCookieFields: function() {
            var d = PageBoltAdmin.templateDefaults('cookie');
            var aiBadge = '<span class="pagebolt-ai-badge" title="Este campo é preenchido pela importação com IA">IA</span>';
            var html = '';

            function esc(val) {
                if (!val) return '';
                var div = document.createElement('div');
                div.appendChild(document.createTextNode(val));
                return div.innerHTML;
            }

            var se = (PageBoltAdmin._loadedContent && PageBoltAdmin._loadedContent.sections_enabled) || (d.sections_enabled || {});
            function sectionToggle(name) {
                var on = se[name] !== undefined ? !!se[name] : true;
                return '<label class="pagebolt-section-toggle" title="Mostrar/ocultar na página"><input type="checkbox" data-toggle-section="' + name + '"' + (on ? ' checked' : '') + '><span class="pagebolt-toggle-slider"></span></label>';
            }

            // Consent Text
            html += '<div class="pagebolt-field-group' + (se.consent_text === false ? ' section-disabled' : '') + '" data-section-name="consent_text">';
            html += '<div class="pagebolt-group-header">' + sectionToggle('consent_text') + '<span class="pagebolt-group-toggle">▾</span> Texto de Consentimento ' + aiBadge + '</div>';
            html += '<div class="pagebolt-group-body">';
            html += '<div class="pagebolt-form-group"><label>Mensagem de consentimento de cookies</label><textarea data-section="consent_text" data-key="_value" class="pagebolt-content-field" rows="3" placeholder="Explique como seu site usa cookies...">' + esc(d.consent_text) + '</textarea></div>';
            html += '</div></div>';

            // Buttons
            html += '<div class="pagebolt-field-group' + (se.buttons === false ? ' section-disabled' : '') + '" data-section-name="buttons">';
            html += '<div class="pagebolt-group-header">' + sectionToggle('buttons') + '<span class="pagebolt-group-toggle">▾</span> Botões</div>';
            html += '<div class="pagebolt-group-body">';
            html += '<div class="pagebolt-field-cols pagebolt-field-cols-3">';
            html += '<div class="pagebolt-form-group"><label>Botão aceitar</label><input type="text" data-section="accept_text" data-key="_value" value="' + esc(d.accept_text) + '" class="pagebolt-content-field" placeholder="Aceitar Todos os Cookies"></div>';
            html += '<div class="pagebolt-form-group"><label>Botão recusar</label><input type="text" data-section="decline_text" data-key="_value" value="' + esc(d.decline_text) + '" class="pagebolt-content-field" placeholder="Recusar"></div>';
            html += '<div class="pagebolt-form-group"><label>Botão gerenciar (vazio = oculto)</label><input type="text" data-section="manage_text" data-key="_value" value="' + esc(d.manage_text) + '" class="pagebolt-content-field" placeholder="Gerenciar Preferências"></div>';
            html += '</div>';
            html += '</div></div>';

            // Cookie Policy Link
            html += '<div class="pagebolt-field-group' + (se.cookie_policy === false ? ' section-disabled' : '') + '" data-section-name="cookie_policy">';
            html += '<div class="pagebolt-group-header">' + sectionToggle('cookie_policy') + '<span class="pagebolt-group-toggle">▾</span> Link da Política de Cookies</div>';
            html += '<div class="pagebolt-group-body">';
            html += '<div class="pagebolt-form-group"><label>URL da sua página de política de cookies</label><input type="url" data-section="cookie_policy_url" data-key="_value" value="' + esc(d.cookie_policy_url) + '" class="pagebolt-content-field" placeholder="https://yoursite.com/cookie-policy"></div>';
            html += '</div></div>';

            // Disclosure
            html += '<div class="pagebolt-field-group' + (se.disclosure === false ? ' section-disabled' : '') + '" data-section-name="disclosure">';
            html += '<div class="pagebolt-group-header">' + sectionToggle('disclosure') + '<span class="pagebolt-group-toggle">▾</span> Aviso de Afiliado</div>';
            html += '<div class="pagebolt-group-body">';
            html += '<div class="pagebolt-form-group"><label>Texto do aviso</label><textarea data-section="disclosure" data-key="_value" class="pagebolt-content-field" rows="2">' + esc(d.disclosure) + '</textarea></div>';
            html += '</div></div>';

            // Footer
            html += '<div class="pagebolt-field-group' + (se.footer === false ? ' section-disabled' : '') + '" data-section-name="footer">';
            html += '<div class="pagebolt-group-header">' + sectionToggle('footer') + '<span class="pagebolt-group-toggle">▾</span> Rodapé</div>';
            html += '<div class="pagebolt-group-body">';
            html += '<div class="pagebolt-form-group"><label>Texto de copyright</label><input type="text" data-section="footer" data-key="copyright" value="' + esc(d.footer && d.footer.copyright) + '" class="pagebolt-content-field" placeholder="Todos os Direitos Reservados"></div>';
            html += '</div></div>';

            return html;
        },

        // ── Age Verification template: modal fields with toggles ──
        buildAgeFields: function() {
            var d = PageBoltAdmin.templateDefaults('age');
            var aiBadge = '<span class="pagebolt-ai-badge" title="Este campo é preenchido pela importação com IA">IA</span>';
            var html = '';

            function esc(val) {
                if (!val) return '';
                var div = document.createElement('div');
                div.appendChild(document.createTextNode(val));
                return div.innerHTML;
            }

            var se = (PageBoltAdmin._loadedContent && PageBoltAdmin._loadedContent.sections_enabled) || (d.sections_enabled || {});
            function sectionToggle(name) {
                var on = se[name] !== undefined ? !!se[name] : true;
                return '<label class="pagebolt-section-toggle" title="Mostrar/ocultar na página"><input type="checkbox" data-toggle-section="' + name + '"' + (on ? ' checked' : '') + '><span class="pagebolt-toggle-slider"></span></label>';
            }

            // Badge
            html += '<div class="pagebolt-field-group' + (se.badge === false ? ' section-disabled' : '') + '" data-section-name="badge">';
            html += '<div class="pagebolt-group-header">' + sectionToggle('badge') + '<span class="pagebolt-group-toggle">▾</span> Selo de Idade</div>';
            html += '<div class="pagebolt-group-body">';
            html += '<div class="pagebolt-form-group"><label>Texto do selo</label><input type="text" data-section="badge_text" data-key="_value" value="' + esc(d.badge_text) + '" class="pagebolt-content-field" placeholder="18+"></div>';
            html += '</div></div>';

            // Modal Content
            html += '<div class="pagebolt-field-group' + (se.modal_content === false ? ' section-disabled' : '') + '" data-section-name="modal_content">';
            html += '<div class="pagebolt-group-header">' + sectionToggle('modal_content') + '<span class="pagebolt-group-toggle">▾</span> Conteúdo do Modal ' + aiBadge + '</div>';
            html += '<div class="pagebolt-group-body">';
            html += '<div class="pagebolt-form-group"><label>Título</label><input type="text" data-section="title" data-key="_value" value="' + esc(d.title) + '" class="pagebolt-content-field" placeholder="Confirmação de Idade"></div>';
            html += '<div class="pagebolt-form-group"><label>Descrição</label><textarea data-section="description" data-key="_value" class="pagebolt-content-field" rows="3" placeholder="Explique o requisito de idade...">' + esc(d.description) + '</textarea></div>';
            html += '</div></div>';

            // Buttons
            html += '<div class="pagebolt-field-group' + (se.buttons === false ? ' section-disabled' : '') + '" data-section-name="buttons">';
            html += '<div class="pagebolt-group-header">' + sectionToggle('buttons') + '<span class="pagebolt-group-toggle">▾</span> Botões</div>';
            html += '<div class="pagebolt-group-body">';
            html += '<div class="pagebolt-field-cols pagebolt-field-cols-2">';
            html += '<div class="pagebolt-form-group"><label>Botão confirmar</label><input type="text" data-section="confirm_text" data-key="_value" value="' + esc(d.confirm_text) + '" class="pagebolt-content-field" placeholder="Sim, tenho 18+"></div>';
            html += '<div class="pagebolt-form-group"><label>Botão recusar</label><input type="text" data-section="decline_text" data-key="_value" value="' + esc(d.decline_text) + '" class="pagebolt-content-field" placeholder="Não"></div>';
            html += '</div>';
            html += '</div></div>';

            // Terms Notice
            html += '<div class="pagebolt-field-group' + (se.terms === false ? ' section-disabled' : '') + '" data-section-name="terms">';
            html += '<div class="pagebolt-group-header">' + sectionToggle('terms') + '<span class="pagebolt-group-toggle">▾</span> Aviso de Termos</div>';
            html += '<div class="pagebolt-group-body">';
            html += '<div class="pagebolt-form-group"><label>Texto de termos no rodapé do modal</label><textarea data-section="terms_text" data-key="_value" class="pagebolt-content-field" rows="2" placeholder="Ao confirmar, você concorda com nossos Termos...">' + esc(d.terms_text) + '</textarea></div>';
            html += '</div></div>';

            // Disclosure
            html += '<div class="pagebolt-field-group' + (se.disclosure === false ? ' section-disabled' : '') + '" data-section-name="disclosure">';
            html += '<div class="pagebolt-group-header">' + sectionToggle('disclosure') + '<span class="pagebolt-group-toggle">▾</span> Aviso de Afiliado</div>';
            html += '<div class="pagebolt-group-body">';
            html += '<div class="pagebolt-form-group"><label>Texto do aviso</label><textarea data-section="disclosure" data-key="_value" class="pagebolt-content-field" rows="2">' + esc(d.disclosure) + '</textarea></div>';
            html += '</div></div>';

            // Footer
            html += '<div class="pagebolt-field-group' + (se.footer === false ? ' section-disabled' : '') + '" data-section-name="footer">';
            html += '<div class="pagebolt-group-header">' + sectionToggle('footer') + '<span class="pagebolt-group-toggle">▾</span> Rodapé</div>';
            html += '<div class="pagebolt-group-body">';
            html += '<div class="pagebolt-form-group"><label>Texto de copyright</label><input type="text" data-section="footer" data-key="copyright" value="' + esc(d.footer && d.footer.copyright) + '" class="pagebolt-content-field" placeholder="Todos os Direitos Reservados"></div>';
            html += '</div></div>';

            return html;
        },

        // ── Robust template: full structured fields with defaults ──
        buildRobustFields: function() {
            var d = PageBoltAdmin.templateDefaults('robust');
            var aiBadge = '<span class="pagebolt-ai-badge" title="Este campo é preenchido pela importação com IA">IA</span>';
            var html = '';

            // Helper to escape HTML in values
            function esc(val) {
                if (!val) return '';
                var div = document.createElement('div');
                div.appendChild(document.createTextNode(val));
                return div.innerHTML;
            }

            var se = (PageBoltAdmin._loadedContent && PageBoltAdmin._loadedContent.sections_enabled) || (d.sections_enabled || {});
            function sectionToggle(name) {
                var on = se[name] !== undefined ? !!se[name] : true;
                return '<label class="pagebolt-section-toggle" title="Mostrar/ocultar na página"><input type="checkbox" data-toggle-section="' + name + '"' + (on ? ' checked' : '') + '><span class="pagebolt-toggle-slider"></span></label>';
            }

            function imgUpload(sectionAttr, keyName, currentVal) {
                var dataAttrs = keyName ? 'data-key="' + keyName + '"' : '';
                if (sectionAttr) dataAttrs = 'data-section="' + sectionAttr + '" ' + dataAttrs;
                var hasImg = currentVal && currentVal.length > 0;
                var thumb = hasImg ? '<img src="' + esc(currentVal) + '" alt="">' : '';
                return '<div class="pagebolt-image-upload">' +
                    '<input type="hidden" ' + dataAttrs + ' class="pagebolt-image-input pagebolt-content-field" value="' + esc(currentVal) + '">' +
                    '<div class="pagebolt-image-thumb">' + thumb + '</div>' +
                    '<button type="button" class="pagebolt-btn pagebolt-btn-secondary pagebolt-upload-img-btn">Enviar Imagem</button>' +
                    '<button type="button" class="pagebolt-remove-img-btn"' + (hasImg ? '' : ' style="display:none"') + '>&times; Remover</button>' +
                '</div>';
            }

            // Hero
            html += '<div class="pagebolt-field-group' + (se.hero === false ? ' section-disabled' : '') + '" data-section-name="hero">';
            html += '<div class="pagebolt-group-header">' + sectionToggle('hero') + '<span class="pagebolt-group-toggle">▾</span> Seção Hero ' + aiBadge + '</div>';
            html += '<div class="pagebolt-group-body">';
            html += '<div class="pagebolt-form-group"><label>Texto do selo</label><input type="text" data-section="hero" data-key="badge" value="' + esc(d.hero && d.hero.badge) + '" class="pagebolt-content-field" placeholder="ex: Nova Fórmula"></div>';
            html += '<div class="pagebolt-form-group"><label>Título</label><input type="text" data-section="hero" data-key="headline" value="' + esc(d.hero && d.hero.headline) + '" class="pagebolt-content-field" placeholder="Título principal"></div>';
            html += '<div class="pagebolt-form-group"><label>Subtítulo</label><textarea data-section="hero" data-key="subheadline" class="pagebolt-content-field" rows="2" placeholder="Texto de apoio">' + esc(d.hero && d.hero.subheadline) + '</textarea></div>';
            html += '</div></div>';

            // Problem / Discovery
            html += '<div class="pagebolt-field-group' + (se.problem === false ? ' section-disabled' : '') + '" data-section-name="problem">';
            html += '<div class="pagebolt-group-header">' + sectionToggle('problem') + '<span class="pagebolt-group-toggle">▾</span> Problema / Descoberta ' + aiBadge + '</div>';
            html += '<div class="pagebolt-group-body">';
            html += '<div class="pagebolt-form-group"><label>Rótulo / data</label><input type="text" data-section="problem" data-key="label" value="' + esc(d.problem && d.problem.label) + '" class="pagebolt-content-field"></div>';
            html += '<div class="pagebolt-form-group"><label>Texto principal</label><textarea data-section="problem" data-key="text" class="pagebolt-content-field" rows="3">' + esc(d.problem && d.problem.text) + '</textarea></div>';
            html += '<div class="pagebolt-form-group"><label>Dica / gancho</label><input type="text" data-section="problem" data-key="hint" value="' + esc(d.problem && d.problem.hint) + '" class="pagebolt-content-field"></div>';
            html += '<div class="pagebolt-form-group"><label>Texto detalhado</label><textarea data-section="problem" data-key="detail" class="pagebolt-content-field" rows="3">' + esc(d.problem && d.problem.detail) + '</textarea></div>';
            html += '<div class="pagebolt-form-group"><label>Texto do link de referência</label><input type="text" data-section="problem" data-key="ref_link_text" value="' + esc(d.problem && d.problem.ref_link_text) + '" class="pagebolt-content-field" placeholder="ex: Link de Referência"></div>';
            html += '</div></div>';

            // Solution / About
            html += '<div class="pagebolt-field-group' + (se.solution === false ? ' section-disabled' : '') + '" data-section-name="solution">';
            html += '<div class="pagebolt-group-header">' + sectionToggle('solution') + '<span class="pagebolt-group-toggle">▾</span> Solução / Sobre ' + aiBadge + '</div>';
            html += '<div class="pagebolt-group-body">';
            html += '<div class="pagebolt-form-group"><label>Texto do banner</label><input type="text" data-section="solution" data-key="banner" value="' + esc(d.solution && d.solution.banner) + '" class="pagebolt-content-field"></div>';
            html += '<div class="pagebolt-form-group"><label>Título</label><input type="text" data-section="solution" data-key="headline" value="' + esc(d.solution && d.solution.headline) + '" class="pagebolt-content-field"></div>';
            html += '<div class="pagebolt-form-group"><label>Descrição</label><textarea data-section="solution" data-key="text" class="pagebolt-content-field" rows="3">' + esc(d.solution && d.solution.text) + '</textarea></div>';
            html += '<div class="pagebolt-form-group"><label>Texto adicional</label><textarea data-section="solution" data-key="extra" class="pagebolt-content-field" rows="2">' + esc(d.solution && d.solution.extra) + '</textarea></div>';
            html += '</div></div>';

            // Expert Trust
            html += '<div class="pagebolt-field-group' + (se.trust === false ? ' section-disabled' : '') + '" data-section-name="trust">';
            html += '<div class="pagebolt-group-header">' + sectionToggle('trust') + '<span class="pagebolt-group-toggle">▾</span> Confiança de Especialista</div>';
            html += '<div class="pagebolt-group-body">';
            html += '<div class="pagebolt-form-group"><label>Foto do especialista</label>' + imgUpload('trust', 'image', (d.trust && d.trust.image) || '') + '</div>';
            html += '<div class="pagebolt-form-group"><label>Citação do especialista</label><textarea data-section="trust" data-key="text" class="pagebolt-content-field" rows="2">' + esc(d.trust && d.trust.text) + '</textarea></div>';
            html += '</div></div>';

            // Ingredients
            var ingItems = (d.ingredients && d.ingredients.items) || [];
            html += '<div class="pagebolt-field-group' + (se.ingredients === false ? ' section-disabled' : '') + '" data-section-name="ingredients">';
            html += '<div class="pagebolt-group-header">' + sectionToggle('ingredients') + '<span class="pagebolt-group-toggle">▾</span> Ingredientes / Características ' + aiBadge + '</div>';
            html += '<div class="pagebolt-group-body">';
            html += '<div class="pagebolt-form-group"><label>Título da seção</label><input type="text" data-section="ingredients" data-key="headline" value="' + esc(d.ingredients && d.ingredients.headline) + '" class="pagebolt-content-field"></div>';
            html += '<div class="pagebolt-form-group"><label>Descrição da seção</label><textarea data-section="ingredients" data-key="description" class="pagebolt-content-field" rows="2">' + esc(d.ingredients && d.ingredients.description) + '</textarea></div>';
            html += '<div class="pagebolt-repeat-wrapper" data-section="ingredients" data-key="items">';
            html += '<div class="pagebolt-repeat-list">';
            for (var i = 0; i < ingItems.length; i++) {
                html += '<div class="pagebolt-repeat-item">';
                html += '<div class="pagebolt-repeat-item-header"><strong>Ingrediente ' + (i+1) + '</strong><button type="button" class="pagebolt-repeat-remove">&times;</button></div>';
                html += '<input type="text" data-key="name" value="' + esc(ingItems[i].name) + '" class="pagebolt-content-field" placeholder="Nome do ingrediente">';
                html += '<textarea data-key="benefits" class="pagebolt-content-field" rows="3" placeholder="Um benefício por linha">' + esc((ingItems[i].benefits || []).join('\n')) + '</textarea>';
                html += '</div>';
            }
            html += '</div>';
            html += '<button type="button" class="pagebolt-btn pagebolt-btn-secondary pagebolt-repeat-add" data-template="ingredient">+ Adicionar ingrediente</button>';
            html += '</div>';
            html += '</div></div>';

            // Checklist
            var checkItems = (d.checklist || []).join('\n');
            html += '<div class="pagebolt-field-group' + (se.checklist === false ? ' section-disabled' : '') + '" data-section-name="checklist">';
            html += '<div class="pagebolt-group-header">' + sectionToggle('checklist') + '<span class="pagebolt-group-toggle">▾</span> Checklist</div>';
            html += '<div class="pagebolt-group-body">';
            html += '<div class="pagebolt-form-group"><label>Itens (um por linha)</label><textarea data-section="checklist" data-key="_array" class="pagebolt-content-field" rows="3">' + esc(checkItems) + '</textarea></div>';
            html += '</div></div>';

            // Bonuses
            var bonusItems = (d.bonuses && d.bonuses.items) || [];
            html += '<div class="pagebolt-field-group' + (se.bonuses === false ? ' section-disabled' : '') + '" data-section-name="bonuses">';
            html += '<div class="pagebolt-group-header">' + sectionToggle('bonuses') + '<span class="pagebolt-group-toggle">▾</span> Bônus</div>';
            html += '<div class="pagebolt-group-body">';
            html += '<div class="pagebolt-form-group"><label>Título da seção</label><input type="text" data-section="bonuses" data-key="headline" value="' + esc(d.bonuses && d.bonuses.headline) + '" class="pagebolt-content-field"></div>';
            html += '<div class="pagebolt-field-cols pagebolt-field-cols-2">';
            html += '<div class="pagebolt-form-group"><label>Rótulo do preço</label><input type="text" data-section="bonuses" data-key="rrp_label" value="' + esc(d.bonuses && d.bonuses.rrp_label) + '" class="pagebolt-content-field" placeholder="RRP"></div>';
            html += '<div class="pagebolt-form-group"><label>Rótulo grátis</label><input type="text" data-section="bonuses" data-key="free_label" value="' + esc(d.bonuses && d.bonuses.free_label) + '" class="pagebolt-content-field" placeholder="FREE"></div>';
            html += '</div>';
            html += '<div class="pagebolt-repeat-wrapper" data-section="bonuses" data-key="items">';
            html += '<div class="pagebolt-repeat-list">';
            for (var b = 0; b < bonusItems.length; b++) {
                html += '<div class="pagebolt-repeat-item">';
                html += '<div class="pagebolt-repeat-item-header"><strong>Bônus ' + (b+1) + '</strong><button type="button" class="pagebolt-repeat-remove">&times;</button></div>';
                html += '<input type="text" data-key="title" value="' + esc(bonusItems[b].title) + '" class="pagebolt-content-field" placeholder="Título do bônus">';
                html += '<textarea data-key="description" class="pagebolt-content-field" rows="2" placeholder="Descrição">' + esc(bonusItems[b].description) + '</textarea>';
                html += '<input type="number" data-key="original_price" value="' + (bonusItems[b].original_price || '') + '" class="pagebolt-content-field" placeholder="Preço original" style="max-width:160px">';
                html += '</div>';
            }
            html += '</div>';
            html += '<button type="button" class="pagebolt-btn pagebolt-btn-secondary pagebolt-repeat-add" data-template="bonus">+ Adicionar bônus</button>';
            html += '</div>';
            html += '<div class="pagebolt-form-group"><label>Texto do rodapé</label><textarea data-section="bonuses" data-key="footer" class="pagebolt-content-field" rows="2">' + esc(d.bonuses && d.bonuses.footer) + '</textarea></div>';
            html += '</div></div>';

            // Testimonials
            var testItems = (d.testimonials && d.testimonials.items) || [];
            html += '<div class="pagebolt-field-group' + (se.testimonials === false ? ' section-disabled' : '') + '" data-section-name="testimonials">';
            html += '<div class="pagebolt-group-header">' + sectionToggle('testimonials') + '<span class="pagebolt-group-toggle">▾</span> Depoimentos</div>';
            html += '<div class="pagebolt-group-body">';
            html += '<div class="pagebolt-form-group"><label>Texto do banner</label><input type="text" data-section="testimonials" data-key="banner" value="' + esc(d.testimonials && d.testimonials.banner) + '" class="pagebolt-content-field"></div>';
            html += '<div class="pagebolt-repeat-wrapper" data-section="testimonials" data-key="items">';
            html += '<div class="pagebolt-repeat-list">';
            for (var t = 0; t < testItems.length; t++) {
                html += '<div class="pagebolt-repeat-item">';
                html += '<div class="pagebolt-repeat-item-header"><strong>Depoimento ' + (t+1) + '</strong><button type="button" class="pagebolt-repeat-remove">&times;</button></div>';
                html += '<div class="pagebolt-repeat-row">';
                html += '<input type="text" data-key="name" value="' + esc(testItems[t].name) + '" class="pagebolt-content-field" placeholder="Nome">';
                html += '<input type="text" data-key="location" value="' + esc(testItems[t].location) + '" class="pagebolt-content-field" placeholder="Localização">';
                html += '</div>';
                html += '<input type="text" data-key="headline" value="' + esc(testItems[t].headline) + '" class="pagebolt-content-field" placeholder="Título curto">';
                html += '<textarea data-key="quote" class="pagebolt-content-field" rows="2" placeholder="Texto do depoimento">' + esc(testItems[t].quote) + '</textarea>';
                html += '</div>';
            }
            html += '</div>';
            html += '<button type="button" class="pagebolt-btn pagebolt-btn-secondary pagebolt-repeat-add" data-template="testimonial">+ Adicionar depoimento</button>';
            html += '</div>';
            html += '</div></div>';

            // Pricing
            var priceItems = (d.pricing && d.pricing.options) || [];
            html += '<div class="pagebolt-field-group' + (se.pricing === false ? ' section-disabled' : '') + '" data-section-name="pricing">';
            html += '<div class="pagebolt-group-header">' + sectionToggle('pricing') + '<span class="pagebolt-group-toggle">▾</span> Pricing</div>';
            html += '<div class="pagebolt-group-body">';
            html += '<div class="pagebolt-form-group"><label>Section headline</label><input type="text" data-section="pricing" data-key="headline" value="' + esc(d.pricing && d.pricing.headline) + '" class="pagebolt-content-field"></div>';
            // Six short labels, three per row: at six across each column would be
            // ~110px and "Most Popular" would not fit in its own field.
            html += '<div class="pagebolt-field-cols pagebolt-field-cols-3">';
            html += '<div class="pagebolt-form-group"><label>Currency</label><input type="text" data-section="pricing" data-key="currency" value="' + esc(d.pricing && d.pricing.currency) + '" class="pagebolt-content-field" placeholder="$"></div>';
            html += '<div class="pagebolt-form-group"><label>Unit label</label><input type="text" data-section="pricing" data-key="per_unit_label" value="' + esc(d.pricing && d.pricing.per_unit_label) + '" class="pagebolt-content-field" placeholder="/bottle"></div>';
            html += '<div class="pagebolt-form-group"><label>Supply label</label><input type="text" data-section="pricing" data-key="supply_label" value="' + esc(d.pricing && d.pricing.supply_label) + '" class="pagebolt-content-field" placeholder="Day Supply"></div>';
            html += '<div class="pagebolt-form-group"><label>Total label</label><input type="text" data-section="pricing" data-key="total_label" value="' + esc(d.pricing && d.pricing.total_label) + '" class="pagebolt-content-field" placeholder="Total:"></div>';
            html += '<div class="pagebolt-form-group"><label>Best Value badge</label><input type="text" data-section="pricing" data-key="best_value_badge" value="' + esc(d.pricing && d.pricing.best_value_badge) + '" class="pagebolt-content-field" placeholder="Best Value"></div>';
            html += '<div class="pagebolt-form-group"><label>Popular badge</label><input type="text" data-section="pricing" data-key="popular_badge" value="' + esc(d.pricing && d.pricing.popular_badge) + '" class="pagebolt-content-field" placeholder="Most Popular"></div>';
            html += '</div>';
            html += '<div class="pagebolt-repeat-wrapper" data-section="pricing" data-key="options">';
            html += '<div class="pagebolt-repeat-list">';
            for (var p = 0; p < priceItems.length; p++) {
                html += '<div class="pagebolt-repeat-item">';
                html += '<div class="pagebolt-repeat-item-header"><strong>Option ' + (p+1) + '</strong><button type="button" class="pagebolt-repeat-remove">&times;</button></div>';
                html += '<div class="pagebolt-repeat-row">';
                html += '<select data-key="variant" class="pagebolt-content-field"><option value="basic"' + (priceItems[p].variant === 'basic' ? ' selected' : '') + '>Basic</option><option value="popular"' + (priceItems[p].variant === 'popular' ? ' selected' : '') + '>Most Popular</option><option value="best-value"' + (priceItems[p].variant === 'best-value' ? ' selected' : '') + '>Best Value</option></select>';
                html += '<input type="text" data-key="label" value="' + esc(priceItems[p].label) + '" class="pagebolt-content-field" placeholder="e.g. 2 BOTTLES">';
                html += '</div>';
                html += '<div class="pagebolt-repeat-row">';
                html += '<input type="number" data-key="supply_days" value="' + (priceItems[p].supply_days || '') + '" class="pagebolt-content-field" placeholder="Supply days">';
                html += '<input type="number" data-key="price_per_unit" value="' + (priceItems[p].price_per_unit || '') + '" class="pagebolt-content-field" placeholder="Price/unit">';
                html += '<input type="number" data-key="total_price" value="' + (priceItems[p].total_price || '') + '" class="pagebolt-content-field" placeholder="Total">';
                html += '</div>';
                html += '<div class="pagebolt-repeat-row">';
                html += '<input type="number" data-key="original_price" value="' + (priceItems[p].original_price || '') + '" class="pagebolt-content-field" placeholder="Original price">';
                html += '<input type="text" data-key="shipping" value="' + esc(priceItems[p].shipping) + '" class="pagebolt-content-field" placeholder="Shipping">';
                html += '</div>';
                html += '<div class="pagebolt-form-group"><label>Product image</label>' + imgUpload('', 'image', (priceItems[p].image) || '') + '</div>';
                html += '</div>';
            }
            html += '</div>';
            html += '<button type="button" class="pagebolt-btn pagebolt-btn-secondary pagebolt-repeat-add" data-template="pricing">+ Add option</button>';
            html += '</div>';
            html += '<div class="pagebolt-form-group"><label>Reviews text</label><input type="text" data-section="pricing" data-key="reviews_text" value="' + esc(d.pricing && d.pricing.reviews_text) + '" class="pagebolt-content-field"></div>';
            html += '</div></div>';

            // Guarantee
            html += '<div class="pagebolt-field-group' + (se.guarantee === false ? ' section-disabled' : '') + '" data-section-name="guarantee">';
            html += '<div class="pagebolt-group-header">' + sectionToggle('guarantee') + '<span class="pagebolt-group-toggle">▾</span> Guarantee</div>';
            html += '<div class="pagebolt-group-body">';
            html += '<div class="pagebolt-form-group"><label>Badge image</label>' + imgUpload('guarantee', 'image', (d.guarantee && d.guarantee.image) || '') + '</div>';
            html += '<div class="pagebolt-form-group"><label>Title</label><input type="text" data-section="guarantee" data-key="title" value="' + esc(d.guarantee && d.guarantee.title) + '" class="pagebolt-content-field"></div>';
            html += '<div class="pagebolt-form-group"><label>Description</label><textarea data-section="guarantee" data-key="description" class="pagebolt-content-field" rows="3">' + esc(d.guarantee && d.guarantee.description) + '</textarea></div>';
            html += '</div></div>';

            // FAQ
            var faqItems = d.faq || [];
            html += '<div class="pagebolt-field-group' + (se.faq === false ? ' section-disabled' : '') + '" data-section-name="faq">';
            html += '<div class="pagebolt-group-header">' + sectionToggle('faq') + '<span class="pagebolt-group-toggle">▾</span> FAQ ' + aiBadge + '</div>';
            html += '<div class="pagebolt-group-body">';
            html += '<div class="pagebolt-form-group"><label>Section title</label><input type="text" data-section="faq_headline" data-key="_value" value="' + esc(d.faq_headline) + '" class="pagebolt-content-field" placeholder="Frequently Asked Questions"></div>';
            html += '<div class="pagebolt-repeat-wrapper" data-section="faq" data-key="_array">';
            html += '<div class="pagebolt-repeat-list">';
            for (var f = 0; f < faqItems.length; f++) {
                html += '<div class="pagebolt-repeat-item">';
                html += '<div class="pagebolt-repeat-item-header"><strong>FAQ ' + (f+1) + '</strong><button type="button" class="pagebolt-repeat-remove">&times;</button></div>';
                html += '<input type="text" data-key="question" value="' + esc(faqItems[f].question) + '" class="pagebolt-content-field" placeholder="Question">';
                html += '<textarea data-key="answer" class="pagebolt-content-field" rows="2" placeholder="Answer">' + esc(faqItems[f].answer) + '</textarea>';
                html += '</div>';
            }
            html += '</div>';
            html += '<button type="button" class="pagebolt-btn pagebolt-btn-secondary pagebolt-repeat-add" data-template="faq">+ Add FAQ</button>';
            html += '</div>';
            html += '</div></div>';

            // References
            var refItems = (d.references || []).join('\n');
            html += '<div class="pagebolt-field-group' + (se.references === false ? ' section-disabled' : '') + '" data-section-name="references">';
            html += '<div class="pagebolt-group-header">' + sectionToggle('references') + '<span class="pagebolt-group-toggle">▾</span> References</div>';
            html += '<div class="pagebolt-group-body">';
            html += '<div class="pagebolt-form-group"><label>Section title</label><input type="text" data-section="references_title" data-key="_value" value="' + esc(d.references_title) + '" class="pagebolt-content-field" placeholder="Scientific References"></div>';
            html += '<div class="pagebolt-form-group"><label>References (one per line)</label><textarea data-section="references" data-key="_array" class="pagebolt-content-field" rows="4">' + esc(refItems) + '</textarea></div>';
            html += '</div></div>';

            // Disclosure
            html += '<div class="pagebolt-field-group' + (se.disclosure === false ? ' section-disabled' : '') + '" data-section-name="disclosure">';
            html += '<div class="pagebolt-group-header">' + sectionToggle('disclosure') + '<span class="pagebolt-group-toggle">▾</span> Affiliate Disclosure</div>';
            html += '<div class="pagebolt-group-body">';
            html += '<div class="pagebolt-form-group"><label>Disclosure text</label><textarea data-section="disclosure" data-key="_value" class="pagebolt-content-field" rows="2">' + esc(d.disclosure) + '</textarea></div>';
            html += '</div></div>';

            // Footer
            html += '<div class="pagebolt-field-group' + (se.footer === false ? ' section-disabled' : '') + '" data-section-name="footer">';
            html += '<div class="pagebolt-group-header">' + sectionToggle('footer') + '<span class="pagebolt-group-toggle">▾</span> Footer</div>';
            html += '<div class="pagebolt-group-body">';
            html += '<div class="pagebolt-form-group"><label>Disclaimer text</label><textarea data-section="footer" data-key="disclaimer" class="pagebolt-content-field" rows="3">' + esc(d.footer && d.footer.disclaimer) + '</textarea></div>';
            html += '<div class="pagebolt-form-group"><label>Copyright text</label><input type="text" data-section="footer" data-key="copyright" value="' + esc(d.footer && d.footer.copyright) + '" class="pagebolt-content-field" placeholder="All Rights Reserved"></div>';
            html += '</div></div>';

            return html;
        },

        buildSection: function(label, name, type, placeholder, aiBadge) {
            var html = '<div class="pagebolt-content-section">';
            html += '<h3>' + label + ' ' + (aiBadge || '') + '</h3>';

            if (type === 'input') {
                html += '<input type="text" name="content_' + name + '" placeholder="' + placeholder + '" class="pagebolt-content-field">';
            } else if (type === 'number') {
                html += '<input type="number" min="0" step="1" name="content_' + name + '" placeholder="' + placeholder + '" class="pagebolt-content-field">';
            } else if (type === 'textarea') {
                html += '<textarea name="content_' + name + '" placeholder="' + placeholder + '" class="pagebolt-content-field" rows="4"></textarea>';
            } else if (type === 'benefits') {
                html += '<div class="pagebolt-benefits-list">';
                for (var i = 1; i <= 3; i++) {
                    html += '<div class="pagebolt-benefit-item">';
                    html += '<input type="text" name="benefits[]" placeholder="Benefit ' + i + '">';
                    html += '<button type="button" class="pagebolt-benefit-remove">&times;</button>';
                    html += '</div>';
                }
                html += '</div>';
                html += '<button type="button" class="pagebolt-btn pagebolt-btn-secondary pagebolt-add-benefit">+ Add benefit</button>';
            }

            html += '</div>';
            return html;
        },

        // ── Collect nested content for robust template ──
        collectRobustContent: function() {
            var content = {};

            // Collect section toggle states
            var sections_enabled = {};
            $('[data-toggle-section]').each(function() {
                sections_enabled[$(this).data('toggle-section')] = this.checked;
            });
            content.sections_enabled = sections_enabled;

            // Collect simple section fields (data-section + data-key)
            $('[data-section][data-key]').not('.pagebolt-repeat-wrapper [data-key]').each(function() {
                var section = $(this).data('section');
                var key = $(this).data('key');
                var val = $(this).val();

                if (key === '_value') {
                    content[section] = val;
                } else if (key === '_array') {
                    content[section] = val.split('\n').map(function(s) { return s.trim(); }).filter(Boolean);
                } else {
                    if (!content[section]) content[section] = {};
                    content[section][key] = val;
                }
            });

            // Collect repeatable items
            $('.pagebolt-repeat-wrapper').each(function() {
                var section = $(this).data('section');
                var key = $(this).data('key');
                var items = [];

                $(this).find('.pagebolt-repeat-item').each(function() {
                    var item = {};
                    $(this).find('[data-key]').each(function() {
                        var k = $(this).data('key');
                        var v = $(this).val();
                        if (k === 'benefits') {
                            item[k] = v.split('\n').map(function(s) { return s.trim(); }).filter(Boolean);
                        } else if (['supply_days','price_per_unit','total_price','original_price','rating'].indexOf(k) >= 0) {
                            item[k] = v ? Number(v) : 0;
                        } else {
                            item[k] = v;
                        }
                    });
                    items.push(item);
                });

                if (key === '_array') {
                    content[section] = items;
                } else {
                    if (!content[section]) content[section] = {};
                    content[section][key] = items;
                }
            });

            return content;
        },

        // Populate step 3 fields after they are rendered
        populateContentFields: function(content) {
            if (!content || typeof content !== 'object') return;

            if (this.isV2 && this.isV2(this.selectedTemplate)) {
                this.populateV2Fields(content);
                return;
            }

            if (this.selectedTemplate === 'robust' || this.selectedTemplate === 'simple' || this.selectedTemplate === 'cookie' || this.selectedTemplate === 'age') {
                this.populateRobustFields(content);
            } else {
                // Flat content (review): every field is name="content_<key>".
                //
                // The generator returns lists as lists — pros, cons and faq are
                // arrays in any sane schema — while these fields are plain
                // textareas, one item per line. Passing an array straight to
                // .val() writes nothing useful, so the shape is normalised here
                // rather than forcing the schema to emit pre-joined text.
                for (var key in content) {
                    if (!content.hasOwnProperty(key)) continue;
                    if (key === 'benefits') continue; // rebuilt as inputs below

                    var $field = $('[name="content_' + key + '"]');
                    if (!$field.length) continue;

                    var value = content[key];

                    if (Array.isArray(value)) {
                        value = value.map(function(item) {
                            if (item && typeof item === 'object') {
                                // FAQ entries, in the format the field documents.
                                if (item.question || item.answer) {
                                    return 'P: ' + (item.question || '') + ' | R: ' + (item.answer || '');
                                }
                                return '';
                            }
                            return String(item);
                        }).filter(Boolean).join('\n');
                    } else if (value && typeof value === 'object') {
                        continue; // no flat field can hold this
                    } else if (value === null || value === undefined) {
                        continue;
                    }

                    $field.val(value);
                }
                if (content.benefits && Array.isArray(content.benefits)) {
                    var $list = $('.pagebolt-benefits-list');
                    $list.empty();
                    content.benefits.forEach(function(b, i) {
                        $list.append(
                            '<div class="pagebolt-benefit-item">' +
                            '<input type="text" name="benefits[]" value="' + $('<div>').text(b).html() + '" placeholder="Benefit ' + (i+1) + '">' +
                            '<button type="button" class="pagebolt-benefit-remove">&times;</button>' +
                            '</div>'
                        );
                    });
                }
            }
        },

        populateRobustFields: function(content) {
            function esc(val) {
                if (!val) return '';
                return $('<div>').text(val).html();
            }

            // Section toggles
            if (content.sections_enabled) {
                $.each(content.sections_enabled, function(name, on) {
                    var $cb = $('[data-toggle-section="' + name + '"]');
                    if ($cb.length) {
                        $cb.prop('checked', !!on);
                        $cb.closest('.pagebolt-field-group').toggleClass('section-disabled', !on);
                    }
                });
            }

            // Mirror of collectRobustContent(), which reads every
            // [data-section][data-key] generically. Writing back used to name
            // the sections one by one, so anything outside that list was
            // silently dropped: the cookie and age templates are built almost
            // entirely from top-level strings, and none of them were ever
            // filled — the generated text arrived and the form showed blanks.
            $.each(content, function(section, value) {
                if (section === 'sections_enabled') return;

                // Top-level string → its own field (data-key="_value").
                if (typeof value === 'string' || typeof value === 'number') {
                    var $flat = $('[data-section="' + section + '"][data-key="_value"]');
                    if ($flat.length) $flat.val(value);
                    return;
                }

                if (Array.isArray(value)) {
                    // A list of strings is a newline textarea. A list of
                    // objects is a repeatable, handled further down.
                    if (value.length === 0 || typeof value[0] === 'string') {
                        var $arr = $('[data-section="' + section + '"][data-key="_array"]')
                            .not('.pagebolt-repeat-wrapper');
                        if ($arr.length) $arr.val(value.join('\n'));
                    }
                    return;
                }

                if (value && typeof value === 'object') {
                    $.each(value, function(key, v) {
                        if (typeof v !== 'string' && typeof v !== 'number') return;
                        var $el = $('[data-section="' + section + '"][data-key="' + key + '"]');
                        if ($el.length) $el.val(v);
                    });
                }
            });

            // Image previews for trust and guarantee
            ['trust', 'guarantee'].forEach(function(section) {
                if (content[section] && content[section].image) {
                    var $wrap = $('[data-section="' + section + '"][data-key="image"]').closest('.pagebolt-image-upload');
                    if ($wrap.length) {
                        $wrap.find('.pagebolt-image-thumb').html('<img src="' + esc(content[section].image) + '" alt="">');
                        $wrap.find('.pagebolt-remove-img-btn').show();
                    }
                }
            });

            // Product image (simple presell)
            if (content.product_image) {
                var $piWrap = $('[data-section="product_image"][data-key="_value"]').closest('.pagebolt-image-upload');
                if ($piWrap.length) {
                    $piWrap.find('.pagebolt-image-input').val(content.product_image);
                    $piWrap.find('.pagebolt-image-thumb').html('<img src="' + esc(content.product_image) + '" alt="">');
                    $piWrap.find('.pagebolt-remove-img-btn').show();
                }
            }

            // Repeatable: badges (simple presell)
            if (Array.isArray(content.badges)) {
                var $badgeList = $('[data-section="badges"][data-key="_array"] .pagebolt-repeat-list');
                if ($badgeList.length) {
                    $badgeList.empty();
                    content.badges.forEach(function(item, i) {
                        var html = '<div class="pagebolt-repeat-item">';
                        html += '<div class="pagebolt-repeat-item-header"><strong>Badge ' + (i+1) + '</strong><button type="button" class="pagebolt-repeat-remove">&times;</button></div>';
                        html += '<input type="text" data-key="line1" value="' + esc(item.line1) + '" class="pagebolt-content-field" placeholder="Top line">';
                        html += '<input type="text" data-key="line2" value="' + esc(item.line2) + '" class="pagebolt-content-field" placeholder="Main text (bold)">';
                        html += '<input type="text" data-key="line3" value="' + esc(item.line3) + '" class="pagebolt-content-field" placeholder="Bottom line">';
                        html += '</div>';
                        $badgeList.append(html);
                    });
                }
            }

            // Repeatable: ingredients.items
            if (content.ingredients && Array.isArray(content.ingredients.items)) {
                var $ingList = $('[data-section="ingredients"][data-key="items"] .pagebolt-repeat-list');
                $ingList.empty();
                content.ingredients.items.forEach(function(item, i) {
                    var html = '<div class="pagebolt-repeat-item">';
                    html += '<div class="pagebolt-repeat-item-header"><strong>Ingredient ' + (i+1) + '</strong><button type="button" class="pagebolt-repeat-remove">&times;</button></div>';
                    html += '<input type="text" data-key="name" value="' + esc(item.name) + '" class="pagebolt-content-field" placeholder="Ingredient name">';
                    html += '<textarea data-key="benefits" class="pagebolt-content-field" rows="3" placeholder="One benefit per line">' + esc((item.benefits || []).join('\n')) + '</textarea>';
                    html += '</div>';
                    $ingList.append(html);
                });
            }

            // Repeatable: bonuses.items
            if (content.bonuses && Array.isArray(content.bonuses.items)) {
                var $bonList = $('[data-section="bonuses"][data-key="items"] .pagebolt-repeat-list');
                $bonList.empty();
                content.bonuses.items.forEach(function(item, i) {
                    var html = '<div class="pagebolt-repeat-item">';
                    html += '<div class="pagebolt-repeat-item-header"><strong>Bonus ' + (i+1) + '</strong><button type="button" class="pagebolt-repeat-remove">&times;</button></div>';
                    html += '<input type="text" data-key="title" value="' + esc(item.title) + '" class="pagebolt-content-field" placeholder="Bonus title">';
                    html += '<textarea data-key="description" class="pagebolt-content-field" rows="2" placeholder="Description">' + esc(item.description) + '</textarea>';
                    html += '<input type="number" data-key="original_price" value="' + (item.original_price || '') + '" class="pagebolt-content-field" placeholder="Original price" style="max-width:160px">';
                    html += '</div>';
                    $bonList.append(html);
                });
            }

            // Repeatable: testimonials.items
            if (content.testimonials && Array.isArray(content.testimonials.items)) {
                var $testList = $('[data-section="testimonials"][data-key="items"] .pagebolt-repeat-list');
                $testList.empty();
                content.testimonials.items.forEach(function(item, i) {
                    var html = '<div class="pagebolt-repeat-item">';
                    html += '<div class="pagebolt-repeat-item-header"><strong>Testimonial ' + (i+1) + '</strong><button type="button" class="pagebolt-repeat-remove">&times;</button></div>';
                    html += '<div class="pagebolt-repeat-row">';
                    html += '<input type="text" data-key="name" value="' + esc(item.name) + '" class="pagebolt-content-field" placeholder="Name">';
                    html += '<input type="text" data-key="location" value="' + esc(item.location) + '" class="pagebolt-content-field" placeholder="Location">';
                    html += '</div>';
                    html += '<input type="text" data-key="headline" value="' + esc(item.headline) + '" class="pagebolt-content-field" placeholder="Short headline">';
                    html += '<textarea data-key="quote" class="pagebolt-content-field" rows="2" placeholder="Quote">' + esc(item.quote) + '</textarea>';
                    html += '</div>';
                    $testList.append(html);
                });
            }

            // Repeatable: pricing.options
            if (content.pricing && Array.isArray(content.pricing.options)) {
                var $priceList = $('[data-section="pricing"][data-key="options"] .pagebolt-repeat-list');
                $priceList.empty();
                content.pricing.options.forEach(function(item, i) {
                    var html = '<div class="pagebolt-repeat-item">';
                    html += '<div class="pagebolt-repeat-item-header"><strong>Option ' + (i+1) + '</strong><button type="button" class="pagebolt-repeat-remove">&times;</button></div>';
                    html += '<div class="pagebolt-repeat-row">';
                    html += '<select data-key="variant" class="pagebolt-content-field"><option value="basic"' + (item.variant === 'basic' ? ' selected' : '') + '>Basic</option><option value="popular"' + (item.variant === 'popular' ? ' selected' : '') + '>Most Popular</option><option value="best-value"' + (item.variant === 'best-value' ? ' selected' : '') + '>Best Value</option></select>';
                    html += '<input type="text" data-key="label" value="' + esc(item.label) + '" class="pagebolt-content-field" placeholder="e.g. 2 BOTTLES">';
                    html += '</div>';
                    html += '<div class="pagebolt-repeat-row">';
                    html += '<input type="number" data-key="supply_days" value="' + (item.supply_days || '') + '" class="pagebolt-content-field" placeholder="Supply days">';
                    html += '<input type="number" data-key="price_per_unit" value="' + (item.price_per_unit || '') + '" class="pagebolt-content-field" placeholder="Price/unit">';
                    html += '<input type="number" data-key="total_price" value="' + (item.total_price || '') + '" class="pagebolt-content-field" placeholder="Total">';
                    html += '</div>';
                    html += '<div class="pagebolt-repeat-row">';
                    html += '<input type="number" data-key="original_price" value="' + (item.original_price || '') + '" class="pagebolt-content-field" placeholder="Original price">';
                    html += '<input type="text" data-key="shipping" value="' + esc(item.shipping) + '" class="pagebolt-content-field" placeholder="Shipping">';
                    html += '</div>';
                    html += '<div class="pagebolt-form-group"><label>Link</label>';
                    html += '<input type="url" data-key="link" value="' + esc(item.link) + '" class="pagebolt-content-field" placeholder="https://...">';
                    html += '</div>';
                    var imgVal = item.image || '';
                    var hasImg = imgVal.length > 0;
                    html += '<div class="pagebolt-form-group"><label>Product image</label>';
                    html += '<div class="pagebolt-image-upload">';
                    html += '<input type="hidden" data-key="image" class="pagebolt-image-input pagebolt-content-field" value="' + esc(imgVal) + '">';
                    html += '<div class="pagebolt-image-thumb">' + (hasImg ? '<img src="' + esc(imgVal) + '" alt="">' : '') + '</div>';
                    html += '<button type="button" class="pagebolt-btn pagebolt-btn-secondary pagebolt-upload-img-btn">Upload Image</button>';
                    html += '<button type="button" class="pagebolt-remove-img-btn"' + (hasImg ? '' : ' style="display:none"') + '>&times; Remove</button>';
                    html += '</div></div>';
                    html += '</div>';
                    $priceList.append(html);
                });
            }

            // Repeatable: faq
            if (Array.isArray(content.faq)) {
                var $faqList = $('[data-section="faq"][data-key="_array"] .pagebolt-repeat-list');
                $faqList.empty();
                content.faq.forEach(function(item, i) {
                    var html = '<div class="pagebolt-repeat-item">';
                    html += '<div class="pagebolt-repeat-item-header"><strong>FAQ ' + (i+1) + '</strong><button type="button" class="pagebolt-repeat-remove">&times;</button></div>';
                    html += '<input type="text" data-key="question" value="' + esc(item.question) + '" class="pagebolt-content-field" placeholder="Question">';
                    html += '<textarea data-key="answer" class="pagebolt-content-field" rows="2" placeholder="Answer">' + esc(item.answer) + '</textarea>';
                    html += '</div>';
                    $faqList.append(html);
                });
            }
        }

    });

})(jQuery);
