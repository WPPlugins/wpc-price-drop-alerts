<?php
/**
 * Admin-specific functionality.
 */

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- This plugin manages a custom subscription table with no WP API equivalent. Statistics queries aggregate raw subscription data and must always reflect current state; caching would skew reports.

class WPCPD_Admin {
    private $plugin_name;
    private $version;

    public function __construct( $plugin_name, $version ) {
        $this->plugin_name = $plugin_name;
        $this->version     = $version;


    }

    public function enqueue_styles( $hook ) {
        wp_enqueue_style( $this->plugin_name, WPCPD_URI . '/assets/css/admin.css', [], $this->version, 'all' );

        wp_enqueue_script( $this->plugin_name, WPCPD_URI . '/assets/js/admin.js', [ 'jquery' ], $this->version, true );

        wp_localize_script( $this->plugin_name, 'wpcpd_vars', [
                'ajax_url' => admin_url( 'admin-ajax.php' ),
                'nonce'    => wp_create_nonce( 'wpcpd_admin_nonce' ),
        ] );
    }

    public function enqueue_scripts( $hook ) {
        if ( str_contains( $hook, 'wpcpd-settings' ) ) {
            wp_enqueue_script( $this->plugin_name . '-settings', WPCPD_URI . '/assets/js/settings.js', [ 'jquery' ], $this->version, false );
        }
    }

    public function add_plugin_admin_menu() {
        add_menu_page(
                'WPC Price Drop Alerts | Settings',
                'Price Drop Alerts (PDA)',
                'manage_woocommerce',
                'wpcpd-settings',
                [ $this, 'display_settings_page' ]
        );

        $subscribers_page = add_submenu_page(
                'wpcpd-settings',
                'WPC Price Drop Alerts | Subscribers',
                'PDA Subscribers',
                'manage_woocommerce',
                'wpcpd-subscribers',
                [ $this, 'display_subscribers_page' ]
        );
        add_action( "load-$subscribers_page", [ $this, 'subscribers_screen_options' ] );


    }



    /**
     * Sanitize all plugin settings before saving.
     */
    public function sanitize_settings( $input ) {
        if ( ! is_array( $input ) ) {
            return [];
        }

        $sanitized = [];

        // Checkbox fields: 'yes' or empty.
        $checkbox_fields = [ 'auto_display' ];
        foreach ( $checkbox_fields as $field ) {
            $sanitized[ $field ] = isset( $input[ $field ] ) && 'yes' === $input[ $field ] ? 'yes' : 'no';
        }

        // Plain text fields.
        $text_fields = [
            'form_title', 'button_text', 'email_placeholder', 'target_price_label',
            'success_message', 'already_subscribed_message', 'unsubscribe_text',
            'confirm_unsubscribe_text', 'unsubscribe_success_message',
            'admin_notification_content',
        ];
        foreach ( $text_fields as $field ) {
            $sanitized[ $field ] = isset( $input[ $field ] ) ? sanitize_text_field( $input[ $field ] ) : '';
        }

        // Textarea fields (multi-line, preserve newlines).
        $textarea_fields = [ 'email_blacklist', 'ip_blacklist' ];
        foreach ( $textarea_fields as $field ) {
            $sanitized[ $field ] = isset( $input[ $field ] ) ? sanitize_textarea_field( $input[ $field ] ) : '';
        }

        // Admin emails: sanitize each email in the comma/newline-separated list.
        if ( isset( $input['admin_emails'] ) ) {
            $emails = preg_split( '/[\s,]+/', $input['admin_emails'], -1, PREG_SPLIT_NO_EMPTY );
            $emails = array_map( 'sanitize_email', $emails );
            $emails = array_filter( $emails, 'is_email' );
            $sanitized['admin_emails'] = implode( "\n", $emails );
        }

        // Numeric: min target price percentage (0–100).
        if ( isset( $input['min_target_price_percentage'] ) ) {
            $val = floatval( $input['min_target_price_percentage'] );
            $sanitized['min_target_price_percentage'] = max( 0, min( 100, $val ) );
        }

        return $sanitized;
    }

