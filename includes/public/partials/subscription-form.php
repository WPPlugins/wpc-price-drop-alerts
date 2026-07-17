<?php
/**
 * Subscription form template.
 */

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom subscription table check on form render; data must be current to correctly show subscribed/unsubscribed state.

$current_user = wp_get_current_user();
$email        = $current_user->ID ? $current_user->user_email : '';
$product_id   = $product->get_id();
$variation_id = 0;

if ( $product->is_type( 'variation' ) ) {
    $variation_id = $product_id;
    $product_id   = $product->get_parent_id();
}

$is_subscribed            = false;
$subscriber_id            = 0;
$subscribed_variation_ids = [];

if ( $current_user->ID ) {
    global $wpdb;
    $table_name = $wpdb->prefix . 'wpc_pd_subscribers';

    // Check if current user is subscribed to this specific product/variation
    // phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- $table_name is $wpdb->prefix . literal, a safe internal value.
    $subscriber = $wpdb->get_row( $wpdb->prepare(
            "SELECT id FROM $table_name WHERE product_id = %d AND variation_id = %d AND user_id = %d AND status = 'pending'",
            $product_id,
            $variation_id,
            $current_user->ID
    ) );
    // phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter

    if ( $subscriber ) {
        $is_subscribed = true;
        $subscriber_id = $subscriber->id;
    }

    // Gather variation subscription IDs to support dynamic unsubscription
    // phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- $table_name is $wpdb->prefix . literal, a safe internal value.
    $all_subscriptions = $wpdb->get_results( $wpdb->prepare(
            "SELECT id, variation_id FROM $table_name WHERE product_id = %d AND user_id = %d AND status = 'pending'",
            $product_id,
            $current_user->ID
    ) );
    // phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
    if ( $all_subscriptions ) {
        foreach ( $all_subscriptions as $sub ) {
            $subscribed_variation_ids[ (int) $sub->variation_id ] = (int) $sub->id;
        }
    }
}

$settings               = get_option( 'wpcpd_settings' );
$form_title             = isset( $settings['form_title'] ) ? $settings['form_title'] : __( 'Want to be notified when this product drops in price?', 'wpc-price-drop-alerts' );
$already_subscribed_msg = isset( $settings['already_subscribed_message'] ) ? $settings['already_subscribed_message'] : __( 'You are already subscribed to this product.', 'wpc-price-drop-alerts' );
$unsubscribe_txt        = isset( $settings['unsubscribe_text'] ) ? $settings['unsubscribe_text'] : __( 'Unsubscribe', 'wpc-price-drop-alerts' );
$button_txt             = isset( $settings['button_text'] ) ? $settings['button_text'] : __( 'Notify Me', 'wpc-price-drop-alerts' );
$placeholder_txt        = isset( $settings['email_placeholder'] ) ? $settings['email_placeholder'] : __( 'Email address', 'wpc-price-drop-alerts' );
$target_price_label     = isset( $settings['target_price_label'] ) ? $settings['target_price_label'] : __( 'Price', 'wpc-price-drop-alerts' );

