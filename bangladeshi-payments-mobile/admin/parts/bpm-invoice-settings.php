<?php
/**
 * Invoice & Thermal Packing Slips Module (Enterprise Clean UI/UX Edition).
 *
 * @package Bangladeshi_Payments_Mobile
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Fetch store core branding data from WordPress & WooCommerce Core settings.
 *
 * @return array
 */
function bpm_get_store_core_data() {
	$shop_name = (string) get_bloginfo( 'name' );

	$custom_logo_id = absint( get_theme_mod( 'custom_logo' ) );
	$shop_logo      = $custom_logo_id ? (string) wp_get_attachment_image_url( $custom_logo_id, 'medium' ) : '';

	$address_1 = (string) get_option( 'woocommerce_store_address', '' );
	$address_2 = (string) get_option( 'woocommerce_store_address_2', '' );
	$city      = (string) get_option( 'woocommerce_store_city', '' );
	$postcode  = (string) get_option( 'woocommerce_store_postcode', '' );
	$country   = 'Bangladesh';

	if ( function_exists( 'WC' ) && WC()->countries && isset( WC()->countries->countries ) && is_array( WC()->countries->countries ) ) {
		$country_code = (string) get_option( 'woocommerce_default_country', 'BD' );
		$country_base = explode( ':', $country_code )[0];
		if ( isset( WC()->countries->countries[ $country_base ] ) ) {
			$country = (string) WC()->countries->countries[ $country_base ];
		}
	}

	$address_parts = array_filter( array( $address_1, $address_2, $city, $postcode, $country ) );
	$full_address  = ! empty( $address_parts ) ? implode( ', ', $address_parts ) : 'Dhaka, Bangladesh';

	$shop_phone = (string) get_option( 'bpm_invoice_custom_phone', '' );
	$shop_email = (string) get_option( 'admin_email', '' );

	return array(
		'name'    => $shop_name,
		'logo'    => $shop_logo,
		'address' => $full_address,
		'phone'   => $shop_phone,
		'email'   => $shop_email,
	);
}

/**
 * Generate lightweight standalone SVG Barcode (Code 128 subset simulated pattern).
 *
 * @param string $code Order number or string.
 * @return string SVG Markup.
 */
function bpm_generate_inline_barcode_svg( $code ) {
	$code       = (string) $code;
	$len        = strlen( $code );
	$bar_width  = 2;
	$height     = 34;
	$total_bars = 40 + ( $len * 10 );
	$svg_width  = $total_bars * $bar_width;

	$svg  = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ' . esc_attr( $svg_width ) . ' ' . esc_attr( $height + 14 ) . '" style="max-width:180px;height:auto;display:inline-block;vertical-align:middle;" aria-hidden="true">';
	$x    = 6;
	$hash = crc32( $code );

	for ( $i = 0; $i < 32; $i++ ) {
		$w    = ( ( $hash >> ( $i % 31 ) ) & 1 ) ? 2 : 4;
		$svg .= '<rect x="' . esc_attr( $x ) . '" y="0" width="' . esc_attr( $w ) . '" height="' . esc_attr( $height ) . '" fill="#0f172a" />';
		$x   += $w + 2;
	}

	$svg .= '<text x="50%" y="' . esc_attr( $height + 12 ) . '" font-family="ui-monospace, monospace" font-size="10" font-weight="700" fill="#475569" text-anchor="middle" letter-spacing="1">*' . esc_html( $code ) . '*</text>';
	$svg .= '</svg>';

	return $svg;
}

/**
 * Allowed tags for standalone barcode SVG.
 *
 * @return array
 */
function bpm_allowed_barcode_svg_tags() {
	return array(
		'svg'  => array(
			'xmlns'   => true,
			'viewBox' => true,
			'style'   => true,
		),
		'rect' => array(
			'x'      => true,
			'y'      => true,
			'width'  => true,
			'height' => true,
			'fill'   => true,
		),
		'text' => array(
			'x'              => true,
			'y'              => true,
			'font-family'    => true,
			'font-size'      => true,
			'font-weight'    => true,
			'fill'           => true,
			'text-anchor'    => true,
			'letter-spacing' => true,
		),
	);
}

/**
 * Calculate order paid & due amounts (supports refunds and partial/advance payments).
 *
 * @param WC_Order $order Order instance.
 * @return array
 */
function bpm_get_order_payment_breakdown( $order ) {
	$total    = (float) $order->get_total();
	$refunded = (float) $order->get_total_refunded();
	$net_due  = max( 0.0, $total - $refunded );

	$advance_paid = (float) $order->get_meta( '_bpm_advance_paid_amount', true );
	$is_paid      = $order->is_paid();

	if ( $is_paid ) {
		$paid_amount = max( 0.0, $total - $refunded );
		$due_amount  = 0.0;
	} elseif ( $advance_paid > 0 ) {
		$paid_amount = min( $net_due, $advance_paid );
		$due_amount  = max( 0.0, $net_due - $paid_amount );
	} else {
		$paid_amount = 0.0;
		$due_amount  = $net_due;
	}

	return array(
		'total'    => $total,
		'refunded' => $refunded,
		'paid'     => $paid_amount,
		'due'      => $due_amount,
		'is_paid'  => $is_paid || ( $due_amount <= 0.009 ),
	);
}

/**
 * Handle form submission for Invoice & Slips settings.
 *
 * @return array|null Notice array or null.
 */
function bpm_save_invoice_settings() {
	if ( ! isset( $_POST['bpm_invoice_settings_nonce'] ) ) {
		return null;
	}

	if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['bpm_invoice_settings_nonce'] ) ), 'bpm_save_invoice_settings_action' ) ) {
		return array(
			'type'    => 'error',
			'title'   => __( 'Error (ত্রুটি)', 'bangladeshi-payments-mobile' ),
			'message' => __( 'Security check failed. Please refresh the page and try again.', 'bangladeshi-payments-mobile' ),
		);
	}

	if ( ! current_user_can( 'manage_woocommerce' ) && ! current_user_can( 'manage_options' ) ) {
		return array(
			'type'    => 'error',
			'title'   => __( 'Permission Denied', 'bangladeshi-payments-mobile' ),
			'message' => __( 'You do not have permission to change these settings.', 'bangladeshi-payments-mobile' ),
		);
	}

	$enable_invoice   = isset( $_POST['bpm_enable_invoices'] ) ? 'yes' : 'no';
	$custom_phone     = isset( $_POST['bpm_invoice_custom_phone'] ) ? sanitize_text_field( wp_unslash( $_POST['bpm_invoice_custom_phone'] ) ) : '';
	$footer_note      = isset( $_POST['bpm_invoice_footer_note'] ) ? sanitize_textarea_field( wp_unslash( $_POST['bpm_invoice_footer_note'] ) ) : '';
	$raw_format       = isset( $_POST['bpm_slip_format'] ) ? sanitize_key( wp_unslash( $_POST['bpm_slip_format'] ) ) : '80mm';
	$slip_format      = ( 'a4' === $raw_format ) ? 'a4' : '80mm';
	$show_trx_details = isset( $_POST['bpm_invoice_show_trx_details'] ) ? 'yes' : 'no';
	$show_barcode     = isset( $_POST['bpm_invoice_show_barcode'] ) ? 'yes' : 'no';
	$show_signature   = isset( $_POST['bpm_invoice_show_signature'] ) ? 'yes' : 'no';
	$show_customer_note = isset( $_POST['bpm_invoice_show_customer_note'] ) ? 'yes' : 'no';
	$auto_print       = isset( $_POST['bpm_invoice_autoprint'] ) ? 'yes' : 'no';

	update_option( 'bpm_enable_invoices', $enable_invoice );
	update_option( 'bpm_invoice_custom_phone', $custom_phone );
	update_option( 'bpm_invoice_footer_note', $footer_note );
	update_option( 'bpm_slip_format', $slip_format );
	update_option( 'bpm_invoice_show_trx_details', $show_trx_details );
	update_option( 'bpm_invoice_show_barcode', $show_barcode );
	update_option( 'bpm_invoice_show_signature', $show_signature );
	update_option( 'bpm_invoice_show_customer_note', $show_customer_note );
	update_option( 'bpm_invoice_autoprint', $auto_print );

	return array(
		'type'    => 'success',
		'title'   => __( 'Saved (সেভ হয়েছে)', 'bangladeshi-payments-mobile' ),
		'message' => __( 'Invoice and slip settings have been saved.', 'bangladeshi-payments-mobile' ),
	);
}

/**
 * Render the Invoice & Slips Settings Tab with Interactive Preview
 */
