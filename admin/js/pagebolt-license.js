/**
 * PageBolt admin — "Licença" module (PLG-02).
 *
 * Activate / deactivate / re-check the license. Depends on pagebolt-core.js for
 * ajaxAction/showToast. On success we reload so the server-rendered state view
 * reflects the new status.
 */
(function($) {
    'use strict';

    var PageBoltAdmin = window.PageBoltAdmin = window.PageBoltAdmin || {};

    PageBoltAdmin.bindLicenseEvents = function() {
        var $form = $('#pagebolt-license-form');

        $form.on('submit', function(e) {
            e.preventDefault();
            var key = $.trim($('#pagebolt-license-key').val());
            if (!key) {
                PageBoltAdmin.showToast('Informe a chave de licença.', 'error');
                return;
            }
            var $btn = $('#pagebolt-license-activate').prop('disabled', true).text('Ativando…');
            PageBoltAdmin.ajaxAction('pagebolt_license_activate', { license_key: key }, function() {
                setTimeout(function() { window.location.reload(); }, 600);
            });
            // Re-enable if the request failed (ajaxAction handles the error toast).
            setTimeout(function() { $btn.prop('disabled', false).text('Ativar licença'); }, 4000);
        });

        $('#pagebolt-license-deactivate').on('click', function() {
            if (!confirm('Desativar a licença neste site? As páginas já publicadas continuam no ar, mas você não poderá criar ou publicar novas.')) return;
            $(this).prop('disabled', true).text('Desativando…');
            PageBoltAdmin.ajaxAction('pagebolt_license_deactivate', {}, function() {
                setTimeout(function() { window.location.reload(); }, 600);
            });
        });

        $('#pagebolt-license-refresh').on('click', function() {
            $(this).prop('disabled', true).text('Verificando…');
            PageBoltAdmin.ajaxAction('pagebolt_license_refresh', {}, function() {
                setTimeout(function() { window.location.reload(); }, 600);
            });
        });
    };

    $(document).ready(function() {
        if ($('#pagebolt-license-form').length || $('#pagebolt-license-deactivate').length) {
            PageBoltAdmin.bindLicenseEvents();
        }
    });

})(jQuery);