    public function register_settings() {
        register_setting( 'wpcpd_settings_group', 'wpcpd_settings', [
            'sanitize_callback' => [ $this, 'sanitize_settings' ],
        ] );

        add_settings_section(
                'wpcpd_general_section',
                esc_html__( 'General Settings', 'wpc-price-drop-alerts' ),
                null,
                'wpcpd-settings'
        );

        add_settings_field(
                'auto_display',
                esc_html__( 'Display form automatically', 'wpc-price-drop-alerts' ),
                [ $this, 'auto_display_callback' ],
                'wpcpd-settings',
                'wpcpd_general_section'
        );

        add_settings_field(
                'email_blacklist',
                esc_html__( 'Email Blacklist', 'wpc-price-drop-alerts' ),
                [ $this, 'email_blacklist_callback' ],
                'wpcpd-settings',
                'wpcpd_general_section'
        );

        add_settings_field(
                'ip_blacklist',
                esc_html__( 'IP Blacklist', 'wpc-price-drop-alerts' ),
                [ $this, 'ip_blacklist_callback' ],
                'wpcpd-settings',
                'wpcpd_general_section'
        );

        add_settings_field(
                'min_target_price_percentage',
                esc_html__( 'Min Target Price Percentage', 'wpc-price-drop-alerts' ),
                [ $this, 'min_target_price_percentage_callback' ],
                'wpcpd-settings',
                'wpcpd_general_section'
        );

        add_settings_field(
                'admin_emails',
                esc_html__( 'Admin Emails', 'wpc-price-drop-alerts' ),
                [ $this, 'admin_emails_callback' ],
                'wpcpd-settings',
                'wpcpd_general_section'
        );

        add_settings_field(
                'admin_notification_content',
                esc_html__( 'Admin Notification Email Content', 'wpc-price-drop-alerts' ),
                [ $this, 'admin_notification_content_callback' ],
                'wpcpd-settings',
                'wpcpd_general_section'
        );

        // Frontend Strings Section
        add_settings_section(
                'wpcpd_frontend_section',
                esc_html__( 'Frontend Display Settings', 'wpc-price-drop-alerts' ),
                null,
                'wpcpd-settings'
        );

        add_settings_field(
                'form_title',
                esc_html__( 'Form Title', 'wpc-price-drop-alerts' ),
                [ $this, 'form_title_callback' ],
                'wpcpd-settings',
                'wpcpd_frontend_section'
        );

        add_settings_field(
                'button_text',
                esc_html__( 'Button Text', 'wpc-price-drop-alerts' ),
                [ $this, 'button_text_callback' ],
                'wpcpd-settings',
                'wpcpd_frontend_section'
        );

        add_settings_field(
                'email_placeholder',
                esc_html__( 'Email Placeholder', 'wpc-price-drop-alerts' ),
                [ $this, 'email_placeholder_callback' ],
                'wpcpd-settings',
                'wpcpd_frontend_section'
        );

        add_settings_field(
                'target_price_label',
                esc_html__( 'Target Price Label', 'wpc-price-drop-alerts' ),
                [ $this, 'target_price_label_callback' ],
                'wpcpd-settings',
                'wpcpd_frontend_section'
        );

        add_settings_field(
                'success_message',
                esc_html__( 'Success Message', 'wpc-price-drop-alerts' ),
                [ $this, 'success_message_callback' ],
                'wpcpd-settings',
                'wpcpd_frontend_section'
        );

        add_settings_field(
                'already_subscribed_message',
                esc_html__( 'Already Subscribed Message', 'wpc-price-drop-alerts' ),
                [ $this, 'already_subscribed_message_callback' ],
                'wpcpd-settings',
                'wpcpd_frontend_section'
        );

        add_settings_field(
                'unsubscribe_text',
                esc_html__( 'Unsubscribe Link Text', 'wpc-price-drop-alerts' ),
                [ $this, 'unsubscribe_text_callback' ],
                'wpcpd-settings',
                'wpcpd_frontend_section'
        );

        add_settings_field(
                'confirm_unsubscribe_text',
                esc_html__( 'Are you sure you want to unsubscribe?', 'wpc-price-drop-alerts' ),
                [ $this, 'confirm_unsubscribe_text_callback' ],
                'wpcpd-settings',
                'wpcpd_frontend_section'
        );

        add_settings_field(
                'unsubscribe_success_message',
                esc_html__( 'Unsubscribe Success Message', 'wpc-price-drop-alerts' ),
                [ $this, 'unsubscribe_success_message_callback' ],
                'wpcpd-settings',
                'wpcpd_frontend_section'
        );

    }

