<?php
/**
 * Admin Settings Page
 */
defined( 'ABSPATH' ) || exit;

$settings = get_option( 'wpcpd_settings', [] );
?>

<?php settings_errors( 'wpcpd_settings_group' ); ?>

<form method="post" action="options.php" id="wpcpd-settings-form">
    <?php settings_fields( 'wpcpd_settings_group' ); ?>

    <!-- ── TAB NAV ──────────────────────────────────────────────────── -->
    <div class="wpcpd-tabs">
        <button type="button" class="wpcpd-tab active"
                data-target="tab-general"><?php esc_html_e( 'General', 'wpc-price-drop-alerts' ); ?></button>
        <button type="button" class="wpcpd-tab"
                data-target="tab-frontend"><?php esc_html_e( 'Frontend Display', 'wpc-price-drop-alerts' ); ?></button>
        <button type="button" class="wpcpd-tab"
                data-target="tab-blacklist"><?php esc_html_e( 'Blacklist', 'wpc-price-drop-alerts' ); ?></button>
        <button type="button" class="wpcpd-tab"
                data-target="tab-telegram"><?php esc_html_e( 'Telegram', 'wpc-price-drop-alerts' ); ?></button>
    </div>

    <!-- ── TAB: GENERAL ─────────────────────────────────────────── -->
    <div id="tab-general" class="wpcpd-tab-content active">
        <div class="wpcpd-card">
            <h2 class="wpcpd-card-title"><?php esc_html_e( 'General Settings', 'wpc-price-drop-alerts' ); ?>
            </h2>
            <p class="wpcpd-card-desc">
                <?php esc_html_e( 'Configure core functionality and behaviors.', 'wpc-price-drop-alerts' ); ?>
            </p>

            <table class="wpcpd-form-table">
                <tr>
                    <th><label
                                for="wpcpd-auto-display"><?php esc_html_e( 'Display form automatically', 'wpc-price-drop-alerts' ); ?></label>
                    </th>
                    <td>
                        <select id="wpcpd-auto-display" name="wpcpd_settings[auto_display]" class="wpcpd-select">
                            <option value="yes" <?php selected( $settings['auto_display'] ?? 'yes', 'yes' ); ?>>
                                <?php esc_html_e( 'Yes', 'wpc-price-drop-alerts' ); ?>
                            </option>
                            <option value="no" <?php selected( $settings['auto_display'] ?? 'yes', 'no' ); ?>>
                                <?php esc_html_e( 'No', 'wpc-price-drop-alerts' ); ?>
                            </option>
                        </select>
                        <p class="wpcpd-desc">
                            <?php esc_html_e( 'If disabled, you can still display the form using shortcode [wpcpd_form].', 'wpc-price-drop-alerts' ); ?>
                        </p>
                    </td>
                </tr>
                <tr>
                    <th><label
                                for="wpcpd-min-target-price-percentage"><?php esc_html_e( 'Min Target Price Percentage', 'wpc-price-drop-alerts' ); ?></label>
                    </th>
                    <td>
                        <input type="number" id="wpcpd-min-target-price-percentage"
                               name="wpcpd_settings[min_target_price_percentage]"
                               value="<?php echo esc_attr( $settings['min_target_price_percentage'] ?? '0' ); ?>"
                               class="wpcpd-input wpcpd-input-sm" min="0" max="100"> %
                        <p class="wpcpd-desc">
                            <?php esc_html_e( 'The minimum price a user can choose, as a percentage of the current price. 0 means no limit.', 'wpc-price-drop-alerts' ); ?>
                        </p>
                    </td>
                </tr>
                <tr>
                    <th><label
                                for="wpcpd-admin-emails"><?php esc_html_e( 'Admin Emails', 'wpc-price-drop-alerts' ); ?></label>
                    </th>
                    <td>
                        <input type="text" id="wpcpd-admin-emails" name="wpcpd_settings[admin_emails]"
                               value="<?php echo esc_attr( $settings['admin_emails'] ?? get_option( 'admin_email' ) ); ?>"
                               class="wpcpd-input">
                        <p class="wpcpd-desc">
                            <?php esc_html_e( 'Emails to receive notifications when someone subscribes. Separate multiple emails by a semicolon (;).', 'wpc-price-drop-alerts' ); ?>
                        </p>
                    </td>
                </tr>
                <tr>
                    <th><label
                                for="wpcpd-admin-notification-content"><?php esc_html_e( 'Admin Notification Email Content', 'wpc-price-drop-alerts' ); ?></label>
                    </th>
                    <td>
                            <textarea id="wpcpd-admin-notification-content"
                                      name="wpcpd_settings[admin_notification_content]" rows="5"
                                      class="wpcpd-input wpcpd-textarea"><?php echo esc_textarea( $settings['admin_notification_content'] ?? "New subscription for {product_name}.\n\nSubscriber: {subscriber_info}\nTarget Price: {target_price}\nProduct URL: {product_url}" ); ?></textarea>
                        <p class="wpcpd-desc">
                            <?php esc_html_e( 'Placeholders: {product_name}, {product_sku}, {product_url}, {target_price}, {subscriber_info}, {site_name}', 'wpc-price-drop-alerts' ); ?>
                        </p>
                    </td>
                </tr>
            </table>
        </div>
    </div>

    <!-- ── TAB: FRONTEND ──────────────────────────────────────────── -->
    <div id="tab-frontend" class="wpcpd-tab-content">
        <div class="wpcpd-card">
            <h2 class="wpcpd-card-title">
                <?php esc_html_e( 'Frontend Display Settings', 'wpc-price-drop-alerts' ); ?>
            </h2>
            <p class="wpcpd-card-desc">
                <?php esc_html_e( 'Customize the text and messages shown to your customers.', 'wpc-price-drop-alerts' ); ?>
            </p>

            <table class="wpcpd-form-table">
                <tr>
                    <th><label
                                for="wpcpd-form-title"><?php esc_html_e( 'Form Title', 'wpc-price-drop-alerts' ); ?></label>
                    </th>
                    <td>
                        <input type="text" id="wpcpd-form-title" name="wpcpd_settings[form_title]"
                               value="<?php echo esc_attr( $settings['form_title'] ?? __( 'Want to be notified when this product drops in price?', 'wpc-price-drop-alerts' ) ); ?>"
                               class="wpcpd-input">
                    </td>
                </tr>
                <tr>
                    <th><label
                                for="wpcpd-button-text"><?php esc_html_e( 'Button Text', 'wpc-price-drop-alerts' ); ?></label>
                    </th>
                    <td>
                        <input type="text" id="wpcpd-button-text" name="wpcpd_settings[button_text]"
                               value="<?php echo esc_attr( $settings['button_text'] ?? __( 'Notify me', 'wpc-price-drop-alerts' ) ); ?>"
                               class="wpcpd-input">
                    </td>
                </tr>
                <tr>
                    <th><label
                                for="wpcpd-email-placeholder"><?php esc_html_e( 'Email Placeholder', 'wpc-price-drop-alerts' ); ?></label>
                    </th>
                    <td>
                        <input type="text" id="wpcpd-email-placeholder" name="wpcpd_settings[email_placeholder]"
                               value="<?php echo esc_attr( $settings['email_placeholder'] ?? __( 'Enter your email address', 'wpc-price-drop-alerts' ) ); ?>"
                               class="wpcpd-input">
                    </td>
                </tr>
                <tr>
                    <th><label
                                for="wpcpd-target-price-label"><?php esc_html_e( 'Target Price Label', 'wpc-price-drop-alerts' ); ?></label>
                    </th>
                    <td>
                        <input type="text" id="wpcpd-target-price-label" name="wpcpd_settings[target_price_label]"
                               value="<?php echo esc_attr( $settings['target_price_label'] ?? __( 'Expected Price', 'wpc-price-drop-alerts' ) ); ?>"
                               class="wpcpd-input">
                    </td>
                </tr>
                <tr>
                    <th><label
                                for="wpcpd-success-message"><?php esc_html_e( 'Success Message', 'wpc-price-drop-alerts' ); ?></label>
                    </th>
                    <td>
                            <textarea id="wpcpd-success-message" name="wpcpd_settings[success_message]" rows="3"
                                      class="wpcpd-input wpcpd-textarea"><?php echo esc_textarea( $settings['success_message'] ?? __( 'You have successfully subscribed to price drop notifications for this product.', 'wpc-price-drop-alerts' ) ); ?></textarea>
                    </td>
                </tr>
                <tr>
                    <th><label
                                for="wpcpd-already-subscribed-message"><?php esc_html_e( 'Already Subscribed Message', 'wpc-price-drop-alerts' ); ?></label>
                    </th>
                    <td>
                            <textarea id="wpcpd-already-subscribed-message"
                                      name="wpcpd_settings[already_subscribed_message]" rows="3"
                                      class="wpcpd-input wpcpd-textarea"><?php echo esc_textarea( $settings['already_subscribed_message'] ?? __( 'You are already subscribed to price drop notifications for this product.', 'wpc-price-drop-alerts' ) ); ?></textarea>
                    </td>
                </tr>
                <tr>
                    <th><label
                                for="wpcpd-unsubscribe-text"><?php esc_html_e( 'Unsubscribe Link Text', 'wpc-price-drop-alerts' ); ?></label>
                    </th>
                    <td>
                        <input type="text" id="wpcpd-unsubscribe-text" name="wpcpd_settings[unsubscribe_text]"
                               value="<?php echo esc_attr( $settings['unsubscribe_text'] ?? __( 'Unsubscribe', 'wpc-price-drop-alerts' ) ); ?>"
                               class="wpcpd-input">
                    </td>
                </tr>
                <tr>
                    <th><label
                                for="wpcpd-confirm-unsubscribe-text"><?php esc_html_e( 'Confirm Unsubscribe Text', 'wpc-price-drop-alerts' ); ?></label>
                    </th>
                    <td>
                            <textarea id="wpcpd-confirm-unsubscribe-text"
                                      name="wpcpd_settings[confirm_unsubscribe_text]" rows="3"
                                      class="wpcpd-input wpcpd-textarea"><?php echo esc_textarea( $settings['confirm_unsubscribe_text'] ?? __( 'Are you sure you want to unsubscribe from price drop notifications for this product?', 'wpc-price-drop-alerts' ) ); ?></textarea>
                    </td>
                </tr>
                <tr>
                    <th><label
                                for="wpcpd-unsubscribe-success-message"><?php esc_html_e( 'Unsubscribe Success Message', 'wpc-price-drop-alerts' ); ?></label>
                    </th>
                    <td>
                            <textarea id="wpcpd-unsubscribe-success-message"
                                      name="wpcpd_settings[unsubscribe_success_message]" rows="3"
                                      class="wpcpd-input wpcpd-textarea"><?php echo esc_textarea( $settings['unsubscribe_success_message'] ?? __( 'You have been unsubscribed from price drop notifications for this product.', 'wpc-price-drop-alerts' ) ); ?></textarea>
                    </td>
                </tr>
            </table>
        </div>
    </div>

    <!-- ── TAB: BLACKLIST ─────────────────────────────────────────── -->
    <div id="tab-blacklist" class="wpcpd-tab-content">
        <div class="wpcpd-card">
            <h2 class="wpcpd-card-title">
                <?php esc_html_e( 'Blacklist Settings', 'wpc-price-drop-alerts' ); ?>
            </h2>
            <p class="wpcpd-card-desc">
                <?php esc_html_e( 'Block specific email addresses or IP ranges from subscribing.', 'wpc-price-drop-alerts' ); ?>
            </p>

            <table class="wpcpd-form-table">
                <tr>
                    <th><label
                                for="wpcpd-email-blacklist"><?php esc_html_e( 'Email Blacklist', 'wpc-price-drop-alerts' ); ?></label>
                    </th>
                    <td>
                            <textarea id="wpcpd-email-blacklist" name="wpcpd_settings[email_blacklist]" rows="8"
                                      class="wpcpd-input wpcpd-textarea code"><?php echo esc_textarea( $settings['email_blacklist'] ?? '' ); ?></textarea>
                        <p class="wpcpd-desc">
                            <?php esc_html_e( 'One email address per line. Use * as wildcard (e.g. *@badsite.com).', 'wpc-price-drop-alerts' ); ?>
                        </p>
                    </td>
                </tr>
                <tr>
                    <th><label
                                for="wpcpd-ip-blacklist"><?php esc_html_e( 'IP Blacklist', 'wpc-price-drop-alerts' ); ?></label>
                    </th>
                    <td>
                            <textarea id="wpcpd-ip-blacklist" name="wpcpd_settings[ip_blacklist]" rows="8"
                                      class="wpcpd-input wpcpd-textarea code"><?php echo esc_textarea( $settings['ip_blacklist'] ?? '' ); ?></textarea>
                        <p class="wpcpd-desc">
                            <?php esc_html_e( 'One IP address per line. Use * as wildcard (e.g. 123.45.67.*).', 'wpc-price-drop-alerts' ); ?>
                        </p>
                    </td>
                </tr>
            </table>
        </div>
    </div>

    <!-- ── TAB: TELEGRAM ──────────────────────────────────────────── -->
    <div id="tab-telegram" class="wpcpd-tab-content">
        <div class="wpcpd-card">
            <h2 class="wpcpd-card-title">
                <?php esc_html_e( 'Telegram Settings', 'wpc-price-drop-alerts' ); ?>
            </h2>
            <p class="wpcpd-card-desc">
                <?php esc_html_e( 'Configure your Telegram bot to allow users to subscribe via QR code.', 'wpc-price-drop-alerts' ); ?>
            </p>

            <?php /* Premium feature notice */ ?>
            <div class="wpcpd-premium-notice"
                 style="display:flex;align-items:flex-start;gap:10px;background:#fff8e1;border-left:4px solid #ffb900;padding:12px 16px;margin:0 0 20px;border-radius:2px;">
                <span style="font-size:20px;line-height:1.4;">⭐</span>
                <p style="margin:0;">
                    <strong><?php esc_html_e( 'Premium Feature', 'wpc-price-drop-alerts' ); ?></strong>
                    &mdash;
                    <?php
                    echo wp_kses_post(
                        sprintf(
                            /* translators: %s: link to premium product page */
                            __( 'Telegram notifications are only available in the <a href="%s" target="_blank" rel="noopener noreferrer">Premium version</a>. Upgrade to unlock this feature.', 'wpc-price-drop-alerts' ),
                            'https://wpclever.net/downloads/price-drop-notifier/'
                        )
                    );
                    ?>
                </p>
            </div>

            <div class="wpcpd-notice wpcpd-notice-info"
                 style="background: #e7f3ff; border-left: 4px solid #2271b1; padding: 12px 15px; margin-bottom: 20px;">
                <p style="margin: 0; font-weight: 500;">
                    <?php esc_html_e( 'Please enter your Bot Token and Bot Username, then click Save Settings. After that, come back and click Setup/Update Webhook to ensure the bot works correctly.', 'wpc-price-drop-alerts' ); ?>
                </p>
            </div>

            <table class="wpcpd-form-table">
                <tr>
                    <th><label
                                for="wpcpd-enable-telegram"><?php esc_html_e( 'Enable Telegram', 'wpc-price-drop-alerts' ); ?></label>
                    </th>
                    <td>
                        <select id="wpcpd-enable-telegram" name="wpcpd_settings[enable_telegram]"
                                class="wpcpd-select">
                            <option value="yes" <?php selected( $settings['enable_telegram'] ?? 'no', 'yes' ); ?>>
                                <?php esc_html_e( 'Yes', 'wpc-price-drop-alerts' ); ?>
                            </option>
                            <option value="no" <?php selected( $settings['enable_telegram'] ?? 'no', 'no' ); ?>>
                                <?php esc_html_e( 'No', 'wpc-price-drop-alerts' ); ?>
                            </option>
                        </select>
                    </td>
                </tr>
                <tr>
                    <th><label
                                for="wpcpd-telegram-bot-token"><?php esc_html_e( 'Bot Token', 'wpc-price-drop-alerts' ); ?></label>
                    </th>
                    <td>
                        <input type="password" id="wpcpd-telegram-bot-token"
                               name="wpcpd_settings[telegram_bot_token]"
                               value="<?php echo esc_attr( $settings['telegram_bot_token'] ?? '' ); ?>"
                               class="wpcpd-input">
                        <p class="wpcpd-desc">
                            <?php
                            // translators: %s is a link to the BotFather Telegram bot.
                            printf( wp_kses( __( 'Get your bot token from %s.', 'wpc-price-drop-alerts' ), [ 'a' => [ 'href' => [], 'target' => [] ] ] ), '<a href="https://t.me/BotFather" target="_blank">@BotFather</a>' );
                            ?>
                        </p>
                    </td>
                </tr>
                <tr>
                    <th><label
                                for="wpcpd-telegram-bot-username"><?php esc_html_e( 'Bot Username', 'wpc-price-drop-alerts' ); ?></label>
                    </th>
                    <td>
                        <input type="text" id="wpcpd-telegram-bot-username"
                               name="wpcpd_settings[telegram_bot_username]"
                               value="<?php echo esc_attr( $settings['telegram_bot_username'] ?? '' ); ?>"
                               class="wpcpd-input" placeholder="YourBotName">
                        <p class="wpcpd-desc">
                            <?php esc_html_e( 'Enter your bot username without @ (e.g. MyStoreBot).', 'wpc-price-drop-alerts' ); ?>
                        </p>
                    </td>
                </tr>
                <tr>
                    <th><label
                                for="wpcpd-admin-telegram-ids"><?php esc_html_e( 'Admin Telegram IDs', 'wpc-price-drop-alerts' ); ?></label>
                    </th>
                    <td>
                        <input type="text" id="wpcpd-admin-telegram-ids" name="wpcpd_settings[admin_telegram_ids]"
                               value="<?php echo esc_attr( $settings['admin_telegram_ids'] ?? '' ); ?>"
                               class="wpcpd-input">
                        <p class="wpcpd-desc">
                            <?php esc_html_e( 'Telegram Chat IDs to receive notifications when someone subscribes. Separate multiple IDs by a semicolon (;). Use @userinfobot to find your ID.', 'wpc-price-drop-alerts' ); ?>
                        </p>
                    </td>
                </tr>
                <tr>
                    <th><label
                                for="wpcpd-admin-telegram-notification-content"><?php esc_html_e( 'Admin Notification Telegram Content', 'wpc-price-drop-alerts' ); ?></label>
                    </th>
                    <td>
                            <textarea id="wpcpd-admin-telegram-notification-content"
                                      name="wpcpd_settings[admin_telegram_notification_content]" rows="3"
                                      class="wpcpd-input wpcpd-textarea"><?php echo esc_textarea( $settings['admin_telegram_notification_content'] ?? "New subscription: {product_name} - Subscriber: {subscriber_info} - Target Price: {target_price} - URL: {product_url}" ); ?></textarea>
                        <p class="wpcpd-desc">
                            <?php esc_html_e( 'Placeholders: {product_name}, {product_sku}, {product_url}, {target_price}, {subscriber_info}, {site_name}. This message will be sent as a single line.', 'wpc-price-drop-alerts' ); ?>
                        </p>
                    </td>
                </tr>
                <?php if ( ! empty( $settings['telegram_bot_token'] ) ): ?>
                    <tr>
                        <th><?php esc_html_e( 'Webhook URL', 'wpc-price-drop-alerts' ); ?></th>
                        <td>
                            <div class="wpcpd-webhook-wrapper">
                                <code><?php echo esc_html( add_query_arg( 'wpc-telegram-webhook', '1', home_url( '/' ) ) ); ?></code>
                                <p class="wpcpd-desc">
                                    <?php esc_html_e( 'This URL is used for Telegram updates. Use the default for shared bot support.', 'wpc-price-drop-alerts' ); ?>
                                </p>
                                <button type="button" class="button wpcpd-setup-webhook" id="wpcpd-setup-webhook">
                                    <?php esc_html_e( 'Setup/Update Webhook', 'wpc-price-drop-alerts' ); ?>
                                </button>
                                <p id="wpcpd-webhook-status"
                                   style="margin-bottom: 0; margin-left: 0; font-weight: 400;"></p>
                            </div>
                        </td>
                    </tr>
                    <tr>
                        <th colspan="2">
                            <h3><?php esc_html_e( 'Message Templates', 'wpc-price-drop-alerts' ); ?></h3>
                        </th>
                    </tr>
                    <tr>
                        <th><label
                                    for="wpcpd-telegram-welcome-message"><?php esc_html_e( 'Welcome Message', 'wpc-price-drop-alerts' ); ?></label>
                        </th>
                        <td>
                                <textarea id="wpcpd-telegram-welcome-message"
                                          name="wpcpd_settings[telegram_welcome_message]" rows="3"
                                          class="wpcpd-input wpcpd-textarea"><?php echo esc_textarea( $settings['telegram_welcome_message'] ?? __( 'Welcome! Use the QR code on our store to subscribe to price-drop alerts.', 'wpc-price-drop-alerts' ) ); ?></textarea>
                            <p class="wpcpd-desc">
                                <?php esc_html_e( 'Shown when a user starts the bot without a product payload.', 'wpc-price-drop-alerts' ); ?>
                            </p>
                        </td>
                    </tr>
                    <tr>
                        <th><label
                                    for="wpcpd-telegram-already-subscribed-message"><?php esc_html_e( 'Already Subscribed', 'wpc-price-drop-alerts' ); ?></label>
                        </th>
                        <td>
                                <textarea id="wpcpd-telegram-already-subscribed-message"
                                          name="wpcpd_settings[telegram_already_subscribed_message]" rows="3"
                                          class="wpcpd-input wpcpd-textarea"><?php echo esc_textarea( $settings['telegram_already_subscribed_message'] ?? __( 'You are already watched for this product.', 'wpc-price-drop-alerts' ) ); ?></textarea>
                        </td>
                    </tr>
                    <tr>
                        <th><label
                                    for="wpcpd-telegram-success-message"><?php esc_html_e( 'Subscription Success', 'wpc-price-drop-alerts' ); ?></label>
                        </th>
                        <td>
                                <textarea id="wpcpd-telegram-success-message"
                                          name="wpcpd_settings[telegram_success_message]" rows="3"
                                          class="wpcpd-input wpcpd-textarea"><?php echo esc_textarea( $settings['telegram_success_message'] ?? __( 'Success! You will be notified when {product_name} drops below {target_price}.', 'wpc-price-drop-alerts' ) ); ?></textarea>
                            <p class="wpcpd-desc">
                                <?php esc_html_e( 'Placeholders: {product_name}, {target_price}', 'wpc-price-drop-alerts' ); ?>
                            </p>
                        </td>
                    </tr>
                    <tr>
                        <th><label
                                    for="wpcpd-telegram-notification-message"><?php esc_html_e( 'Price Drop Alert', 'wpc-price-drop-alerts' ); ?></label>
                        </th>
                        <td>
                                <textarea id="wpcpd-telegram-notification-message"
                                          name="wpcpd_settings[telegram_notification_message]" rows="3"
                                          class="wpcpd-input wpcpd-textarea"><?php echo esc_textarea( $settings['telegram_notification_message'] ?? __( 'Good news! {product_name} dropped in price to {current_price}. Order now: {product_url}', 'wpc-price-drop-alerts' ) ); ?></textarea>
                            <p class="wpcpd-desc">
                                <?php esc_html_e( 'Placeholders: {product_name}, {current_price}, {product_url}', 'wpc-price-drop-alerts' ); ?>
                            </p>
                        </td>
                    </tr>
                <?php endif; ?>
            </table>
        </div>
    </div>

    <!-- ── SUBMIT ──────────────────────────────────────────────────── -->
    <div class="wpcpd-submit-row">
        <?php
        submit_button( __( 'Save Settings', 'wpc-price-drop-alerts' ), 'primary wpcpd-btn-primary', 'submit', false );

        if ( function_exists( 'wpc_last_saved' ) ) {
            wpc_last_saved( $settings );
        }
        ?>
        <a class="wpclever_export wpcpd-export-btn"
           data-key="wpcpd_settings"
           data-name="<?php esc_attr_e( 'WPC Price Drop Alerts Settings', 'wpc-price-drop-alerts' ); ?>"><span
                    class="dashicons dashicons-database-export"></span> <?php esc_html_e( 'Import / Export', 'wpc-price-drop-alerts' ); ?></a>
    </div>

</form>
</div>