<?php
defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- This plugin manages a custom subscription table with no WP API equivalent. The list table always needs current data for accurate admin view; caching would show stale subscriber lists.

if ( ! class_exists( 'WP_List_Table' ) ) {
	require_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php';
}

class WPCPD_List_Table extends WP_List_Table {
	public function __construct() {
		parent::__construct( [
			'singular' => 'notification',
			'plural'   => 'notifications',
			'ajax'     => false
		] );
	}

	public function get_columns() {
		$columns = [
			'cb'            => '<input type="checkbox" />',
			'id'            => __( 'ID', 'wpc-price-drop-alerts' ),
			'user_email'    => __( 'Email', 'wpc-price-drop-alerts' ),
			'product'       => __( 'Product', 'wpc-price-drop-alerts' ),
			'current_price' => __( 'Current Price', 'wpc-price-drop-alerts' ),
			'target_price'  => __( 'Target Price', 'wpc-price-drop-alerts' ),
			'status'        => __( 'Status', 'wpc-price-drop-alerts' ),
			'created_at'    => __( 'Subscription Date', 'wpc-price-drop-alerts' ),
			'notified_at'   => __( 'Notified Date', 'wpc-price-drop-alerts' ),
		];

		return $columns;
	}

	protected function get_sortable_columns() {
		return [
			'id'         => [ 'id', false ],
			'user_email' => [ 'user_email', false ],
			'product'    => [ 'product_id', false ],
			'status'     => [ 'status', false ],
			'created_at' => [ 'created_at', true ],
		];
	}