    public function form_title_callback() {
        $settings = get_option( 'wpcpd_settings' );
        $value    = $settings['form_title'] ?? esc_attr__( 'Want to be notified when this product drops in price?', 'wpc-price-drop-alerts' );
        echo '<input type="text" name="wpcpd_settings[form_title]" value="' . esc_attr( $value ) . '" class="regular-text">';
    }

    public function button_text_callback() {
        $settings = get_option( 'wpcpd_settings' );
        $value    = $settings['button_text'] ?? esc_attr__( 'Notify Me', 'wpc-price-drop-alerts' );
        echo '<input type="text" name="wpcpd_settings[button_text]" value="' . esc_attr( $value ) . '" class="regular-text">';
    }

    public function email_placeholder_callback() {
        $settings = get_option( 'wpcpd_settings' );
        $value    = $settings['email_placeholder'] ?? esc_attr__( 'Email address', 'wpc-price-drop-alerts' );
        echo '<input type="text" name="wpcpd_settings[email_placeholder]" value="' . esc_attr( $value ) . '" class="regular-text">';
    }

    public function target_price_label_callback() {
        $settings = get_option( 'wpcpd_settings' );
        $value    = $settings['target_price_label'] ?? esc_attr__( 'Price', 'wpc-price-drop-alerts' );
        echo '<input type="text" name="wpcpd_settings[target_price_label]" value="' . esc_attr( $value ) . '" class="regular-text">';
    }

    public function success_message_callback() {
        $settings = get_option( 'wpcpd_settings' );
        $value    = $settings['success_message'] ?? esc_attr__( 'You have been successfully subscribed to this product price drop notifier.', 'wpc-price-drop-alerts' );
        echo '<input type="text" name="wpcpd_settings[success_message]" value="' . esc_attr( $value ) . '" class="regular-text">';
    }

    public function already_subscribed_message_callback() {
        $settings = get_option( 'wpcpd_settings' );
        $value    = $settings['already_subscribed_message'] ?? esc_attr__( 'You are already subscribed to this product.', 'wpc-price-drop-alerts' );
        echo '<input type="text" name="wpcpd_settings[already_subscribed_message]" value="' . esc_attr( $value ) . '" class="regular-text">';
    }

    public function unsubscribe_text_callback() {
        $settings = get_option( 'wpcpd_settings' );
        $value    = $settings['unsubscribe_text'] ?? esc_attr__( 'Unsubscribe', 'wpc-price-drop-alerts' );
        echo '<input type="text" name="wpcpd_settings[unsubscribe_text]" value="' . esc_attr( $value ) . '" class="regular-text">';
    }

    public function confirm_unsubscribe_text_callback() {
        $settings = get_option( 'wpcpd_settings' );
        $value    = $settings['confirm_unsubscribe_text'] ?? esc_attr__( 'Are you sure you want to unsubscribe?', 'wpc-price-drop-alerts' );
        echo '<input type="text" name="wpcpd_settings[confirm_unsubscribe_text]" value="' . esc_attr( $value ) . '" class="regular-text">';
    }

    public function unsubscribe_success_message_callback() {
        $settings = get_option( 'wpcpd_settings' );
        $value    = $settings['unsubscribe_success_message'] ?? esc_attr__( 'Unsubscribed successfully.', 'wpc-price-drop-alerts' );
        echo '<input type="text" name="wpcpd_settings[unsubscribe_success_message]" value="' . esc_attr( $value ) . '" class="regular-text">';
    }

    public function email_blacklist_callback() {
        $settings = get_option( 'wpcpd_settings' );
        $value    = $settings['email_blacklist'] ?? '';
        echo '<textarea name="wpcpd_settings[email_blacklist]" rows="5" cols="50" class="large-text code">' . esc_textarea( $value ) . '</textarea>';
        echo '<p class="description">' . esc_html__( 'One email address per line. Use * as wildcard (e.g. *@badsite.com). Subscriptions from these emails will be blocked.', 'wpc-price-drop-alerts' ) . '</p>';
    }

