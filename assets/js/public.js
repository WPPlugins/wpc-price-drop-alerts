(function($) {
    'use strict';

    $(function() {
        var successSVG = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" width="18" height="18" style="color: #10b981;"><path fill-rule="evenodd" d="M2.25 12c0-5.385 4.365-9.75 9.75-9.75s9.75 4.365 9.75 9.75-4.365 9.75-9.75 9.75S2.25 17.385 2.25 12zm13.36-1.814a.75.75 0 10-1.22-.872l-3.236 4.53L9.53 12.22a.75.75 0 00-1.06 1.06l2.25 2.25a.75.75 0 001.14-.094l3.75-5.25z" clip-rule="evenodd" /></svg>';
        var mailSVG = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" width="18" height="18" style="margin-right: 6px; vertical-align: middle;"><path d="M1.5 8.67v8.58a3 3 0 003 3h15a3 3 0 003-3V8.67l-8.928 5.493a3 3 0 01-3.144 0L1.5 8.67z" /><path d="M22.5 6.908V6.75a3 3 0 00-3-3h-15a3 3 0 00-3 3v.158l9.714 5.978a1.5 1.5 0 001.572 0L22.5 6.908z" /></svg>';

        function getFormHTML(productId, variationId, email, currentPrice) {
            var telegramBtn = '';
            if (wpcpd_params.telegram.enable === 'yes' && wpcpd_params.telegram.bot) {
                telegramBtn = '<button type="button" class="wpcpd-telegram-button" title="' + wpcpd_params.telegram.i18n.modal_title + '">' +
                    '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 448 512" width="20" height="20" fill="#ffffff">' +
                    '<path d="M446.7 98.6l-67.6 318.8c-5.1 22.5-18.4 28.1-37.3 17.5l-103-75.9-49.7 47.8c-5.5 5.5-10.1 10.1-20.7 10.1l7.4-104.9 190.9-172.5c8.3-7.4-1.8-11.5-12.9-4.1L117.8 284 16.2 252.2c-22.1-6.9-22.5-22.1 4.6-32.7L418.2 66.4c18.4-6.9 34.5 4.1 28.5 32.2z"/>' +
                    '</svg></button>';
            }

            var minPercentage = parseFloat(wpcpd_params.min_percentage) || 0;
            var minPrice = minPercentage > 0 ? (currentPrice * minPercentage / 100) : 0;
            var defaultValue = currentPrice.toFixed(2);
            var maxPrice = currentPrice.toFixed(2);

            return '<div class="wpcpd-form">' +
                '<form class="wpcpd-subscribe-form">' +
                '<div class="wpcpd-subscribe-row">' +
                '<div class="wpcpd-input-group">' +
                '<div class="wpcpd-input-wrap wpcpd-wrap-email">' +
                '<label>Email address</label>' +
                '<input type="email" name="wpcpd_email" class="wpcpd-input-email wpcpd_email" value="' + email + '" required>' +
                '</div>' +
                '<div class="wpcpd-input-wrap wpcpd-wrap-price">' +
                '<label>Price (' + wpcpd_params.currency_symbol + ')</label>' +
                '<input type="number" name="wpcpd_target_price" class="wpcpd-input-price wpcpd_target_price" value="' + defaultValue + '" step="any" min="' + minPrice + '" max="' + maxPrice + '" required>' +
                '</div>' +
                '<input type="hidden" name="product_id" value="' + productId + '">' +
                '<input type="hidden" name="variation_id" class="wpcpd-variation-id-input" value="' + (variationId || 0) + '">' +
                '<button type="submit" class="wpcpd-submit-button wpcpd-submit-btn">' +
                '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" width="18" height="18" style="margin-right: 6px; vertical-align: middle;">' +
                '<path d="M1.5 8.67v8.58a3 3 0 003 3h15a3 3 0 003-3V8.67l-8.928 5.493a3 3 0 01-3.144 0L1.5 8.67z"/><path d="M22.5 6.908V6.75a3 3 0 00-3-3h-15a3 3 0 00-3 3v.158l9.714 5.978a1.5 1.5 0 001.572 0L22.5 6.908z"/>' +
                '</svg>' +
                '<span>' + wpcpd_params.i18n.notify_me + '</span>' +
                '</button>' +
                '</div>' +
                (wpcpd_params.telegram.enable === 'yes' ?
                    '<button type="button" class="wpcpd-telegram-button" title="Subscribe via Telegram">' +
                    '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 448 512" width="18" height="18" fill="#ffffff">' +
                    '<path d="M446.7 98.6l-67.6 318.8c-5.1 22.5-18.4 28.1-37.3 17.5l-103-75.9-49.7 47.8c-5.5 5.5-10.1 10.1-20.7 10.1l7.4-104.9 190.9-172.5c8.3-7.4-1.8-11.5-12.9-4.1L117.8 284 16.2 252.2c-22.1-6.9-22.5-22.1 4.6-32.7L418.2 66.4c18.4-6.9 34.5 4.1 28.5 32.2z"/>' +
                    '</svg>' +
                    '</button>' : '') +
                '</div>' +
                '</form>' +
                '</div>';
        }

        function getMessageHTML(type, message, subId) {
            var icon = (type === 'success' || type === 'subscribed') ? successSVG : '';
            var button = (type === 'subscribed') ? '<a href="#" class="wpcpd-unsubscribe-button" data-id="' + subId + '"><span>' + wpcpd_params.i18n.unsubscribe + '</span></a>' : '';
            return '<div class="wpcpd-message wpcpd-message-' + type + '">' + icon + '<span>' + message + '</span>' + button + '</div>';
        }

        /**
         * Main Modal for Shortcode [wpcpd_btn]
         */
        $(document).on('click', '.wpcpd-trigger-modal-btn', function(e) {
            e.preventDefault();
            var modalId = $(this).data('modal');
            var $modal = $('#' + modalId);
            
            // Generate QR if direct telegram is present
            var $directTelegram = $modal.find('.wpcpd-telegram-direct');
            if ($directTelegram.length) {
                var productId = $modal.find('input[name="product_id"]').val();
                var variationId = $modal.find('.wpcpd-variation-id-input').val() || 0;
                var botUsername = wpcpd_params.telegram.bot;
                var deepLinkPayload = 'pd_' + productId + '_' + variationId;
                var telegramUrl = 'https://t.me/' + botUsername + '?start=' + deepLinkPayload;
                var qrUrl = 'https://api.qrserver.com/v1/create-qr-code/?size=200x200&data=' + encodeURIComponent(telegramUrl);

                $directTelegram.find('.wpcpd-telegram-qr-code').html('<img src="' + qrUrl + '" alt="Telegram QR Code">');
                $directTelegram.find('.wpcpd-telegram-link a').attr('href', telegramUrl);
            }

            $modal.fadeIn();
            $('body').css('overflow', 'hidden');
        });

        $(document).on('click', '.wpcpd-main-modal-close, .wpcpd-main-modal', function(e) {
            if (e.target !== this && !$(e.target).hasClass('wpcpd-main-modal-close')) return;
            $('.wpcpd-main-modal').fadeOut();
            $('body').css('overflow', '');
        });

        // Telegram Modal
        $(document).on('click', '.wpcpd-telegram-button', function(e) {
            e.preventDefault();
            var $wrapper = $(this).closest('.wpcpd-wrapper');
            var $modal = $wrapper.find('.wpcpd-telegram-modal');
            var botUsername = wpcpd_params.telegram.bot;
            
            var productId = $wrapper.find('input[name="product_id"]').val();
            var variationId = $wrapper.find('.wpcpd-variation-id-input').val() || 0;
            var deepLinkPayload = 'pd_' + productId + '_' + variationId;
            var telegramUrl = 'https://t.me/' + botUsername + '?start=' + deepLinkPayload;
            var qrUrl = 'https://api.qrserver.com/v1/create-qr-code/?size=200x200&data=' + encodeURIComponent(telegramUrl);

            $modal.find('.wpcpd-telegram-qr-code').html('<img src="' + qrUrl + '" alt="Telegram QR Code">');
            $modal.find('.wpcpd-telegram-link a').attr('href', telegramUrl);
            $modal.fadeIn();
        });

        $(document).on('click', '.wpcpd-telegram-modal-close, .wpcpd-telegram-modal', function(e) {
            if (e.target !== this && !$(e.target).hasClass('wpcpd-telegram-modal-close')) return;
            $(this).closest('.wpcpd-telegram-modal').fadeOut();
        });

        // Handling form submission
        $(document).on('submit', '.wpcpd-subscribe-form', function(e) {
            e.preventDefault();

            var $form = $(this);
            var $wrapper = $form.closest('.wpcpd-wrapper');
            var $content = $wrapper.find('.wpcpd-content');
            var $btn = $form.find('.wpcpd-submit-btn');
            
            var email = $form.find('input[name="wpcpd_email"]').val();
            var target_price = parseFloat($form.find('input[name="wpcpd_target_price"]').val());
            var productId = $form.find('input[name="product_id"]').val();
            var variationId = $form.find('input[name="variation_id"]').val() || 0;
            var current_price = parseFloat($form.find('.wpcpd_target_price').attr('max')) || 0;
            var min_percentage = parseFloat(wpcpd_params.min_percentage) || 0;

            if (target_price > current_price) {
                alert('Expected price cannot be higher than current price.');
                return;
            }

            if (min_percentage > 0) {
                var min_allowed = current_price * (min_percentage / 100);
                if (target_price < min_allowed) {
                    alert('Expected price is too low. Minimum allowed is ' + min_allowed);
                    return;
                }
            }

            $btn.prop('disabled', true).addClass('loading');

            $.ajax({
                url: wpcpd_params.ajax_url,
                type: 'POST',
                data: {
                    action: 'wpcpd_subscribe',
                    nonce: wpcpd_params.nonce,
                    email: email,
                    target_price: $form.find('.wpcpd_target_price').val(),
                    product_id: productId,
                    variation_id: variationId
                },
                success: function(response) {
                    if (response.success) {
                        $content.html(getMessageHTML('success', response.data.message));
                    } else {
                        // For error, we usually want to keep the form but show the error
                        // But per user request "replace toàn bộ", we'll just show the error message?
                        // Actually, error should probably be shown ABOVE the form or replace it then allow back?
                        // Let's replace as requested.
                        $content.html(getMessageHTML('error', response.data.message));
                        // Re-add form after 3 seconds or keep it? Let's just keep the message for now as requested.
                    }
                },
                error: function() {
                   $content.html(getMessageHTML('error', 'Something went wrong.'));
                },
                complete: function() {
                   $btn.prop('disabled', false).removeClass('loading');
                }
            });
        });

        // WooCommerce Variable Product Variation Change
        $(document).on('found_variation', '.variations_form', function(event, variation) {
            var product_id = $(this).find('input[name="product_id"]').val() || $(this).data('product_id');
            var $wrapper = $('.wpcpd-variation-container-' + product_id);
            
            if ($wrapper.length) {
                var $content = $wrapper.find('.wpcpd-content');
                var subscribedVariations = $wrapper.data('subscribed_variations') || {}; // Now an object/map
                var variationId = parseInt(variation.variation_id);
                var subId = subscribedVariations[variationId] || false;

                if (variation.is_purchasable && variation.is_in_stock) {
                    $wrapper.fadeIn();
                    if (subId) {
                        $content.html(getMessageHTML('subscribed', wpcpd_params.i18n.already_subscribed, subId));
                    } else {
                        var email = wpcpd_params.current_user_email || '';
                        var currentPrice = parseFloat(variation.display_price);
                        $content.html(getFormHTML(product_id, variationId, email, currentPrice));

                        // Update direct Telegram QR if present
                        var $directTelegram = $wrapper.find('.wpcpd-telegram-direct');
                        if ($directTelegram.length) {
                            var botUsername = wpcpd_params.telegram.bot;
                            var deepLinkPayload = 'pd_' + product_id + '_' + variationId;
                            var telegramUrl = 'https://t.me/' + botUsername + '?start=' + deepLinkPayload;
                            var qrUrl = 'https://api.qrserver.com/v1/create-qr-code/?size=200x200&data=' + encodeURIComponent(telegramUrl);
                            $directTelegram.find('.wpcpd-telegram-qr-code').html('<img src="' + qrUrl + '" alt="Telegram QR Code">');
                            $directTelegram.find('.wpcpd-telegram-link a').attr('href', telegramUrl);
                        }
                    }
                } else {
                    $wrapper.fadeOut();
                }
            }
        });

        $(document).on('reset_data', '.variations_form', function() {
            var product_id = $(this).find('input[name="product_id"]').val() || $(this).data('product_id');
            $('.wpcpd-variation-container-' + product_id).fadeOut();
        });

        /**
         * Handle Unsubscribe
         */
        $(document).on('click', '.wpcpd-unsubscribe-button', function(e) {
            e.preventDefault();
            
            var $button = $(this);
            var sub_id  = $button.data('id');
            var nonce   = $button.data('nonce') || wpcpd_params.nonce_unsub;
            var $wrapper = $button.closest('.wpcpd-wrapper');
            
            if (!confirm(wpcpd_params.i18n.confirm_unsubscribe)) {
                return;
            }
            
            $button.prop('disabled', true).addClass('loading');
            
            $.ajax({
                url: wpcpd_params.ajax_url,
                type: 'POST',
                data: {
                    action: 'wpcpd_my_account_unsubscribe',
                    id: sub_id,
                    nonce: nonce
                },
                success: function(response) {
                    if (response.success) {
                        var $row = $button.closest('tr');
                        if ($row.length > 0) {
                            $row.find('.wpcpd-status-badge').removeClass('status-pending').addClass('status-unsubscribed').text('Unsubscribed');
                            $button.fadeOut();
                        } else if ($wrapper.length > 0) {
                            var productId = $wrapper.data('product_id');
                            var varId = $wrapper.find('.wpcpd-variation-id-input').val() || 0;
                            
                            // Update local data
                            var list = $wrapper.data('subscribed_variations') || {};
                            delete list[parseInt(varId)];
                            $wrapper.data('subscribed_variations', list);

                            // Replace content with form
                            var email = wpcpd_params.current_user_email || '';
                            // Assuming variation was chosen and we can get its id/price
                            var $priceInput = $wrapper.find('.wpcpd_target_price');
                            var currentPrice = parseFloat($priceInput.attr('max')) + 0.01;
                            $wrapper.find('.wpcpd-content').html(getFormHTML(productId, varId, email, currentPrice));
                        }
                    } else {
                        alert(response.data.message || 'Error occurred');
                        $button.prop('disabled', false).css('opacity', '1');
                    }
                },
                error: function() {
                    alert('Connection error');
                    $button.prop('disabled', false).css('opacity', '1');
                }
            });
        });
    });

})(jQuery);