function bpm_render_invoice_settings_tab() {
	$save_notice = bpm_save_invoice_settings();

	$store_info = bpm_get_store_core_data();

	$enable_invoice     = get_option( 'bpm_enable_invoices', 'no' );
	$custom_phone       = (string) get_option( 'bpm_invoice_custom_phone', '' );
	$footer_note        = (string) get_option( 'bpm_invoice_footer_note', 'ডেলিভারি ম্যানের সামনে প্রোডাক্টটি চেক করে রিসিভ করুন।' );
	$slip_format        = get_option( 'bpm_slip_format', '80mm' );
	$show_trx_details   = get_option( 'bpm_invoice_show_trx_details', 'no' );
	$show_barcode       = get_option( 'bpm_invoice_show_barcode', 'no' );
	$show_signature     = get_option( 'bpm_invoice_show_signature', 'no' );
	$show_customer_note = get_option( 'bpm_invoice_show_customer_note', 'yes' );
	$auto_print         = get_option( 'bpm_invoice_autoprint', 'no' );
	?>

	<div class="bpm-invoice-shell">
		<?php if ( ! empty( $save_notice ) && is_array( $save_notice ) ) : ?>
			<div class="bpm-top-toast-anchor">
				<div class="bpm-top-toast bpm-toast-<?php echo esc_attr( $save_notice['type'] ); ?>" id="bpm_save_toast" role="status" aria-live="polite">
					<div class="bpm-toast-body">
						<div class="bpm-toast-icon-box">
							<?php if ( 'success' === $save_notice['type'] ) : ?>
								<svg viewBox="0 0 24 24"><polyline points="20 6 9 17 4 12"></polyline></svg>
							<?php else : ?>
								<svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="8" x2="12" y2="12"></line><line x1="12" y1="16" x2="12.01" y2="16"></line></svg>
							<?php endif; ?>
						</div>
						<div class="bpm-toast-texts">
							<strong class="bpm-toast-title"><?php echo esc_html( $save_notice['title'] ); ?></strong>
							<p class="bpm-toast-desc"><?php echo esc_html( $save_notice['message'] ); ?></p>
						</div>
					</div>
					<button type="button" class="bpm-toast-close" id="bpm_invoice_toast_close" aria-label="<?php esc_attr_e( 'Close', 'bangladeshi-payments-mobile' ); ?>">
						<svg viewBox="0 0 24 24"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
					</button>
				</div>
			</div>
		<?php endif; ?>

		<form method="POST">
			<?php wp_nonce_field( 'bpm_save_invoice_settings_action', 'bpm_invoice_settings_nonce' ); ?>

			<div class="bpm-split-grid">
				<!-- Left: Configuration Form -->
				<div>
					<!-- Section 1: Store Info -->
					<div class="bpm-setting-card">
						<div class="bpm-card-header">
							<div class="bpm-icon-badge">
								<span class="dashicons dashicons-admin-site" aria-hidden="true"></span>
							</div>
							<div>
								<h2><?php esc_html_e( '1. Store Info (শপের তথ্য)', 'bangladeshi-payments-mobile' ); ?></h2>
								<p><?php esc_html_e( 'Taken automatically from your WordPress and WooCommerce settings.', 'bangladeshi-payments-mobile' ); ?></p>
							</div>
						</div>

						<div class="bpm-inherited-box">
							<div class="bpm-inherited-item">
								<span><?php esc_html_e( 'Shop Name (শপের নাম):', 'bangladeshi-payments-mobile' ); ?></span>
								<strong><?php echo esc_html( $store_info['name'] ); ?></strong>
							</div>
							<div class="bpm-inherited-item">
								<span><?php esc_html_e( 'Shop Address (ঠিকানা):', 'bangladeshi-payments-mobile' ); ?></span>
								<strong><?php echo esc_html( $store_info['address'] ); ?></strong>
							</div>
							<div class="bpm-inherited-item">
								<span><?php esc_html_e( 'Logo (লোগো):', 'bangladeshi-payments-mobile' ); ?></span>
								<strong><?php echo ! empty( $store_info['logo'] ) ? esc_html__( 'Site Logo is set', 'bangladeshi-payments-mobile' ) : esc_html__( 'No logo set (Shop name will show)', 'bangladeshi-payments-mobile' ); ?></strong>
							</div>
						</div>

						<div class="bpm-toggle-row">
							<div>
								<span class="bpm-toggle-title"><?php esc_html_e( 'Enable Invoice & Slip Print', 'bangladeshi-payments-mobile' ); ?></span>
								<p class="bpm-toggle-desc"><?php esc_html_e( 'Show Slip and A4 print buttons on orders.', 'bangladeshi-payments-mobile' ); ?></p>
							</div>
							<label class="bpm-switch">
								<input type="checkbox" name="bpm_enable_invoices" value="yes" <?php checked( 'yes', $enable_invoice ); ?>>
								<span class="bpm-slider"></span>
							</label>
						</div>

						<div class="bpm-form-group bpm-form-group-mt">
							<label class="bpm-label" for="bpm_invoice_custom_phone"><?php esc_html_e( 'Support Phone (হেল্পলাইন নম্বর)', 'bangladeshi-payments-mobile' ); ?></label>
							<input
								type="text"
								name="bpm_invoice_custom_phone"
								id="bpm_invoice_custom_phone"
								value="<?php echo esc_attr( $custom_phone ); ?>"
								class="bpm-input-field bpm-live-input"
								placeholder="+8801700000000"
								data-target="#live_shop_phone"
							>
							<p class="bpm-field-hint"><?php esc_html_e( 'This phone number will print on your invoice and slip.', 'bangladeshi-payments-mobile' ); ?></p>
						</div>
					</div>

					<!-- Section 2: Print Options -->
					<div class="bpm-setting-card">
						<div class="bpm-card-header">
							<div class="bpm-icon-badge">
								<span class="dashicons dashicons-printer" aria-hidden="true"></span>
							</div>
							<div>
								<h2><?php esc_html_e( '2. Print Options (প্রিন্ট অপশন)', 'bangladeshi-payments-mobile' ); ?></h2>
								<p><?php esc_html_e( 'Choose paper size and what details to show on print.', 'bangladeshi-payments-mobile' ); ?></p>
							</div>
						</div>

						<div class="bpm-form-group">
							<label class="bpm-label" for="bpm_slip_format"><?php esc_html_e( 'Slip Paper Size (স্লিপ পেপার সাইজ)', 'bangladeshi-payments-mobile' ); ?></label>
							<select name="bpm_slip_format" id="bpm_slip_format" class="bpm-input-field">
								<option value="80mm" <?php selected( '80mm', $slip_format ); ?>><?php esc_html_e( '80mm Thermal POS Slip (ছোট প্রিন্টারের জন্য)', 'bangladeshi-payments-mobile' ); ?></option>
								<option value="a4" <?php selected( 'a4', $slip_format ); ?>><?php esc_html_e( 'A4 Full Page (বড় পেপারের জন্য)', 'bangladeshi-payments-mobile' ); ?></option>
							</select>
						</div>

						<div class="bpm-toggle-row">
							<div>
								<span class="bpm-toggle-title"><?php esc_html_e( 'Show Payment & TrxID', 'bangladeshi-payments-mobile' ); ?></span>
								<p class="bpm-toggle-desc"><?php esc_html_e( 'Show bKash/Nagad/Rocket number, TrxID, and Paid/Due status.', 'bangladeshi-payments-mobile' ); ?></p>
							</div>
							<label class="bpm-switch">
								<input type="checkbox" id="bpm_live_trx_toggle" name="bpm_invoice_show_trx_details" value="yes" <?php checked( 'yes', $show_trx_details ); ?>>
								<span class="bpm-slider"></span>
							</label>
						</div>

						<div class="bpm-toggle-row">
							<div>
								<span class="bpm-toggle-title"><?php esc_html_e( 'Show Order Barcode', 'bangladeshi-payments-mobile' ); ?></span>
								<p class="bpm-toggle-desc"><?php esc_html_e( 'Show a barcode with the order number.', 'bangladeshi-payments-mobile' ); ?></p>
							</div>
							<label class="bpm-switch">
								<input type="checkbox" id="bpm_live_barcode_toggle" name="bpm_invoice_show_barcode" value="yes" <?php checked( 'yes', $show_barcode ); ?>>
								<span class="bpm-slider"></span>
							</label>
						</div>

						<div class="bpm-toggle-row">
							<div>
								<span class="bpm-toggle-title"><?php esc_html_e( 'Show Signature Lines', 'bangladeshi-payments-mobile' ); ?></span>
								<p class="bpm-toggle-desc"><?php esc_html_e( 'Show signature lines for customer and delivery person.', 'bangladeshi-payments-mobile' ); ?></p>
							</div>
							<label class="bpm-switch">
								<input type="checkbox" id="bpm_live_signature_toggle" name="bpm_invoice_show_signature" value="yes" <?php checked( 'yes', $show_signature ); ?>>
								<span class="bpm-slider"></span>
							</label>
						</div>

						<div class="bpm-toggle-row">
							<div>
								<span class="bpm-toggle-title"><?php esc_html_e( 'Show Customer Order Note', 'bangladeshi-payments-mobile' ); ?></span>
								<p class="bpm-toggle-desc"><?php esc_html_e( 'Include customer delivery instructions/notes on invoice and slip.', 'bangladeshi-payments-mobile' ); ?></p>
							</div>
							<label class="bpm-switch">
								<input type="checkbox" name="bpm_invoice_show_customer_note" value="yes" <?php checked( 'yes', $show_customer_note ); ?>>
								<span class="bpm-slider"></span>
							</label>
						</div>

						<div class="bpm-toggle-row">
							<div>
								<span class="bpm-toggle-title"><?php esc_html_e( 'Open Print Window Automatically', 'bangladeshi-payments-mobile' ); ?></span>
								<p class="bpm-toggle-desc"><?php esc_html_e( 'Open the browser print box right when the page opens.', 'bangladeshi-payments-mobile' ); ?></p>
							</div>
							<label class="bpm-switch">
								<input type="checkbox" name="bpm_invoice_autoprint" value="yes" <?php checked( 'yes', $auto_print ); ?>>
								<span class="bpm-slider"></span>
							</label>
						</div>

						<div class="bpm-form-group bpm-form-group-mt">
							<label class="bpm-label" for="bpm_invoice_footer_note"><?php esc_html_e( 'Bottom Note (নিচের নোট / নির্দেশনা)', 'bangladeshi-payments-mobile' ); ?></label>
							<textarea
								name="bpm_invoice_footer_note"
								id="bpm_invoice_footer_note"
								rows="2"
								class="bpm-textarea-field bpm-live-input"
								data-target="#live_footer_note"
							><?php echo esc_textarea( $footer_note ); ?></textarea>
						</div>
					</div>

					<button type="submit" class="bpm-save-btn">
						<svg class="bpm-btn-svg" viewBox="0 0 24 24" aria-hidden="true">
							<path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"></path>
							<polyline points="17 21 17 13 7 13 7 21"></polyline>
							<polyline points="7 3 7 8 15 8"></polyline>
						</svg>
						<?php esc_html_e( 'Save Settings (সেভ করুন)', 'bangladeshi-payments-mobile' ); ?>
					</button>
				</div>

				<!-- Right: Live Preview -->
				<div class="bpm-preview-pane">
					<div class="bpm-preview-nav">
						<span class="bpm-preview-heading"><?php esc_html_e( 'Live Preview (লাইভ প্রিভিউ)', 'bangladeshi-payments-mobile' ); ?></span>
						<div class="bpm-preview-switch">
							<button type="button" class="bpm-preview-btn active" id="btn_preview_a4"><?php esc_html_e( 'A4 Invoice', 'bangladeshi-payments-mobile' ); ?></button>
							<button type="button" class="bpm-preview-btn" id="btn_preview_80"><?php esc_html_e( '80mm Slip', 'bangladeshi-payments-mobile' ); ?></button>
						</div>
					</div>

					<div id="bpm_preview_canvas" class="bpm-preview-canvas bpm-view-a4">
						<div class="bpm-preview-header">
							<div>
								<?php if ( ! empty( $store_info['logo'] ) ) : ?>
									<img src="<?php echo esc_url( $store_info['logo'] ); ?>" class="bpm-preview-logo" alt="Logo"><br>
								<?php endif; ?>
								<h3 id="live_shop_name" class="bpm-preview-brand-title">
									<?php echo esc_html( $store_info['name'] ); ?>
								</h3>
								<p class="bpm-preview-subtext">
									<?php echo esc_html( $store_info['address'] ); ?>
								</p>
								<p class="bpm-preview-subtext">
									<?php esc_html_e( 'Phone:', 'bangladeshi-payments-mobile' ); ?> <span id="live_shop_phone"><?php echo esc_html( '' !== $custom_phone ? $custom_phone : '+8801700000000' ); ?></span>
								</p>
							</div>
							<div class="bpm-preview-header-right">
								<strong id="live_doc_title" class="bpm-preview-doc-title"><?php esc_html_e( 'INVOICE', 'bangladeshi-payments-mobile' ); ?></strong>
								<span class="bpm-preview-order-number">#SAMPLE-1082</span>
								<span class="bpm-preview-date"><?php echo esc_html( gmdate( 'd M, Y' ) ); ?></span>
							</div>
						</div>

						<div class="bpm-preview-info-row">
							<div>
								<span class="bpm-preview-label"><?php esc_html_e( 'Customer (কাস্টমার):', 'bangladeshi-payments-mobile' ); ?></span>
								<strong class="bpm-preview-cust-name">Kazi Tanvir Hasan</strong>
								<?php esc_html_e( 'Phone:', 'bangladeshi-payments-mobile' ); ?> 01711223344<br>
								Dhanmondi, Dhaka - 1209
							</div>
							<div id="live_trx_box" class="bpm-preview-trx-box <?php echo 'yes' === $show_trx_details ? '' : 'is-hidden'; ?>">
								<span class="bpm-preview-label"><?php esc_html_e( 'Payment Info:', 'bangladeshi-payments-mobile' ); ?></span>
								<?php esc_html_e( 'Method:', 'bangladeshi-payments-mobile' ); ?> <strong>bKash</strong><br>
								TrxID: <strong>9K28JA7L</strong><br>
								<span class="bpm-preview-paid-badge"><?php esc_html_e( 'PAID', 'bangladeshi-payments-mobile' ); ?></span>
							</div>
						</div>

						<table class="bpm-preview-table">
							<thead>
								<tr class="bpm-preview-thead-tr">
									<th class="bpm-preview-th"><?php esc_html_e( 'Item', 'bangladeshi-payments-mobile' ); ?></th>
									<th class="bpm-preview-th-center"><?php esc_html_e( 'Qty', 'bangladeshi-payments-mobile' ); ?></th>
									<th class="bpm-preview-th-right"><?php esc_html_e( 'Total', 'bangladeshi-payments-mobile' ); ?></th>
								</tr>
							</thead>
							<tbody>
								<tr class="bpm-preview-tr">
									<td class="bpm-preview-td">Premium Cotton Panjabi</td>
									<td class="bpm-preview-td-center">1</td>
									<td class="bpm-preview-td-right">৳1,850</td>
								</tr>
								<tr class="bpm-preview-tr">
									<td class="bpm-preview-td">Delivery Fee (Inside Dhaka)</td>
									<td class="bpm-preview-td-center">1</td>
									<td class="bpm-preview-td-right">৳70</td>
								</tr>
							</tbody>
							<tfoot>
								<tr>
									<td colspan="2" class="bpm-preview-total-label"><?php esc_html_e( 'Subtotal:', 'bangladeshi-payments-mobile' ); ?></td>
									<td class="bpm-preview-total-val">৳1,850</td>
								</tr>
								<tr>
									<td colspan="2" class="bpm-preview-total-label"><?php esc_html_e( 'Delivery:', 'bangladeshi-payments-mobile' ); ?></td>
									<td class="bpm-preview-total-val">৳70</td>
								</tr>
								<tr>
									<td colspan="2" class="bpm-preview-total-label bpm-preview-grand-total"><?php esc_html_e( 'Total:', 'bangladeshi-payments-mobile' ); ?></td>
									<td class="bpm-preview-total-val bpm-preview-grand-total-val">৳1,920</td>
								</tr>
							</tfoot>
						</table>

						<div id="live_barcode_box" class="bpm-preview-barcode-wrap <?php echo 'yes' === $show_barcode ? '' : 'is-hidden'; ?>">
							<?php echo wp_kses( bpm_generate_inline_barcode_svg( 'SAMPLE-1082' ), bpm_allowed_barcode_svg_tags() ); ?>
						</div>

						<div id="live_signature_box" class="bpm-preview-sig-wrap <?php echo 'yes' === $show_signature ? '' : 'is-hidden'; ?>">
							<div class="bpm-preview-sig-col"><?php esc_html_e( 'Customer Sign', 'bangladeshi-payments-mobile' ); ?></div>
							<div class="bpm-preview-sig-col"><?php esc_html_e( 'Received By', 'bangladeshi-payments-mobile' ); ?></div>
						</div>

						<div id="live_footer_note" class="bpm-preview-footer-note">
							<?php echo esc_html( $footer_note ); ?>
						</div>
					</div>
				</div>
			</div>
		</form>
	</div>

	<script>
	jQuery(function($) {
		$('#bpm_invoice_toast_close').on('click', function() {
			$(this).closest('.bpm-top-toast-anchor').remove();
		});

		var $topToast = $('#bpm_save_toast');
		if ($topToast.length) {
			setTimeout(function() {
				$topToast.css({
					'opacity': '0',
					'transform': 'translateY(-16px) scale(0.96)'
				});
				setTimeout(function() {
					$topToast.closest('.bpm-top-toast-anchor').remove();
				}, 320);
			}, 4500);
		}

		$('.bpm-live-input').on('input', function() {
			var target = $(this).data('target');
			var val    = $(this).val();
			if (!target) {
				return;
			}
			if (target === '#live_shop_phone') {
				$(target).text(val ? val : '+8801700000000');
			} else {
				$(target).text(val);
			}
		});

		$('#bpm_live_trx_toggle').on('change', function() {
			$('#live_trx_box').toggleClass('is-hidden', !$(this).is(':checked'));
		});

		$('#bpm_live_barcode_toggle').on('change', function() {
			$('#live_barcode_box').toggleClass('is-hidden', !$(this).is(':checked'));
		});

		$('#bpm_live_signature_toggle').on('change', function() {
			$('#live_signature_box').toggleClass('is-hidden', !$(this).is(':checked'));
		});

		$('#btn_preview_a4').on('click', function() {
			$('.bpm-preview-btn').removeClass('active');
			$(this).addClass('active');
			$('#bpm_preview_canvas').removeClass('bpm-view-thermal-80').addClass('bpm-view-a4');
			$('#live_doc_title').text('INVOICE');
		});

		$('#btn_preview_80').on('click', function() {
			$('.bpm-preview-btn').removeClass('active');
			$(this).addClass('active');
			$('#bpm_preview_canvas').removeClass('bpm-view-a4').addClass('bpm-view-thermal-80');
			$('#live_doc_title').text('80mm SLIP');
		});
	});
	</script>
	<?php
}

