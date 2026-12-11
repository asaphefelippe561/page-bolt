/**
 * PageBolt admin — step-3 fields for the v2 templates.
 *
 * The v2 templates declare their fields once, in PHP (PageBolt_Templates_V2),
 * and the spec arrives here as pagebolt.v2_specs. This module renders it with
 * the same contract collectRobustContent() already reads:
 *
 *   [data-section][data-key]                      content[section][key]
 *   .pagebolt-repeat-wrapper[data-section][data-key]  content[section][key] = [ {…} ]
 *   [data-toggle-section]                         content.sections_enabled
 *
 * so saving needs nothing new. Populating is a re-render with the saved values:
 * the builder and the populate are the same function, so a field cannot be
 * built without also being filled — the drift that once left 12 cookie/age
 * fields blank cannot happen here.
 *
 * Loaded only on the create screen. Extends the shared PageBoltAdmin namespace.
 */
(function($) {
    'use strict';

    var PageBoltAdmin = window.PageBoltAdmin = window.PageBoltAdmin || {};

    function esc(val) {
        if (val === undefined || val === null) return '';
        return String(val)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    function attrs(section, key) {
        return (section ? 'data-section="' + esc(section) + '" ' : '') + 'data-key="' + esc(key) + '"';
    }

    $.extend(PageBoltAdmin, {

        isV2: function(template) {
            return !!(window.pagebolt && pagebolt.v2_specs && pagebolt.v2_specs[template]);
        },

        /** Sample content for a v2 template, straight from its spec. */
        v2Defaults: function(template) {
            var out = {};
            if (this._contentFromAi) return out;
            (pagebolt.v2_specs[template] || []).forEach(function(section) {
                out[section.name] = {};
                section.fields.forEach(function(field) {
                    out[section.name][field.key] = $.isArray(field.default) ? $.extend(true, [], field.default) : field.default;
                });
            });
            return out;
        },

        /**
         * Saved content on top of the sample copy, one section at a time.
         *
         * A key the saved page lacks — a field added in a later version — shows
         * its sample value, which is also what the page renders for it.
         */
        v2Values: function(template, content) {
            var values = this.v2Defaults(template);
            content = (content && typeof content === 'object') ? content : {};

            $.each(content, function(section, data) {
                if (section === 'sections_enabled') {
                    values.sections_enabled = data;
                    return;
                }
                if (data && typeof data === 'object' && !$.isArray(data)) {
                    values[section] = $.extend({}, values[section] || {}, data);
                }
            });

            return values;
        },

        /** One field. `section` is empty inside a repeatable item. */
        v2Field: function(field, section, value) {
            var a = attrs(section, field.key);
            var html = '<div class="pagebolt-form-group"><label>' + esc(field.label) + '</label>';

            switch (field.type) {
                case 'textarea':
                case 'lines':
                    html += '<textarea ' + a + ' class="pagebolt-content-field" rows="' + (field.rows || 3) + '">' + esc(value) + '</textarea>';
                    break;

                case 'select':
                    html += '<select ' + a + ' class="pagebolt-content-field">';
                    $.each(field.options || {}, function(optValue, optLabel) {
                        html += '<option value="' + esc(optValue) + '"' + (String(value) === String(optValue) ? ' selected' : '') + '>' + esc(optLabel) + '</option>';
                    });
                    html += '</select>';
                    break;

                case 'image':
                    var hasImg = !!value;
                    html += '<div class="pagebolt-image-upload">' +
                        '<input type="hidden" ' + a + ' class="pagebolt-image-input pagebolt-content-field" value="' + esc(value) + '">' +
                        '<div class="pagebolt-image-thumb">' + (hasImg ? '<img src="' + esc(value) + '" alt="">' : '') + '</div>' +
                        '<button type="button" class="pagebolt-btn pagebolt-btn-secondary pagebolt-upload-img-btn">Enviar imagem</button>' +
                        '<button type="button" class="pagebolt-remove-img-btn"' + (hasImg ? '' : ' style="display:none"') + '>&times; Remover</button>' +
                    '</div>';
                    break;

                case 'url':
                    html += '<input type="url" ' + a + ' value="' + esc(value) + '" class="pagebolt-content-field" placeholder="https://...">';
                    break;

                default:
                    html += '<input type="text" ' + a + ' value="' + esc(value) + '" class="pagebolt-content-field">';
            }

            if (field.hint) {
                html += '<span class="pagebolt-field-hint">' + esc(field.hint) + '</span>';
            }

            return html + '</div>';
        },

        v2RepeatItem: function(field, row, idx) {
            var self = this;
            row = row || {};
            var html = '<div class="pagebolt-repeat-item">' +
                '<div class="pagebolt-repeat-item-header">' +
                    '<strong>' + esc(field.item_label) + ' ' + (idx + 1) + '</strong>' +
                    '<button type="button" class="pagebolt-repeat-remove">&times;</button>' +
                '</div>';

            field.fields.forEach(function(sub) {
                var value;
                if (row.__blank) {
                    // A row added by "+" starts blank (a select keeps its first
                    // choice), except for the labels every row repeats, such as
                    // "/bottle" and "BUY NOW".
                    value = (sub.type === 'select' || sub.key === 'unit' || sub.key === 'button') ? sub.default : '';
                } else {
                    value = row[sub.key] !== undefined ? row[sub.key] : sub.default;
                }
                html += self.v2Field(sub, '', value);
            });

            return html + '</div>';
        },

        v2Repeat: function(template, section, field, rows) {
            var self = this;
            var tmpl = 'v2|' + template + '|' + section + '|' + field.key;

            // The "+ add" handler in pagebolt-create.js builds rows through
            // repeatTemplates[data-template]; register this list's row there.
            this.repeatTemplates[tmpl] = function(idx) {
                return self.v2RepeatItem(field, { __blank: true }, idx);
            };

            var html = '<div class="pagebolt-form-group"><label>' + esc(field.label) + '</label>' +
                '<div class="pagebolt-repeat-wrapper" ' + attrs(section, field.key) + '>' +
                '<div class="pagebolt-repeat-list">';

            ($.isArray(rows) ? rows : []).forEach(function(row, i) {
                html += self.v2RepeatItem(field, row, i);
            });

            html += '</div>' +
                '<button type="button" class="pagebolt-btn pagebolt-btn-secondary pagebolt-repeat-add" data-template="' + esc(tmpl) + '">+ Adicionar ' + esc(String(field.item_label).toLowerCase()) + '</button>' +
                '</div></div>';

            return html;
        },

        /** The whole step 3 for a v2 template, filled with `content` (or the sample). */
        buildV2Fields: function(template, content) {
            var self = this;
            var spec = pagebolt.v2_specs[template] || [];
            var values = this.v2Values(template, content);
            var se = values.sections_enabled || {};

            var html = '<div class="pagebolt-v2-tip">Os textos aceitam <code>&lt;strong&gt;</code>, <code>&lt;em&gt;</code>, <code>&lt;s&gt;</code> e <code>&lt;br&gt;</code>. ' +
                '<code>{year}</code> vira o ano atual e <code>{date}</code> a data da última atualização da página.</div>';

            spec.forEach(function(section) {
                var on = se[section.name] !== undefined ? !!se[section.name] : true;
                var data = values[section.name] || {};

                html += '<div class="pagebolt-field-group' + (on ? '' : ' section-disabled') + '" data-section-name="' + esc(section.name) + '">';
                // The import writes every field but images and links, so a
                // section with any other field is one the AI fills.
                var aiFilled = section.fields.some(function(field) {
                    return field.type !== 'image' && field.type !== 'url';
                });

                html += '<div class="pagebolt-group-header">' +
                    '<label class="pagebolt-section-toggle" title="Mostrar/ocultar na página"><input type="checkbox" data-toggle-section="' + esc(section.name) + '"' + (on ? ' checked' : '') + '><span class="pagebolt-toggle-slider"></span></label>' +
                    '<span class="pagebolt-group-toggle">▾</span> ' + esc(section.label) +
                    (aiFilled ? ' <span class="pagebolt-ai-badge" title="Este campo é preenchido pela importação com IA">IA</span>' : '') +
                '</div>';
                html += '<div class="pagebolt-group-body">';
                if (section.hint) {
                    html += '<p class="pagebolt-field-hint pagebolt-section-hint">' + esc(section.hint) + '</p>';
                }

                section.fields.forEach(function(field) {
                    var value = data[field.key] !== undefined ? data[field.key] : '';
                    html += field.type === 'repeat'
                        ? self.v2Repeat(template, section.name, field, value)
                        : self.v2Field(field, section.name, value);
                });

                html += '</div></div>';
            });

            return html;
        },

        /** Populate = re-render with the saved values (see the header comment). */
        populateV2Fields: function(content) {
            $('#pagebolt-content-fields').html(this.buildV2Fields(this.selectedTemplate, content));
        }
    });

})(jQuery);
