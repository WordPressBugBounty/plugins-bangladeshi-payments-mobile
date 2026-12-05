<?php
/**
 * Admin Menu and UI Part Loader.
 *
 * @package Bangladeshi_Payments_Mobile
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Safely require admin UI part files if they exist.
 *
 * @param array $relative_paths List of paths relative to BPM_PLUGIN_DIR.
 */
function bpm_load_admin_parts( array $relative_paths ) {
	$missing_files = array();

	foreach ( $relative_paths as $rel_path ) {
		$full_path = BPM_PLUGIN_DIR . ltrim( $rel_path, '/\\' );
		if ( file_exists( $full_path ) ) {
			require_once $full_path;
		} else {
			$missing_files[] = $rel_path;
		}
	}

	if ( ! empty( $missing_files ) && is_admin() && current_user_can( 'manage_woocommerce' ) ) {
		add_action(
			'admin_notices',
			static function () use ( $missing_files ) {
				echo '<div class="notice notice-warning"><p>';
				echo esc_html__( 'Bangladeshi Payments Mobile: Some admin UI files were not found:', 'bangladeshi-payments-mobile' ) . ' ';
				echo '<code>' . esc_html( implode( ', ', $missing_files ) ) . '</code>';
				echo '</p></div>';
			}
		);
	}
}

$bpm_admin_parts = array(
	// 1. Core Admin Menus & Layout Wrapper (Tabs controller)
	'admin/parts/bpm-main-menu.php',

	// 2. Tab Contents & Settings Parts
	'admin/parts/bpm-page-general.php',
	'admin/parts/bpm-invoice-settings.php',
	'admin/parts/bpm-page-checkout.php',
	'admin/parts/bpm-page-security.php',
	'admin/parts/bpm-page-whatsapp.php',

	// 3. Separate Pages & Custom Columns
	'admin/parts/bpm-page-transaction.php',
	'admin/parts/bpm-menu-column.php',
);

bpm_load_admin_parts( $bpm_admin_parts );