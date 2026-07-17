<?php
/**
 * Price Drop Notification HTML email.
 */

defined( 'ABSPATH' ) || exit;

// Guard: ensure product object is valid before rendering.
if ( ! $product instanceof WC_Product ) {
	return;
}

do_action( 'woocommerce_email_header', $email_heading, $email );

$product_name  = $product->get_name();
$product_url   = $product->get_permalink();
$product_image = wp_get_attachment_image_src( $product->get_image_id(), 'medium' );
$image_url     = $product_image ? $product_image[0] : '';
$current_price = $product->get_price();
?>

    <p><?php esc_html_e( 'Great news! An item you were watching has dropped in price.', 'wpc-price-drop-alerts' ); ?></p>

    <div style="margin-bottom: 40px; border: 1px solid #e5e5e5; padding: 20px; border-radius: 8px; text-align: center;">
        <?php if ( $image_url ) : ?>
            <img src="<?php echo esc_url( $image_url ); ?>" alt="<?php echo esc_attr( $product_name ); ?>"
                 style="max-width: 200px; height: auto; margin-bottom: 20px; border-radius: 4px;">
        <?php endif; ?>
        <h2 style="font-size: 18px; font-weight: bold; margin-bottom: 15px; color: #111827; text-align: center;"><?php echo esc_html( $product_name ); ?></h2>
        <p style="margin-bottom: 20px; font-size: 24px; color: #10b981; font-weight: bold;"><?php echo wp_kses_post( wc_price( $current_price ) ); ?></p>
        <p style="margin-bottom: 20px;"><?php esc_html_e( 'The product is now available at your expected price level.', 'wpc-price-drop-alerts' ); ?></p>
        <a href="<?php echo esc_url( $tracking_url ); ?>"
           style="background-color: #111827; color: #ffffff !important; padding: 12px 24px; text-decoration: none; border-radius: 6px; font-weight: bold; display: inline-block;">
            <?php esc_html_e( 'Order Now', 'wpc-price-drop-alerts' ); ?>
        </a>
    </div>

    <p><?php esc_html_e( "Don't miss out! This price may change at any time.", 'wpc-price-drop-alerts' ); ?></p>

    <hr style="border: 0; border-top: 1px solid #eeeeee; margin: 40px 0;">

    <p style="font-size: 12px; color: #999999; text-align: center;">
        <?php
        // translators: %s is the unsubscribe link.
        printf( wp_kses( __( 'If you no longer wish to receive these alerts, you can %s.', 'wpc-price-drop-alerts' ), [ 'a' => [ 'href' => [], 'style' => [] ] ] ), '<a href="' . esc_url( $unsubscribe_url ) . '" style="color: #666666; text-decoration: underline;">' . esc_html__( 'unsubscribe here', 'wpc-price-drop-alerts' ) . '</a>' );
        ?>
    </p>

<?php
do_action( 'woocommerce_email_footer', $email );