    public function ip_blacklist_callback() {
        $settings = get_option( 'wpcpd_settings' );
        $value    = $settings['ip_blacklist'] ?? '';
        echo '<textarea name="wpcpd_settings[ip_blacklist]" rows="5" cols="50" class="large-text code">' . esc_textarea( $value ) . '</textarea>';
        echo '<p class="description">' . esc_html__( 'One IP address per line. Use * as wildcard (e.g. 123.45.67.*). Subscriptions from these IP addresses will be blocked.', 'wpc-price-drop-alerts' ) . '</p>';
    }

    public function admin_emails_callback() {
        $settings = get_option( 'wpcpd_settings' );
        $value    = $settings['admin_emails'] ?? get_option( 'admin_email' );
        echo '<input type="text" name="wpcpd_settings[admin_emails]" value="' . esc_attr( $value ) . '" class="regular-text">';
        echo '<p class="description">' . esc_html__( 'Emails to receive notifications when someone subscribes. Separate multiple emails by a semicolon (;).', 'wpc-price-drop-alerts' ) . '</p>';
    }

    public function admin_notification_content_callback() {
        $settings = get_option( 'wpcpd_settings' );
        $value    = $settings['admin_notification_content'] ?? "New subscription for {product_name}.\n\nSubscriber: {subscriber_info}\nTarget Price: {target_price}\nProduct URL: {product_url}";
        echo '<textarea name="wpcpd_settings[admin_notification_content]" rows="5" cols="50" class="large-text">' . esc_textarea( $value ) . '</textarea>';
        echo '<p class="description">' . esc_html__( 'Placeholders: {product_name}, {product_sku}, {product_url}, {target_price}, {subscriber_info}, {site_name}', 'wpc-price-drop-alerts' ) . '</p>';
    }

    public function min_target_price_percentage_callback() {
        $settings = get_option( 'wpcpd_settings' );
        $value    = $settings['min_target_price_percentage'] ?? '0';
        echo '<input type="number" name="wpcpd_settings[min_target_price_percentage]" value="' . esc_attr( $value ) . '" class="small-text" min="0" max="100"> %';
        echo '<p class="description">' . esc_html__( 'The minimum price a user can choose, as a percentage of the current price. 0 means no limit.', 'wpc-price-drop-alerts' ) . '</p>';
    }

    public function auto_display_callback() {
        $settings = get_option( 'wpcpd_settings' );
        $value    = $settings['auto_display'] ?? 'yes';
        echo '<input type="hidden" name="wpcpd_settings[auto_display]" value="no">';
        echo '<input type="checkbox" name="wpcpd_settings[auto_display]" value="yes" ' . checked( 'yes', $value, false ) . '> ';
        echo '<p class="description">' . wp_kses( __( 'Automatically display the subscription form on product pages. If disabled, you can still use the <code>[wpcpd_form]</code> shortcode to place the form anywhere.', 'wpc-price-drop-alerts' ), [ 'code' => [] ] ) . '</p>';
    }


    public function display_subscribers_page() {
        if ( ! class_exists( 'WPCPD_List_Table' ) ) {
            require_once plugin_dir_path( __FILE__ ) . 'class-wpcpd-list-table.php';
        }
        $list_table = new WPCPD_List_Table();
        $list_table->prepare_items();
        ?>
        <div class="wrap wpcpd-settings-wrap wpcpd-full-width">
            <?php $this->render_admin_header( __( 'Subscribers', 'wpc-price-drop-alerts' ) ); ?>
            <?php $list_table->views(); ?>
            <form method="get">
                <input type="hidden" name="page" value="wpcpd-subscribers"/>
                <?php
                $list_table->search_box( __( 'Search', 'wpc-price-drop-alerts' ), 'wpcpd-search' );
                $list_table->display();
                ?>
            </form>
        </div>
        <?php
    }

    public function display_settings_page() {
        ?>
        <div class="wrap wpcpd-settings-wrap">
            <?php $this->render_admin_header( __( 'Settings', 'wpc-price-drop-alerts' ) ); ?>
            <?php require_once plugin_dir_path( __FILE__ ) . 'partials/admin-settings.php'; ?>
        </div>
        <?php
    }

