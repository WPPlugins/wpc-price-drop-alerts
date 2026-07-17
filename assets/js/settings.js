(function ($) {
    'use strict';

    $(function () {
        // Tab switching
        $('.wpcpd-tab').on('click', function (e) {
            e.preventDefault();
            var target = $(this).data('target');

            // Update tabs
            $('.wpcpd-tab').removeClass('active');
            $(this).addClass('active');

            // Update content
            $('.wpcpd-tab-content').removeClass('active');
            $('#' + target).addClass('active');

            // Update URL hash without jumping
            if (history.pushState) {
                history.pushState(null, null, '#' + target);
            } else {
                window.location.hash = target;
            }
        });

        // Initialize from hash
        var hash = window.location.hash.substring(1);
        if (hash && $('#' + hash).length) {
            $('.wpcpd-tab[data-target="' + hash + '"]').trigger('click');
        }

        // Setup Webhook
        $('#wpcpd-setup-webhook').on('click', function (e) {
            e.preventDefault();
            var $btn = $(this);
            var $status = $('#wpcpd-webhook-status');

            $btn.prop('disabled', true).text('Setting up...');
            $status.text('').css('color', 'inherit');

            $.post(ajaxurl, {
                action: 'wpcpd_setup_telegram_webhook'
            }, function (response) {
                if (response.success) {
                    $status.text(response.data.message).css('color', '#059669');
                } else {
                    $status.text(response.data.message).css('color', '#dc2626');
                }
                $btn.prop('disabled', false).text('Setup/Update Webhook');
            });
        });
    });

})(jQuery);
