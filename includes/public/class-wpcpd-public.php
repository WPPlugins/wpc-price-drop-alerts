<?php
/**
 * Public-facing site functionality.
 */

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- This plugin manages a custom subscription table with no WP API equivalent. Queries are real-time (subscriptions, notifications, tracking) and caching would cause stale data in a price-alert system.

class WPCPD_Public {
    private $plugin_name;
    private $version;

    public function __construct( $plugin_name, $version ) {
        $this->plugin_name = $plugin_name;
        $this->version     = $version;
    }

    public function enqueue_styles() {
        wp_enqueue_style( $this->plugin_name, plugin_dir_url( __FILE__ ) . '../../assets/css/public.css', [], $this->version, 'all' );
    }

    public function enqueue_scripts() {
        wp_enqueue_script( $this->plugin_name, plugin_dir_url( __FILE__ ) . '../../assets/js/public.js', [ 'jquery' ], $this->version, false );
        $current_user = wp_get_current_user();
        $settings     = get_option( 'wpcpd_settings' );

        wp_localize_script( $this->plugin_name, 'wpcpd_params', [
                'ajax_url'           => admin_url( 'admin-ajax.php' ),
                'nonce'              => wp_create_nonce( 'wpcpd_nonce' ),
                'nonce_unsub'        => wp_create_nonce( 'wpcpd_my_account_nonce' ),
                'i18n'               => [
                        'confirm_unsubscribe' => $settings['confirm_unsubscribe_text'] ?? __( 'Are you sure you want to unsubscribe?', 'wpc-price-drop-alerts' ),
                        'email_placeholder'   => $settings['email_placeholder'] ?? __( 'Email address', 'wpc-price-drop-alerts' ),
                        'notify_me'           => $settings['button_text'] ?? __( 'Notify Me', 'wpc-price-drop-alerts' ),
                        'unsubscribe'         => $settings['unsubscribe_text'] ?? __( 'Unsubscribe', 'wpc-price-drop-alerts' ),
                        'already_subscribed'  => $settings['already_subscribed_message'] ?? __( 'You are already subscribed to this product.', 'wpc-price-drop-alerts' ),
                        'target_price_label'  => $settings['target_price_label'] ?? __( 'Price', 'wpc-price-drop-alerts' ),
                ],
                'current_user_email' => $current_user->ID ? $current_user->user_email : '',
                'telegram'           => [
                        'enable' => $settings['enable_telegram'] ?? 'no',
                        'bot'    => $settings['telegram_bot_username'] ?? '',
                        'i18n'   => [
                                'modal_title' => __( 'Subscribe via Telegram', 'wpc-price-drop-alerts' ),
                                'modal_desc'  => __( 'Scan the QR code below to subscribe to price-drop notifications via our Telegram bot.', 'wpc-price-drop-alerts' ),
                                'open_link'   => __( 'Open in Telegram', 'wpc-price-drop-alerts' ),
                        ]
                ],
                'min_percentage'     => $settings['min_target_price_percentage'] ?? '0',
                'currency_symbol'    => get_woocommerce_currency_symbol(),
        ] );
    }

    /**
     * Display price-drop form on products.
     */
    public function display_price_drop_form() {
        global $product;

        $settings     = get_option( 'wpcpd_settings' );
        $auto_display = $settings['auto_display'] ?? 'yes';

        if ( $auto_display !== 'yes' ) {
            return;
        }

        if ( ! is_product() || ! $product || ! $product->is_in_stock() || ! $product->is_purchasable() ) {
            return;
        }

        if ( ! $product->is_type( 'variable' ) ) {
            include plugin_dir_path( __FILE__ ) . 'partials/subscription-form.php';

            return;
        }

        if ( $product->is_type( 'variable' ) ) {
            echo '<div class="wpcpd-variation-form-container wpcpd-variation-container-' . esc_attr( $product->get_id() ) . '" style="display:none;">';
            include plugin_dir_path( __FILE__ ) . 'partials/subscription-form.php';
            echo '</div>';
        }
    }