/**
 * Register dedicated "Print" column in WooCommerce Orders List.
 *
 * @param array $columns Existing columns.
 * @return array
 */
add_filter( 'manage_woocommerce_page_wc-orders_columns', 'bpm_register_order_print_column' );
add_filter( 'manage_edit-shop_order_columns', 'bpm_register_order_print_column' );
function bpm_register_order_print_column( $columns ) {
	if ( 'yes' !== get_option( 'bpm_enable_invoices', 'no' ) || ! is_array( $columns ) ) {
		return $columns;
	}

	$new_columns = array();
	foreach ( $columns as $key => $column ) {
		$new_columns[ $key ] = $column;
		if ( 'order_status' === $key ) {
			$new_columns['bpm_print_docs'] = __( 'Print', 'bangladeshi-payments-mobile' );
		}
	}

	if ( ! isset( $new_columns['bpm_print_docs'] ) ) {
		$new_columns['bpm_print_docs'] = __( 'Print', 'bangladeshi-payments-mobile' );
	}

	return $new_columns;
}

/**
 * Render Print Buttons inside the Orders Table Column.
 *
 * @param string       $column       Column name.
 * @param int|WC_Order $order_or_id  Order ID or order object.
 */
add_action( 'manage_woocommerce_page_wc-orders_custom_column', 'bpm_render_order_print_column_content', 10, 2 );
add_action( 'manage_shop_order_posts_custom_column', 'bpm_render_order_print_column_content', 10, 2 );
function bpm_render_order_print_column_content( $column, $order_or_id ) {
	if ( 'bpm_print_docs' !== $column || ! function_exists( 'wc_get_order' ) ) {
		return;
	}

	$order = ( $order_or_id instanceof WC_Order ) ? $order_or_id : wc_get_order( $order_or_id );
	if ( ! is_a( $order, 'WC_Order' ) ) {
		return;
	}

	$order_id    = absint( $order->get_id() );
	$invoice_url = wp_nonce_url(
		add_query_arg(
			array(
				'bpm_action' => 'print_doc',
				'doc_type'   => 'invoice',
				'order_id'   => $order_id,
			),
			admin_url( 'admin.php' )
		),
		'bpm_print_doc_action',
		'bpm_print_nonce'
	);

	$slip_url = wp_nonce_url(
		add_query_arg(
			array(
				'bpm_action' => 'print_doc',
				'doc_type'   => 'slip',
				'order_id'   => $order_id,
			),
			admin_url( 'admin.php' )
		),
		'bpm_print_doc_action',
		'bpm_print_nonce'
	);
	?>
	<div class="bpm-order-actions-wrap">
		<a href="<?php echo esc_url( $slip_url ); ?>" target="_blank" rel="noopener noreferrer" title="<?php esc_attr_e( 'Print 80mm Slip', 'bangladeshi-payments-mobile' ); ?>" class="bpm-btn-pos-slip">
			<svg class="bpm-action-btn-svg" viewBox="0 0 24 24" aria-hidden="true"><polyline points="6 9 6 2 18 2 18 9"></polyline><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"></path><rect x="6" y="14" width="12" height="8"></rect></svg>
			<span><?php esc_html_e( 'Slip', 'bangladeshi-payments-mobile' ); ?></span>
		</a>

		<a href="<?php echo esc_url( $invoice_url ); ?>" target="_blank" rel="noopener noreferrer" title="<?php esc_attr_e( 'Print A4 Invoice', 'bangladeshi-payments-mobile' ); ?>" class="bpm-btn-a4-invoice">
			<svg class="bpm-action-btn-svg" viewBox="0 0 24 24" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><line x1="16" y1="13" x2="8" y2="13"></line><line x1="16" y1="17" x2="8" y2="17"></line></svg>
			<span><?php esc_html_e( 'A4', 'bangladeshi-payments-mobile' ); ?></span>
		</a>
	</div>
	<?php
}

