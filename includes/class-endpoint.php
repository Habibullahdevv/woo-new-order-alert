<?php
/**
 * AJAX endpoints used by the browser poller.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WONA_Endpoint {

	/**
	 * Returns the current highest order ID so the browser can start from "now".
	 */
	public function get_state() {
		$this->verify_request();

		$orders = $this->recent_orders( 1 );
		$max_id = ! empty( $orders ) ? (int) $orders[0]->get_id() : 0;

		wp_send_json_success(
			array(
				'last_order_id' => $max_id,
				'time'          => time(),
			)
		);
	}

	/**
	 * Returns orders newer than the ID supplied by the browser.
	 */
	public function check_orders() {
		$this->verify_request();

		$last_id = isset( $_REQUEST['last_order_id'] ) ? absint( $_REQUEST['last_order_id'] ) : 0;
		$orders  = $this->recent_orders( 20 );

		$new_orders = array();
		foreach ( $orders as $order ) {
			if ( (int) $order->get_id() <= $last_id ) {
				continue;
			}
			$new_orders[] = $this->format_order( $order );
		}

		wp_send_json_success(
			array(
				'orders' => $new_orders,
				'max_id' => ! empty( $orders ) ? (int) $orders[0]->get_id() : $last_id,
			)
		);
	}

	private function verify_request() {
		check_ajax_referer( 'wona_ajax_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_send_json_error( array( 'message' => 'Forbidden' ), 403 );
		}
	}

	/**
	 * Small, cheap query that works with both legacy posts storage and HPOS.
	 *
	 * @param int $limit Number of recent orders to inspect.
	 * @return WC_Order[]
	 */
	private function recent_orders( $limit = 20 ) {
		if ( ! function_exists( 'wc_get_orders' ) ) {
			return array();
		}

		return wc_get_orders(
			array(
				'limit'   => $limit,
				'orderby' => 'ID',
				'order'   => 'DESC',
				'status'  => array( 'pending', 'processing', 'on-hold', 'completed', 'cancelled', 'refunded', 'failed' ),
			)
		);
	}

	private function format_order( $order ) {
		$first = $order->get_billing_first_name();
		$last  = $order->get_billing_last_name();
		$name  = trim( $first . ' ' . $last );

		if ( '' === $name ) {
			$name = $order->get_customer_id()
				? __( 'Registered customer', 'woo-new-order-alert' )
				: __( 'Guest customer', 'woo-new-order-alert' );
		}

		$total = wp_strip_all_tags( html_entity_decode( $order->get_formatted_order_total(), ENT_QUOTES, 'UTF-8' ) );

		$time_label = __( 'just now', 'woo-new-order-alert' );
		$created    = $order->get_date_created();
		if ( $created ) {
			$diff = human_time_diff( $created->getTimestamp(), time() );
			/* translators: %s = human readable time difference, e.g. "2 mins" */
			$time_label = sprintf( __( '%s ago', 'woo-new-order-alert' ), $diff );
		}

		return array(
			'id'       => (int) $order->get_id(),
			'number'   => $order->get_order_number(),
			'customer' => $name,
			'total'    => $total,
			'status'   => wc_get_order_status_name( $order->get_status() ),
			'items'    => (int) $order->get_item_count(),
			'time'     => $time_label,
			'edit_url' => $order->get_edit_order_url(),
		);
	}
}
