/**
 * PageBolt admin — "Minhas Páginas" list module.
 *
 * Row actions for the presell list: delete, duplicate, publish/unpublish and
 * copy URL. Depends on pagebolt-core.js for ajaxAction/showToast.
 */
(function($) {
    'use strict';

    var PageBoltAdmin = window.PageBoltAdmin = window.PageBoltAdmin || {};

    PageBoltAdmin.bindPagesEvents = function() {
        $(document).on('click', '.pagebolt-delete-btn', function() {
            if (!confirm('Tem certeza que deseja excluir esta página?')) return;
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
                    .text(isPublished ? 'Publicada' : 'Rascunho');
                $btn.text(isPublished ? 'Despublicar' : 'Publicar');
            });
        });

        $(document).on('click', '.pagebolt-copy-url', function() {
            var url = $(this).data('url');
            navigator.clipboard.writeText(url).then(function() {
                PageBoltAdmin.showToast('URL copiada para a área de transferência!', 'success');
            });
        });
    };

    $(document).ready(function() {
        if ($('.pagebolt-table').length) {
            PageBoltAdmin.bindPagesEvents();
        }
    });

})(jQuery);