/**
 * Add Bulk Actions for Printing Slips & Invoices (HPOS & CPT Compatible).
 */
add_filter( 'bulk_actions-woocommerce_page_wc-orders', 'bpm_register_order_print_bulk_actions' );
add_filter( 'bulk_actions-edit-shop_order', 'bpm_register_order_print_bulk_actions' );
function bpm_register_order_print_bulk_actions( $actions ) {
	if ( 'yes' !== get_option( 'bpm_enable_invoices', 'no' ) || ! is_array( $actions ) ) {
		return $actions;
	}

	$actions['bpm_bulk_print_slip']    = __( 'Print 80mm Slips', 'bangladeshi-payments-mobile' );
	$actions['bpm_bulk_print_invoice'] = __( 'Print A4 Invoices', 'bangladeshi-payments-mobile' );

	return $actions;
}

add_filter( 'handle_bulk_actions-woocommerce_page_wc-orders', 'bpm_handle_order_print_bulk_actions', 10, 3 );
add_filter( 'handle_bulk_actions-edit-shop_order', 'bpm_handle_order_print_bulk_actions', 10, 3 );
function bpm_handle_order_print_bulk_actions( $redirect_url, $action, $post_ids ) {
	if ( ! in_array( $action, array( 'bpm_bulk_print_slip', 'bpm_bulk_print_invoice' ), true ) ) {
		return $redirect_url;
	}

	if ( ! current_user_can( 'manage_woocommerce' ) && ! current_user_can( 'manage_options' ) ) {
		return $redirect_url;
	}

	$order_ids = array_values( array_filter( array_map( 'absint', (array) $post_ids ) ) );
	if ( empty( $order_ids ) ) {
		return $redirect_url;
	}

	$doc_type = ( 'bpm_bulk_print_slip' === $action ) ? 'slip' : 'invoice';

	return wp_nonce_url(
		add_query_arg(
			array(
				'bpm_action' => 'print_doc',
				'doc_type'   => $doc_type,
				'order_ids'  => implode( ',', $order_ids ),
			),
			admin_url( 'admin.php' )
		),
		'bpm_print_doc_action',
		'bpm_print_nonce'
	);
}

/**
 * Add Meta Box on Single Edit Order Page (HPOS & CPT Compatible).
 */
add_action( 'add_meta_boxes', 'bpm_register_edit_order_print_metabox' );
function bpm_register_edit_order_print_metabox() {
	if ( 'yes' !== get_option( 'bpm_enable_invoices', 'no' ) || ! function_exists( 'wc_get_page_screen_id' ) ) {
		return;
	}

	$screen = class_exists( '\Automattic\WooCommerce\Utilities\OrderUtil' ) && \Automattic\WooCommerce\Utilities\OrderUtil::custom_orders_table_usage_is_enabled()
		? wc_get_page_screen_id( 'shop-order' )
		: 'shop_order';

	add_meta_box(
		'bpm_order_print_metabox',
		__( 'Print Invoice & Slip', 'bangladeshi-payments-mobile' ),
		'bpm_render_edit_order_print_metabox',
		$screen,
		'side',
		'high'
	);
}

/**
 * Render Meta Box Content with 1-Click Print Actions.
 *
 * @param WP_Post|WC_Order $post_or_order_object Order object or post.
 */
