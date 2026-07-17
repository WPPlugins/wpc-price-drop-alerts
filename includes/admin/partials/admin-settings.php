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


    <!-- ── SUBMIT ──────────────────────────────────────────────────── -->
    <div class="wpcpd-submit-row">
        <?php submit_button( __( 'Save Settings', 'wpc-price-drop-alerts' ), 'primary wpcpd-btn-primary', 'submit', false ); ?>
    </div>

</form>
</div>