<?php
/**
 * Enqueue Frontend and Admin Assets (Enterprise Asset Controller).
 *
 * @package Bangladeshi_Payments_Mobile
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Helper to compute asset version with filemtime fallback.
 *
 * @param string $file_path Absolute path to asset file.
 * @param string $fallback  Fallback version string.
 * @return string
 */
function bpm_get_asset_version( $file_path,$fallback = BPM_VERSION ) {
	if ( file_exists( $file_path ) ) {
		$mtime = filemtime($file_path );
		if ( false !== $mtime ) {
			return (string) $mtime;
		}
	}
	return (string) $fallback;
}

/**
 * Enqueue frontend gateway assets only on checkout & pay pages.
 */
function bangladeshi_payments_enqueue_scripts() {
	if ( ! function_exists( 'is_checkout' ) ) {
		return;
	}

	$is_relevant_page = is_checkout()
		|| ( function_exists( 'is_order_received_page' ) && is_order_received_page() )
		|| ( function_exists( 'is_checkout_pay_page' ) && is_checkout_pay_page() );

	if ( ! $is_relevant_page ) {
		return;
	}

	$css_path = BPM_PLUGIN_DIR . 'assets/css/style.css';
	if ( file_exists( $css_path ) ) {
		wp_enqueue_style(
			'bpm-frontend-style',
			BPM_PLUGIN_URL . 'assets/css/style.css',
			array(),
			bpm_get_asset_version( $css_path )
		);
	}
}
add_action( 'wp_enqueue_scripts', 'bangladeshi_payments_enqueue_scripts' );

/**
 * Enqueue admin styles only on plugin pages and WooCommerce checkout settings.
 *
 * @param string $hook Page hook identifier.
 */
function bangladeshi_payments_enqueue_admin_styles( $hook ) {
	// phpcs:disable WordPress.Security.NonceVerification.Recommended
	$page = isset($_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';$tab  = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : '';
	// phpcs:enable WordPress.Security.NonceVerification.Recommended

	$is_wc_gateways  = ( 'wc-settings' === $page && 'checkout' ===$tab );
	$is_plugin_screen = ( false !== strpos( (string)$hook, 'bangladeshi-payments' ) )
		|| ( false !== strpos( $page, 'bangladeshi-payments' ) );

	if ( ! $is_plugin_screen && !$is_wc_gateways ) {
		return;
	}

	$admin_css_path = BPM_PLUGIN_DIR . 'assets/css/admin-style.css';
	if ( file_exists( $admin_css_path ) ) {
		wp_enqueue_style(
			'bpm-admin-style',
			BPM_PLUGIN_URL . 'assets/css/admin-style.css',
			array(),
			bpm_get_asset_version( $admin_css_path )
		);
	}
}
add_action( 'admin_enqueue_scripts', 'bangladeshi_payments_enqueue_admin_styles' );