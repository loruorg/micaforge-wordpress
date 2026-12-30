<?php
/**
 * WooCommerce orders as `purchase` events with their revenue.
 *
 * @package Micaforge
 */

namespace Micaforge;

defined( 'ABSPATH' ) || exit;

/**
 * Sends one event for each order, from the thank-you page. The event belongs to the visit, so
 * Micaforge can say which channel brought the order.
 */
final class Purchase_Event {

	const SENT = '_micaforge_purchase';

	/**
	 * Add the hook. Without WooCommerce nothing calls it.
	 */
	public static function hook() {
		add_action( 'woocommerce_thankyou', array( self::class, 'send' ) );
	}

	/**
	 * Queue the event for the tracker.
	 *
	 * @param int $order_id The order.
	 */
	public static function send( $order_id ) {
		// Not `wp_script_is()`: a block theme renders this page before it enqueues scripts.
		if ( ! options()['purchases'] || ! Tracker_Tag::counts() ) {
			return;
		}
		$order = wc_get_order( $order_id );
		// A reload of the page must not count the order again.
		if ( ! $order || $order->has_status( 'failed' ) || $order->get_meta( self::SENT ) ) {
			return;
		}
		$order->update_meta_data( self::SENT, '1' );
		$order->save();

		$props = array(
			'revenue'  => (float) $order->get_total(),
			'currency' => $order->get_currency(),
			'items'    => $order->get_item_count(),
		);
		wp_print_inline_script_tag( 'micaforge("event","purchase",' . wp_json_encode( $props ) . ');' );
	}
}
