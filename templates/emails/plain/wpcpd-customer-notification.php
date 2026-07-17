<?php
/**
 * Price Drop Notification plain text email.
 */

defined( 'ABSPATH' ) || exit;

// Guard: ensure product object is valid before rendering.
if ( ! $product instanceof WC_Product ) {
	return;
}

echo '= ' . esc_html( $email_heading ) . " =\n\n";

$product_name  = $product->get_name();
$current_price = $product->get_price();

esc_html_e( 'Great news! An item you were watching has dropped in price.', 'wpc-price-drop-alerts' );
echo "\n\n";

// translators: %s is the product name.
echo esc_html( sprintf( __( 'Product: %s', 'wpc-price-drop-alerts' ), $product_name ) ) . "\n";
// translators: %s is the product price.
echo esc_html( sprintf( __( 'Current Price: %s', 'wpc-price-drop-alerts' ), wp_strip_all_tags( wc_price( $current_price ) ) ) ) . "\n\n";

esc_html_e( 'The product is now available at your expected price level.', 'wpc-price-drop-alerts' );
echo "\n\n";

esc_html_e( 'Order Now:', 'wpc-price-drop-alerts' );
echo ' ' . esc_url( $tracking_url ) . "\n\n";

echo "----------\n\n";

// translators: %s is the unsubscribe URL.
printf( esc_html__( 'If you no longer wish to receive these alerts, you can unsubscribe here: %s', 'wpc-price-drop-alerts' ), esc_url( $unsubscribe_url ) );
echo "\n\n";

echo "\n=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=\n\n";

echo wp_strip_all_tags( apply_filters( 'woocommerce_email_footer_text', get_option( 'woocommerce_email_footer_text' ) ) );