function bpm_render_edit_order_print_metabox( $post_or_order_object ) {
	if ( ! function_exists( 'wc_get_order' ) ) {
		return;
	}

	$order = null;
	if ( $post_or_order_object instanceof WC_Order ) {
		$order = $post_or_order_object;
	} elseif ( is_object( $post_or_order_object ) && isset( $post_or_order_object->ID ) ) {
		$order = wc_get_order( absint( $post_or_order_object->ID ) );
	} elseif ( is_numeric( $post_or_order_object ) ) {
		$order = wc_get_order( absint( $post_or_order_object ) );
	}

	if ( ! is_a( $order, 'WC_Order' ) ) {
		return;
	}

	$order_id    = absint( $order->get_id() );
	$invoice_url = wp_nonce_url(
		add_query_arg(
			array(
				'bpm_action' => 'print_doc',
				'doc_type'   => 'invoice',
				'order_id'   => $order_id,
			),
			admin_url( 'admin.php' )
		),
		'bpm_print_doc_action',
		'bpm_print_nonce'
	);

	$slip_url = wp_nonce_url(
		add_query_arg(
			array(
				'bpm_action' => 'print_doc',
				'doc_type'   => 'slip',
				'order_id'   => $order_id,
			),
			admin_url( 'admin.php' )
		),
		'bpm_print_doc_action',
		'bpm_print_nonce'
	);

	$method_slug = sanitize_key( (string) $order->get_payment_method() );
	$trx_id      = (string) $order->get_meta( "_{$method_slug}_transaction_id", true );
	?>
	<div class="bpm-metabox-stack">
		<?php if ( '' !== $trx_id ) : ?>
			<div class="bpm-metabox-trx-chip">
				<strong>TrxID:</strong> <code class="bpm-metabox-trx-code"><?php echo esc_html( $trx_id ); ?></code>
			</div>
		<?php endif; ?>

		<a href="<?php echo esc_url( $slip_url ); ?>" target="_blank" rel="noopener noreferrer" class="button button-primary bpm-metabox-btn-primary">
			<svg class="bpm-metabox-svg" viewBox="0 0 24 24" aria-hidden="true"><polyline points="6 9 6 2 18 2 18 9"></polyline><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"></path><rect x="6" y="14" width="12" height="8"></rect></svg>
			<?php esc_html_e( 'Print 80mm Slip', 'bangladeshi-payments-mobile' ); ?>
		</a>

		<a href="<?php echo esc_url( $invoice_url ); ?>" target="_blank" rel="noopener noreferrer" class="button bpm-metabox-btn-secondary">
			<svg class="bpm-metabox-svg" viewBox="0 0 24 24" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><line x1="16" y1="13" x2="8" y2="13"></line><line x1="16" y1="17" x2="8" y2="17"></line></svg>
			<?php esc_html_e( 'Print A4 Invoice', 'bangladeshi-payments-mobile' ); ?>
		</a>
	</div>
	<?php
}

/**
 * Handle Document Print Engine (A4 & 80mm POS Thermal Slips, Single & Bulk).
 */
