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
            var hasDisclosure = disclosureField.length && disclosureField.val();

            this.setCheckItem('check-affiliate-link', !!link);
            this.setCheckItem('check-cta', !!cta);
            this.setCheckItem('check-disclosure', !!hasDisclosure);
        },

        setCheckItem: function(id, passed) {
            var $item = $('#' + id);
            $item.find('.pagebolt-check-icon').html(passed ? '&#9989;' : '&#10060;');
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
                    $('#pagebolt-brand-logo-preview').html('<img src="' + d.brand_logo + '" alt="" style="max-height: 40px; border-radius: 4px;">');
                }
                $('#pagebolt-favicon').val(d.favicon || '');
                if (d.favicon) {
                    $('#pagebolt-favicon-preview').html('<img src="' + d.favicon + '" alt="" style="max-height: 24px; border-radius: 4px;">');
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
                    $('#pagebolt-main-image-preview').html('<img src="' + d.main_image + '" alt="" style="max-height: 40px; border-radius: 4px;">');
                }

                $('#pagebolt-custom-script-head').val(d.custom_script_head || '');
                $('#pagebolt-custom-script-body').val(d.custom_script_body || '');

                // Store content for when step 3 loads. A saved presell carries
                // its own blanks, so the sample defaults are welcome back.
                // A page generated by the AI keeps that provenance across
                // edits: reverting it to 'manual' would let the sample copy
                // back in behind the operator.
                self._contentFromAi = ( d.content_source === 'ai' );
                self._loadedContent = d.content;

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