    private function render_admin_header( $page_title = '' ) {
        $title   = esc_html__( 'WPC Price Drop Alerts', 'wpc-price-drop-alerts' );
        $tagline = esc_html__( 'Automated price drop notifications for WooCommerce customers.', 'wpc-price-drop-alerts' );
        ?>
        <div class="wpcpd-settings-header">
            <div class="wpcpd-settings-header-inner">
                <div class="wpcpd-header-left">
                    <div class="wpcpd-logo">
                        <svg width="32" height="32" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <path d="M10 20l4-4m0 0l-4-4m4 4H3M21 4H9a2 2 0 00-2 2v4" stroke="#fff" stroke-width="2"
                                  stroke-linecap="round" stroke-linejoin="round"/>
                            <path d="M7 14v4a2 2 0 002 2h12a2 2 0 002-2V6a2 2 0 00-2-2h-2" stroke="#fff"
                                  stroke-width="2"
                                  stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                    </div>
                    <div>
                        <h1>
                            <?php echo esc_html( $title ) . ' ' . esc_html( WPCPD_VERSION ); ?>
                        </h1>
                        <p class="wpcpd-tagline"><?php echo esc_html( $tagline ); ?></p>
                    </div>
                </div>
                <?php if ( $page_title ): ?>
                    <div class="wpcpd-settings-status-badge">
                        <?php echo esc_html( $page_title ); ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        <div class="wpcpd-admin-nav">
            <div class="wpcpd-nav-container">
                <?php $current_page = isset( $_GET['page'] ) ? sanitize_text_field( wp_unslash( $_GET['page'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
                <a href="<?php echo esc_url( admin_url( 'admin.php?page=wpcpd-settings' ) ); ?>"
                   class="wpcpd-nav-item <?php echo $current_page === 'wpcpd-settings' ? 'active' : ''; ?>">
                    <?php esc_html_e( 'Settings', 'wpc-price-drop-alerts' ); ?>
                </a>
                <a href="<?php echo esc_url( admin_url( 'admin.php?page=wpcpd-subscribers' ) ); ?>"
                   class="wpcpd-nav-item <?php echo $current_page === 'wpcpd-subscribers' ? 'active' : ''; ?>">
                    <?php esc_html_e( 'Subscribers', 'wpc-price-drop-alerts' ); ?>
                </a>
            </div>
        </div>
        <?php
    }

    public function handle_admin_unsubscribe() {
        // Verify nonce first, before reading any request data.
        check_ajax_referer( 'wpcpd_admin_unsub_nonce', 'nonce' );

        if ( ! current_user_can( 'manage_woocommerce' ) ) {
            wp_send_json_error( [ 'message' => esc_html__( 'Invalid permissions.', 'wpc-price-drop-alerts' ) ] );
        }

        $id = isset( $_POST['id'] ) ? absint( wp_unslash( $_POST['id'] ?? '' ) ) : 0;
        if ( ! $id ) {
            wp_send_json_error( [ 'message' => esc_html__( 'Invalid request.', 'wpc-price-drop-alerts' ) ] );
        }

        global $wpdb;
        $table_name = $wpdb->prefix . 'wpc_pd_subscribers';
        $updated    = $wpdb->update(
                $table_name,
                [ 'status' => 'unsubscribed' ],
                [ 'id' => $id ]
        );

        if ( $updated !== false ) {
            wp_send_json_success( [ 'message' => esc_html__( 'Unsubscribed successfully.', 'wpc-price-drop-alerts' ) ] );
        } else {
            wp_send_json_error( [ 'message' => esc_html__( 'Failed to unsubscribe.', 'wpc-price-drop-alerts' ) ] );
        }
    }


    public function subscribers_screen_options() {
        $option = 'per_page';
        $args   = [
                'label'   => esc_html__( 'Notifications per page', 'wpc-price-drop-alerts' ),
                'default' => 20,
                'option'  => 'wpcpd_notifications_per_page'
        ];
        add_screen_option( $option, $args );
    }

    public function set_screen_option( $status, $option, $value ) {
        if ( 'wpcpd_notifications_per_page' === $option ) {
            return $value;
        }

        return $status;
    }

    public function plugin_action_links( $links ) {
        $new_links = [
                '<a href="' . admin_url( 'admin.php?page=wpcpd-settings' ) . '">' . esc_html__( 'Settings', 'wpc-price-drop-alerts' ) . '</a>',
                '<a href="' . admin_url( 'admin.php?page=wpcpd-subscribers' ) . '">' . esc_html__( 'Subscribers', 'wpc-price-drop-alerts' ) . '</a>',
        ];

        return array_merge( $new_links, $links );
    }
}
