(function($) {
    'use strict';

    var PageBoltAdmin = {
        currentStep: 1,
        selectedTemplate: '',
        postId: 0,

        init: function() {
            this.bindEvents();
            this.checkUrlParams();
        },

        bindEvents: function() {
            $(document).on('click', '.pagebolt-select-template', function(e) {
                e.preventDefault();
                var card = $(this).closest('.pagebolt-template-card');
                PageBoltAdmin.selectedTemplate = card.data('template');
                $('.pagebolt-template-card').removeClass('selected');
                card.addClass('selected');
                PageBoltAdmin.goToStep(2);
            });

            $(document).on('click', '.pagebolt-next-step', function() {
                if (PageBoltAdmin.validateCurrentStep()) {
                    PageBoltAdmin.goToStep(PageBoltAdmin.currentStep + 1);
                }
            });

            $(document).on('click', '.pagebolt-prev-step', function() {
                PageBoltAdmin.goToStep(PageBoltAdmin.currentStep - 1);
            });

            $(document).on('click', '#pagebolt-save-draft', function() {
                PageBoltAdmin.savePresell('draft');
            });

            $(document).on('click', '#pagebolt-publish', function() {
                PageBoltAdmin.savePresell('publish');
            });

            $(document).on('click', '.pagebolt-upload-btn', function(e) {
                e.preventDefault();
                var targetId = $(this).data('target');
                PageBoltAdmin.openMediaUploader(targetId);
            });

            $(document).on('input', '#pagebolt-product-name', function() {
                var slug = $(this).val()
                    .toLowerCase()
                    .replace(/[^a-z0-9\s-]/g, '')
                    .replace(/\s+/g, '-')
                    .replace(/-+/g, '-')
                    .trim();
                $('#pagebolt-slug').val(slug);
            });

            $(document).on('click', '.pagebolt-delete-btn', function() {
                if (!confirm('Are you sure you want to delete this page?')) return;
                var postId = $(this).data('id');
                PageBoltAdmin.ajaxAction('pagebolt_delete_presell', { post_id: postId }, function() {
                    $('tr[data-post-id="' + postId + '"]').fadeOut(300, function() { $(this).remove(); });
                });
            });

            $(document).on('click', '.pagebolt-duplicate-btn', function() {
                var postId = $(this).data('id');
                PageBoltAdmin.ajaxAction('pagebolt_duplicate_presell', { post_id: postId }, function(response) {
                    window.location.href = pagebolt.admin_url + '?page=pagebolt-create&edit=' + response.data.post_id;
                });
            });

            $(document).on('click', '.pagebolt-toggle-status', function() {
                var $btn = $(this);
                var postId = $btn.data('id');
                PageBoltAdmin.ajaxAction('pagebolt_toggle_status', { post_id: postId }, function(response) {
                    var $row = $('tr[data-post-id="' + postId + '"]');
                    var isPublished = response.data.status === 'publish';
                    $row.find('.pagebolt-status')
                        .removeClass('pagebolt-status-publish pagebolt-status-draft')
                        .addClass(isPublished ? 'pagebolt-status-publish' : 'pagebolt-status-draft')
                        .text(isPublished ? 'Published' : 'Draft');
                    $btn.text(isPublished ? 'Unpublish' : 'Publish');
                });
            });

            $(document).on('click', '.pagebolt-copy-url', function() {
                var url = $(this).data('url');
                navigator.clipboard.writeText(url).then(function() {
                    PageBoltAdmin.showToast('URL copied to clipboard!', 'success');
                });
            });

            // Collapsible sections
            $(document).on('click', '.pagebolt-group-header', function(e) {
                if ($(e.target).closest('.pagebolt-section-toggle').length) return;
                $(this).closest('.pagebolt-field-group').toggleClass('collapsed');
            });

            // Section visibility toggle
            $(document).on('change', '.pagebolt-section-toggle input', function() {
                var $group = $(this).closest('.pagebolt-field-group');
                $group.toggleClass('section-disabled', !this.checked);
            });

            // Repeatable: add item
            $(document).on('click', '.pagebolt-repeat-add', function() {
                var $list = $(this).closest('.pagebolt-repeat-wrapper').find('.pagebolt-repeat-list');
                var tmpl = $(this).data('template');
                var idx = $list.children().length;
                var html = PageBoltAdmin.repeatTemplates[tmpl](idx);
                $list.append(html);
            });

            // Repeatable: remove item
            $(document).on('click', '.pagebolt-repeat-remove', function() {
                $(this).closest('.pagebolt-repeat-item').slideUp(200, function() { $(this).remove(); });
            });

            // Content image upload
            $(document).on('click', '.pagebolt-upload-img-btn', function(e) {
                e.preventDefault();
                var $wrapper = $(this).closest('.pagebolt-image-upload');
                PageBoltAdmin.openContentImageUploader($wrapper);
            });

            // Content image remove
            $(document).on('click', '.pagebolt-remove-img-btn', function(e) {
                e.preventDefault();
                var $wrapper = $(this).closest('.pagebolt-image-upload');
                $wrapper.find('.pagebolt-image-input').val('');
                $wrapper.find('.pagebolt-image-thumb').html('');
                $(this).hide();
            });

            // Legacy benefit add/remove
            $(document).on('click', '.pagebolt-add-benefit', function() {
                var $list = $(this).siblings('.pagebolt-benefits-list');
                var count = $list.find('.pagebolt-benefit-item').length;
                $list.append(
                    '<div class="pagebolt-benefit-item">' +
                    '<input type="text" name="benefits[]" placeholder="Benefit ' + (count + 1) + '">' +
                    '<button type="button" class="pagebolt-benefit-remove">&times;</button>' +
                    '</div>'
                );
            });

            $(document).on('click', '.pagebolt-benefit-remove', function() {
                $(this).closest('.pagebolt-benefit-item').remove();
            });
        },

        // ── Repeatable item templates ──
        repeatTemplates: {
            ingredient: function(idx) {
                return '<div class="pagebolt-repeat-item">' +
                    '<div class="pagebolt-repeat-item-header">' +
                        '<strong>Ingredient ' + (idx + 1) + '</strong>' +
                        '<button type="button" class="pagebolt-repeat-remove">&times;</button>' +
                    '</div>' +
                    '<input type="text" data-key="name" placeholder="Ingredient name" class="pagebolt-content-field">' +
                    '<textarea data-key="benefits" placeholder="One benefit per line" class="pagebolt-content-field" rows="3"></textarea>' +
                '</div>';
            },
            bonus: function(idx) {
                return '<div class="pagebolt-repeat-item">' +
                    '<div class="pagebolt-repeat-item-header">' +
                        '<strong>Bonus ' + (idx + 1) + '</strong>' +
                        '<button type="button" class="pagebolt-repeat-remove">&times;</button>' +
                    '</div>' +
                    '<input type="text" data-key="title" placeholder="Bonus title" class="pagebolt-content-field">' +
                    '<textarea data-key="description" placeholder="Bonus description" class="pagebolt-content-field" rows="2"></textarea>' +
                    '<input type="number" data-key="original_price" placeholder="Original price (e.g. 55)" class="pagebolt-content-field" style="max-width:160px">' +
                '</div>';
            },
            testimonial: function(idx) {
                return '<div class="pagebolt-repeat-item">' +
                    '<div class="pagebolt-repeat-item-header">' +
                        '<strong>Testimonial ' + (idx + 1) + '</strong>' +
                        '<button type="button" class="pagebolt-repeat-remove">&times;</button>' +
                    '</div>' +
                    '<div class="pagebolt-repeat-row">' +
                        '<input type="text" data-key="name" placeholder="Name" class="pagebolt-content-field">' +
                        '<input type="text" data-key="location" placeholder="Location" class="pagebolt-content-field">' +
                    '</div>' +
                    '<input type="text" data-key="headline" placeholder="Short headline" class="pagebolt-content-field">' +
                    '<textarea data-key="quote" placeholder="Testimonial quote" class="pagebolt-content-field" rows="2"></textarea>' +
                '</div>';
            },
            pricing: function(idx) {
                return '<div class="pagebolt-repeat-item">' +
                    '<div class="pagebolt-repeat-item-header">' +
                        '<strong>Pricing Option ' + (idx + 1) + '</strong>' +
                        '<button type="button" class="pagebolt-repeat-remove">&times;</button>' +
                    '</div>' +
                    '<div class="pagebolt-repeat-row">' +
                        '<select data-key="variant" class="pagebolt-content-field">' +
                            '<option value="basic">Basic</option>' +
                            '<option value="popular">Most Popular</option>' +
                            '<option value="best-value">Best Value</option>' +
                        '</select>' +
                        '<input type="text" data-key="label" placeholder="e.g. 2 BOTTLES" class="pagebolt-content-field">' +
                    '</div>' +
                    '<div class="pagebolt-repeat-row">' +
                        '<input type="number" data-key="supply_days" placeholder="Supply days" class="pagebolt-content-field">' +
                        '<input type="number" data-key="price_per_unit" placeholder="Price/unit" class="pagebolt-content-field">' +
                        '<input type="number" data-key="total_price" placeholder="Total price" class="pagebolt-content-field">' +
                    '</div>' +
                    '<div class="pagebolt-repeat-row">' +
                        '<input type="number" data-key="original_price" placeholder="Original price" class="pagebolt-content-field">' +
                        '<input type="text" data-key="shipping" placeholder="Shipping (e.g. FREE)" class="pagebolt-content-field">' +
                    '</div>' +
                    '<div class="pagebolt-form-group"><label>Link</label>' +
                        '<input type="url" data-key="link" placeholder="https://..." class="pagebolt-content-field">' +
                    '</div>' +
                    '<div class="pagebolt-form-group"><label>Product image</label>' +
                        '<div class="pagebolt-image-upload">' +
                            '<input type="hidden" data-key="image" class="pagebolt-image-input pagebolt-content-field" value="">' +
                            '<div class="pagebolt-image-thumb"></div>' +
                            '<button type="button" class="pagebolt-btn pagebolt-btn-secondary pagebolt-upload-img-btn">Upload Image</button>' +
                            '<button type="button" class="pagebolt-remove-img-btn" style="display:none">&times; Remove</button>' +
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
                    '<input type="text" data-key="question" placeholder="Question" class="pagebolt-content-field">' +
                    '<textarea data-key="answer" placeholder="Answer" class="pagebolt-content-field" rows="2"></textarea>' +
                '</div>';
            },
            badge: function(idx) {
                return '<div class="pagebolt-repeat-item">' +
                    '<div class="pagebolt-repeat-item-header">' +
                        '<strong>Badge ' + (idx + 1) + '</strong>' +
                        '<button type="button" class="pagebolt-repeat-remove">&times;</button>' +
                    '</div>' +
                    '<input type="text" data-key="line1" placeholder="Top line" class="pagebolt-content-field">' +
                    '<input type="text" data-key="line2" placeholder="Main text (bold)" class="pagebolt-content-field">' +
                    '<input type="text" data-key="line3" placeholder="Bottom line" class="pagebolt-content-field">' +
                '</div>';
            }
        },

        checkUrlParams: function() {
            var urlParams = new URLSearchParams(window.location.search);
            var template = urlParams.get('template');
            var editId = urlParams.get('edit');

            if (template) {
                this.selectedTemplate = template;
                this.goToStep(2);
            }

            if (editId) {
                this.loadPresell(editId);
            }
        },

        goToStep: function(step) {
            this.currentStep = step;

            $('.pagebolt-step').removeClass('active completed');
            $('.pagebolt-step').each(function() {
                var s = $(this).data('step');
                if (s < step) $(this).addClass('completed');
                if (s === step) $(this).addClass('active');
            });

            $('.pagebolt-step-content').removeClass('active');
            $('.pagebolt-step-content[data-step="' + step + '"]').addClass('active');

            if (step === 3) {
                this.loadContentFields();
            }

            if (step === 4) {
                this.updateChecklist();
            }
        },

        validateCurrentStep: function() {
            if (this.currentStep === 1 && !this.selectedTemplate) {
                this.showToast('Please select a template first.', 'error');
                return false;
            }

            if (this.currentStep === 2) {
                var link = $('#pagebolt-affiliate-link').val();
                var name = $('#pagebolt-product-name').val();
                if (!link) {
                    this.showToast('Please enter your affiliate link.', 'error');
                    $('#pagebolt-affiliate-link').focus();
                    return false;
                }
                if (!name) {
                    this.showToast('Please enter a product name.', 'error');
                    $('#pagebolt-product-name').focus();
                    return false;
                }
            }

            return true;
        },

        loadContentFields: function() {
            var $container = $('#pagebolt-content-fields');

            if (this._contentBuilt === this.selectedTemplate && $container.children().length > 0) {
                return;
            }

            var fields = this.getTemplateFields(this.selectedTemplate);
            $container.html(fields);
            this._contentBuilt = this.selectedTemplate;

            if (this._loadedContent) {
                this.populateContentFields(this._loadedContent);
            }
        },

        getTemplateFields: function(template) {
            var aiBadge = '<span class="pagebolt-ai-badge" title="AI generation coming soon">AI (soon)</span>';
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
                    html += this.buildSection('Review Title', 'headline', 'input', 'e.g. Product X Review: Is It Worth It?', aiBadge);
                    html += this.buildSection('Introduction', 'intro', 'textarea', 'Introduce the review', aiBadge);
                    html += this.buildSection('How the Review Was Done', 'methodology', 'textarea', 'Explain your review methodology', aiBadge);
                    html += this.buildSection('Who Is It For', 'target_audience', 'textarea', 'Describe the ideal user', aiBadge);
                    html += this.buildSection('Key Benefits', 'benefits', 'benefits', '', aiBadge);
                    html += this.buildSection('Pros', 'pros', 'textarea', 'One pro per line', aiBadge);
                    html += this.buildSection('Cons', 'cons', 'textarea', 'One con per line', aiBadge);
                    html += this.buildSection('Comparison with Alternatives', 'comparison', 'textarea', 'How it compares to similar products');
                    html += this.buildSection('Price & Guarantee', 'price_guarantee', 'textarea', 'Price details and guarantee info');
                    html += this.buildSection('FAQ', 'faq', 'textarea', 'Enter FAQ in format: Q: question | A: answer (one per line)', aiBadge);
                    html += this.buildSection('CTA Text', 'cta_text', 'input', 'e.g. Check Official Price');
                    html += this.buildSection('Affiliate Disclosure', 'disclosure', 'textarea', 'e.g. This page contains affiliate links...', aiBadge);
                    break;
            }

            return html;
        },

        // ── Simple Presell template: product CTA page ──
        buildSimplePresellFields: function() {
            var d = (pagebolt.template_defaults && pagebolt.template_defaults.simple) || {};
            var aiBadge = '<span class="pagebolt-ai-badge" title="AI generation coming soon">AI (soon)</span>';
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
                    '<button type="button" class="pagebolt-btn pagebolt-btn-secondary pagebolt-upload-img-btn">Upload Image</button>' +
                    '<button type="button" class="pagebolt-remove-img-btn"' + (hasImg ? '' : ' style="display:none"') + '>&times; Remove</button>' +
                '</div>';
            }

            var se = (PageBoltAdmin._loadedContent && PageBoltAdmin._loadedContent.sections_enabled) || (d.sections_enabled || {});
            function sectionToggle(name) {
                var on = se[name] !== undefined ? !!se[name] : true;
                return '<label class="pagebolt-section-toggle" title="Show/hide on page"><input type="checkbox" data-toggle-section="' + name + '"' + (on ? ' checked' : '') + '><span class="pagebolt-toggle-slider"></span></label>';
            }

            // Hero
            html += '<div class="pagebolt-field-group' + (se.hero === false ? ' section-disabled' : '') + '" data-section-name="hero">';
            html += '<div class="pagebolt-group-header">' + sectionToggle('hero') + '<span class="pagebolt-group-toggle">▾</span> Hero ' + aiBadge + '</div>';
            html += '<div class="pagebolt-group-body">';
            html += '<div class="pagebolt-form-group"><label>Title</label><input type="text" data-section="hero" data-key="title" value="' + esc(d.hero && d.hero.title) + '" class="pagebolt-content-field" placeholder="Product name"></div>';
            html += '<div class="pagebolt-form-group"><label>Subtitle</label><input type="text" data-section="hero" data-key="subtitle" value="' + esc(d.hero && d.hero.subtitle) + '" class="pagebolt-content-field" placeholder="Short tagline"></div>';
            html += '<div class="pagebolt-form-group"><label>Star rating (1-5)</label><input type="number" data-section="hero" data-key="rating" value="' + (d.hero && d.hero.rating || 5) + '" class="pagebolt-content-field" min="0" max="5" style="max-width:80px"></div>';
            html += '</div></div>';

            // Product Image
            html += '<div class="pagebolt-field-group' + (se.product_image === false ? ' section-disabled' : '') + '" data-section-name="product_image">';
            html += '<div class="pagebolt-group-header">' + sectionToggle('product_image') + '<span class="pagebolt-group-toggle">▾</span> Product Image</div>';
            html += '<div class="pagebolt-group-body">';
            html += '<div class="pagebolt-form-group"><label>Main product image</label>' + imgUpload('product_image', '_value', (d.product_image) || '') + '</div>';
            html += '</div></div>';

            // CTA
            html += '<div class="pagebolt-field-group' + (se.cta === false ? ' section-disabled' : '') + '" data-section-name="cta">';
            html += '<div class="pagebolt-group-header">' + sectionToggle('cta') + '<span class="pagebolt-group-toggle">▾</span> CTA Button</div>';
            html += '<div class="pagebolt-group-body">';
            html += '<div class="pagebolt-form-group"><label>Button text</label><input type="text" data-section="cta" data-key="text" value="' + esc(d.cta && d.cta.text) + '" class="pagebolt-content-field" placeholder="Click here now to access"></div>';
            html += '<div class="pagebolt-form-group"><label>Button link (leave empty to use affiliate link)</label><input type="url" data-section="cta" data-key="link" value="' + esc(d.cta && d.cta.link) + '" class="pagebolt-content-field" placeholder="https://..."></div>';
            html += '</div></div>';

            // Trust Badges
            var badgeItems = d.badges || [];
            html += '<div class="pagebolt-field-group' + (se.badges === false ? ' section-disabled' : '') + '" data-section-name="badges">';
            html += '<div class="pagebolt-group-header">' + sectionToggle('badges') + '<span class="pagebolt-group-toggle">▾</span> Trust Badges</div>';
            html += '<div class="pagebolt-group-body">';
            html += '<div class="pagebolt-repeat-wrapper" data-section="badges" data-key="_array">';
            html += '<div class="pagebolt-repeat-list">';
            for (var b = 0; b < badgeItems.length; b++) {
                html += '<div class="pagebolt-repeat-item">';
                html += '<div class="pagebolt-repeat-item-header"><strong>Badge ' + (b+1) + '</strong><button type="button" class="pagebolt-repeat-remove">&times;</button></div>';
                html += '<input type="text" data-key="line1" value="' + esc(badgeItems[b].line1) + '" class="pagebolt-content-field" placeholder="Top line">';
                html += '<input type="text" data-key="line2" value="' + esc(badgeItems[b].line2) + '" class="pagebolt-content-field" placeholder="Main text (bold)">';
                html += '<input type="text" data-key="line3" value="' + esc(badgeItems[b].line3) + '" class="pagebolt-content-field" placeholder="Bottom line">';
                html += '</div>';
            }
            html += '</div>';
            html += '<button type="button" class="pagebolt-btn pagebolt-btn-secondary pagebolt-repeat-add" data-template="badge">+ Add badge</button>';
            html += '</div>';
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
            html += '<div class="pagebolt-form-group"><label>Copyright text</label><input type="text" data-section="footer" data-key="copyright" value="' + esc(d.footer && d.footer.copyright) + '" class="pagebolt-content-field" placeholder="All Rights Reserved"></div>';
            html += '</div></div>';

            return html;
        },

        // ── Cookie Consent template: accordion fields with toggles ──
        buildCookieFields: function() {
            var d = (pagebolt.template_defaults && pagebolt.template_defaults.cookie) || {};
            var aiBadge = '<span class="pagebolt-ai-badge" title="AI generation coming soon">AI (soon)</span>';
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
                return '<label class="pagebolt-section-toggle" title="Show/hide on page"><input type="checkbox" data-toggle-section="' + name + '"' + (on ? ' checked' : '') + '><span class="pagebolt-toggle-slider"></span></label>';
            }

            // Consent Text
            html += '<div class="pagebolt-field-group' + (se.consent_text === false ? ' section-disabled' : '') + '" data-section-name="consent_text">';
            html += '<div class="pagebolt-group-header">' + sectionToggle('consent_text') + '<span class="pagebolt-group-toggle">▾</span> Consent Text ' + aiBadge + '</div>';
            html += '<div class="pagebolt-group-body">';
            html += '<div class="pagebolt-form-group"><label>Cookie consent message</label><textarea data-section="consent_text" data-key="_value" class="pagebolt-content-field" rows="3" placeholder="Explain how your site uses cookies...">' + esc(d.consent_text) + '</textarea></div>';
            html += '</div></div>';

            // Buttons
            html += '<div class="pagebolt-field-group' + (se.buttons === false ? ' section-disabled' : '') + '" data-section-name="buttons">';
            html += '<div class="pagebolt-group-header">' + sectionToggle('buttons') + '<span class="pagebolt-group-toggle">▾</span> Buttons</div>';
            html += '<div class="pagebolt-group-body">';
            html += '<div class="pagebolt-form-group"><label>Accept button text</label><input type="text" data-section="accept_text" data-key="_value" value="' + esc(d.accept_text) + '" class="pagebolt-content-field" placeholder="Accept All Cookies"></div>';
            html += '<div class="pagebolt-form-group"><label>Decline button text</label><input type="text" data-section="decline_text" data-key="_value" value="' + esc(d.decline_text) + '" class="pagebolt-content-field" placeholder="Decline"></div>';
            html += '<div class="pagebolt-form-group"><label>Manage preferences text (leave empty to hide)</label><input type="text" data-section="manage_text" data-key="_value" value="' + esc(d.manage_text) + '" class="pagebolt-content-field" placeholder="Manage Preferences"></div>';
            html += '</div></div>';

            // Cookie Policy Link
            html += '<div class="pagebolt-field-group' + (se.cookie_policy === false ? ' section-disabled' : '') + '" data-section-name="cookie_policy">';
            html += '<div class="pagebolt-group-header">' + sectionToggle('cookie_policy') + '<span class="pagebolt-group-toggle">▾</span> Cookie Policy Link</div>';
            html += '<div class="pagebolt-group-body">';
            html += '<div class="pagebolt-form-group"><label>URL to your cookie policy page</label><input type="url" data-section="cookie_policy_url" data-key="_value" value="' + esc(d.cookie_policy_url) + '" class="pagebolt-content-field" placeholder="https://yoursite.com/cookie-policy"></div>';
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
            html += '<div class="pagebolt-form-group"><label>Copyright text</label><input type="text" data-section="footer" data-key="copyright" value="' + esc(d.footer && d.footer.copyright) + '" class="pagebolt-content-field" placeholder="All Rights Reserved"></div>';
            html += '</div></div>';

            return html;
        },

        // ── Age Verification template: modal fields with toggles ──
        buildAgeFields: function() {
            var d = (pagebolt.template_defaults && pagebolt.template_defaults.age) || {};
            var aiBadge = '<span class="pagebolt-ai-badge" title="AI generation coming soon">AI (soon)</span>';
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
                return '<label class="pagebolt-section-toggle" title="Show/hide on page"><input type="checkbox" data-toggle-section="' + name + '"' + (on ? ' checked' : '') + '><span class="pagebolt-toggle-slider"></span></label>';
            }

            // Badge
            html += '<div class="pagebolt-field-group' + (se.badge === false ? ' section-disabled' : '') + '" data-section-name="badge">';
            html += '<div class="pagebolt-group-header">' + sectionToggle('badge') + '<span class="pagebolt-group-toggle">▾</span> Age Badge</div>';
            html += '<div class="pagebolt-group-body">';
            html += '<div class="pagebolt-form-group"><label>Badge text</label><input type="text" data-section="badge_text" data-key="_value" value="' + esc(d.badge_text) + '" class="pagebolt-content-field" placeholder="18+"></div>';
            html += '</div></div>';

            // Modal Content
            html += '<div class="pagebolt-field-group' + (se.modal_content === false ? ' section-disabled' : '') + '" data-section-name="modal_content">';
            html += '<div class="pagebolt-group-header">' + sectionToggle('modal_content') + '<span class="pagebolt-group-toggle">▾</span> Modal Content ' + aiBadge + '</div>';
            html += '<div class="pagebolt-group-body">';
            html += '<div class="pagebolt-form-group"><label>Title</label><input type="text" data-section="title" data-key="_value" value="' + esc(d.title) + '" class="pagebolt-content-field" placeholder="Age Confirmation"></div>';
            html += '<div class="pagebolt-form-group"><label>Description</label><textarea data-section="description" data-key="_value" class="pagebolt-content-field" rows="3" placeholder="Explain the age requirement...">' + esc(d.description) + '</textarea></div>';
            html += '</div></div>';

            // Buttons
            html += '<div class="pagebolt-field-group' + (se.buttons === false ? ' section-disabled' : '') + '" data-section-name="buttons">';
            html += '<div class="pagebolt-group-header">' + sectionToggle('buttons') + '<span class="pagebolt-group-toggle">▾</span> Buttons</div>';
            html += '<div class="pagebolt-group-body">';
            html += '<div class="pagebolt-form-group"><label>Confirm button text</label><input type="text" data-section="confirm_text" data-key="_value" value="' + esc(d.confirm_text) + '" class="pagebolt-content-field" placeholder="Yes, I am 18+"></div>';
            html += '<div class="pagebolt-form-group"><label>Decline button text</label><input type="text" data-section="decline_text" data-key="_value" value="' + esc(d.decline_text) + '" class="pagebolt-content-field" placeholder="No"></div>';
            html += '</div></div>';

            // Underage Message
            html += '<div class="pagebolt-field-group' + (se.underage_message === false ? ' section-disabled' : '') + '" data-section-name="underage_message">';
            html += '<div class="pagebolt-group-header">' + sectionToggle('underage_message') + '<span class="pagebolt-group-toggle">▾</span> Underage Message</div>';
            html += '<div class="pagebolt-group-body">';
            html += '<div class="pagebolt-form-group"><label>Message shown when user clicks "No"</label><textarea data-section="underage_message" data-key="_value" class="pagebolt-content-field" rows="2" placeholder="Sorry, you must be 18 years or older...">' + esc(d.underage_message) + '</textarea></div>';
            html += '</div></div>';

            // Terms Notice
            html += '<div class="pagebolt-field-group' + (se.terms === false ? ' section-disabled' : '') + '" data-section-name="terms">';
            html += '<div class="pagebolt-group-header">' + sectionToggle('terms') + '<span class="pagebolt-group-toggle">▾</span> Terms Notice</div>';
            html += '<div class="pagebolt-group-body">';
            html += '<div class="pagebolt-form-group"><label>Terms text at bottom of modal</label><textarea data-section="terms_text" data-key="_value" class="pagebolt-content-field" rows="2" placeholder="By confirming, you agree to our Terms...">' + esc(d.terms_text) + '</textarea></div>';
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
            html += '<div class="pagebolt-form-group"><label>Copyright text</label><input type="text" data-section="footer" data-key="copyright" value="' + esc(d.footer && d.footer.copyright) + '" class="pagebolt-content-field" placeholder="All Rights Reserved"></div>';
            html += '</div></div>';

            return html;
        },

        // ── Robust template: full structured fields with defaults ──
        buildRobustFields: function() {
            var d = (pagebolt.template_defaults && pagebolt.template_defaults.robust) || {};
            var aiBadge = '<span class="pagebolt-ai-badge" title="AI generation coming soon">AI (soon)</span>';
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
                return '<label class="pagebolt-section-toggle" title="Show/hide on page"><input type="checkbox" data-toggle-section="' + name + '"' + (on ? ' checked' : '') + '><span class="pagebolt-toggle-slider"></span></label>';
            }

            function imgUpload(sectionAttr, keyName, currentVal) {
                var dataAttrs = keyName ? 'data-key="' + keyName + '"' : '';
                if (sectionAttr) dataAttrs = 'data-section="' + sectionAttr + '" ' + dataAttrs;
                var hasImg = currentVal && currentVal.length > 0;
                var thumb = hasImg ? '<img src="' + esc(currentVal) + '" alt="">' : '';
                return '<div class="pagebolt-image-upload">' +
                    '<input type="hidden" ' + dataAttrs + ' class="pagebolt-image-input pagebolt-content-field" value="' + esc(currentVal) + '">' +
                    '<div class="pagebolt-image-thumb">' + thumb + '</div>' +
                    '<button type="button" class="pagebolt-btn pagebolt-btn-secondary pagebolt-upload-img-btn">Upload Image</button>' +
                    '<button type="button" class="pagebolt-remove-img-btn"' + (hasImg ? '' : ' style="display:none"') + '>&times; Remove</button>' +
                '</div>';
            }

            // Hero
            html += '<div class="pagebolt-field-group' + (se.hero === false ? ' section-disabled' : '') + '" data-section-name="hero">';
            html += '<div class="pagebolt-group-header">' + sectionToggle('hero') + '<span class="pagebolt-group-toggle">▾</span> Hero Section ' + aiBadge + '</div>';
            html += '<div class="pagebolt-group-body">';
            html += '<div class="pagebolt-form-group"><label>Badge text</label><input type="text" data-section="hero" data-key="badge" value="' + esc(d.hero && d.hero.badge) + '" class="pagebolt-content-field" placeholder="e.g. Brand New Formula"></div>';
            html += '<div class="pagebolt-form-group"><label>Headline</label><input type="text" data-section="hero" data-key="headline" value="' + esc(d.hero && d.hero.headline) + '" class="pagebolt-content-field" placeholder="Main headline"></div>';
            html += '<div class="pagebolt-form-group"><label>Subheadline</label><textarea data-section="hero" data-key="subheadline" class="pagebolt-content-field" rows="2" placeholder="Supporting text">' + esc(d.hero && d.hero.subheadline) + '</textarea></div>';
            html += '</div></div>';

            // Problem / Discovery
            html += '<div class="pagebolt-field-group' + (se.problem === false ? ' section-disabled' : '') + '" data-section-name="problem">';
            html += '<div class="pagebolt-group-header">' + sectionToggle('problem') + '<span class="pagebolt-group-toggle">▾</span> Problem / Discovery ' + aiBadge + '</div>';
            html += '<div class="pagebolt-group-body">';
            html += '<div class="pagebolt-form-group"><label>Label / date</label><input type="text" data-section="problem" data-key="label" value="' + esc(d.problem && d.problem.label) + '" class="pagebolt-content-field"></div>';
            html += '<div class="pagebolt-form-group"><label>Main text</label><textarea data-section="problem" data-key="text" class="pagebolt-content-field" rows="3">' + esc(d.problem && d.problem.text) + '</textarea></div>';
            html += '<div class="pagebolt-form-group"><label>Hint / hook</label><input type="text" data-section="problem" data-key="hint" value="' + esc(d.problem && d.problem.hint) + '" class="pagebolt-content-field"></div>';
            html += '<div class="pagebolt-form-group"><label>Detail text</label><textarea data-section="problem" data-key="detail" class="pagebolt-content-field" rows="3">' + esc(d.problem && d.problem.detail) + '</textarea></div>';
            html += '<div class="pagebolt-form-group"><label>Reference link text</label><input type="text" data-section="problem" data-key="ref_link_text" value="' + esc(d.problem && d.problem.ref_link_text) + '" class="pagebolt-content-field" placeholder="e.g. Reference Link"></div>';
            html += '</div></div>';

            // Solution / About
            html += '<div class="pagebolt-field-group' + (se.solution === false ? ' section-disabled' : '') + '" data-section-name="solution">';
            html += '<div class="pagebolt-group-header">' + sectionToggle('solution') + '<span class="pagebolt-group-toggle">▾</span> Solution / About ' + aiBadge + '</div>';
            html += '<div class="pagebolt-group-body">';
            html += '<div class="pagebolt-form-group"><label>Banner text</label><input type="text" data-section="solution" data-key="banner" value="' + esc(d.solution && d.solution.banner) + '" class="pagebolt-content-field"></div>';
            html += '<div class="pagebolt-form-group"><label>Headline</label><input type="text" data-section="solution" data-key="headline" value="' + esc(d.solution && d.solution.headline) + '" class="pagebolt-content-field"></div>';
            html += '<div class="pagebolt-form-group"><label>Description</label><textarea data-section="solution" data-key="text" class="pagebolt-content-field" rows="3">' + esc(d.solution && d.solution.text) + '</textarea></div>';
            html += '<div class="pagebolt-form-group"><label>Additional text</label><textarea data-section="solution" data-key="extra" class="pagebolt-content-field" rows="2">' + esc(d.solution && d.solution.extra) + '</textarea></div>';
            html += '</div></div>';

            // Expert Trust
            html += '<div class="pagebolt-field-group' + (se.trust === false ? ' section-disabled' : '') + '" data-section-name="trust">';
            html += '<div class="pagebolt-group-header">' + sectionToggle('trust') + '<span class="pagebolt-group-toggle">▾</span> Expert Trust</div>';
            html += '<div class="pagebolt-group-body">';
            html += '<div class="pagebolt-form-group"><label>Expert photo</label>' + imgUpload('trust', 'image', (d.trust && d.trust.image) || '') + '</div>';
            html += '<div class="pagebolt-form-group"><label>Expert quote</label><textarea data-section="trust" data-key="text" class="pagebolt-content-field" rows="2">' + esc(d.trust && d.trust.text) + '</textarea></div>';
            html += '</div></div>';

            // Ingredients
            var ingItems = (d.ingredients && d.ingredients.items) || [];
            html += '<div class="pagebolt-field-group' + (se.ingredients === false ? ' section-disabled' : '') + '" data-section-name="ingredients">';
            html += '<div class="pagebolt-group-header">' + sectionToggle('ingredients') + '<span class="pagebolt-group-toggle">▾</span> Ingredients / Features ' + aiBadge + '</div>';
            html += '<div class="pagebolt-group-body">';
            html += '<div class="pagebolt-form-group"><label>Section headline</label><input type="text" data-section="ingredients" data-key="headline" value="' + esc(d.ingredients && d.ingredients.headline) + '" class="pagebolt-content-field"></div>';
            html += '<div class="pagebolt-form-group"><label>Section description</label><textarea data-section="ingredients" data-key="description" class="pagebolt-content-field" rows="2">' + esc(d.ingredients && d.ingredients.description) + '</textarea></div>';
            html += '<div class="pagebolt-repeat-wrapper" data-section="ingredients" data-key="items">';
            html += '<div class="pagebolt-repeat-list">';
            for (var i = 0; i < ingItems.length; i++) {
                html += '<div class="pagebolt-repeat-item">';
                html += '<div class="pagebolt-repeat-item-header"><strong>Ingredient ' + (i+1) + '</strong><button type="button" class="pagebolt-repeat-remove">&times;</button></div>';
                html += '<input type="text" data-key="name" value="' + esc(ingItems[i].name) + '" class="pagebolt-content-field" placeholder="Ingredient name">';
                html += '<textarea data-key="benefits" class="pagebolt-content-field" rows="3" placeholder="One benefit per line">' + esc((ingItems[i].benefits || []).join('\n')) + '</textarea>';
                html += '</div>';
            }
            html += '</div>';
            html += '<button type="button" class="pagebolt-btn pagebolt-btn-secondary pagebolt-repeat-add" data-template="ingredient">+ Add ingredient</button>';
            html += '</div>';
            html += '</div></div>';

            // Checklist
            var checkItems = (d.checklist || []).join('\n');
            html += '<div class="pagebolt-field-group' + (se.checklist === false ? ' section-disabled' : '') + '" data-section-name="checklist">';
            html += '<div class="pagebolt-group-header">' + sectionToggle('checklist') + '<span class="pagebolt-group-toggle">▾</span> Checklist</div>';
            html += '<div class="pagebolt-group-body">';
            html += '<div class="pagebolt-form-group"><label>Items (one per line)</label><textarea data-section="checklist" data-key="_array" class="pagebolt-content-field" rows="3">' + esc(checkItems) + '</textarea></div>';
            html += '</div></div>';

            // Bonuses
            var bonusItems = (d.bonuses && d.bonuses.items) || [];
            html += '<div class="pagebolt-field-group' + (se.bonuses === false ? ' section-disabled' : '') + '" data-section-name="bonuses">';
            html += '<div class="pagebolt-group-header">' + sectionToggle('bonuses') + '<span class="pagebolt-group-toggle">▾</span> Bonuses</div>';
            html += '<div class="pagebolt-group-body">';
            html += '<div class="pagebolt-form-group"><label>Section headline</label><input type="text" data-section="bonuses" data-key="headline" value="' + esc(d.bonuses && d.bonuses.headline) + '" class="pagebolt-content-field"></div>';
            html += '<div class="pagebolt-form-group pagebolt-form-row"><label>Price label</label><input type="text" data-section="bonuses" data-key="rrp_label" value="' + esc(d.bonuses && d.bonuses.rrp_label) + '" class="pagebolt-content-field" placeholder="RRP" style="max-width:120px"><label>Free label</label><input type="text" data-section="bonuses" data-key="free_label" value="' + esc(d.bonuses && d.bonuses.free_label) + '" class="pagebolt-content-field" placeholder="FREE" style="max-width:120px"></div>';
            html += '<div class="pagebolt-repeat-wrapper" data-section="bonuses" data-key="items">';
            html += '<div class="pagebolt-repeat-list">';
            for (var b = 0; b < bonusItems.length; b++) {
                html += '<div class="pagebolt-repeat-item">';
                html += '<div class="pagebolt-repeat-item-header"><strong>Bonus ' + (b+1) + '</strong><button type="button" class="pagebolt-repeat-remove">&times;</button></div>';
                html += '<input type="text" data-key="title" value="' + esc(bonusItems[b].title) + '" class="pagebolt-content-field" placeholder="Bonus title">';
                html += '<textarea data-key="description" class="pagebolt-content-field" rows="2" placeholder="Description">' + esc(bonusItems[b].description) + '</textarea>';
                html += '<input type="number" data-key="original_price" value="' + (bonusItems[b].original_price || '') + '" class="pagebolt-content-field" placeholder="Original price" style="max-width:160px">';
                html += '</div>';
            }
            html += '</div>';
            html += '<button type="button" class="pagebolt-btn pagebolt-btn-secondary pagebolt-repeat-add" data-template="bonus">+ Add bonus</button>';
            html += '</div>';
            html += '<div class="pagebolt-form-group"><label>Footer text</label><textarea data-section="bonuses" data-key="footer" class="pagebolt-content-field" rows="2">' + esc(d.bonuses && d.bonuses.footer) + '</textarea></div>';
            html += '</div></div>';

            // Testimonials
            var testItems = (d.testimonials && d.testimonials.items) || [];
            html += '<div class="pagebolt-field-group' + (se.testimonials === false ? ' section-disabled' : '') + '" data-section-name="testimonials">';
            html += '<div class="pagebolt-group-header">' + sectionToggle('testimonials') + '<span class="pagebolt-group-toggle">▾</span> Testimonials</div>';
            html += '<div class="pagebolt-group-body">';
            html += '<div class="pagebolt-form-group"><label>Banner text</label><input type="text" data-section="testimonials" data-key="banner" value="' + esc(d.testimonials && d.testimonials.banner) + '" class="pagebolt-content-field"></div>';
            html += '<div class="pagebolt-repeat-wrapper" data-section="testimonials" data-key="items">';
            html += '<div class="pagebolt-repeat-list">';
            for (var t = 0; t < testItems.length; t++) {
                html += '<div class="pagebolt-repeat-item">';
                html += '<div class="pagebolt-repeat-item-header"><strong>Testimonial ' + (t+1) + '</strong><button type="button" class="pagebolt-repeat-remove">&times;</button></div>';
                html += '<div class="pagebolt-repeat-row">';
                html += '<input type="text" data-key="name" value="' + esc(testItems[t].name) + '" class="pagebolt-content-field" placeholder="Name">';
                html += '<input type="text" data-key="location" value="' + esc(testItems[t].location) + '" class="pagebolt-content-field" placeholder="Location">';
                html += '</div>';
                html += '<input type="text" data-key="headline" value="' + esc(testItems[t].headline) + '" class="pagebolt-content-field" placeholder="Short headline">';
                html += '<textarea data-key="quote" class="pagebolt-content-field" rows="2" placeholder="Quote">' + esc(testItems[t].quote) + '</textarea>';
                html += '</div>';
            }
            html += '</div>';
            html += '<button type="button" class="pagebolt-btn pagebolt-btn-secondary pagebolt-repeat-add" data-template="testimonial">+ Add testimonial</button>';
            html += '</div>';
            html += '</div></div>';

            // Pricing
            var priceItems = (d.pricing && d.pricing.options) || [];
            html += '<div class="pagebolt-field-group' + (se.pricing === false ? ' section-disabled' : '') + '" data-section-name="pricing">';
            html += '<div class="pagebolt-group-header">' + sectionToggle('pricing') + '<span class="pagebolt-group-toggle">▾</span> Pricing</div>';
            html += '<div class="pagebolt-group-body">';
            html += '<div class="pagebolt-form-group"><label>Section headline</label><input type="text" data-section="pricing" data-key="headline" value="' + esc(d.pricing && d.pricing.headline) + '" class="pagebolt-content-field"></div>';
            html += '<div class="pagebolt-form-group pagebolt-form-row"><label>Currency</label><input type="text" data-section="pricing" data-key="currency" value="' + esc(d.pricing && d.pricing.currency) + '" class="pagebolt-content-field" placeholder="$" style="max-width:80px"><label>Unit label</label><input type="text" data-section="pricing" data-key="per_unit_label" value="' + esc(d.pricing && d.pricing.per_unit_label) + '" class="pagebolt-content-field" placeholder="/bottle" style="max-width:120px"><label>Supply label</label><input type="text" data-section="pricing" data-key="supply_label" value="' + esc(d.pricing && d.pricing.supply_label) + '" class="pagebolt-content-field" placeholder="Day Supply" style="max-width:140px"><label>Total label</label><input type="text" data-section="pricing" data-key="total_label" value="' + esc(d.pricing && d.pricing.total_label) + '" class="pagebolt-content-field" placeholder="Total:" style="max-width:120px"></div>';
            html += '<div class="pagebolt-form-group pagebolt-form-row"><label>Best Value badge</label><input type="text" data-section="pricing" data-key="best_value_badge" value="' + esc(d.pricing && d.pricing.best_value_badge) + '" class="pagebolt-content-field" placeholder="Best Value" style="max-width:160px"><label>Popular badge</label><input type="text" data-section="pricing" data-key="popular_badge" value="' + esc(d.pricing && d.pricing.popular_badge) + '" class="pagebolt-content-field" placeholder="Most Popular" style="max-width:160px"></div>';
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

        updateChecklist: function() {
            var link = $('#pagebolt-affiliate-link').val();
            var cta = $('#pagebolt-cta-text').val() || $('[data-section="hero"][data-key="headline"]').val();

            var disclosureField = $('[data-section="disclosure"]');
            if (!disclosureField.length) disclosureField = $('[name="content_disclosure"]');
            var hasDisclosure = disclosureField.length && disclosureField.val();

            this.setCheckItem('check-affiliate-link', !!link);
            this.setCheckItem('check-cta', !!cta);
            this.setCheckItem('check-disclosure', !!hasDisclosure);
        },

        setCheckItem: function(id, passed) {
            var $item = $('#' + id);
            $item.find('.pagebolt-check-icon').html(passed ? '&#9989;' : '&#10060;');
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

        savePresell: function(status) {
            var self = this;
            var contentData;

            if (self.selectedTemplate === 'robust' || self.selectedTemplate === 'simple' || self.selectedTemplate === 'cookie' || self.selectedTemplate === 'age') {
                contentData = self.collectRobustContent();
            } else {
                contentData = {};
                $('.pagebolt-content-field').each(function() {
                    var nameAttr = $(this).attr('name');
                    if (!nameAttr) return;
                    var name = nameAttr.replace('content_', '');
                    contentData[name] = $(this).val();
                });

                var benefits = [];
                $('input[name="benefits[]"]').each(function() {
                    var val = $(this).val().trim();
                    if (val) benefits.push(val);
                });
                contentData.benefits = benefits;
            }

            var data = {
                action: 'pagebolt_save_presell',
                nonce: pagebolt.nonce,
                post_id: self.postId,
                status: status,
                template: self.selectedTemplate,
                affiliate_link: $('#pagebolt-affiliate-link').val(),
                product_name: $('#pagebolt-product-name').val(),
                product_url: $('#pagebolt-product-url').val(),
                country: $('#pagebolt-country').val(),
                language: $('#pagebolt-language').val(),
                brand_name: $('#pagebolt-brand-name').val(),
                brand_logo: $('#pagebolt-brand-logo').val(),
                color_primary: $('#pagebolt-color-primary').val(),
                color_button: $('#pagebolt-color-button').val(),
                cta_text: $('#pagebolt-cta-text').val() || contentData.cta_text || '',
                main_image: $('#pagebolt-main-image').val(),
                slug: $('#pagebolt-slug').val(),
                utm_passthrough: 'on',
                content: JSON.stringify(contentData),
            };

            $.post(pagebolt.ajax_url, data, function(response) {
                if (response.success) {
                    self.postId = response.data.post_id;
                    self._loadedContent = contentData;
                    self.showToast(response.data.message, 'success');

                    if (status === 'publish' && response.data.permalink) {
                        setTimeout(function() {
                            window.open(response.data.permalink, '_blank');
                        }, 500);
                    }
                } else {
                    self.showToast(response.data.message || 'Error saving page.', 'error');
                }
            }).fail(function() {
                self.showToast('Connection error. Please try again.', 'error');
            });
        },

        loadPresell: function(postId) {
            var self = this;
            self.postId = parseInt(postId);

            $.post(pagebolt.ajax_url, {
                action: 'pagebolt_get_presell',
                nonce: pagebolt.nonce,
                post_id: self.postId
            }, function(response) {
                if (!response.success) {
                    self.showToast(response.data.message || 'Error loading page.', 'error');
                    return;
                }

                var d = response.data;

                // Set template
                self.selectedTemplate = d.template;
                $('.pagebolt-template-card').removeClass('selected');
                $('.pagebolt-template-card[data-template="' + d.template + '"]').addClass('selected');

                // Populate Step 2 fields
                $('#pagebolt-affiliate-link').val(d.affiliate_link || '');
                $('#pagebolt-product-name').val(d.product_name || '');
                $('#pagebolt-product-url').val(d.product_url || '');
                $('#pagebolt-country').val(d.country || 'US');
                $('#pagebolt-language').val(d.language || 'en');
                $('#pagebolt-brand-name').val(d.brand_name || '');
                $('#pagebolt-brand-logo').val(d.brand_logo || '');
                if (d.brand_logo) {
                    $('#pagebolt-brand-logo-preview').html('<img src="' + d.brand_logo + '" alt="" style="max-height: 40px; border-radius: 4px;">');
                }
                $('#pagebolt-color-primary').val(d.color_primary || '#2563eb');
                $('#pagebolt-color-button').val(d.color_button || '#16a34a');

                // Populate Step 4 fields
                $('#pagebolt-slug').val(d.slug || '');
                $('#pagebolt-cta-text').val(d.cta_text || '');
                $('#pagebolt-main-image').val(d.main_image || '');
                if (d.main_image) {
                    $('#pagebolt-main-image-preview').html('<img src="' + d.main_image + '" alt="" style="max-height: 40px; border-radius: 4px;">');
                }

                // Store content for when step 3 loads
                self._loadedContent = d.content;

                // Go to step 2 (user can navigate from there)
                self.goToStep(2);
            });
        },

        // Populate step 3 fields after they are rendered
        populateContentFields: function(content) {
            if (!content || typeof content !== 'object') return;

            if (this.selectedTemplate === 'robust' || this.selectedTemplate === 'simple' || this.selectedTemplate === 'cookie' || this.selectedTemplate === 'age') {
                this.populateRobustFields(content);
            } else {
                // Flat content for other templates
                for (var key in content) {
                    if (!content.hasOwnProperty(key)) continue;
                    var $field = $('[name="content_' + key + '"]');
                    if ($field.length) {
                        $field.val(content[key]);
                    }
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

            // Simple section fields
            var sections = ['hero', 'problem', 'solution', 'trust', 'ingredients', 'bonuses', 'testimonials', 'pricing', 'guarantee', 'cta', 'footer'];
            sections.forEach(function(section) {
                if (!content[section] || typeof content[section] !== 'object') return;
                var data = content[section];
                for (var key in data) {
                    if (!data.hasOwnProperty(key)) continue;
                    if (typeof data[key] === 'string' || typeof data[key] === 'number') {
                        var $el = $('[data-section="' + section + '"][data-key="' + key + '"]');
                        if ($el.length) $el.val(data[key]);
                    }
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

            // Standalone string fields
            if (content.disclosure) {
                $('[data-section="disclosure"][data-key="_value"]').val(content.disclosure);
            }
            if (content.faq_headline) {
                $('[data-section="faq_headline"][data-key="_value"]').val(content.faq_headline);
            }
            if (content.references_title) {
                $('[data-section="references_title"][data-key="_value"]').val(content.references_title);
            }

            // Checklist (array → newline-separated)
            if (Array.isArray(content.checklist)) {
                $('[data-section="checklist"][data-key="_array"]').val(content.checklist.join('\n'));
            }

            // References (array → newline-separated)
            if (Array.isArray(content.references)) {
                $('[data-section="references"][data-key="_array"]').val(content.references.join('\n'));
            }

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
        },

        openMediaUploader: function(targetId) {
            var mediaUploader = wp.media({
                title: 'Select Image',
                button: { text: 'Use this image' },
                multiple: false
            });

            mediaUploader.on('select', function() {
                var attachment = mediaUploader.state().get('selection').first().toJSON();
                $('#' + targetId).val(attachment.url);
                var $preview = $('#' + targetId + '-preview');
                $preview.html('<img src="' + attachment.url + '" alt="" style="max-height: 40px; border-radius: 4px;">');
            });

            mediaUploader.open();
        },

        openContentImageUploader: function($wrapper) {
            var mediaUploader = wp.media({
                title: 'Select Image',
                button: { text: 'Use this image' },
                multiple: false
            });

            mediaUploader.on('select', function() {
                var attachment = mediaUploader.state().get('selection').first().toJSON();
                $wrapper.find('.pagebolt-image-input').val(attachment.url);
                $wrapper.find('.pagebolt-image-thumb').html('<img src="' + attachment.url + '" alt="">');
                $wrapper.find('.pagebolt-remove-img-btn').show();
            });

            mediaUploader.open();
        },

        ajaxAction: function(action, data, successCallback) {
            data.action = action;
            data.nonce = pagebolt.nonce;

            $.post(pagebolt.ajax_url, data, function(response) {
                if (response.success) {
                    PageBoltAdmin.showToast(response.data.message, 'success');
                    if (successCallback) successCallback(response);
                } else {
                    PageBoltAdmin.showToast(response.data.message || 'Error.', 'error');
                }
            });
        },

        showToast: function(message, type) {
            var $toast = $('.pagebolt-toast');
            if (!$toast.length) {
                $toast = $('<div class="pagebolt-toast"></div>');
                $('body').append($toast);
            }

            $toast.text(message).removeClass('success error').addClass(type).addClass('show');
            setTimeout(function() {
                $toast.removeClass('show');
            }, 3000);
        }
    };

    $(document).ready(function() {
        PageBoltAdmin.init();
    });

})(jQuery);
