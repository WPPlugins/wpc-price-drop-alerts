<?php
/*
Plugin Name: WPC Price Drop Alerts for WooCommerce
Plugin URI: https://wpclever.net/
Description: Automated price drop notifications for WooCommerce customers.
Version: 1.1.0
Author: WPClever
Author URI: https://wpclever.net
Text Domain: wpc-price-drop-alerts
Domain Path: /languages/
Requires Plugins: woocommerce
Requires at least: 6.2
Tested up to: 7.0
WC requires at least: 4.0
WC tested up to: 10.9
License: GPLv2 or later
License URI: http://www.gnu.org/licenses/gpl-2.0.html
*/

defined( 'ABSPATH' ) || exit;

! defined( 'WPCPD_VERSION' ) && define( 'WPCPD_VERSION', '1.1.0' );
! defined( 'WPCPD_FILE' ) && define( 'WPCPD_FILE', __FILE__ );
! defined( 'WPCPD_URI' ) && define( 'WPCPD_URI', plugin_dir_url( __FILE__ ) );
! defined( 'WPCPD_DIR' ) && define( 'WPCPD_DIR', plugin_dir_path( __FILE__ ) );

// WPC Core
require_once __DIR__ . '/includes/wpc-core/wpc-core.php';
wpc_core_register( [
	'file'    => __FILE__,
	'version' => WPCPD_VERSION,
	'prefix'  => 'wpcpd',
] );

/**
 * The core plugin class that is used to define internationalization,
 * admin-specific hooks, and public-facing site hooks.
 */
require plugin_dir_path( __FILE__ ) . 'includes/class-wpcpd.php';

/**
 * Begins execution of the plugin.
 */

if ( ! function_exists( 'wpcpd_run' ) ) {
	function wpcpd_run() {
		$plugin = new WPCPD();
		$plugin->run();
	}

	wpcpd_run();
}

/**
 * The code that runs during plugin activation.
 * This action is documented in includes/class-wpcpd-activator.php
 */
if ( ! function_exists( 'wpcpd_activation' ) ) {
	function wpcpd_activation() {
		require_once plugin_dir_path( __FILE__ ) . 'includes/class-wpcpd-activator.php';
		WPCPD_Activator::activate();
	}
}

register_activation_hook( __FILE__, 'wpcpd_activation' );
