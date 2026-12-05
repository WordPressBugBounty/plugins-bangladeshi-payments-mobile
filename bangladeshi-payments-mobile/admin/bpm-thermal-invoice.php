<?php
/**
 * Thermal POS Invoice & QR Slip Generator (Enterprise Integrated Edition).
 *
 * @package Bangladeshi_Payments_Mobile
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Add Thermal Print action button to WooCommerce Admin Order Actions.
 *
 * @param array    $actions Existing order action buttons.
 * @param WC_Order $order   Order instance.
 * @return array
 */
add_filter( 'woocommerce_admin_order_actions', 'bpm_add_thermal_print_action', 20, 2 );
function bpm_add_thermal_print_action( $actions, $order ) {
	if ( ! is_array( $actions ) ) {
		$actions = array();
	}

	if ( 'yes' !== get_option( 'bpm_enable_invoices', 'yes' ) ) {
		return $actions;
	}

	if ( ! current_user_can( 'edit_shop_orders' ) && ! current_user_can( 'manage_woocommerce' ) ) {
		return $actions;
	}

	if ( ! is_a( $order, 'WC_Order' ) ) {
		return $actions;
	}

	$order_id = absint( $order->get_id() );
	if ( $order_id <= 0 ) {
		return $actions;
	}

	$raw_url = add_query_arg(
		array(
			'bpm_action' => 'print_doc',
			'doc_type'   => 'slip',
			'order_id'   => $order_id,
		),
		admin_url( 'admin.php' )
	);

	$print_url = wp_nonce_url( $raw_url, 'bpm_print_doc_action', 'bpm_print_nonce' );

	$actions['bpm_thermal_print'] = array(
		'url'    => esc_url( $print_url ),
		'name'   => __( 'থার্মাল ইনভয়েস প্রিন্ট', 'bangladeshi-payments-mobile' ),
		'action' => 'print-invoice',
		'target' => '_blank',
	);

	return $actions;
}