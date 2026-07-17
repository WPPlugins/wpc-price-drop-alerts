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

    });

})(jQuery);