    /**
     * AJAX logic for subscription.
     */
    public function handle_subscription() {
        check_ajax_referer( 'wpcpd_nonce', 'nonce' );

        $product_id   = isset( $_POST['product_id'] ) ? absint( wp_unslash( $_POST['product_id'] ?? '' ) ) : 0;
        $variation_id = isset( $_POST['variation_id'] ) ? absint( wp_unslash( $_POST['variation_id'] ?? '' ) ) : 0;
        $user_email   = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ?? '' ) ) : '';
        $target_price = isset( $_POST['target_price'] ) ? (float) wc_format_decimal( sanitize_text_field( wp_unslash( $_POST['target_price'] ) ) ) : 0;

        if ( ! $product_id || ! $user_email || ! $target_price ) {
            wp_send_json_error( [ 'message' => __( 'Missing required data. Please ensure all fields are filled.', 'wpc-price-drop-alerts' ) ] );
        }

        $ip_address = $this->get_user_ip();
        $settings   = get_option( 'wpcpd_settings', [] );

        if ( $this->is_email_blacklisted( $user_email ) ) {
            $email_msg = ! empty( $settings['email_blacklist_message'] ) ? $settings['email_blacklist_message'] : __( 'Registration is not allowed for this email address.', 'wpc-price-drop-alerts' );
            wp_send_json_error( [ 'message' => wp_kses_post( $email_msg ) ] );
        }

        if ( $this->is_ip_blacklisted( $ip_address ) ) {
            $ip_msg = ! empty( $settings['ip_blacklist_message'] ) ? $settings['ip_blacklist_message'] : __( 'Registration is not allowed from your IP address.', 'wpc-price-drop-alerts' );
            wp_send_json_error( [ 'message' => wp_kses_post( $ip_msg ) ] );
        }

        // Price validation
        $product = wc_get_product( $variation_id ? $variation_id : $product_id );
        if ( ! $product ) {
            wp_send_json_error( [ 'message' => __( 'Product not found.', 'wpc-price-drop-alerts' ) ] );
        }

        $current_price = $product->get_price();
        if ( $target_price > $current_price ) {
            wp_send_json_error( [ 'message' => __( 'Expected price cannot be higher than current price.', 'wpc-price-drop-alerts' ) ] );
        }

        $min_percentage = isset( $settings['min_target_price_percentage'] ) ? floatval( $settings['min_target_price_percentage'] ) : 0;
        if ( $min_percentage > 0 ) {
            $min_allowed = $current_price * ( $min_percentage / 100 );
            if ( $target_price < $min_allowed ) {
                // translators: %s is the minimum allowed price.
                wp_send_json_error( [ 'message' => sprintf( __( 'Expected price cannot be lower than %s.', 'wpc-price-drop-alerts' ), wc_price( $min_allowed ) ) ] );
            }
        }

        global $wpdb;
        $table_name = $wpdb->prefix . 'wpc_pd_subscribers';

        // Check if already subscribed for this product (by email OR IP) with PENDING status
        // phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- $table_name is $wpdb->prefix . literal, a safe internal value.
        $exists = $wpdb->get_var( $wpdb->prepare(
                "SELECT id FROM $table_name WHERE product_id = %d AND variation_id = %d AND (user_email = %s OR ip_address = %s) AND status = 'pending'",
                $product_id,
                $variation_id,
                $user_email,
                $ip_address
        ) );
        // phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter

        if ( $exists ) {
            wp_send_json_error( [ 'message' => __( 'You are already on the notification list for this product.', 'wpc-price-drop-alerts' ) ] );
        }

        $wpdb->insert( $table_name, [
                'product_id'   => $product_id,
                'variation_id' => $variation_id,
                'user_id'      => get_current_user_id(),
                'user_email'   => $user_email,
                'target_price' => $target_price,
                'ip_address'   => $ip_address,
                'status'       => 'pending',
                'created_at'   => current_time( 'mysql' ),
        ] );

        $success_msg = $settings['success_message'] ?? __( 'Success! You will be notified when this product drops in price.', 'wpc-price-drop-alerts' );

        // Notify admin
        $this->notify_admin_on_subscription( $product_id, $variation_id, $user_email, $target_price );

        wp_send_json_success( [ 'message' => wp_kses_post( $success_msg ) ] );
    }

    /**
     * Triggered when price changes.
     */
    public function on_product_price_change( $product ) {
        if ( ! is_object( $product ) ) {
            $product = wc_get_product( $product );
        }

        if ( ! $product ) {
            return;
        }

        $current_price = $product->get_price();
        $product_id    = $product->get_id();
        $variation_id  = 0;

        if ( $product->is_type( 'variation' ) ) {
            $variation_id = $product_id;
            $product_id   = $product->get_parent_id();
        }

        // Find subscribers whose target_price >= current_price
        global $wpdb;
        $table_name  = $wpdb->prefix . 'wpc_pd_subscribers';
        // phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- $table_name is $wpdb->prefix . literal, a safe internal value.
        $subscribers = $wpdb->get_results( $wpdb->prepare(
                "SELECT id FROM $table_name WHERE product_id = %d AND variation_id = %d AND status = 'pending' AND target_price >= %f",
                $product_id,
                $variation_id,
                $current_price
        ) );
        // phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter

        if ( empty( $subscribers ) ) {
            return;
        }

        if ( function_exists( 'as_enqueue_async_action' ) ) {
            foreach ( $subscribers as $subscriber ) {
                as_enqueue_async_action( 'wpcpd_send_notification_task', [
                        'subscriber_id' => $subscriber->id,
                        'product_id'    => $product->get_id()
                ] );
            }
        } else {
            foreach ( $subscribers as $s_item ) {
                // phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- $table_name is $wpdb->prefix . literal, a safe internal value.
                $full_subscriber = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $table_name WHERE id = %d", $s_item->id ) );
                // phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
                if ( $full_subscriber ) {
                    $this->dispatch_single_notification( $full_subscriber, $product );
                }
            }
        }
    }

    public function process_scheduled_notification( $subscriber_id, $product_id ) {
        global $wpdb;
        $table_name = $wpdb->prefix . 'wpc_pd_subscribers';
        // phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- $table_name is $wpdb->prefix . literal, a safe internal value.
        $subscriber = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $table_name WHERE id = %d AND status = 'pending'", $subscriber_id ) );
        // phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
        $product    = wc_get_product( $product_id );

        if ( $subscriber && $product ) {
            $this->dispatch_single_notification( $subscriber, $product );
        }
    }

    private function dispatch_single_notification( $subscriber, $product ) {
        // Verify price still meets target before sending
        if ( $product->get_price() > $subscriber->target_price ) {
            return;
        }

        // Telegram notifications are a premium feature — skipped in free version.

        if ( ! empty( $subscriber->user_email ) ) {
            $this->send_notification_email( $subscriber, $product );
        }

        global $wpdb;
        $wpdb->update(
                $wpdb->prefix . 'wpc_pd_subscribers',
                [ 'status' => 'notified', 'notified_at' => current_time( 'mysql' ) ],
                [ 'id' => $subscriber->id ]
        );
    }

    private function send_notification_email( $subscriber, $product ) {
        $emails      = WC_Emails::instance();
        $wpcpd_email = $emails->get_emails()['wpcpd_customer_notification'];

        if ( $wpcpd_email ) {
            $wpcpd_email->trigger( $subscriber, $product );
        }
    }

    private function is_email_blacklisted( $email ) {
        $settings      = get_option( 'wpcpd_settings' );
        $blacklist_raw = $settings['email_blacklist'] ?? '';

        if ( empty( $blacklist_raw ) ) {
            return false;
        }

        $blacklist = array_map( 'trim', explode( "\n", str_replace( "\r", "", $blacklist_raw ) ) );
        $blacklist = array_filter( $blacklist );

        foreach ( $blacklist as $pattern ) {
            $regex = preg_quote( $pattern, '/' );
            $regex = str_replace( '\*', '.*', $regex );
            if ( preg_match( '/^' . $regex . '$/i', $email ) ) {
                return true;
            }
        }

        return false;
    }

    private function is_ip_blacklisted( $ip ) {
        $settings      = get_option( 'wpcpd_settings' );
        $blacklist_raw = $settings['ip_blacklist'] ?? '';

        if ( empty( $blacklist_raw ) ) {
            return false;
        }

        $blacklist = array_map( 'trim', explode( "\n", str_replace( "\r", "", $blacklist_raw ) ) );
        $blacklist = array_filter( $blacklist );

        foreach ( $blacklist as $pattern ) {
            $regex = preg_quote( $pattern, '/' );
            $regex = str_replace( '\*', '.*', $regex );
            if ( preg_match( '/^' . $regex . '$/i', $ip ) ) {
                return true;
            }
        }

        return false;
    }

    public function handle_unsubscribe() {
        // phpcs:disable WordPress.Security.NonceVerification.Recommended -- This action uses hash_equals() cryptographic verification instead of a nonce; a nonce cannot be included in email unsubscribe links.
        if ( ! isset( $_GET['action'] ) || sanitize_text_field( wp_unslash( $_GET['action'] ) ) !== 'wpcpd_unsubscribe' ) {
            return;
        }

        $id   = isset( $_GET['id'] ) ? absint( wp_unslash( $_GET['id'] ?? '' ) ) : 0;
        $hash = isset( $_GET['hash'] ) ? sanitize_text_field( wp_unslash( $_GET['hash'] ?? '' ) ) : '';
        // phpcs:enable WordPress.Security.NonceVerification.Recommended

        $expected_hash = md5( $id . wp_salt() );

        if ( ! hash_equals( $expected_hash, $hash ) ) {
            wp_die( esc_html__( 'Invalid link.', 'wpc-price-drop-alerts' ) );
        }

        global $wpdb;
        $table_name = $wpdb->prefix . 'wpc_pd_subscribers';

        // phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- $table_name is $wpdb->prefix . literal, a safe internal value.
        $subscriber        = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $table_name WHERE id = %d", $id ) );
        // phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
        $product_link_html = '';

        if ( $subscriber ) {
            $product = wc_get_product( $subscriber->variation_id ? $subscriber->variation_id : $subscriber->product_id );
            if ( $product ) {
                $product_link_html = '<a href="' . esc_url( $product->get_permalink() ) . '">' . esc_html( $product->get_name() ) . '</a>';
            }

            $wpdb->update(
                    $table_name,
                    [ 'status' => 'unsubscribed' ],
                    [ 'id' => $id ]
            );
        }

        if ( empty( $product_link_html ) ) {
            $product_link_html = esc_html__( 'Product', 'wpc-price-drop-alerts' );
        }

        $site_name = esc_html( get_bloginfo( 'name' ) );
        // translators: %1$s is the product link, %2$s is the site name.
        $message   = sprintf( __( 'You will no longer receive price-drop notifications for <strong>%1$s</strong> on <strong>%2$s</strong>.', 'wpc-price-drop-alerts' ), $product_link_html, $site_name );
        // translators: %s is the site name.
        $message   .= '<br><br><a href="' . esc_url( home_url() ) . '" style="text-decoration:none; color:#0073aa;">&larr; ' . sprintf( esc_html__( 'Back to %s', 'wpc-price-drop-alerts' ), $site_name ) . '</a>';

        wp_die( wp_kses_post( $message ), esc_html__( 'Unsubscribe Successful', 'wpc-price-drop-alerts' ), [ 'response' => 200 ] );
    }

    public function ajax_my_account_unsubscribe() {
        check_ajax_referer( 'wpcpd_my_account_nonce', 'nonce' );

        $id      = isset( $_POST['id'] ) ? absint( wp_unslash( $_POST['id'] ?? '' ) ) : 0;
        $user_id = get_current_user_id();

        if ( ! $id || ! $user_id ) {
            wp_send_json_error( [ 'message' => __( 'Invalid request.', 'wpc-price-drop-alerts' ) ] );
        }

        global $wpdb;
        $table_name = $wpdb->prefix . 'wpc_pd_subscribers';

        // phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- $table_name is $wpdb->prefix . literal, a safe internal value.
        $subscriber = $wpdb->get_row( $wpdb->prepare(
                "SELECT id FROM $table_name WHERE id = %d AND user_id = %d",
                $id,
                $user_id
        ) );
        // phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter

        if ( ! $subscriber ) {
            wp_send_json_error( [ 'message' => __( 'Subscription not found.', 'wpc-price-drop-alerts' ) ] );
        }

        $updated = $wpdb->update(
                $table_name,
                [ 'status' => 'unsubscribed' ],
                [ 'id' => $id, 'user_id' => $user_id ]
        );

        if ( $updated !== false ) {
            $settings  = get_option( 'wpcpd_settings' );
            $unsub_msg = $settings['unsubscribe_success_message'] ?? __( 'Unsubscribed successfully.', 'wpc-price-drop-alerts' );
            wp_send_json_success( [ 'message' => wp_kses_post( $unsub_msg ) ] );
        } else {
            wp_send_json_error( [ 'message' => __( 'Failed to unsubscribe.', 'wpc-price-drop-alerts' ) ] );
        }
    }

    public function add_my_account_tab( $items ) {
        $items['price-drop'] = __( 'Price Drop Alerts', 'wpc-price-drop-alerts' );

        return $items;
    }

    public function handle_tracking() {
        // phpcs:disable WordPress.Security.NonceVerification.Recommended -- Email click-tracking link; uses hash_equals() cryptographic verification. A nonce cannot be embedded in transactional email links.
        if ( ! isset( $_GET['wpcpd_track'] ) || ! isset( $_GET['hash'] ) ) {
            return;
        }

        if ( $this->is_bot() ) {
            return;
        }

        $id   = absint( wp_unslash( $_GET['wpcpd_track'] ?? '' ) );
        $hash = sanitize_text_field( wp_unslash( $_GET['hash'] ?? '' ) );
        // phpcs:enable WordPress.Security.NonceVerification.Recommended

        if ( hash_equals( md5( $id . wp_salt() ), $hash ) ) {
            global $wpdb;
            $table_name = $wpdb->prefix . 'wpc_pd_subscribers';

            $wpdb->update(
                    $table_name,
                    [ 'clicked_at' => current_time( 'mysql' ) ],
                    [ 'id' => $id ]
            );
        }
    }

    public function add_my_account_endpoint() {
        add_rewrite_endpoint( 'price-drop', EP_PAGES );
    }

    public function display_my_account_content() {
        global $wpdb;
        $user_id    = get_current_user_id();
        $table_name = $wpdb->prefix . 'wpc_pd_subscribers';

        // phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- $table_name is $wpdb->prefix . literal, a safe internal value.
        $subscribers = $wpdb->get_results( $wpdb->prepare(
                "SELECT * FROM $table_name WHERE user_id = %d ORDER BY created_at DESC",
                $user_id
        ) );
        // phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter

        include plugin_dir_path( __FILE__ ) . 'partials/my-account-content.php';
    }

    public function display_form_shortcode( $atts ) {
        $atts = shortcode_atts( [
                'product_id' => 0,
                'context'    => '',
        ], $atts, 'wpcpd_form' );

        $p_id = absint( $atts['product_id'] );

        if ( ! $p_id && is_product() ) {
            global $product;
            $p_id = $product ? $product->get_id() : 0;
        }

        if ( ! $p_id ) {
            return '';
        }

        $shortcode_product = wc_get_product( $p_id );
        if ( ! $shortcode_product ) {
            return '';
        }

        $context    = sanitize_html_class( $atts['context'] . ' wpcpd-wrapper-shortcode' );
        $product_id = $p_id;

        ob_start();
        global $product;
        $original_product = $product;
        $product          = $shortcode_product;

        if ( ! $product->is_type( 'variable' ) ) {
            include plugin_dir_path( __FILE__ ) . 'partials/subscription-form.php';
        } else {
            echo '<div class="wpcpd-variation-form-container wpcpd-variation-container-' . esc_attr( $product->get_id() ) . '" style="display:none;">';
            include plugin_dir_path( __FILE__ ) . 'partials/subscription-form.php';
            echo '</div>';
        }
        $output  = ob_get_clean();
        $product = $original_product;

        return $output;
    }

    /**
     * Render the [wpcpd_btn] shortcode.
     */
    public function display_button_shortcode( $atts ) {
        $atts = shortcode_atts( [
                'product_id'  => 0,
                'button_text' => '',
        ], $atts, 'wpcpd_btn' );

        $p_id = absint( $atts['product_id'] );
        if ( ! $p_id && is_product() ) {
            global $product;
            $p_id = $product ? $product->get_id() : 0;
        }

        if ( ! $p_id ) {
            return '';
        }

        $settings = get_option( 'wpcpd_settings' );
        $btn_text = ! empty( $atts['button_text'] ) ? $atts['button_text'] : ( $settings['button_text'] ?? __( 'Notify Me', 'wpc-price-drop-alerts' ) );

        ob_start();
        $modal_id = 'wpcpd-modal-' . $p_id . '-' . wp_generate_password( 4, false );
        ?>
        <div class="wpcpd-btn-wrapper">
            <button type="button" class="wpcpd-trigger-modal-btn" data-modal="<?php echo esc_attr( $modal_id ); ?>">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" width="18" height="18"
                     style="margin-right: 6px; vertical-align: middle;">
                    <path d="M1.5 8.67v8.58a3 3 0 003 3h15a3 3 0 003-3V8.67l-8.928 5.493a3 3 0 01-3.144 0L1.5 8.67z"/>
                    <path d="M22.5 6.908V6.75a3 3 0 00-3-3h-15a3 3 0 00-3 3v.158l9.714 5.978a1.5 1.5 0 001.572 0L22.5 6.908z"/>
                </svg>
                <span><?php echo esc_html( $btn_text ); ?></span>
            </button>

            <!-- Modal Container -->
            <div id="<?php echo esc_attr( $modal_id ); ?>" class="wpcpd-main-modal" style="display:none;">
                <div class="wpcpd-main-modal-content">
                    <span class="wpcpd-main-modal-close">&times;</span>
                    <?php
                    global $product;
                    $original_product = $product;
                    $product          = wc_get_product( $p_id );
                    if ( $product ) {
                        $context  = 'wpcpd-modal-form-context';
                        $is_modal = true;
                        include plugin_dir_path( __FILE__ ) . 'partials/subscription-form.php';
                    }
                    $product = $original_product;
                    ?>
                </div>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }

    public function handle_telegram_webhook() {
        // Telegram webhook handling is a premium feature — disabled in free version.
        return;
    }

    private function subscribe_telegram_user( $chat_id, $username, $product_id, $variation_id, $target_price ) {
        global $wpdb;
        $table_name = $wpdb->prefix . 'wpc_pd_subscribers';

        // phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- $table_name is $wpdb->prefix . literal, a safe internal value.
        $existing = $wpdb->get_var( $wpdb->prepare(
                "SELECT id FROM $table_name WHERE telegram_chat_id = %s AND product_id = %d AND variation_id = %d AND status = 'pending'",
                $chat_id,
                $product_id,
                $variation_id
        ) );
        // phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter

        if ( $existing ) {
            $settings    = get_option( 'wpcpd_settings', [] );
            $already_msg = ! empty( $settings['telegram_already_subscribed_message'] ) ? $settings['telegram_already_subscribed_message'] : __( 'You are already watched for this product.', 'wpc-price-drop-alerts' );
            $this->send_telegram_message( $chat_id, $already_msg );

            return;
        }

        $product = wc_get_product( $variation_id ? $variation_id : $product_id );
        if ( ! $product ) {
            return;
        }

        $wpdb->insert(
                $table_name,
                [
                        'product_id'        => $product_id,
                        'variation_id'      => $variation_id,
                        'telegram_chat_id'  => $chat_id,
                        'telegram_username' => $username,
                        'target_price'      => $target_price,
                        'status'            => 'pending',
                        'created_at'        => current_time( 'mysql' ),
                ]
        );

        $settings         = get_option( 'wpcpd_settings', [] );
        $success_template = ! empty( $settings['telegram_success_message'] ) ? $settings['telegram_success_message'] : __( 'Success! You will be notified when {product_name} drops below {target_price}.', 'wpc-price-drop-alerts' );

        $message = str_replace(
                [ '{product_name}', '{target_price}' ],
                [ $product->get_name(), wc_price( $target_price ) ],
                $success_template
        );

        $this->send_telegram_message( $chat_id, $message );

        // Notify admin
        $this->notify_admin_on_subscription( $product_id, $variation_id, 'Telegram: @' . $username, $target_price );
    }

    private function send_telegram_message( $chat_id, $message ) {
        // Telegram messaging is a premium feature — no-op in free version.
        return false;
    }

    private function get_user_ip() {
        if ( ! empty( $_SERVER['HTTP_CLIENT_IP'] ) ) {
            $ip = sanitize_text_field( wp_unslash( $_SERVER['HTTP_CLIENT_IP'] ) );
        } elseif ( ! empty( $_SERVER['HTTP_X_FORWARDED_FOR'] ) ) {
            $ip = sanitize_text_field( wp_unslash( $_SERVER['HTTP_X_FORWARDED_FOR'] ) );
        } else {
            $ip = sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ?? '' ) );
        }
        $parts = explode( ',', $ip );

        return sanitize_text_field( trim( $parts[0] ) );
    }

    private function is_bot() {
        $ua = sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ?? '' ) );
        if ( empty( $ua ) ) {
            return false;
        }
        $bots = [
                'TelegramBot',
                'Twitterbot',
                'facebookexternalhit',
                'WhatsApp',
                'Slackbot',
                'Discordbot',
                'LinkedInBot',
                'Pinterestbot',
                'Googlebot',
                'Bingbot',
                'Baiduspider',
                'YandexBot',
                'DuckDuckBot'
        ];
        foreach ( $bots as $bot ) {
            if ( stripos( $ua, $bot ) !== false ) {
                return true;
            }
        }

        return false;
    }

    private function notify_admin_on_subscription( $product_id, $variation_id, $subscriber_info, $target_price ) {
        $settings     = get_option( 'wpcpd_settings', [] );
        $admin_emails = $settings['admin_emails'] ?? '';

        if ( empty( $admin_emails ) && empty( $settings['admin_telegram_ids'] ) ) {
            return;
        }

        $product = wc_get_product( $variation_id ? $variation_id : $product_id );
        if ( ! $product ) {
            return;
        }

        $site_name              = get_bloginfo( 'name' );
        $product_name           = $product->get_name();
        $product_sku            = $product->get_sku();
        $product_url            = $product->get_permalink();
        $formatted_target_price = wc_price( $target_price );

        // Handle Email Content
        if ( ! empty( $admin_emails ) ) {
            $email_content_template = $settings['admin_notification_content'] ?? "New subscription for {product_name}.\n\nSubscriber: {subscriber_info}\nTarget Price: {target_price}\nProduct URL: {product_url}";
            $email_message          = str_replace(
                    [
                            '{product_name}',
                            '{product_sku}',
                            '{product_url}',
                            '{target_price}',
                            '{subscriber_info}',
                            '{site_name}'
                    ],
                    [
                            $product_name,
                            $product_sku,
                            $product_url,
                            $formatted_target_price,
                            $subscriber_info,
                            $site_name
                    ],
                    $email_content_template
            );

            // translators: %s is the site name.
            $subject = sprintf( __( '[%s] New price-drop subscription', 'wpc-price-drop-alerts' ), $site_name );
            $emails  = array_map( 'trim', explode( ';', $admin_emails ) );
            $emails  = array_filter( $emails, 'is_email' );

            if ( ! empty( $emails ) ) {
                wp_mail( $emails, $subject, $email_message );
            }
        }

        // Telegram admin notifications are a premium feature — skipped in free version.
    }
}
