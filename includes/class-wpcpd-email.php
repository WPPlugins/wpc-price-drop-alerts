<?php
/**
 * Price Drop Notification Email.
 *
 * This class extends WC_Email to integrate with WooCommerce email system.
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'WPCPD_Customer_Notification' ) ) {
	class WPCPD_Customer_Notification extends WC_Email {
		/**
		 * Constructor.
		 */
		public function __construct() {
			$this->id             = 'wpcpd_customer_notification';
			$this->customer_email = true;
			$this->title          = __( 'WPC Price Drop Alerts: Customer Notification', 'wpc-price-drop-alerts' );
			$this->description    = __( 'Sent to customers when a product price drops to their expected level.', 'wpc-price-drop-alerts' );
			$this->template_html  = 'emails/wpcpd-customer-notification.php';
			$this->template_plain = 'emails/plain/wpcpd-customer-notification.php';
			$this->placeholders   = [
				'{product_name}'  => '',
				'{target_price}'  => '',
				'{current_price}' => '',
				'{store_name}'    => get_bloginfo( 'name' ),
			];

			// Call parent constructor.
			parent::__construct();

			// Default template path.
			$this->template_base = plugin_dir_path( dirname( __FILE__ ) ) . 'templates/';
		}

		/**
		 * Trigger the sending of this email.
		 */
		public function trigger( $subscriber, $product ) {
			if ( ! is_object( $subscriber ) || ! is_object( $product ) ) {
				return;
			}

			$this->object    = $subscriber;
			$this->product   = $product;
			$this->recipient = $subscriber->user_email;

			$this->placeholders['{product_name}']  = $product->get_name();
			$this->placeholders['{target_price}']  = wc_price( $subscriber->target_price );
			$this->placeholders['{current_price}'] = wc_price( $product->get_price() );

			if ( $this->is_enabled() && $this->get_recipient() ) {
				$this->send( $this->get_recipient(), $this->get_subject(), $this->get_content(), $this->get_headers(), $this->get_attachments() );
			}
		}

		/**
		 * Get email HTML content.
		 */
		public function get_content_html() {
			return wc_get_template_html(
				$this->template_html,
				[
					'subscriber'      => $this->object,
					'product'         => $this->product,
					'email_heading'   => $this->get_heading(),
					'unsubscribe_url' => $this->get_unsubscribe_url(),
					'tracking_url'    => $this->get_tracking_url(),
					'sent_to_admin'   => false,
					'plain_text'      => false,
					'email'           => $this,
				],
				'',
				$this->template_base
			);
		}

		/**
		 * Get email plain text content.
		 */
		public function get_content_plain() {
			return wc_get_template_html(
				$this->template_plain,
				[
					'subscriber'      => $this->object,
					'product'         => $this->product,
					'email_heading'   => $this->get_heading(),
					'unsubscribe_url' => $this->get_unsubscribe_url(),
					'tracking_url'    => $this->get_tracking_url(),
					'sent_to_admin'   => false,
					'plain_text'      => true,
					'email'           => $this,
				],
				'',
				$this->template_base
			);
		}

		/**
		 * Get unsubscribe URL.
		 */
		public function get_unsubscribe_url() {
			$id   = $this->object->id;
			$hash = md5( $id . wp_salt() );

			return add_query_arg(
				[
					'action' => 'wpcpd_unsubscribe',
					'id'     => $id,
					'hash'   => $hash,
				],
				home_url( '/' )
			);
		}

		/**
		 * Get the tracking URL for the product.
		 */
		public function get_tracking_url() {
			if ( ! $this->product ) {
				return '';
			}

			$id   = $this->object->id;
			$hash = md5( $id . wp_salt() );

			return add_query_arg(
				[
					'wpcpd_track' => $id,
					'hash'        => $hash,
				],
				$this->product->get_permalink()
			);
		}

		/**
		 * Default subject.
		 */
		public function get_default_subject() {
			return __( 'Price drop alert for {product_name}', 'wpc-price-drop-alerts' );
		}

		/**
		 * Default heading.
		 */
		public function get_default_heading() {
			return __( 'Good News! {product_name} dropped in price', 'wpc-price-drop-alerts' );
		}

		/**
		 * Initialize settings form fields.
		 */
		public function init_form_fields() {
			$this->form_fields = [
				'enabled'    => [
					'title'   => __( 'Enable/Disable', 'wpc-price-drop-alerts' ),
					'type'    => 'checkbox',
					'label'   => __( 'Enable this email notification', 'wpc-price-drop-alerts' ),
					'default' => 'yes',
				],
				'subject'    => [
					'title'       => __( 'Subject', 'wpc-price-drop-alerts' ),
					'type'        => 'text',
					'desc_tip'    => true,
					// translators: %s is the default email subject.
					'description' => sprintf( __( 'This controls the email subject line. Leave blank to use the default: %s.', 'wpc-price-drop-alerts' ), $this->get_default_subject() ),
					'placeholder' => $this->get_default_subject(),
					'default'     => '',
				],
				'heading'    => [
					'title'       => __( 'Email heading', 'wpc-price-drop-alerts' ),
					'type'        => 'text',
					'desc_tip'    => true,
					// translators: %s is the default email heading.
					'description' => sprintf( __( 'This controls the main heading contained within the email notification. Leave blank to use the default: %s.', 'wpc-price-drop-alerts' ), $this->get_default_heading() ),
					'placeholder' => $this->get_default_heading(),
					'default'     => '',
				],
				'email_type' => [
					'title'       => __( 'Email type', 'wpc-price-drop-alerts' ),
					'type'        => 'select',
					'description' => __( 'Choose which format of email to send.', 'wpc-price-drop-alerts' ),
					'default'     => 'html',
					'class'       => 'email_type wc-enhanced-select',
					'options'     => $this->get_email_type_options(),
					'desc_tip'    => true,
				],
			];
		}
	}
}
