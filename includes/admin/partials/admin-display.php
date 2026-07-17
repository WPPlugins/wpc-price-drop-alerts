<?php
/**
 * Admin dashboard view — free version.
 * All data is hardcoded to 0; the premium version provides real data.
 */
defined( 'ABSPATH' ) || exit;

// Build zero-filled chart labels for the default 7-day range.
$labels = [];
for ( $i = 6; $i >= 0; $i-- ) {
    $labels[] = gmdate( 'M d', strtotime( "-{$i} days" ) );
}

$chart_json = wp_json_encode( [
    'labels'        => $labels,
    'subscribers'   => array_fill( 0, 7, 0 ),
    'notifications' => array_fill( 0, 7, 0 ),
    'returned'      => array_fill( 0, 7, 0 ),
] );
?>

<?php /* Premium feature notice */ ?>
<div class="wpcpd-premium-notice"
     style="display:flex;align-items:flex-start;gap:10px;background:#fff8e1;border-left:4px solid #ffb900;padding:12px 16px;margin:0 0 20px;border-radius:2px;">
    <span style="font-size:20px;line-height:1.4;">⭐</span>
    <p style="margin:0;">
        <strong><?php esc_html_e( 'Premium Feature', 'wpc-price-drop-alerts' ); ?></strong>
        &mdash;
        <?php
        echo wp_kses_post(
            sprintf(
                /* translators: %s: link to premium product page */
                __( 'Detailed statistics are only available in the <a href="%s" target="_blank" rel="noopener noreferrer">Premium version</a>. Upgrade to unlock this feature.', 'wpc-price-drop-alerts' ),
                'https://wpclever.net/downloads/price-drop-notifier/'
            )
        );
        ?>
    </p>
</div>

<div class="wpcpd-stats-filters">
    <button type="button" class="wpcpd-filter-btn active"
            data-range="7d"><?php esc_html_e( 'Last 7 Days', 'wpc-price-drop-alerts' ); ?></button>
    <button type="button" class="wpcpd-filter-btn"
            data-range="30d"><?php esc_html_e( 'Last 30 Days', 'wpc-price-drop-alerts' ); ?></button>
    <button type="button" class="wpcpd-filter-btn"
            data-range="custom"><?php esc_html_e( 'Custom Range', 'wpc-price-drop-alerts' ); ?></button>

    <div class="wpcpd-custom-range">
        <input type="text" id="wpcpd-stats-start" class="wpcpd-datepicker" placeholder="Start"
               value="<?php echo esc_attr( gmdate( 'Y-m-d', strtotime( '-30 days' ) ) ); ?>">
        <span><?php esc_html_e( 'to', 'wpc-price-drop-alerts' ); ?></span>
        <input type="text" id="wpcpd-stats-end" class="wpcpd-datepicker" placeholder="End"
               value="<?php echo esc_attr( gmdate( 'Y-m-d' ) ); ?>">
        <button type="button" class="button button-secondary"
                id="wpcpd-apply-custom"><?php esc_html_e( 'Apply', 'wpc-price-drop-alerts' ); ?></button>
    </div>
</div>

<div class="wpcpd-dashboard-stats-grid">
    <div class="wpcpd-stat-card stat-subscribers">
        <h3><?php esc_html_e( 'Total Subscribers', 'wpc-price-drop-alerts' ); ?></h3>
        <p class="stat-value" id="wpcpd-stat-total">0</p>
    </div>
    <div class="wpcpd-stat-card stat-pending">
        <h3><?php esc_html_e( 'Pending Notifications', 'wpc-price-drop-alerts' ); ?></h3>
        <p class="stat-value" id="wpcpd-stat-pending">0</p>
    </div>
    <div class="wpcpd-stat-card stat-notifications">
        <h3><?php esc_html_e( 'Notifications Sent', 'wpc-price-drop-alerts' ); ?></h3>
        <p class="stat-value" id="wpcpd-stat-notified">0</p>
    </div>
    <div class="wpcpd-stat-card stat-returned">
        <h3><?php esc_html_e( 'Returned (Clicks)', 'wpc-price-drop-alerts' ); ?></h3>
        <p class="stat-value" id="wpcpd-stat-returned">0</p>
    </div>
</div>

<div class="wpcpd-card wpcpd-chart-card">
    <h2 class="wpcpd-card-title"><?php esc_html_e( 'Activity Overview', 'wpc-price-drop-alerts' ); ?></h2>
    <div class="wpcpd-chart-container">
        <canvas id="wpcpd-activity-chart"></canvas>
        <input type="hidden" id="wpcpd-chart-data" value='<?php echo esc_attr( $chart_json ); ?>'>
    </div>
</div>

<div class="wpcpd-top-lists-grid">
    <div class="wpcpd-top-list-section">
        <h2><?php esc_html_e( 'Top 5 Subscribers', 'wpc-price-drop-alerts' ); ?></h2>
        <ul class="wpcpd-top-list" id="wpcpd-top-subscribers-list">
            <li class="no-data"><?php esc_html_e( 'No data found.', 'wpc-price-drop-alerts' ); ?></li>
        </ul>
    </div>

    <div class="wpcpd-top-list-section">
        <h2><?php esc_html_e( 'Top 5 Products', 'wpc-price-drop-alerts' ); ?></h2>
        <ul class="wpcpd-top-list" id="wpcpd-top-products-list">
            <li class="no-data"><?php esc_html_e( 'No data found.', 'wpc-price-drop-alerts' ); ?></li>
        </ul>
    </div>
</div>
