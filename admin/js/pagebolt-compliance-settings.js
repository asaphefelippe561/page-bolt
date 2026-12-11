/**
 * Conformidade screen: on/off switch, term lists and the "testar texto" box.
 * Only on the Conformidade screen.
 */
(function($) {
    'use strict';

    var PageBoltAdmin = window.PageBoltAdmin;

    var STATUS_LABEL = { fail: 'Reprova', warn: 'Alerta' };
    var SEVERITY_LABEL = { blocking: 'bloqueante', high: 'alta', medium: 'média', low: 'baixa' };

    function esc(value) {
        return $('<div>').text(value == null ? '' : String(value)).html();
    }

    function renderResults($box, data) {
        if (!data.flagged.length) {
            $box.html('<p class="pagebolt-compliance-empty">' + esc(data.message) + ' (' + data.checked + ' regras checadas)</p>');
            return;
        }
        var html = data.flagged.map(function(r) {
            return '<div class="pagebolt-compliance-issue is-' + esc(r.status) + '">' +
                '<div class="pagebolt-compliance-issue-head">' +
                    '<span class="pagebolt-compliance-status">' + esc(STATUS_LABEL[r.status] || r.status) + '</span>' +
                    '<strong>' + esc(r.rule_id) + '</strong>' +
                    '<span class="pagebolt-compliance-sev">severidade ' + esc(SEVERITY_LABEL[r.severity] || r.severity) + '</span>' +
                '</div>' +
                '<p class="pagebolt-compliance-rule">' + esc(r.rule) + '</p>' +
                (r.evidence ? '<blockquote>' + esc(r.evidence) + '</blockquote>' : '') +
                '<p>' + esc(r.explanation) + '</p>' +
                (r.suggested_fix ? '<p class="pagebolt-compliance-fix">' + esc(r.suggested_fix) + '</p>' : '') +
                (r.source_url ? '<a href="' + esc(r.source_url) + '" target="_blank" rel="noopener">Política do Google</a>' : '') +
            '</div>';
        }).join('');
        $box.html(html);
    }

    $(document).ready(function() {
        if (!$('.pagebolt-compliance-screen').length) return;

        $('#pagebolt-compliance-settings').on('submit', function(e) {
            e.preventDefault();
            var $form = $(this);
            PageBoltAdmin.ajaxAction('pagebolt_compliance_save_settings', {
                enabled: $form.find('[name="enabled"]').is(':checked') ? 1 : 0,
                default_niche: $form.find('[name="default_niche"]').val()
            });
        });

        $('#pagebolt-compliance-advertiser').on('submit', function(e) {
            e.preventDefault();
            var data = {};
            $(this).find('[name]').each(function() {
                data[$(this).attr('name')] = $(this).val();
            });
            PageBoltAdmin.ajaxAction('pagebolt_compliance_save_advertiser', data);
        });

        $('#pagebolt-compliance-test').on('submit', function(e) {
            e.preventDefault();
            var $form = $(this);
            var $box = $('#pagebolt-compliance-test-results').html('<p class="pagebolt-compliance-empty">Testando…</p>');
            $.post(pagebolt.ajax_url, {
                action: 'pagebolt_compliance_test',
                nonce: pagebolt.nonce,
                text: $form.find('[name="text"]').val(),
                niche: $form.find('[name="niche"]').val()
            }).done(function(response) {
                if (response.success) {
                    renderResults($box, response.data);
                } else {
                    $box.empty();
                    PageBoltAdmin.showToast((response.data && response.data.message) || 'Erro.', 'error');
                }
            }).fail(function() {
                $box.empty();
                PageBoltAdmin.showToast('Falha de conexão.', 'error');
            });
        });

        $('.pagebolt-compliance-list').on('click', '.pagebolt-compliance-save', function() {
            var $list = $(this).closest('.pagebolt-compliance-list');
            var levels = {};
            $list.find('textarea[data-level]').each(function() {
                levels[$(this).data('level')] = $(this).val();
            });
            PageBoltAdmin.ajaxAction('pagebolt_compliance_save_terms', {
                group: $list.data('group'),
                key: $list.data('key'),
                levels: levels
            }, function() {
                if (!$list.find('.pagebolt-compliance-edited').length) {
                    $list.find('summary').append('<span class="pagebolt-compliance-edited">editada</span>');
                }
            });
        });

        $('.pagebolt-compliance-list').on('click', '.pagebolt-compliance-reset', function() {
            var $list = $(this).closest('.pagebolt-compliance-list');
            PageBoltAdmin.ajaxAction('pagebolt_compliance_reset_terms', {
                group: $list.data('group'),
                key: $list.data('key')
            }, function(response) {
                var restored = response.data.restored;
                if (!restored) return;
                if ($.isArray(restored)) {
                    $list.find('textarea[data-level="list"]').val(restored.join('\n'));
                } else {
                    $list.find('textarea[data-level]').each(function() {
                        var level = $(this).data('level');
                        $(this).val((restored[level] || []).join('\n'));
                    });
                }
                $list.find('.pagebolt-compliance-edited').remove();
            });
        });
    });
})(jQuery);