add_action( 'admin_init', 'bpm_handle_print_invoice_slip' );
function bpm_handle_print_invoice_slip() {
	if ( ! isset( $_GET['bpm_action'] ) || 'print_doc' !== sanitize_key( wp_unslash( $_GET['bpm_action'] ) ) ) {
		return;
	}

	if ( ! current_user_can( 'manage_woocommerce' ) && ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You do not have permission to print this.', 'bangladeshi-payments-mobile' ) );
	}

	check_admin_referer( 'bpm_print_doc_action', 'bpm_print_nonce' );

	if ( ! function_exists( 'wc_get_order' ) ) {
		wp_die( esc_html__( 'WooCommerce is not active.', 'bangladeshi-payments-mobile' ) );
	}

	$raw_type = isset( $_GET['doc_type'] ) ? sanitize_key( wp_unslash( $_GET['doc_type'] ) ) : 'invoice';
	$doc_type = ( 'slip' === $raw_type ) ? 'slip' : 'invoice';

	$order_ids = array();
	if ( isset( $_GET['order_ids'] ) && '' !== trim( (string) $_GET['order_ids'] ) ) {
		$parts     = explode( ',', sanitize_text_field( wp_unslash( $_GET['order_ids'] ) ) );
		$order_ids = array_values( array_unique( array_filter( array_map( 'absint', $parts ) ) ) );
	} elseif ( isset( $_GET['order_id'] ) ) {
		$single_id = absint( wp_unslash( $_GET['order_id'] ) );
		if ( $single_id > 0 ) {
			$order_ids = array( $single_id );
		}
	}

	$orders = array();
	foreach ( $order_ids as $oid ) {
		$ord = wc_get_order( $oid );
		if ( is_a( $ord, 'WC_Order' ) ) {
			$orders[] = $ord;
		}
	}

	if ( empty( $orders ) ) {
		wp_die( esc_html__( 'Order not found.', 'bangladeshi-payments-mobile' ) );
	}

	$store_info         = bpm_get_store_core_data();
	$shop_name          = (string) $store_info['name'];
	$shop_phone         = (string) $store_info['phone'];
	$shop_address       = (string) $store_info['address'];
	$shop_logo          = (string) $store_info['logo'];
	$footer_note        = (string) get_option( 'bpm_invoice_footer_note', '' );
	$slip_format        = get_option( 'bpm_slip_format', '80mm' );
	$show_trx_details   = ( 'yes' === get_option( 'bpm_invoice_show_trx_details', 'no' ) );
	$show_barcode       = ( 'yes' === get_option( 'bpm_invoice_show_barcode', 'no' ) );
	$show_signature     = ( 'yes' === get_option( 'bpm_invoice_show_signature', 'no' ) );
	$show_customer_note = ( 'yes' === get_option( 'bpm_invoice_show_customer_note', 'yes' ) );
	$auto_print         = ( 'yes' === get_option( 'bpm_invoice_autoprint', 'no' ) );

	$use_thermal = ( 'slip' === $doc_type && 'a4' !== $slip_format );
	$doc_title   = ( count( $orders ) > 1 )
		? ( $use_thermal ? 'Slips-Bulk' : 'Invoices-Bulk' )
		: ( ( $use_thermal ? 'Slip-#' : 'Invoice-#' ) . $orders[0]->get_order_number() );
	?>
	<!DOCTYPE html>
	<html lang="bn">
	<head>
		<meta charset="UTF-8">
		<title><?php echo esc_html( $doc_title ); ?></title>
		<style>
			* {
				box-sizing: border-box;
			}

			body {
				font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Hind Siliguri", "Arial", sans-serif;
				margin: 0;
				color: #0f172a;
				background: #f8fafc;
				-webkit-font-smoothing: antialiased;
			}

			@media print {
				body {
					background: #ffffff !important;
				}
				.bpm-no-print {
					display: none !important;
				}
				.bpm-page-break {
					page-break-after: always;
					break-after: page;
				}
				.bpm-page-break:last-child {
					page-break-after: auto;
					break-after: auto;
				}
				.bpm-a4-canvas {
					margin: 0 !important;
					border: none !important;
					box-shadow: none !important;
					padding: 0 !important;
					max-width: 100% !important;
				}
				.bpm-pos-canvas {
					margin: 0 auto !important;
					border: none !important;
					box-shadow: none !important;
					padding: 2px !important;
					width: 80mm !important;
					max-width: 100% !important;
				}
			}

			.bpm-no-print {
				background: #0f172a;
				color: #ffffff;
				padding: 12px 24px;
				display: flex;
				align-items: center;
				justify-content: space-between;
				position: sticky;
				top: 0;
				z-index: 999;
				box-shadow: 0 2px 10px rgba(0, 0, 0, 0.15);
			}

			.bpm-no-print-title {
				font-weight: 600;
				font-size: 13px;
			}

			.bpm-btn-print {
				background: #2563eb;
				color: #ffffff;
				border: none;
				padding: 8px 18px;
				border-radius: 6px;
				font-weight: 700;
				font-size: 13px;
				cursor: pointer;
				display: inline-flex;
				align-items: center;
				gap: 6px;
				transition: background 0.15s ease;
			}

			.bpm-btn-print:hover {
				background: #1d4ed8;
			}

			.bpm-print-btn-svg {
				width: 15px;
				height: 15px;
				fill: none;
				stroke: currentColor;
				stroke-width: 2.5;
				stroke-linecap: round;
				stroke-linejoin: round;
			}

			.bpm-a4-canvas {
				max-width: 820px;
				margin: 30px auto;
				background: #ffffff;
				padding: 45px 50px;
				border: 1px solid #e2e8f0;
				border-radius: 12px;
				box-shadow: 0 4px 18px rgba(15, 23, 42, 0.04);
			}

			.bpm-a4-header {
				display: flex;
				justify-content: space-between;
				align-items: flex-start;
				border-bottom: 2px solid #0f172a;
				padding-bottom: 20px;
				margin-bottom: 24px;
				gap: 20px;
			}

			.bpm-a4-logo {
				max-height: 52px;
				max-width: 180px;
				object-fit: contain;
				margin-bottom: 8px;
			}

			.bpm-a4-brand {
				margin: 0;
				font-size: 22px;
				font-weight: 800;
				color: #0f172a;
				text-transform: uppercase;
				letter-spacing: -0.3px;
			}

			.bpm-a4-subtext {
				font-size: 13px;
				color: #64748b;
				line-height: 1.4;
			}

			.bpm-a4-header-right {
				text-align: right;
				flex-shrink: 0;
			}

			.bpm-a4-title {
				margin: 0;
				font-size: 24px;
				color: #0f172a;
				text-transform: uppercase;
				letter-spacing: -0.3px;
			}

			.bpm-a4-order-id {
				font-size: 15px;
				font-weight: 700;
				color: #2563eb;
				display: block;
				margin-top: 3px;
			}

			.bpm-a4-date {
				font-size: 12px;
				color: #64748b;
				display: block;
				margin-top: 2px;
			}

			.bpm-a4-meta-row {
				display: flex;
				justify-content: space-between;
				align-items: flex-start;
				margin-bottom: 26px;
				gap: 24px;
			}

			.bpm-a4-section-label {
				font-size: 11px;
				text-transform: uppercase;
				color: #64748b;
				letter-spacing: 0.5px;
				display: block;
			}

			.bpm-a4-cust-box {
				font-size: 13.5px;
				margin-top: 6px;
				line-height: 1.45;
			}

			.bpm-a4-cust-name {
				color: #0f172a;
				font-size: 15px;
				display: block;
			}

			.bpm-a4-payment-box {
				font-size: 13px;
				margin-top: 6px;
				line-height: 1.5;
			}

			.bpm-a4-trx-code {
				font-weight: 700;
				color: #2563eb;
			}

			.bpm-a4-table {
				width: 100%;
				border-collapse: collapse;
				margin: 20px 0;
			}

			.bpm-a4-table th {
				background: #f8fafc;
				padding: 10px 12px;
				text-align: left;
				font-size: 11px;
				font-weight: 700;
				text-transform: uppercase;
				color: #475569;
				border-bottom: 1px solid #e2e8f0;
				border-top: 1px solid #e2e8f0;
			}

			.bpm-a4-table td {
				padding: 12px;
				border-bottom: 1px solid #f1f5f9;
				color: #1e293b;
				font-size: 13px;
			}

			.bpm-a4-td-center {
				text-align: center;
			}

			.bpm-a4-td-right {
				text-align: right;
			}

			.bpm-a4-total-label {
				text-align: right;
				font-weight: 700;
				padding-top: 8px;
				color: #475569;
			}

			.bpm-a4-total-val {
				text-align: right;
				font-weight: 700;
				padding-top: 8px;
			}

			.bpm-a4-grand-total {
				font-size: 16px;
				font-weight: 800;
				border-top: 2px solid #0f172a;
				padding-top: 10px;
			}

			.bpm-a4-grand-total-val {
				font-size: 16px;
				font-weight: 800;
				color: #2563eb;
				border-top: 2px solid #0f172a;
				padding-top: 10px;
			}

			.bpm-a4-barcode-wrap {
				text-align: center;
				margin: 24px 0 10px;
			}

			.bpm-a4-sig-wrap {
				display: flex;
				justify-content: space-between;
				margin-top: 40px;
				padding-top: 10px;
			}

			.bpm-a4-sig-col {
				border-top: 1px solid #94a3b8;
				width: 200px;
				text-align: center;
				padding-top: 6px;
				font-size: 12px;
				color: #64748b;
				font-weight: 600;
			}

			.bpm-a4-note-box {
				background: #fffbeb;
				border: 1px solid #fde68a;
				border-radius: 8px;
				padding: 10px 14px;
				margin-top: 14px;
				font-size: 12.5px;
				color: #78350f;
			}

			.bpm-a4-footer-note {
				background: #f8fafc;
				border: 1px dashed #cbd5e1;
				border-radius: 8px;
				padding: 14px;
				margin-top: 20px;
				text-align: center;
				font-size: 12px;
				color: #475569;
				line-height: 1.45;
			}

			.bpm-pos-canvas {
				margin: 25px auto;
				background: #ffffff;
				padding: 18px 16px;
				border: 1px dashed #94a3b8;
				box-shadow: 0 4px 14px rgba(15, 23, 42, 0.03);
				font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
				width: 320px;
				font-size: 11.5px;
			}

			.bpm-pos-header {
				text-align: center;
				border-bottom: 1px dashed #0f172a;
				padding-bottom: 8px;
				margin-bottom: 10px;
			}

			.bpm-pos-logo {
				max-height: 42px;
				max-width: 120px;
				object-fit: contain;
				margin-bottom: 4px;
			}

			.bpm-pos-brand {
				font-size: 14px;
				text-transform: uppercase;
				display: block;
				font-weight: 800;
			}

			.bpm-pos-hotline {
				font-size: 11px;
				display: block;
				margin-top: 2px;
			}

			.bpm-pos-info {
				margin-bottom: 10px;
				line-height: 1.4;
			}

			.bpm-pos-info-row {
				display: flex;
				justify-content: space-between;
				align-items: center;
			}

			.bpm-pos-ship-box {
				margin-top: 6px;
				line-height: 1.4;
			}

			.bpm-pos-table {
				width: 100%;
				border-collapse: collapse;
				border-top: 1px dashed #0f172a;
				border-bottom: 1px dashed #0f172a;
				margin-bottom: 8px;
			}

			.bpm-pos-table th {
				padding: 5px 0;
			}

			.bpm-pos-table td {
				padding: 5px 0;
			}

			.bpm-pos-totals {
				line-height: 1.4;
				margin-bottom: 8px;
			}

			.bpm-pos-totals-row {
				display: flex;
				justify-content: space-between;
				align-items: center;
			}

			.bpm-pos-amount-due {
				display: flex;
				justify-content: space-between;
				align-items: center;
				margin-top: 8px;
				padding: 6px 8px;
				background: #0f172a;
				color: #ffffff;
				border-radius: 4px;
				font-size: 12px;
			}

			.bpm-pos-barcode-wrap {
				text-align: center;
				margin: 10px 0;
				padding: 6px 0;
				border-top: 1px dashed #cbd5e1;
			}

			.bpm-pos-sig-wrap {
				display: flex;
				justify-content: space-between;
				margin-top: 20px;
				padding-top: 15px;
				border-top: 1px dashed #94a3b8;
				font-size: 9.5px;
			}

			.bpm-pos-sig-col {
				border-top: 1px solid #0f172a;
				width: 45%;
				text-align: center;
				padding-top: 4px;
				font-weight: 600;
			}

			.bpm-pos-footer-note {
				text-align: center;
				font-size: 10px;
				margin: 8px 0 0;
				color: #475569;
				line-height: 1.4;
			}

			.bpm-badge-paid {
				background: #ecfdf5;
				color: #047857;
				border: 1px solid #a7f3d0;
				padding: 2px 7px;
				border-radius: 4px;
				font-weight: 700;
				font-size: 10px;
				display: inline-block;
			}

			.bpm-badge-due {
				background: #fef2f2;
				color: #b91c1c;
				border: 1px solid #fecaca;
				padding: 2px 7px;
				border-radius: 4px;
				font-weight: 700;
				font-size: 10px;
				display: inline-block;
			}
		</style>
	</head>
	<body>
		<div class="bpm-no-print">
			<span class="bpm-no-print-title">
				<?php echo esc_html( $shop_name ); ?> &bull;
				<?php echo $use_thermal ? esc_html__( '80mm Slip', 'bangladeshi-payments-mobile' ) : esc_html__( 'Invoice', 'bangladeshi-payments-mobile' ); ?>
				<?php if ( count( $orders ) > 1 ) : ?>
					(<?php echo esc_html( count( $orders ) ); ?>)
				<?php endif; ?>
			</span>
			<button type="button" class="bpm-btn-print" id="bpm_trigger_print_btn">
				<svg class="bpm-print-btn-svg" viewBox="0 0 24 24" aria-hidden="true"><polyline points="6 9 6 2 18 2 18 9"></polyline><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"></path><rect x="6" y="14" width="12" height="8"></rect></svg>
				<span><?php esc_html_e( 'Print (প্রিন্ট করুন)', 'bangladeshi-payments-mobile' ); ?></span>
			</button>
		</div>

		<?php foreach ( $orders as $order ) : ?>
			<?php
			$order_number  = (string) $order->get_order_number();
			$method_slug   = sanitize_key( (string) $order->get_payment_method() );
			$method_title  = (string) $order->get_payment_method_title();
			$trx_id        = (string) $order->get_meta( "_{$method_slug}_transaction_id", true );
			$payer_phone   = (string) $order->get_meta( "_{$method_slug}_phone", true );
			$breakdown     = bpm_get_order_payment_breakdown( $order );
			$created       = $order->get_date_created();
			$customer_note = (string) $order->get_customer_note();
			$discount_tot  = (float) $order->get_discount_total();
			$tax_tot       = (float) $order->get_total_tax();
			$fees          = $order->get_fees();

			$ship_name    = trim( $order->get_formatted_shipping_full_name() );
			$ship_addr_1  = (string) $order->get_shipping_address_1();
			$ship_city    = (string) $order->get_shipping_city();
			$ship_post    = (string) $order->get_shipping_postcode();
			$has_shipping = ( '' !== $ship_addr_1 || '' !== $ship_city );
			?>

			<div class="bpm-page-break">
				<?php if ( $use_thermal ) : ?>
					<div class="bpm-pos-canvas">
						<div class="bpm-pos-header">
							<?php if ( '' !== $shop_logo ) : ?>
								<img src="<?php echo esc_url( $shop_logo ); ?>" class="bpm-pos-logo" alt="Logo"><br>
							<?php endif; ?>
							<strong class="bpm-pos-brand"><?php echo esc_html( $shop_name ); ?></strong>
							<?php if ( '' !== $shop_phone ) : ?>
								<span class="bpm-pos-hotline"><?php esc_html_e( 'Phone:', 'bangladeshi-payments-mobile' ); ?> <?php echo esc_html( $shop_phone ); ?></span><br>
							<?php endif; ?>
						</div>

						<div class="bpm-pos-info">
							<div class="bpm-pos-info-row">
								<strong><?php esc_html_e( 'Order:', 'bangladeshi-payments-mobile' ); ?> #<?php echo esc_html( $order_number ); ?></strong>
								<span><?php echo esc_html( $created ? $created->date( 'd/m/Y' ) : '' ); ?></span>
							</div>
							<div class="bpm-pos-ship-box">
								<strong><?php esc_html_e( 'To:', 'bangladeshi-payments-mobile' ); ?></strong><br>
								<?php echo esc_html( $has_shipping && '' !== $ship_name ? $ship_name : $order->get_formatted_billing_full_name() ); ?><br>
								<?php esc_html_e( 'Phone:', 'bangladeshi-payments-mobile' ); ?> <strong><?php echo esc_html( $order->get_billing_phone() ); ?></strong><br>
								<?php echo esc_html( $has_shipping ? $ship_addr_1 : $order->get_billing_address_1() ); ?>, <?php echo esc_html( $has_shipping ? $ship_city : $order->get_billing_city() ); ?>
							</div>
						</div>

						<table class="bpm-pos-table">
							<thead>
								<tr>
									<th style="text-align: left;"><?php esc_html_e( 'Item', 'bangladeshi-payments-mobile' ); ?></th>
									<th style="text-align: center;"><?php esc_html_e( 'Qty', 'bangladeshi-payments-mobile' ); ?></th>
									<th style="text-align: right;"><?php esc_html_e( 'Total', 'bangladeshi-payments-mobile' ); ?></th>
								</tr>
							</thead>
							<tbody>
								<?php foreach ( $order->get_items() as $item ) : ?>
									<tr>
										<td><?php echo esc_html( $item->get_name() ); ?></td>
										<td style="text-align: center;"><?php echo esc_html( $item->get_quantity() ); ?></td>
										<td style="text-align: right;"><?php echo wp_kses_post( wc_price( $item->get_total() ) ); ?></td>
									</tr>
								<?php endforeach; ?>
							</tbody>
						</table>

						<div class="bpm-pos-totals">
							<div class="bpm-pos-totals-row">
								<span><?php esc_html_e( 'Subtotal:', 'bangladeshi-payments-mobile' ); ?></span>
								<span><?php echo wp_kses_post( wc_price( $order->get_subtotal() ) ); ?></span>
							</div>
							<?php if ( $discount_tot > 0 ) : ?>
								<div class="bpm-pos-totals-row">
									<span><?php esc_html_e( 'Discount:', 'bangladeshi-payments-mobile' ); ?></span>
									<span>-<?php echo wp_kses_post( wc_price( $discount_tot ) ); ?></span>
								</div>
							<?php endif; ?>
							<div class="bpm-pos-totals-row">
								<span><?php esc_html_e( 'Delivery:', 'bangladeshi-payments-mobile' ); ?></span>
								<span><?php echo wp_kses_post( wc_price( $order->get_shipping_total() ) ); ?></span>
							</div>
							<?php foreach ( $fees as $fee ) : ?>
								<div class="bpm-pos-totals-row">
									<span><?php echo esc_html( $fee->get_name() ); ?>:</span>
									<span><?php echo wp_kses_post( wc_price( $fee->get_total() ) ); ?></span>
								</div>
							<?php endforeach; ?>
							<?php if ( $tax_tot > 0 ) : ?>
								<div class="bpm-pos-totals-row">
									<span><?php esc_html_e( 'Tax:', 'bangladeshi-payments-mobile' ); ?></span>
									<span><?php echo wp_kses_post( wc_price( $tax_tot ) ); ?></span>
								</div>
							<?php endif; ?>
							<div class="bpm-pos-totals-row" style="font-weight: 700; border-top: 1px dotted #cbd5e1; padding-top: 4px; margin-top: 4px;">
								<span><?php esc_html_e( 'Total:', 'bangladeshi-payments-mobile' ); ?></span>
								<strong><?php echo wp_kses_post( wc_price( $breakdown['total'] ) ); ?></strong>
							</div>

							<?php if ( $show_trx_details ) : ?>
								<div class="bpm-pos-totals-row" style="margin-top: 6px; padding-top: 4px; border-top: 1px dashed #cbd5e1;">
									<span><?php esc_html_e( 'Payment:', 'bangladeshi-payments-mobile' ); ?></span>
									<span><?php echo esc_html( $method_title ); ?></span>
								</div>
								<?php if ( '' !== $trx_id ) : ?>
									<div class="bpm-pos-totals-row">
										<span>TrxID:</span>
										<strong><?php echo esc_html( $trx_id ); ?></strong>
									</div>
								<?php endif; ?>
								<?php if ( $breakdown['paid'] > 0 ) : ?>
									<div class="bpm-pos-totals-row">
										<span><?php esc_html_e( 'Paid:', 'bangladeshi-payments-mobile' ); ?></span>
										<strong><?php echo wp_kses_post( wc_price( $breakdown['paid'] ) ); ?></strong>
									</div>
								<?php endif; ?>
							<?php endif; ?>

							<div class="bpm-pos-amount-due">
								<span><?php esc_html_e( 'DUE:', 'bangladeshi-payments-mobile' ); ?></span>
								<strong><?php echo $breakdown['is_paid'] ? esc_html__( '৳0.00 (PAID)', 'bangladeshi-payments-mobile' ) : wp_kses_post( wc_price( $breakdown['due'] ) ); ?></strong>
							</div>
						</div>

						<?php if ( $show_customer_note && '' !== trim( $customer_note ) ) : ?>
							<div class="bpm-pos-footer-note">
								<strong><?php esc_html_e( 'Note:', 'bangladeshi-payments-mobile' ); ?></strong> <?php echo esc_html( $customer_note ); ?>
							</div>
						<?php endif; ?>

						<?php if ( $show_barcode ) : ?>
							<div class="bpm-pos-barcode-wrap">
								<?php echo wp_kses( bpm_generate_inline_barcode_svg( $order_number ), bpm_allowed_barcode_svg_tags() ); ?>
							</div>
						<?php endif; ?>

						<?php if ( $show_signature ) : ?>
							<div class="bpm-pos-sig-wrap">
								<div class="bpm-pos-sig-col"><?php esc_html_e( 'Customer Sign', 'bangladeshi-payments-mobile' ); ?></div>
								<div class="bpm-pos-sig-col"><?php esc_html_e( 'Delivery Sign', 'bangladeshi-payments-mobile' ); ?></div>
							</div>
						<?php endif; ?>

						<?php if ( '' !== trim( $footer_note ) ) : ?>
							<p class="bpm-pos-footer-note"><?php echo esc_html( $footer_note ); ?></p>
						<?php endif; ?>
					</div>

				<?php else : ?>
					<div class="bpm-a4-canvas">
						<div class="bpm-a4-header">
							<div>
								<?php if ( '' !== $shop_logo ) : ?>
									<img src="<?php echo esc_url( $shop_logo ); ?>" class="bpm-a4-logo" alt="Logo"><br>
								<?php endif; ?>
								<h2 class="bpm-a4-brand"><?php echo esc_html( $shop_name ); ?></h2>
								<span class="bpm-a4-subtext"><?php echo esc_html( $shop_address ); ?></span><br>
								<?php if ( '' !== $shop_phone ) : ?>
									<span class="bpm-a4-subtext"><?php esc_html_e( 'Phone:', 'bangladeshi-payments-mobile' ); ?> <?php echo esc_html( $shop_phone ); ?></span>
								<?php endif; ?>
							</div>
							<div class="bpm-a4-header-right">
								<h1 class="bpm-a4-title"><?php echo ( 'slip' === $doc_type ) ? esc_html__( 'SLIP', 'bangladeshi-payments-mobile' ) : esc_html__( 'INVOICE', 'bangladeshi-payments-mobile' ); ?></h1>
								<span class="bpm-a4-order-id">#<?php echo esc_html( $order_number ); ?></span>
								<span class="bpm-a4-date"><?php echo esc_html( $created ? $created->date( 'F j, Y' ) : '' ); ?></span>
							</div>
						</div>

						<div class="bpm-a4-meta-row">
							<div>
								<strong class="bpm-a4-section-label"><?php esc_html_e( 'Customer Details:', 'bangladeshi-payments-mobile' ); ?></strong>
								<div class="bpm-a4-cust-box">
									<strong class="bpm-a4-cust-name"><?php echo esc_html( $order->get_formatted_billing_full_name() ); ?></strong>
									<?php echo esc_html( $order->get_billing_address_1() ); ?><br>
									<?php echo esc_html( $order->get_billing_city() ); ?> - <?php echo esc_html( $order->get_billing_postcode() ); ?><br>
									<?php esc_html_e( 'Phone:', 'bangladeshi-payments-mobile' ); ?> <strong><?php echo esc_html( $order->get_billing_phone() ); ?></strong>
									<?php if ( $has_shipping ) : ?>
										<br><span class="bpm-a4-subtext"><?php esc_html_e( 'Ship To:', 'bangladeshi-payments-mobile' ); ?> <?php echo esc_html( $ship_name ); ?>, <?php echo esc_html( $ship_addr_1 ); ?>, <?php echo esc_html( $ship_city ); ?> <?php echo esc_html( $ship_post ); ?></span>
									<?php endif; ?>
								</div>
							</div>

							<?php if ( $show_trx_details ) : ?>
							<div class="bpm-a4-header-right">
								<strong class="bpm-a4-section-label"><?php esc_html_e( 'Payment Info:', 'bangladeshi-payments-mobile' ); ?></strong>
								<div class="bpm-a4-payment-box">
									<?php esc_html_e( 'Method:', 'bangladeshi-payments-mobile' ); ?> <strong><?php echo esc_html( $method_title ); ?></strong><br>
									<?php if ( '' !== $trx_id ) : ?>
										TrxID: <code class="bpm-a4-trx-code"><?php echo esc_html( $trx_id ); ?></code><br>
									<?php endif; ?>
									<?php if ( '' !== $payer_phone ) : ?>
										<?php esc_html_e( 'Sender:', 'bangladeshi-payments-mobile' ); ?> <strong><?php echo esc_html( $payer_phone ); ?></strong><br>
									<?php endif; ?>
									<?php esc_html_e( 'Status:', 'bangladeshi-payments-mobile' ); ?> <span class="<?php echo $breakdown['is_paid'] ? 'bpm-badge-paid' : 'bpm-badge-due'; ?>">
										<?php echo $breakdown['is_paid'] ? esc_html__( 'PAID', 'bangladeshi-payments-mobile' ) : esc_html__( 'COD / DUE', 'bangladeshi-payments-mobile' ); ?>
									</span>
								</div>
							</div>
							<?php endif; ?>
						</div>

						<table class="bpm-a4-table">
							<thead>
								<tr>
									<th><?php esc_html_e( 'Item', 'bangladeshi-payments-mobile' ); ?></th>
									<th style="width: 80px; text-align: center;"><?php esc_html_e( 'Qty', 'bangladeshi-payments-mobile' ); ?></th>
									<th style="width: 120px; text-align: right;"><?php esc_html_e( 'Price', 'bangladeshi-payments-mobile' ); ?></th>
									<th style="width: 120px; text-align: right;"><?php esc_html_e( 'Total', 'bangladeshi-payments-mobile' ); ?></th>
								</tr>
							</thead>
							<tbody>
								<?php foreach ( $order->get_items() as $item ) : ?>
									<tr>
										<td><strong><?php echo esc_html( $item->get_name() ); ?></strong></td>
										<td class="bpm-a4-td-center"><?php echo esc_html( $item->get_quantity() ); ?></td>
										<td class="bpm-a4-td-right"><?php echo wp_kses_post( wc_price( $order->get_item_subtotal( $item ) ) ); ?></td>
										<td class="bpm-a4-td-right"><strong><?php echo wp_kses_post( wc_price( $item->get_total() ) ); ?></strong></td>
									</tr>
								<?php endforeach; ?>
							</tbody>
							<tfoot>
								<tr>
									<td colspan="3" class="bpm-a4-total-label"><?php esc_html_e( 'Subtotal:', 'bangladeshi-payments-mobile' ); ?></td>
									<td class="bpm-a4-total-val"><?php echo wp_kses_post( wc_price( $order->get_subtotal() ) ); ?></td>
								</tr>
								<?php if ( $discount_tot > 0 ) : ?>
									<tr>
										<td colspan="3" class="bpm-a4-total-label"><?php esc_html_e( 'Discount:', 'bangladeshi-payments-mobile' ); ?></td>
										<td class="bpm-a4-total-val">-<?php echo wp_kses_post( wc_price( $discount_tot ) ); ?></td>
									</tr>
								<?php endif; ?>
								<tr>
									<td colspan="3" class="bpm-a4-total-label"><?php esc_html_e( 'Delivery:', 'bangladeshi-payments-mobile' ); ?></td>
									<td class="bpm-a4-total-val"><?php echo wp_kses_post( wc_price( $order->get_shipping_total() ) ); ?></td>
								</tr>
								<?php foreach ( $fees as $fee ) : ?>
									<tr>
										<td colspan="3" class="bpm-a4-total-label"><?php echo esc_html( $fee->get_name() ); ?>:</td>
										<td class="bpm-a4-total-val"><?php echo wp_kses_post( wc_price( $fee->get_total() ) ); ?></td>
									</tr>
								<?php endforeach; ?>
								<?php if ( $tax_tot > 0 ) : ?>
									<tr>
										<td colspan="3" class="bpm-a4-total-label"><?php esc_html_e( 'Tax:', 'bangladeshi-payments-mobile' ); ?></td>
										<td class="bpm-a4-total-val"><?php echo wp_kses_post( wc_price( $tax_tot ) ); ?></td>
									</tr>
								<?php endif; ?>
								<tr>
									<td colspan="3" class="bpm-a4-grand-total bpm-a4-total-label"><?php esc_html_e( 'Total:', 'bangladeshi-payments-mobile' ); ?></td>
									<td class="bpm-a4-grand-total bpm-a4-grand-total-val"><?php echo wp_kses_post( wc_price( $breakdown['total'] ) ); ?></td>
								</tr>
								<?php if ( ! $breakdown['is_paid'] ) : ?>
									<tr>
										<td colspan="3" class="bpm-a4-total-label"><?php esc_html_e( 'Paid / Advance:', 'bangladeshi-payments-mobile' ); ?></td>
										<td class="bpm-a4-total-val"><?php echo wp_kses_post( wc_price( $breakdown['paid'] ) ); ?></td>
									</tr>
									<tr>
										<td colspan="3" class="bpm-a4-total-label"><?php esc_html_e( 'Due Amount:', 'bangladeshi-payments-mobile' ); ?></td>
										<td class="bpm-a4-total-val"><?php echo wp_kses_post( wc_price( $breakdown['due'] ) ); ?></td>
									</tr>
								<?php endif; ?>
							</tfoot>
						</table>

						<?php if ( $show_customer_note && '' !== trim( $customer_note ) ) : ?>
							<div class="bpm-a4-note-box">
								<strong><?php esc_html_e( 'Customer Note:', 'bangladeshi-payments-mobile' ); ?></strong> <?php echo esc_html( $customer_note ); ?>
							</div>
						<?php endif; ?>

						<?php if ( $show_barcode ) : ?>
							<div class="bpm-a4-barcode-wrap">
								<?php echo wp_kses( bpm_generate_inline_barcode_svg( $order_number ), bpm_allowed_barcode_svg_tags() ); ?>
							</div>
						<?php endif; ?>

						<?php if ( $show_signature ) : ?>
							<div class="bpm-a4-sig-wrap">
								<div class="bpm-a4-sig-col"><?php esc_html_e( 'Customer Sign', 'bangladeshi-payments-mobile' ); ?></div>
								<div class="bpm-a4-sig-col"><?php esc_html_e( 'Authorized Sign', 'bangladeshi-payments-mobile' ); ?></div>
							</div>
						<?php endif; ?>

						<?php if ( '' !== trim( $footer_note ) ) : ?>
							<div class="bpm-a4-footer-note">
								<?php echo esc_html( $footer_note ); ?>
							</div>
						<?php endif; ?>
					</div>
				<?php endif; ?>
			</div>
		<?php endforeach; ?>

		<script>
		document.addEventListener('DOMContentLoaded', function() {
			var btn = document.getElementById('bpm_trigger_print_btn');
			if (btn) {
				btn.addEventListener('click', function() {
					window.print();
				});
			}
			<?php if ( $auto_print ) : ?>
			setTimeout(function() {
				window.print();
			}, 150);
			<?php endif; ?>
		});
		</script>
	</body>
	</html>
	<?php
	exit;
}