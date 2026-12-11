/**
 * PageBolt admin — create wizard module.
 *
 * Drives the 4-step "Criar Página" flow: step navigation, validation, load/save
 * over ajax and the content-image picker. Depends on pagebolt-core.js (shared
 * utilities) and pagebolt-form-builder.js (field build/collect/populate).
 */
(function($) {
    'use strict';

    var PageBoltAdmin = window.PageBoltAdmin = window.PageBoltAdmin || {};

    $.extend(PageBoltAdmin, {

        currentStep: 1,
        selectedTemplate: '',
        postId: 0,

        // Set once the user picks a language by hand, so the country selector
        // never overwrites a deliberate choice.
        _languageTouched: false,

        // Default language per country in the offer-info step.
        countryLanguages: {
            US: 'en', GB: 'en', CA: 'en', AU: 'en',
            BR: 'pt-BR', PT: 'pt-PT',
            MX: 'es', ES: 'es', AR: 'es', CO: 'es', CL: 'es',
            DE: 'de', FR: 'fr', IT: 'it'
        },

        bindCreateEvents: function() {
            $(document).on('click', '.pagebolt-select-template', function(e) {
                e.preventDefault();
                var card = $(this).closest('.pagebolt-template-card');
                PageBoltAdmin.selectedTemplate = card.data('template');
                $('.pagebolt-template-card').removeClass('selected');
                card.addClass('selected');
                PageBoltAdmin.applyTemplateColors(PageBoltAdmin.selectedTemplate);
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

            // Once the operator picks a colour, choosing another template no
            // longer resets the four colours to that template's design.
            $(document).on('input change', '#pagebolt-offer-form input[type="color"]', function(e) {
                if (e.originalEvent) PageBoltAdmin._colorsTouched = true;
                PageBoltAdmin.markActivePalette();
            });

            // Ready-made palettes: the button opens the list, a click on a
            // palette fills the four colours (and counts as a manual choice).
            $(document).on('click', '#pagebolt-palettes-toggle', function() {
                var $list = $('#pagebolt-palettes-list');
                var open = $list.prop('hidden');
                $list.prop('hidden', !open);
                $(this).attr('aria-expanded', open ? 'true' : 'false');
                if (open) PageBoltAdmin.markActivePalette();
            });

            $(document).on('click', '.pagebolt-palette', function() {
                var $p = $(this);
                $('#pagebolt-color-button').val($p.data('button'));
                $('#pagebolt-color-button-text').val($p.data('button-text'));
                $('#pagebolt-color-background').val($p.data('background'));
                $('#pagebolt-color-text').val($p.data('text'));
                PageBoltAdmin._colorsTouched = true;
                $('#pagebolt-offer-form input[type="color"]').trigger('change');
            });

            $(document).on('click', '#pagebolt-save-draft', function() {
                PageBoltAdmin.savePresell('draft');
            });

            $(document).on('click', '#pagebolt-publish', function() {
                PageBoltAdmin.savePresell('publish');
            });

            // Country -> language. Only fills in while the user has not picked a
            // language themselves; once they do, we stop guessing for them.
            // The language field is a hidden input now: the AI detects it, and
            // the country is only a fallback for pages built without the AI.
            $(document).on('change', '#pagebolt-country', function() {
                if (PageBoltAdmin._languageTouched) return;

                var lang = PageBoltAdmin.countryLanguages[$(this).val()];
                if (!lang) return;

                $('#pagebolt-language').val(lang);
                if (PageBoltAdmin.languageLabel) {
                    $('#pagebolt-language-label').text(PageBoltAdmin.languageLabel(lang));
                }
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
                    '<input type="text" name="benefits[]" placeholder="Benefício ' + (count + 1) + '">' +
                    '<button type="button" class="pagebolt-benefit-remove">&times;</button>' +
                    '</div>'
                );
            });

            $(document).on('click', '.pagebolt-benefit-remove', function() {
                $(this).closest('.pagebolt-benefit-item').remove();
            });
        },

        /**
         * Pre-fills the four colours with the ones the template was designed in.
         *
         * The quiz is a dark page; opening it on the wizard's white default
         * would show the operator a page nobody designed. Only for a new page,
         * and only until the operator picks a colour by hand.
         */
        applyTemplateColors: function(template) {
            if (this.postId || this._colorsTouched) return;
            var colors = (pagebolt.template_colors && pagebolt.template_colors[template]) || pagebolt.template_colors._default;
            if (!colors) return;
            $('#pagebolt-color-button').val(colors.button);
            $('#pagebolt-color-button-text').val(colors.button_text);
            $('#pagebolt-color-background').val(colors.background);
            $('#pagebolt-color-text').val(colors.text);
        },

        /** Highlights the palette that matches the four current colours, if any. */
        markActivePalette: function() {
            var current = [
                $('#pagebolt-color-button').val(),
                $('#pagebolt-color-button-text').val(),
                $('#pagebolt-color-background').val(),
                $('#pagebolt-color-text').val()
            ].join('|').toLowerCase();
            $('.pagebolt-palette').each(function() {
                var $p = $(this);
                var colors = [$p.data('button'), $p.data('button-text'), $p.data('background'), $p.data('text')].join('|').toLowerCase();
                $p.toggleClass('active', colors === current).attr('aria-pressed', colors === current ? 'true' : 'false');
            });
        },

        checkUrlParams: function() {
            var urlParams = new URLSearchParams(window.location.search);
            var template = urlParams.get('template');
            var editId = urlParams.get('edit');

            if (template) {
                this.selectedTemplate = template;
                if (!editId) this.applyTemplateColors(template);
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
                this.showToast('Por favor, selecione um template primeiro.', 'error');
                return false;
            }

            if (this.currentStep === 2) {
                var link = $('#pagebolt-affiliate-link').val();
                var name = $('#pagebolt-product-name').val();
                if (!link) {
                    this.showToast('Por favor, insira seu link de afiliado.', 'error');
                    $('#pagebolt-affiliate-link').focus();
                    return false;
                }
                if (!name) {
                    this.showToast('Por favor, insira o nome do produto.', 'error');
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

        updateChecklist: function() {
            var link = $('#pagebolt-affiliate-link').val();
            var cta = $('#pagebolt-cta-text').val() || $('[data-section="hero"][data-key="headline"]').val();

            var disclosureField = $('[data-section="disclosure"]');
            if (!disclosureField.length) disclosureField = $('[name="content_disclosure"]');
            // v2: each template names the field that carries its disclosure.
            var v2Disclosure = pagebolt.v2_disclosure && pagebolt.v2_disclosure[this.selectedTemplate];
            if (v2Disclosure) {
                var parts = v2Disclosure.split('.');
                disclosureField = $('[data-section="' + parts[0] + '"][data-key="' + parts[1] + '"]');
                if ($('[data-toggle-section="' + parts[0] + '"]').prop('checked') === false) disclosureField = $();
            }
            var hasDisclosure = disclosureField.length && disclosureField.val();

            this.setCheckItem('check-affiliate-link', !!link);
            this.setCheckItem('check-cta', !!cta);
            this.setCheckItem('check-disclosure', !!hasDisclosure);
        },

        // Line icons, not emojis: the design system rules those out, and an
        // emoji check renders as a different colour on every platform.
        checkIcons: {
            pass: '<svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg>',
            fail: '<svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>'
        },

        setCheckItem: function(id, passed) {
            $('#' + id).find('.pagebolt-check-icon')
                .toggleClass('is-pass', !!passed)
                .html(passed ? this.checkIcons.pass : this.checkIcons.fail);
        },

        /**
         * Everything the wizard would save, read from the screen. The save and
         * the compliance check send the same fields, so the page evaluated is
         * the page that would be saved.
         */
        presellPayload: function(status) {
            var self = this;
            var contentData;

            if (self.selectedTemplate === 'robust' || self.selectedTemplate === 'simple' || self.selectedTemplate === 'cookie' || self.selectedTemplate === 'age' || self.isV2(self.selectedTemplate)) {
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
                favicon: $('#pagebolt-favicon').val(),
                color_button: $('#pagebolt-color-button').val(),
                color_background: $('#pagebolt-color-background').val(),
                color_text: $('#pagebolt-color-text').val(),
                color_button_text: $('#pagebolt-color-button-text').val(),
                cta_text: $('#pagebolt-cta-text').val() || contentData.cta_text || '',
                main_image: $('#pagebolt-main-image').val(),
                slug: $('#pagebolt-slug').val(),
                utm_passthrough: 'on',
                custom_script_head: $('#pagebolt-custom-script-head').val() || '',
                custom_script_body: $('#pagebolt-custom-script-body').val() || '',
                content: JSON.stringify(contentData),
                // Tells the renderer which merge base to use — see
                // pagebolt_merge_content() in the template helpers.
                content_source: this._contentFromAi ? 'ai' : 'manual',
            };

            // Only on screen when the compliance check is on.
            if ($('#pagebolt-niche').length) {
                data.niche = $('#pagebolt-niche').val();
            }
            // Phase 6 change list ("origem → trocado por"), kept with the page.
            if (self._complianceChanges) {
                data.compliance_changes = JSON.stringify(self._complianceChanges);
            }

            return { data: data, content: contentData };
        },

        savePresell: function(status) {
            var self = this;
            var payload = self.presellPayload(status);
            var data = payload.data;
            var contentData = payload.content;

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
                $('#pagebolt-language').val(d.language || '');
                if (d.language && self.languageLabel) {
                    $('#pagebolt-language-label').text(self.languageLabel(d.language));
                }
                self._languageTouched = true;
                $('#pagebolt-brand-name').val(d.brand_name || '');
                $('#pagebolt-brand-logo').val(d.brand_logo || '');
                if (d.brand_logo) {
                    $('#pagebolt-brand-logo-preview').html('<img src="' + d.brand_logo + '" alt="">');
                }
                $('#pagebolt-favicon').val(d.favicon || '');
                if (d.favicon) {
                    $('#pagebolt-favicon-preview').html('<img src="' + d.favicon + '" alt="">');
                }
                $('#pagebolt-color-button').val(d.color_button || '#16a34a');
                $('#pagebolt-color-background').val(d.color_background || '#ffffff');
                $('#pagebolt-color-text').val(d.color_text || '#272727');
                $('#pagebolt-color-button-text').val(d.color_button_text || '#ffffff');

                // Populate Step 4 fields
                $('#pagebolt-slug').val(d.slug || '');
                $('#pagebolt-cta-text').val(d.cta_text || '');
                $('#pagebolt-main-image').val(d.main_image || '');
                if (d.main_image) {
                    $('#pagebolt-main-image-preview').html('<img src="' + d.main_image + '" alt="">');
                }

                $('#pagebolt-niche').val(d.niche || '');
                self._complianceChanges = d.compliance_changes || null;
                $('#pagebolt-custom-script-head').val(d.custom_script_head || '');
                $('#pagebolt-custom-script-body').val(d.custom_script_body || '');

                // Store content for when step 3 loads. A saved presell carries
                // its own blanks, so the sample defaults are welcome back.
                // A page generated by the AI keeps that provenance across
                // edits: reverting it to 'manual' would let the sample copy
                // back in behind the operator.
                self._contentFromAi = ( d.content_source === 'ai' );
                // A saved page is what it is: the warning about a failed import
                // belonged to the run that just ended, not to this page.
                if (self.setAiFailureNotice) self.setAiFailureNotice(false);
                self._loadedContent = d.content;

                // Other modules (the compliance badges) pick up the saved page here.
                $(document).trigger('pagebolt:presell-loaded', [d]);

                // Go to step 2 (user can navigate from there)
                self.goToStep(2);
            });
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
        }

    });

    $(document).ready(function() {
        if ($('.pagebolt-create-wizard').length) {
            PageBoltAdmin.bindCreateEvents();
            PageBoltAdmin.checkUrlParams();
        }
    });

})(jQuery);
