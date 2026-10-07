<?php
/**
 * The core plugin class.
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'WPCPD' ) ) {
	class WPCPD {
		protected $loader;
		protected $plugin_name;
		protected $version;

		public function __construct() {
			$this->plugin_name = 'wpc-price-drop-alerts';
			$this->version     = WPCPD_VERSION;

			$this->load_dependencies();
			$this->set_locale();
			$this->define_admin_hooks();
			$this->define_public_hooks();
			$this->define_wc_email_hooks();

			add_action( 'plugins_loaded', [ $this, 'check_version' ] );
		}

		private function load_dependencies() {
			require_once plugin_dir_path( __FILE__ ) . 'class-wpcpd-loader.php';
			require_once plugin_dir_path( __FILE__ ) . 'admin/class-wpcpd-admin.php';
			require_once plugin_dir_path( __FILE__ ) . 'public/class-wpcpd-public.php';

			$this->loader = new WPCPD_Loader();
		}

		private function set_locale() {
			$this->loader->add_action( 'plugins_loaded', $this, 'load_plugin_textdomain' );
		}

		public function load_plugin_textdomain() {
			load_plugin_textdomain(
				'wpc-price-drop-alerts',
				false,
				dirname( dirname( plugin_basename( __FILE__ ) ) ) . '/languages/'
			);
		}

		private function define_admin_hooks() {
			$plugin_admin = new WPCPD_Admin( $this->get_plugin_name(), $this->get_version() );
			$this->loader->add_action( 'admin_enqueue_scripts', $plugin_admin, 'enqueue_styles' );
			$this->loader->add_action( 'admin_enqueue_scripts', $plugin_admin, 'enqueue_scripts' );
			$this->loader->add_action( 'admin_menu', $plugin_admin, 'add_plugin_admin_menu' );
			$this->loader->add_action( 'admin_init', $plugin_admin, 'register_settings' );
			$this->loader->add_filter( 'pre_update_option', $plugin_admin, 'last_saved', 10, 2 );
			$this->loader->add_filter( 'set-screen-option', $plugin_admin, 'set_screen_option', 10, 3 );
			$this->loader->add_filter( 'plugin_action_links_' . plugin_basename( WPCPD_FILE ), $plugin_admin, 'plugin_action_links' );
			$this->loader->add_action( 'wp_ajax_wpcpd_admin_unsubscribe', $plugin_admin, 'handle_admin_unsubscribe' );
			$this->loader->add_action( 'wp_ajax_wpcpd_setup_telegram_webhook', $plugin_admin, 'handle_setup_telegram_webhook' );
		}

		private function define_public_hooks() {
			$plugin_public = new WPCPD_Public( $this->get_plugin_name(), $this->get_version() );
			$this->loader->add_action( 'wp_enqueue_scripts', $plugin_public, 'enqueue_styles' );
			$this->loader->add_action( 'wp_enqueue_scripts', $plugin_public, 'enqueue_scripts' );

			// Hook into woocommerce_single_product_summary to show price drop form
			$this->loader->add_action( 'woocommerce_single_product_summary', $plugin_public, 'display_price_drop_form', 30 );

			// Tracking handler
			$this->loader->add_action( 'init', $plugin_public, 'handle_tracking' );

			// Telegram Webhook handler
			$this->loader->add_action( 'init', $plugin_public, 'handle_telegram_webhook' );

			// AJAX handlers for subscription
			$this->loader->add_action( 'wp_ajax_wpcpd_subscribe', $plugin_public, 'handle_subscription' );
			$this->loader->add_action( 'wp_ajax_nopriv_wpcpd_subscribe', $plugin_public, 'handle_subscription' );

			// Unsubscribe handler
			$this->loader->add_action( 'init', $plugin_public, 'handle_unsubscribe' );
			$this->loader->add_action( 'wp_ajax_wpcpd_unsubscribe', $plugin_public, 'handle_unsubscribe' );
			$this->loader->add_action( 'wp_ajax_nopriv_wpcpd_unsubscribe', $plugin_public, 'handle_unsubscribe' );
			$this->loader->add_action( 'wp_ajax_wpcpd_my_account_unsubscribe', $plugin_public, 'ajax_my_account_unsubscribe' );

			// Hook to detect price change
			$this->loader->add_action( 'woocommerce_product_set_price', $plugin_public, 'on_product_price_change', 10, 1 );
			$this->loader->add_action( 'woocommerce_variation_set_price', $plugin_public, 'on_product_price_change', 10, 1 );
			$this->loader->add_action( 'woocommerce_update_product', $plugin_public, 'on_product_price_change', 10, 1 );
			$this->loader->add_action( 'woocommerce_update_product_variation', $plugin_public, 'on_product_price_change', 10, 1 );

			// Action Scheduler task handler
			$this->loader->add_action( 'wpcpd_send_notification_task', $plugin_public, 'process_scheduled_notification', 10, 2 );

			// My Account - Add tab
			$this->loader->add_filter( 'woocommerce_account_menu_items', $plugin_public, 'add_my_account_tab' );
			$this->loader->add_action( 'init', $plugin_public, 'add_my_account_endpoint' );
			$this->loader->add_action( 'woocommerce_account_price-drop_endpoint', $plugin_public, 'display_my_account_content' );

			// Register shortcodes
			add_shortcode( 'wpcpd_form', [ $plugin_public, 'display_form_shortcode' ] );
			add_shortcode( 'wpcpd_btn', [ $plugin_public, 'display_button_shortcode' ] );
		}

		private function define_wc_email_hooks() {
			$this->loader->add_filter( 'woocommerce_email_classes', $this, 'register_wc_email_classes' );
		}

		public function register_wc_email_classes( $email_classes ) {
			require_once plugin_dir_path( __FILE__ ) . 'class-wpcpd-email.php';
			$email_classes['wpcpd_customer_notification'] = new WC_Email_WPCPD_Customer_Notification();

			return $email_classes;
		}

		public function check_version() {
			if ( get_option( 'wpcpd_version' ) !== WPCPD_VERSION ) {
				require_once plugin_dir_path( __FILE__ ) . 'class-wpcpd-activator.php';
				WPCPD_Activator::activate();
				update_option( 'wpcpd_version', WPCPD_VERSION );
			}
		}

		public function run() {
			$this->loader->run();
		}

		public function get_plugin_name() {
			return $this->plugin_name;
		}

		public function get_loader() {
			return $this->loader;
		}

		public function get_version() {
			return $this->version;
		}
	}
}
