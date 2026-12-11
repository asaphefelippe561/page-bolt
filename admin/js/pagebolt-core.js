/**
 * PageBolt admin — core module.
 *
 * Defines the shared `PageBoltAdmin` namespace and the utilities used across
 * every admin screen (toast, ajax helper, media picker). The per-view modules
 * (pagebolt-form-builder.js, pagebolt-create.js, pagebolt-pages.js) extend this
 * same global object, so this file must load first.
 */
(function($) {
    'use strict';

    var PageBoltAdmin = window.PageBoltAdmin = window.PageBoltAdmin || {};

    // Generic media picker for hidden-input + preview fields (brand logo, main
    // image). Shared by the create wizard and the brand kit screen.
    PageBoltAdmin.openMediaUploader = function(targetId) {
        var mediaUploader = wp.media({
            title: 'Select Image',
            button: { text: 'Use this image' },
            multiple: false
        });

        mediaUploader.on('select', function() {
            var attachment = mediaUploader.state().get('selection').first().toJSON();
            $('#' + targetId).val(attachment.url);
            var $preview = $('#' + targetId + '-preview');
            $preview.html('<img src="' + attachment.url + '" alt="">');
        });

        mediaUploader.open();
    };

    // Fire an admin-ajax action with the shared nonce and toast feedback.
    PageBoltAdmin.ajaxAction = function(action, data, successCallback) {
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
    };

    PageBoltAdmin.showToast = function(message, type) {
        var $toast = $('.pagebolt-toast');
        if (!$toast.length) {
            $toast = $('<div class="pagebolt-toast"></div>');
            $('body').append($toast);
        }

        $toast.text(message).removeClass('success error').addClass(type).addClass('show');
        setTimeout(function() {
            $toast.removeClass('show');
        }, 3000);
    };

    /**
     * Scroll reveal for [data-reveal] blocks, per the design system.
     *
     * The stylesheet starts these at opacity 0, so this has to run — and has to
     * keep running when it cannot. Hence two fallbacks: no IntersectionObserver
     * reveals everything at once, and a 1.2s timer reveals whatever is left if
     * the observer never fires (a hidden tab, a zero-height container).
     */
    PageBoltAdmin.initReveal = function() {
        var $items = $('[data-reveal]');
        if (!$items.length) return;

        var revealAll = function() {
            $items.addClass('is-revealed');
        };

        if (!('IntersectionObserver' in window)) {
            revealAll();
            return;
        }

        var observer = new IntersectionObserver(function(entries) {
            entries.forEach(function(entry) {
                if (!entry.isIntersecting) return;
                entry.target.classList.add('is-revealed');
                observer.unobserve(entry.target);
            });
        }, { threshold: 0.12 });

        $items.each(function() {
            observer.observe(this);
        });

        setTimeout(revealAll, 1200);
    };

    $(document).ready(function() {
        // Media picker button — used by the create wizard and the brand kit.
        $(document).on('click', '.pagebolt-upload-btn', function(e) {
            e.preventDefault();
            PageBoltAdmin.openMediaUploader($(this).data('target'));
        });

        PageBoltAdmin.initReveal();
    });

})(jQuery);