$current_price = $product->get_price();
?>
<div class="wpcpd-price-drop-wrapper wpcpd-wrapper <?php echo isset( $context ) ? esc_attr( $context ) : ''; ?> wpcpd-variation-container-<?php echo esc_attr( $product_id ); ?>"
     data-product_id="<?php echo esc_attr( $product_id ); ?>"
     data-subscribed_variations='<?php echo esc_attr( wp_json_encode( $subscribed_variation_ids ) ); ?>'>
    <div class="wpcpd-title"><?php echo esc_html( $form_title ); ?></div>

    <div class="wpcpd-content">
        <?php if ( $is_subscribed ) : ?>
            <div class="wpcpd-message wpcpd-message-subscribed">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" width="18" height="18">
                    <path fill-rule="evenodd"
                          d="M2.25 12c0-5.385 4.365-9.75 9.75-9.75s9.75 4.365 9.75 9.75-4.365 9.75-9.75 9.75S2.25 17.385 2.25 12zm13.36-1.814a.75.75 0 10-1.22-.872l-3.236 4.53L9.53 12.22a.75.75 0 00-1.06 1.06l2.25 2.25a.75.75 0 001.14-.094l3.75-5.25z"
                          clip-rule="evenodd"/>
                </svg>
                <span><?php echo esc_html( $already_subscribed_msg ); ?></span>
                <a href="#" class="wpcpd-unsubscribe-button" data-id="<?php echo esc_attr( $subscriber_id ); ?>">
                    <span><?php echo esc_html( $unsubscribe_txt ); ?></span>
                </a>
            </div>
        <?php else : ?>
            <div class="wpcpd-form">
                <form class="wpcpd-subscribe-form">
                    <div class="wpcpd-subscribe-row">
                        <div class="wpcpd-input-group">
                            <div class="wpcpd-input-wrap wpcpd-wrap-email">
                                <label><?php echo esc_html__( 'Email address', 'wpc-price-drop-alerts' ); ?></label>
                                <input type="email" name="wpcpd_email" class="wpcpd-input-email wpcpd_email"
                                       value="<?php echo esc_attr( $email ); ?>" required>
                            </div>

                            <div class="wpcpd-input-wrap wpcpd-wrap-price">
                                <label><?php echo esc_html__( 'Price', 'wpc-price-drop-alerts' ) . ' (' . esc_html( get_woocommerce_currency_symbol() ) . ')'; ?></label>
                                <?php
                                $min_percentage = isset( $settings['min_target_price_percentage'] ) ? floatval( $settings['min_target_price_percentage'] ) : 0;
                                $min_price      = $min_percentage > 0 ? ( $current_price * $min_percentage / 100 ) : 0;
                                ?>
                                <input type="number" name="wpcpd_target_price"
                                       class="wpcpd-input-price wpcpd_target_price"
                                       value="<?php echo esc_attr( wc_format_decimal( $current_price ) ); ?>"
                                       step="any"
                                       min="<?php echo esc_attr( wc_format_decimal( $min_price ) ); ?>"
                                       max="<?php echo esc_attr( wc_format_decimal( $current_price ) ); ?>" required>
                            </div>

                            <input type="hidden" name="product_id" value="<?php echo esc_attr( $product_id ); ?>">
                            <input type="hidden" name="variation_id" class="wpcpd-variation-id-input"
                                   value="<?php echo esc_attr( $variation_id ); ?>">

                            <button type="submit" class="wpcpd-submit-button wpcpd-submit-btn">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"
                                     width="18" height="18">
                                    <path d="M1.5 8.67v8.58a3 3 0 003 3h15a3 3 0 003-3V8.67l-8.928 5.493a3 3 0 01-3.144 0L1.5 8.67z"/>
                                    <path d="M22.5 6.908V6.75a3 3 0 00-3-3h-15a3 3 0 00-3 3v.158l9.714 5.978a1.5 1.5 0 001.572 0L22.5 6.908z"/>
                                </svg>
                                <span><?php echo esc_html( $button_txt ); ?></span>
                            </button>
                        </div>

                        <?php if ( ( $settings['enable_telegram'] ?? 'no' ) === 'yes' && ! empty( $settings['telegram_bot_username'] ) && ! ( isset( $is_modal ) && $is_modal ) ) : ?>
                            <button type="button" class="wpcpd-telegram-button"
                                    title="<?php esc_attr_e( 'Subscribe via Telegram', 'wpc-price-drop-alerts' ); ?>">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 448 512" width="18" height="18"
                                     fill="#ffffff">
                                    <path d="M446.7 98.6l-67.6 318.8c-5.1 22.5-18.4 28.1-37.3 17.5l-103-75.9-49.7 47.8c-5.5 5.5-10.1 10.1-20.7 10.1l7.4-104.9 190.9-172.5c8.3-7.4-1.8-11.5-12.9-4.1L117.8 284 16.2 252.2c-22.1-6.9-22.5-22.1 4.6-32.7L418.2 66.4c18.4-6.9 34.5 4.1 28.5 32.2z"/>
                                </svg>
                            </button>
                        <?php endif; ?>
                    </div>
                </form>

            </div>
        <?php endif; ?>
    </div>

    <?php if ( ( $settings['enable_telegram'] ?? 'no' ) === 'yes' && ! empty( $settings['telegram_bot_username'] ) ) : ?>
        <?php if ( isset( $is_modal ) && $is_modal ) : ?>
            <div class="wpcpd-telegram-direct">
                <h3 class="wpcpd-telegram-direct-title"><?php esc_html_e( 'Subscribe via Telegram', 'wpc-price-drop-alerts' ); ?></h3>
                <p class="wpcpd-telegram-direct-desc"><?php esc_html_e( 'Scan the QR code below to subscribe to price-drop notifications via our Telegram bot.', 'wpc-price-drop-alerts' ); ?></p>
                <div class="wpcpd-telegram-qr-code"
                     data-bot="<?php echo esc_attr( $settings['telegram_bot_username'] ); ?>">
                    <!-- QR code will be generated here via JS -->
                </div>
                <div class="wpcpd-telegram-link">
                    <a href="https://t.me/<?php echo esc_attr( $settings['telegram_bot_username'] ); ?>" target="_blank"
                       class="button"><?php esc_html_e( 'Open in Telegram', 'wpc-price-drop-alerts' ); ?></a>
                </div>
            </div>
        <?php else : ?>
            <div class="wpcpd-telegram-modal" style="display: none;">
                <div class="wpcpd-telegram-modal-content">
                    <span class="wpcpd-telegram-modal-close">&times;</span>
                    <h3><?php esc_html_e( 'Subscribe via Telegram', 'wpc-price-drop-alerts' ); ?></h3>
                    <p><?php esc_html_e( 'Scan the QR code below to subscribe to price-drop notifications via our Telegram bot.', 'wpc-price-drop-alerts' ); ?></p>
                    <div class="wpcpd-telegram-qr-code"
                         data-bot="<?php echo esc_attr( $settings['telegram_bot_username'] ); ?>">
                        <!-- QR code will be generated here via JS -->
                    </div>
                    <div class="wpcpd-telegram-link">
                        <a href="#" target="_blank"
                           class="button"><?php esc_html_e( 'Open in Telegram', 'wpc-price-drop-alerts' ); ?></a>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</div>
