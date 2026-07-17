<?php
/**
 * Fired during plugin activation.
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'WPCPD_Activator' ) ) {
	class WPCPD_Activator {
		/**
		 * Activate the plugin.
		 * Register the custom database table.
		 */
		public static function activate() {
			global $wpdb;

			$table_name      = $wpdb->prefix . 'wpc_pd_subscribers';
			$charset_collate = $wpdb->get_charset_collate();

			/**
			 * Table structure:
			 * - id: unique identifier
			 * - product_id: ID of the product
			 * - variation_id: ID of the variation (if any)
			 * - user_id: ID of the registered user (0 for guests)
			 * - user_email: email address for notifications
			 * - target_price: the price at which the user wants to be notified
			 * - telegram_chat_id: for potential Telegram notifications
			 * - telegram_username: for Telegram username
			 * - ip_address: for spam prevention
			 * - status: 'pending', 'active', 'notified', 'unsubscribed'
			 * - created_at: subscription time
			 * - notified_at: last notification time
			 * - clicked_at: time user clicked back from notification
			 */
			$sql = "CREATE TABLE $table_name (
			id bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
			product_id bigint(20) UNSIGNED NOT NULL,
			variation_id bigint(20) UNSIGNED DEFAULT 0,
			user_id bigint(20) UNSIGNED DEFAULT 0,
			user_email varchar(100) DEFAULT NULL,
			target_price decimal(19,4) DEFAULT NULL,
			telegram_chat_id bigint(20) DEFAULT NULL,
			telegram_username varchar(100) DEFAULT NULL,
			ip_address varchar(45) DEFAULT NULL,
			status varchar(20) DEFAULT 'pending',
			opt_in tinyint(1) DEFAULT 1,
			created_at datetime DEFAULT CURRENT_TIMESTAMP NOT NULL,
			notified_at datetime DEFAULT NULL,
			clicked_at datetime DEFAULT NULL,
			PRIMARY KEY  (id),
			KEY product_id (product_id),
			KEY variation_id (variation_id),
			KEY user_email (user_email),
			KEY telegram_chat_id (telegram_chat_id),
			KEY ip_address (ip_address),
			KEY status (status)
		) $charset_collate;";

			require_once ABSPATH . 'wp-admin/includes/upgrade.php';
			dbDelta( $sql );
		}
	}
}
