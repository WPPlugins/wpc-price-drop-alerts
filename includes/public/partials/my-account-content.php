<?php
/**
 * My Account - Price Drop Notifier Content
 */

defined( 'ABSPATH' ) || exit;
?>
<div class="wpcpd-my-account-content">
    <h3><?php esc_html_e( 'My Price Drop Notifications', 'wpc-price-drop-alerts' ); ?></h3>
    <p><?php esc_html_e( 'Below is a list of products you are watching for a price drop.', 'wpc-price-drop-alerts' ); ?></p>

    <table class="woocommerce-orders-table woocommerce-MyAccount-orders shop_table shop_table_responsive my_account_orders account-orders-table">
        <thead>
        <tr>
            <th><span class="nobr"><?php esc_html_e( 'Product', 'wpc-price-drop-alerts' ); ?></span></th>
            <th><span class="nobr"><?php esc_html_e( 'Email', 'wpc-price-drop-alerts' ); ?></span></th>
            <th><span class="nobr"><?php esc_html_e( 'Target Price', 'wpc-price-drop-alerts' ); ?></span></th>
            <th><span class="nobr"><?php esc_html_e( 'Date Subscribed', 'wpc-price-drop-alerts' ); ?></span></th>
            <th><span class="nobr"><?php esc_html_e( 'Status', 'wpc-price-drop-alerts' ); ?></span></th>
        </tr>
        </thead>
        <tbody>
        <?php if ( ! empty( $subscribers ) ) : ?>
            <?php foreach ( $subscribers as $subscriber ) :
                $product = wc_get_product( $subscriber->product_id );
                $variation = $subscriber->variation_id ? wc_get_product( $subscriber->variation_id ) : null;
                $display_product = $variation ? $variation : $product;

                if ( ! $display_product ) {
                    continue;
                }
                ?>
                <tr>
                    <td class="woocommerce-orders-table__cell">
                        <a href="<?php echo esc_url( $display_product->get_permalink() ); ?>">
                            <?php echo esc_html( $display_product->get_name() ); ?>
                            <?php if ( $variation ) : ?>
                                <small>(<?php echo esc_html( implode( ', ', $variation->get_variation_attributes() ) ); ?>)</small>
                            <?php endif; ?>
                        </a>
                    </td>
                    <td class="woocommerce-orders-table__cell">
                        <?php echo esc_html( $subscriber->user_email ); ?>
                    </td>
                    <td class="woocommerce-orders-table__cell">
                        <?php echo wp_kses_post( wc_price( $subscriber->target_price ) ); ?>
                    </td>
                    <td class="woocommerce-orders-table__cell">
                        <?php echo esc_html( date_i18n( get_option( 'date_format' ), strtotime( $subscriber->created_at ) ) ); ?>
                    </td>
                    <td class="woocommerce-orders-table__cell">
                            <span class="wpcpd-status-badge status-<?php echo esc_attr( $subscriber->status ); ?>">
                                <?php echo esc_html( ucfirst( $subscriber->status ) ); ?>
                            </span>
                        <?php if ( $subscriber->status === 'pending' ) : ?>
                            <br>
                            <button class="wpcpd-unsubscribe-button"
                                    data-id="<?php echo esc_attr( $subscriber->id ); ?>"
                                    data-nonce="<?php echo esc_attr( wp_create_nonce( 'wpcpd_my_account_nonce' ) ); ?>">
                                <?php esc_html_e( 'Unsubscribe', 'wpc-price-drop-alerts' ); ?>
                            </button>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        <?php else : ?>
            <tr>
                <td colspan="5"><?php esc_html_e( 'You have no active notifications.', 'wpc-price-drop-alerts' ); ?></td>
            </tr>
        <?php endif; ?>
        </tbody>
    </table>
</div>