	public function column_default( $item, $column_name ) {
		switch ( $column_name ) {
			case 'id':
				return $item['id'];
			case 'user_email':
				$user_link  = $item['user_id'] ? get_edit_user_link( $item['user_id'] ) : '';
				$email_html = '';

				if ( ! empty( $item['user_email'] ) ) {
					$email_html = $user_link ? sprintf( '<a href="%s"><strong>%s</strong></a>', esc_url( $user_link ), esc_html( $item['user_email'] ) ) : esc_html( $item['user_email'] );
				} elseif ( ! empty( $item['telegram_username'] ) ) {
					$email_html = sprintf( '<strong>Telegram: @%s</strong>', esc_html( $item['telegram_username'] ) );
				} else {
					$email_html = '-';
				}

				if ( ! empty( $item['user_email'] ) && $this->is_blacklisted( $item['user_email'] ) ) {
					$email_html .= sprintf( ' <span class="wpcpd-blacklist-badge" title="%s">%s</span>', __( 'This email is in the blacklist', 'wpc-price-drop-alerts' ), __( 'Blacklisted', 'wpc-price-drop-alerts' ) );
				}

				return $email_html;
			case 'target_price':
				return wc_price( $item['target_price'] );
			case 'product':
				$product         = wc_get_product( $item['product_id'] );
				$variation       = $item['variation_id'] ? wc_get_product( $item['variation_id'] ) : null;
				$display_product = $variation ? $variation : $product;
				$product_name    = $product ? $product->get_name() : __( 'Unknown Product', 'wpc-price-drop-alerts' );
				if ( $variation ) {
					$product_name .= ' - ' . implode( ', ', $variation->get_variation_attributes() );
				}

				$product_link = $product ? get_edit_post_link( $product->get_id() ) : '';

				return $product_link ? sprintf( '<a href="%s">%s</a>', esc_url( $product_link ), esc_html( $product_name ) ) : esc_html( $product_name );
			case 'current_price':
				$product         = wc_get_product( $item['product_id'] );
				$variation       = $item['variation_id'] ? wc_get_product( $item['variation_id'] ) : null;
				$display_product = $variation ? $variation : $product;

				return $display_product ? wc_price( $display_product->get_price() ) : '-';
			case 'status':
				$status_html = '';
				if ( $item['clicked_at'] ) {
					$status_html .= sprintf( '<span class="wpcpd-status-badge wpcpd-status-returned">%s</span>', __( 'Returned', 'wpc-price-drop-alerts' ) );
				} else {
					$status_html .= sprintf( '<span class="wpcpd-status-badge wpcpd-status-%s">%s</span>', esc_attr( $item['status'] ), esc_html( ucfirst( $item['status'] ) ) );
				}

				if ( $item['status'] === 'pending' && ! $item['clicked_at'] ) {
					$status_html .= sprintf(
						'<br><a href="#" class="wpcpd-admin-unsubscribe" data-id="%d" data-nonce="%s">%s</a>',
						$item['id'],
						wp_create_nonce( 'wpcpd_admin_unsub_nonce' ),
						__( 'Unsubscribe', 'wpc-price-drop-alerts' )
					);
				}

				return $status_html;
			case 'created_at':
				return esc_html( $item['created_at'] );
			case 'notified_at':
				return $item['notified_at'] ? esc_html( date_i18n( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), strtotime( $item['notified_at'] ) ) ) : '-';
			default:
				return '';
		}
	}

	public function get_views() {
		global $wpdb;
		$table_name = $wpdb->prefix . 'wpc_pd_subscribers';

		$counts        = $wpdb->get_results( $wpdb->prepare( "SELECT status, COUNT(*) as count FROM %i GROUP BY status", $table_name ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQLPlaceholders.UnsupportedIdentifierPlaceholder
		$total_count   = 0;
		$status_counts = [];
		foreach ( $counts as $row ) {
			$status_counts[ $row['status'] ] = $row['count'];
			$total_count                     += $row['count'];
		}

		$current = ( ! empty( $_REQUEST['status'] ) ) ? sanitize_text_field( wp_unslash( $_REQUEST['status'] ) ) : 'all'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- WP_List_Table filter, no nonce needed.

		$views        = [];
		$views['all'] = sprintf(
			'<a href="%s" class="%s">%s <span class="count">(%d)</span></a>',
			admin_url( 'admin.php?page=wpcpd-subscribers' ),
			( $current == 'all' ) ? 'current' : '',
			__( 'All', 'wpc-price-drop-alerts' ),
			$total_count
		);

		$statuses = [
			'pending'      => __( 'Pending', 'wpc-price-drop-alerts' ),
			'notified'     => __( 'Notified', 'wpc-price-drop-alerts' ),
			'returned'     => __( 'Returned', 'wpc-price-drop-alerts' ),
			'unsubscribed' => __( 'Unsubscribed', 'wpc-price-drop-alerts' ),
		];

		$returned_count = $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM %i WHERE clicked_at IS NOT NULL", $table_name ) ); // phpcs:ignore WordPress.DB.PreparedSQLPlaceholders.UnsupportedIdentifierPlaceholder

		foreach ( $statuses as $status => $label ) {
			if ( $status === 'returned' ) {
				$count = (int) $returned_count;
			} else {
				$count = isset( $status_counts[ $status ] ) ? $status_counts[ $status ] : 0;
			}

			$views[ $status ] = sprintf(
				'<a href="%s" class="%s">%s <span class="count">(%d)</span></a>',
				admin_url( 'admin.php?page=wpcpd-subscribers&status=' . $status ),
				( $current == $status ) ? 'current' : '',
				$label,
				$count
			);
		}

		return $views;
	}

	public function get_bulk_actions() {
		$actions = [
			'bulk-unsubscribe' => __( 'Unsubscribe', 'wpc-price-drop-alerts' ),
			'bulk-delete'      => __( 'Delete', 'wpc-price-drop-alerts' )
		];

		return $actions;
	}

	public function process_bulk_action() {
		global $wpdb;
		$table_name = $wpdb->prefix . 'wpc_pd_subscribers';
		$action     = $this->current_action();

		if ( $action === 'bulk-unsubscribe' || $action === 'bulk-delete' ) {
			// Verify nonce and capability before processing any bulk action.
			check_admin_referer( 'bulk-notifications' );

			if ( ! current_user_can( 'manage_woocommerce' ) ) {
				wp_die( esc_html__( 'You do not have permission to perform this action.', 'wpc-price-drop-alerts' ) );
			}

			$ids = isset( $_REQUEST['notification'] ) ? array_map( 'absint', wp_unslash( $_REQUEST['notification'] ?? [] ) ) : []; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Nonce already verified above via check_admin_referer().

			if ( ! empty( $ids ) ) {
				if ( $action === 'bulk-unsubscribe' ) {
					$ids_placeholder = implode( ',', array_fill( 0, count( $ids ), '%d' ) );
					// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, PluginCheck.Security.DirectDB.UnescapedDBParameter -- $table_name is a safe internal value; $ids_placeholder is %d repeats.
					$wpdb->query( $wpdb->prepare( "UPDATE {$table_name} SET status = 'unsubscribed' WHERE id IN ({$ids_placeholder})", ...$ids ) );
				} elseif ( $action === 'bulk-delete' ) {
					$ids_placeholder = implode( ',', array_fill( 0, count( $ids ), '%d' ) );
					// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, PluginCheck.Security.DirectDB.UnescapedDBParameter -- $table_name is a safe internal value; $ids_placeholder is %d repeats.
					$wpdb->query( $wpdb->prepare( "DELETE FROM {$table_name} WHERE id IN ({$ids_placeholder})", ...$ids ) );
				}

				wp_safe_redirect( remove_query_arg( [
					'action',
					'action2',
					'notification',
					'_wpnonce',
					'_wp_http_referer'
				] ) );
				exit;
			}
		}
	}

	public function column_cb( $item ) {
		return sprintf( '<input type="checkbox" name="notification[]" value="%s" />', $item['id'] );
	}

	public function prepare_items() {
		global $wpdb;
		$table_name = $wpdb->prefix . 'wpc_pd_subscribers';

		$current_screen = get_current_screen();
		$screen_option  = $current_screen->get_option( 'per_page', 'option' );
		$per_page       = get_user_meta( get_current_user_id(), $screen_option, true );
		if ( empty( $per_page ) || $per_page < 1 ) {
			$per_page = $current_screen->get_option( 'per_page', 'default' );
		}

		$this->process_bulk_action();

		$current_page = $this->get_pagenum();

		$this->_column_headers = [
			$this->get_columns(),
			get_hidden_columns( $current_screen ),
			$this->get_sortable_columns()
		];

		$where  = "WHERE 1=1";
		$status = isset( $_REQUEST['status'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['status'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- WP_List_Table filter, no nonce needed.
		if ( ! empty( $status ) && $status !== 'all' ) {
			if ( $status === 'returned' ) {
				$where .= " AND clicked_at IS NOT NULL";
			} else {
				$where .= $wpdb->prepare( " AND status = %s", $status );
			}
		}

		$search = isset( $_REQUEST['s'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['s'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- WP_List_Table search, no nonce needed.
		if ( ! empty( $search ) ) {
			$where .= $wpdb->prepare(
				" AND (user_email LIKE %s OR telegram_username LIKE %s OR product_id IN (SELECT ID FROM {$wpdb->posts} WHERE post_title LIKE %s))",
				'%' . $wpdb->esc_like( $search ) . '%',
				'%' . $wpdb->esc_like( $search ) . '%',
				'%' . $wpdb->esc_like( $search ) . '%'
			);
		}

		$allowed_orderby = [ 'user_email', 'product_id', 'status', 'created_at' ];
		$orderby_raw     = isset( $_REQUEST['orderby'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['orderby'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$orderby         = in_array( $orderby_raw, $allowed_orderby, true ) ? $orderby_raw : 'created_at';
		$order_raw       = isset( $_REQUEST['order'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['order'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$order           = strtoupper( $order_raw ) === 'ASC' ? 'ASC' : 'DESC';

		$total_items = $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(id) FROM %i $where", $table_name ) ); // phpcs:ignore WordPress.DB.PreparedSQLPlaceholders.UnsupportedIdentifierPlaceholder, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- $table_name is $wpdb->prefix.literal; $where is built with $wpdb->prepare().

		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- $table_name is safe internal; $where is built with $wpdb->prepare(); $orderby is whitelisted; $order is hardcoded ASC/DESC; $query is the direct output of $wpdb->prepare() -- PHPCS cannot track prepared state through intermediate variables.
		$query       = $wpdb->prepare( "SELECT * FROM {$table_name} {$where} ORDER BY {$orderby} {$order} LIMIT %d OFFSET %d", $per_page, ( $current_page - 1 ) * $per_page );
		$this->items = $wpdb->get_results( $query, ARRAY_A );
		// phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

		$this->set_pagination_args( [
			'total_items' => $total_items,
			'per_page'    => $per_page,
			'total_pages' => ceil( $total_items / $per_page )
		] );
	}

	private function is_blacklisted( $email ) {
		$settings      = get_option( 'wpcpd_settings' );
		$blacklist_raw = isset( $settings['email_blacklist'] ) ? $settings['email_blacklist'] : '';

		if ( empty( $blacklist_raw ) ) {
			return false;
		}

		$blacklist = array_filter( array_map( 'trim', explode( "\n", str_replace( "\r", "", $blacklist_raw ) ) ) );

		foreach ( $blacklist as $pattern ) {
			$regex = preg_quote( $pattern, '/' );
			$regex = str_replace( '\*', '.*', $regex );
			if ( preg_match( '/^' . $regex . '$/i', $email ) ) {
				return true;
			}
		}

		return false;
	}
}
