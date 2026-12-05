<?php
/**
 * WhatsApp Quick Order, Floating Live Chat & Tools Settings Tab.
 *
 * @package Bangladeshi_Payments_Mobile
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Default formatted WhatsApp quick order message template.
 *
 * @return string
 */
function bpm_get_default_whatsapp_order_template() {
	return "🛒 *নতুন অর্ডারের অনুরোধ*\n"
		. "━━━━━━━━━━━━━━\n"
		. "📦 *প্রোডাক্ট:* {product_name}\n"
		. "💰 *দাম:* {product_price}\n"
		. "🔗 *লিঙ্ক:* {product_url}\n"
		. "━━━━━━━━━━━━━━\n"
		. "📝 *কাস্টমারের তথ্য:*\n"
		. "👤 নাম:\n"
		. "📍 ঠিকানা:\n"
		. "📞 মোবাইল:";
}

/**
 * Normalize Bangladeshi mobile number digits for WhatsApp.
 *
 * @param string $raw_number Raw input number.
 * @return string
 */
function bpm_normalize_whatsapp_number( $raw_number ) {
	$digits = preg_replace( '/[^0-9]/', '', (string) $raw_number );
	if ( '' === $digits ) {
		return '';
	}

	if ( 0 !== strpos( $digits, '880' ) ) {
		$digits = '880' . ltrim( $digits, '0' );
	}

	return $digits;
}

/**
 * Handle form save for WhatsApp & Tools settings tab.
 *
 * @return array|null Notice array if an action occurred.
 */
function bpm_save_whatsapp_settings() {
	if ( ! isset( $_POST['bpm_whatsapp_settings_nonce'] ) ) {
		return null;
	}

	if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['bpm_whatsapp_settings_nonce'] ) ), 'bpm_save_whatsapp_settings_action' ) ) {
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

	// 1. WhatsApp Main Business Number.
	$raw_wa_number   = isset( $_POST['bpm_whatsapp_number'] ) ? sanitize_text_field( wp_unslash( $_POST['bpm_whatsapp_number'] ) ) : '';
	$whatsapp_number = bpm_normalize_whatsapp_number( $raw_wa_number );

	// 2. Direct Product Order Button, Add to Cart Visibility & Custom Styles.
	$enable_direct_order = isset( $_POST['bpm_enable_whatsapp_direct_order'] ) ? 'yes' : 'no';
	$hide_add_to_cart    = isset( $_POST['bpm_hide_add_to_cart_btn'] ) ? 'yes' : 'no';
	$show_on_single      = isset( $_POST['bpm_whatsapp_show_on_single'] ) ? 'yes' : 'no';
	$show_on_archive     = isset( $_POST['bpm_whatsapp_show_on_archive'] ) ? 'yes' : 'no';
	$direct_order_label  = isset( $_POST['bpm_whatsapp_direct_order_label'] ) ? sanitize_text_field( wp_unslash( $_POST['bpm_whatsapp_direct_order_label'] ) ) : '';

	$raw_direct_msg   = isset( $_POST['bpm_whatsapp_direct_order_msg'] ) ? wp_unslash( $_POST['bpm_whatsapp_direct_order_msg'] ) : '';
	$direct_order_msg = sanitize_textarea_field( str_replace( array( "\r\n", "\r" ), "\n", $raw_direct_msg ) );

	$btn_bg_color    = isset( $_POST['bpm_whatsapp_btn_bg'] ) ? sanitize_hex_color( wp_unslash( $_POST['bpm_whatsapp_btn_bg'] ) ) : '#25D366';
	$btn_hover_color = isset( $_POST['bpm_whatsapp_btn_hover'] ) ? sanitize_hex_color( wp_unslash( $_POST['bpm_whatsapp_btn_hover'] ) ) : '#1ebd5a';
	$btn_text_color  = isset( $_POST['bpm_whatsapp_btn_text_color'] ) ? sanitize_hex_color( wp_unslash( $_POST['bpm_whatsapp_btn_text_color'] ) ) : '#ffffff';
	$btn_radius      = isset( $_POST['bpm_whatsapp_btn_radius'] ) ? min( 40, absint( wp_unslash( $_POST['bpm_whatsapp_btn_radius'] ) ) ) : 8;
	$btn_font_size   = isset( $_POST['bpm_whatsapp_btn_font_size'] ) ? max( 10, min( 28, absint( wp_unslash( $_POST['bpm_whatsapp_btn_font_size'] ) ) ) ) : 14;
	$btn_padding_y   = isset( $_POST['bpm_whatsapp_btn_padding_y'] ) ? max( 4, min( 30, absint( wp_unslash( $_POST['bpm_whatsapp_btn_padding_y'] ) ) ) ) : 12;

	// 3. Floating Live Chat Widget.
	$enable_chat_widget = isset( $_POST['bpm_enable_whatsapp_chat_widget'] ) ? 'yes' : 'no';
	$raw_chat_number    = isset( $_POST['bpm_whatsapp_chat_widget_number'] ) ? sanitize_text_field( wp_unslash( $_POST['bpm_whatsapp_chat_widget_number'] ) ) : '';
	$chat_widget_number = bpm_normalize_whatsapp_number( $raw_chat_number );

	$raw_chat_msg    = isset( $_POST['bpm_whatsapp_chat_widget_msg'] ) ? wp_unslash( $_POST['bpm_whatsapp_chat_widget_msg'] ) : '';
	$chat_widget_msg = sanitize_textarea_field( str_replace( array( "\r\n", "\r" ), "\n", $raw_chat_msg ) );

	$raw_pos       = isset( $_POST['bpm_whatsapp_chat_position'] ) ? sanitize_key( wp_unslash( $_POST['bpm_whatsapp_chat_position'] ) ) : 'right';
	$chat_position = in_array( $raw_pos, array( 'left', 'right' ), true ) ? $raw_pos : 'right';

	$raw_device       = isset( $_POST['bpm_whatsapp_chat_device_view'] ) ? sanitize_key( wp_unslash( $_POST['bpm_whatsapp_chat_device_view'] ) ) : 'all';
	$chat_device_view = in_array( $raw_device, array( 'all', 'mobile_only', 'desktop_only' ), true ) ? $raw_device : 'all';

	// 4. Auto Cancel Timer.
	$enable_autocancel = isset( $_POST['bpm_enable_unpaid_autocancel'] ) ? 'yes' : 'no';
	$cancel_hours      = isset( $_POST['bpm_unpaid_autocancel_hours'] ) ? max( 1, min( 168, absint( wp_unslash( $_POST['bpm_unpaid_autocancel_hours'] ) ) ) ) : 12;

	update_option( 'bpm_whatsapp_number', $whatsapp_number );

	update_option( 'bpm_enable_whatsapp_direct_order', $enable_direct_order );
	update_option( 'bpm_hide_add_to_cart_btn', $hide_add_to_cart );
	update_option( 'bpm_whatsapp_show_on_single', $show_on_single );
	update_option( 'bpm_whatsapp_show_on_archive', $show_on_archive );
	update_option( 'bpm_whatsapp_direct_order_label', $direct_order_label );
	update_option( 'bpm_whatsapp_direct_order_msg', $direct_order_msg );

	update_option( 'bpm_whatsapp_btn_bg', $btn_bg_color ? $btn_bg_color : '#25D366' );
	update_option( 'bpm_whatsapp_btn_hover', $btn_hover_color ? $btn_hover_color : '#1ebd5a' );
	update_option( 'bpm_whatsapp_btn_text_color', $btn_text_color ? $btn_text_color : '#ffffff' );
	update_option( 'bpm_whatsapp_btn_radius', $btn_radius );
	update_option( 'bpm_whatsapp_btn_font_size', $btn_font_size );
	update_option( 'bpm_whatsapp_btn_padding_y', $btn_padding_y );

	update_option( 'bpm_enable_whatsapp_chat_widget', $enable_chat_widget );
	update_option( 'bpm_whatsapp_chat_widget_number', $chat_widget_number );
	update_option( 'bpm_whatsapp_chat_widget_msg', $chat_widget_msg );
	update_option( 'bpm_whatsapp_chat_position', $chat_position );
	update_option( 'bpm_whatsapp_chat_device_view', $chat_device_view );

	update_option( 'bpm_enable_unpaid_autocancel', $enable_autocancel );
	update_option( 'bpm_unpaid_autocancel_hours', $cancel_hours );

	return array(
		'type'    => 'success',
		'title'   => __( 'Saved (সেভ হয়েছে)', 'bangladeshi-payments-mobile' ),
		'message' => __( 'Your WhatsApp, button, and order timer settings are saved.', 'bangladeshi-payments-mobile' ),
	);
}

/**
 * Render the WhatsApp & Tools Settings Tab.
 */
function bpm_render_whatsapp_settings_tab() {
	$save_notice = bpm_save_whatsapp_settings();

	$whatsapp_number = get_option( 'bpm_whatsapp_number', '' );

	$enable_direct_order = get_option( 'bpm_enable_whatsapp_direct_order', 'no' );
	$hide_add_to_cart    = get_option( 'bpm_hide_add_to_cart_btn', 'no' );
	$show_on_single      = get_option( 'bpm_whatsapp_show_on_single', 'no' );
	$show_on_archive     = get_option( 'bpm_whatsapp_show_on_archive', 'no' );
	$direct_order_label  = get_option( 'bpm_whatsapp_direct_order_label', __( 'হোয়াটসঅ্যাপে সরাসরি অর্ডার করুন', 'bangladeshi-payments-mobile' ) );
	$direct_order_msg    = get_option( 'bpm_whatsapp_direct_order_msg', bpm_get_default_whatsapp_order_template() );

	$btn_bg_color    = get_option( 'bpm_whatsapp_btn_bg', '#25D366' );
	$btn_hover_color = get_option( 'bpm_whatsapp_btn_hover', '#1ebd5a' );
	$btn_text_color  = get_option( 'bpm_whatsapp_btn_text_color', '#ffffff' );
	$btn_radius      = absint( get_option( 'bpm_whatsapp_btn_radius', 8 ) );
	$btn_font_size   = absint( get_option( 'bpm_whatsapp_btn_font_size', 14 ) );
	$btn_padding_y   = absint( get_option( 'bpm_whatsapp_btn_padding_y', 12 ) );

	$enable_chat_widget = get_option( 'bpm_enable_whatsapp_chat_widget', 'no' );
	$chat_widget_number = get_option( 'bpm_whatsapp_chat_widget_number', '' );
	$chat_widget_msg    = get_option( 'bpm_whatsapp_chat_widget_msg', __( 'হ্যালো, অর্ডার বা পেমেন্ট সম্পর্কে জানতে চাই।', 'bangladeshi-payments-mobile' ) );
	$chat_position      = get_option( 'bpm_whatsapp_chat_position', 'right' );
	$device_view        = get_option( 'bpm_whatsapp_chat_device_view', 'all' );

	$enable_autocancel = get_option( 'bpm_enable_unpaid_autocancel', 'no' );
	$cancel_hours      = absint( get_option( 'bpm_unpaid_autocancel_hours', 12 ) );

	$display_wa_number   = preg_replace( '/^880/', '', (string) $whatsapp_number );
	$display_chat_number = preg_replace( '/^880/', '', (string) $chat_widget_number );
	?>

	<div class="bpm-tools-shell">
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
					<button type="button" class="bpm-toast-close" id="bpm_close_toast_btn" aria-label="<?php esc_attr_e( 'Close', 'bangladeshi-payments-mobile' ); ?>">
						<svg viewBox="0 0 24 24"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
					</button>
				</div>
			</div>
		<?php endif; ?>

		<form method="POST">
			<?php wp_nonce_field( 'bpm_save_whatsapp_settings_action', 'bpm_whatsapp_settings_nonce' ); ?>

			<div class="bpm-settings-2col">
				<!-- Left Column: WhatsApp Number & Order Button -->
				<div>
					<!-- Section 1: WhatsApp Number -->
					<div class="bpm-setting-card">
						<div class="bpm-card-header">
							<div class="bpm-icon-badge bpm-icon-emerald">
								<svg class="bpm-header-svg" viewBox="0 0 24 24">
									<path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"></path>
								</svg>
							</div>
							<div>
								<h2><?php esc_html_e( '1. WhatsApp Number (হোয়াটসঅ্যাপ নম্বর)', 'bangladeshi-payments-mobile' ); ?></h2>
								<p><?php esc_html_e( 'Your WhatsApp number for direct orders and chat.', 'bangladeshi-payments-mobile' ); ?></p>
							</div>
						</div>

						<div class="bpm-form-group bpm-form-group-reset">
							<label class="bpm-label" for="bpm_whatsapp_number"><?php esc_html_e( 'WhatsApp Mobile Number', 'bangladeshi-payments-mobile' ); ?></label>
							<div class="bpm-prefix-box">
								<span>+880</span>
								<input
									type="text"
									name="bpm_whatsapp_number"
									id="bpm_whatsapp_number"
									value="<?php echo esc_attr( $display_wa_number ); ?>"
									placeholder="1700000000"
								>
							</div>
							<p class="bpm-desc"><?php esc_html_e( 'Enter 10 digits without 0 (example: 1700000000).', 'bangladeshi-payments-mobile' ); ?></p>
						</div>
					</div>

					<!-- Section 2: WhatsApp Order Button & Add to Cart Visibility -->
					<div class="bpm-setting-card">
						<div class="bpm-card-header">
							<div class="bpm-icon-badge bpm-icon-blue">
								<svg class="bpm-header-svg" viewBox="0 0 24 24">
									<circle cx="9" cy="21" r="1"></circle>
									<circle cx="20" cy="21" r="1"></circle>
									<path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"></path>
								</svg>
							</div>
							<div>
								<h2><?php esc_html_e( '2. WhatsApp Order Button & Cart Button', 'bangladeshi-payments-mobile' ); ?></h2>
								<p><?php esc_html_e( 'Control WhatsApp quick order button and Add to Cart visibility.', 'bangladeshi-payments-mobile' ); ?></p>
							</div>
						</div>

						<!-- Hide Add to Cart Switch -->
						<div class="bpm-toggle-row">
							<div>
								<strong class="bpm-toggle-title"><?php esc_html_e( 'Hide Add to Cart Button (অ্যাড টু কার্ট বাটন লুকান)', 'bangladeshi-payments-mobile' ); ?></strong>
								<p class="bpm-desc"><?php esc_html_e( 'Hide the default Add to Cart button on product and shop pages.', 'bangladeshi-payments-mobile' ); ?></p>
							</div>
							<label class="bpm-switch">
								<input type="checkbox" class="bpm-blue-switch" name="bpm_hide_add_to_cart_btn" value="yes" <?php checked( 'yes', $hide_add_to_cart ); ?>>
								<span class="bpm-slider"></span>
							</label>
						</div>

						<!-- Enable WhatsApp Order Button Switch -->
						<div class="bpm-toggle-row">
							<div>
								<strong class="bpm-toggle-title"><?php esc_html_e( 'Turn On WhatsApp Order Button', 'bangladeshi-payments-mobile' ); ?></strong>
								<p class="bpm-desc"><?php esc_html_e( 'Show a WhatsApp order button on products.', 'bangladeshi-payments-mobile' ); ?></p>
							</div>
							<label class="bpm-switch">
								<input type="checkbox" id="bpm_direct_order_toggle" class="bpm-blue-switch" name="bpm_enable_whatsapp_direct_order" value="yes" <?php checked( 'yes', $enable_direct_order ); ?>>
								<span class="bpm-slider"></span>
							</label>
						</div>

						<div id="bpm_direct_order_wrap" class="bpm-collapsible-box <?php echo 'yes' === $enable_direct_order ? '' : 'is-hidden'; ?>">
							<!-- Button Preview -->
							<div class="bpm-preview-pane">
								<span class="bpm-nested-heading" style="margin-bottom: 12px;"><?php esc_html_e( 'Button Preview (বাটন কেমন দেখাবে)', 'bangladeshi-payments-mobile' ); ?></span>
								<div
									id="bpm_button_live_preview"
									class="bpm-preview-btn-mock"
									style="background-color: <?php echo esc_attr( $btn_bg_color ); ?>; color: <?php echo esc_attr( $btn_text_color ); ?>; border-radius: <?php echo esc_attr( $btn_radius ); ?>px; font-size: <?php echo esc_attr( $btn_font_size ); ?>px; padding: <?php echo esc_attr( $btn_padding_y ); ?>px 20px;"
								>
									<svg style="width: 18px; height: 18px; fill: currentColor; flex-shrink: 0;" viewBox="0 0 448 512">
										<path d="M380.9 97.1C339 55.1 283.2 32 223.9 32c-122.4 0-222 99.6-222 222 0 39.1 10.2 77.3 29.6 111L0 480l117.7-30.9c32.4 17.7 68.9 27 106.1 27h.1c122.3 0 224.1-99.6 224.1-222 0-59.3-25.2-115-67.1-157zm-157 341.6c-33.2 0-65.7-8.9-94-25.7l-6.7-4-69.8 18.3L72 359.2l-4.4-7c-18.5-29.4-28.2-63.3-28.2-98.2 0-101.7 82.8-184.5 184.6-184.5 49.3 0 95.6 19.2 130.4 54.1 34.8 34.9 56.2 81.2 56.1 130.5 0 101.8-84.9 184.6-186.6 184.6zm101.2-138.2c-5.5-2.8-32.8-16.2-37.9-18-5.1-1.9-8.8-2.8-12.5 2.8-3.7 5.6-14.3 18-17.6 21.8-3.2 3.7-6.5 4.2-12 1.4-32.6-16.3-54-29.1-75.5-66-5.7-9.8 5.7-9.1 16.3-30.3 1.8-3.7.9-6.9-.5-9.7-1.4-2.8-12.5-30.1-17.1-41.2-4.5-10.8-9.1-9.3-12.5-9.5-3.2-.2-6.9-.2-10.6-.2-3.7 0-9.7 1.4-14.8 6.9-5.1 5.6-19.4 19-19.4 46.3 0 27.3 19.9 53.7 22.6 57.4 2.8 3.7 39.1 59.7 94.8 83.8 35.2 15.2 49 16.5 66.6 13.9 10.7-16 32.8-13.4 37.4-26.4 4.6-13 4.6-24.1 3.2-26.4-1.3-2.5-5-3.9-10.5-6.6z"/>
									</svg>
									<span id="bpm_preview_text"><?php echo esc_html( $direct_order_label ); ?></span>
								</div>
							</div>

							<!-- Button Style Controls -->
							<div class="bpm-nested-box">
								<span class="bpm-nested-heading"><?php esc_html_e( 'Button Color & Size (বাটনের রঙ ও সাইজ)', 'bangladeshi-payments-mobile' ); ?></span>

								<div class="bpm-style-grid">
									<div class="bpm-form-group">
										<label class="bpm-label" for="bpm_input_bg"><?php esc_html_e( 'Button Color', 'bangladeshi-payments-mobile' ); ?></label>
										<div class="bpm-color-picker-wrap">
											<input type="color" id="bpm_color_bg" value="<?php echo esc_attr( $btn_bg_color ); ?>">
											<input type="text" name="bpm_whatsapp_btn_bg" id="bpm_input_bg" value="<?php echo esc_attr( $btn_bg_color ); ?>">
										</div>
									</div>

									<div class="bpm-form-group">
										<label class="bpm-label" for="bpm_input_hover"><?php esc_html_e( 'Mouse Hover Color', 'bangladeshi-payments-mobile' ); ?></label>
										<div class="bpm-color-picker-wrap">
											<input type="color" id="bpm_color_hover" value="<?php echo esc_attr( $btn_hover_color ); ?>">
											<input type="text" name="bpm_whatsapp_btn_hover" id="bpm_input_hover" value="<?php echo esc_attr( $btn_hover_color ); ?>">
										</div>
									</div>

									<div class="bpm-form-group">
										<label class="bpm-label" for="bpm_input_text"><?php esc_html_e( 'Text Color', 'bangladeshi-payments-mobile' ); ?></label>
										<div class="bpm-color-picker-wrap">
											<input type="color" id="bpm_color_text" value="<?php echo esc_attr( $btn_text_color ); ?>">
											<input type="text" name="bpm_whatsapp_btn_text_color" id="bpm_input_text" value="<?php echo esc_attr( $btn_text_color ); ?>">
										</div>
									</div>

									<div class="bpm-form-group">
										<label class="bpm-label" for="bpm_input_radius"><?php esc_html_e( 'Corner Roundness (px)', 'bangladeshi-payments-mobile' ); ?></label>
										<input type="number" min="0" max="40" name="bpm_whatsapp_btn_radius" id="bpm_input_radius" value="<?php echo esc_attr( $btn_radius ); ?>" class="bpm-input-field">
									</div>

									<div class="bpm-form-group bpm-form-group-reset">
										<label class="bpm-label" for="bpm_input_font_size"><?php esc_html_e( 'Text Size (px)', 'bangladeshi-payments-mobile' ); ?></label>
										<input type="number" min="10" max="28" name="bpm_whatsapp_btn_font_size" id="bpm_input_font_size" value="<?php echo esc_attr( $btn_font_size ); ?>" class="bpm-input-field">
									</div>

									<div class="bpm-form-group bpm-form-group-reset">
										<label class="bpm-label" for="bpm_input_padding_y"><?php esc_html_e( 'Top/Bottom Space (px)', 'bangladeshi-payments-mobile' ); ?></label>
										<input type="number" min="4" max="30" name="bpm_whatsapp_btn_padding_y" id="bpm_input_padding_y" value="<?php echo esc_attr( $btn_padding_y ); ?>" class="bpm-input-field">
									</div>
								</div>
							</div>

							<!-- Placement Locations -->
							<div class="bpm-nested-box">
								<span class="bpm-nested-heading"><?php esc_html_e( 'Where to Show Button (কোথায় দেখাবে)', 'bangladeshi-payments-mobile' ); ?></span>

								<div class="bpm-toggle-row" style="padding-top: 4px;">
									<div>
										<strong class="bpm-toggle-title" style="font-size: 12.5px;"><?php esc_html_e( 'Product Page (প্রোডাক্ট পেজে)', 'bangladeshi-payments-mobile' ); ?></strong>
										<p class="bpm-desc"><?php esc_html_e( 'Show below the Add to Cart button.', 'bangladeshi-payments-mobile' ); ?></p>
									</div>
									<label class="bpm-switch">
										<input type="checkbox" class="bpm-blue-switch" name="bpm_whatsapp_show_on_single" value="yes" <?php checked( 'yes', $show_on_single ); ?>>
										<span class="bpm-slider"></span>
									</label>
								</div>

								<div class="bpm-toggle-row" style="padding-bottom: 0;">
									<div>
										<strong class="bpm-toggle-title" style="font-size: 12.5px;"><?php esc_html_e( 'Shop & Category Page (শপ পেজে)', 'bangladeshi-payments-mobile' ); ?></strong>
										<p class="bpm-desc"><?php esc_html_e( 'Show under products on shop and category pages.', 'bangladeshi-payments-mobile' ); ?></p>
									</div>
									<label class="bpm-switch">
										<input type="checkbox" class="bpm-blue-switch" name="bpm_whatsapp_show_on_archive" value="yes" <?php checked( 'yes', $show_on_archive ); ?>>
										<span class="bpm-slider"></span>
									</label>
								</div>
							</div>

							<div class="bpm-form-group">
								<label class="bpm-label" for="bpm_whatsapp_direct_order_label"><?php esc_html_e( 'Button Text (বাটনের লেখা)', 'bangladeshi-payments-mobile' ); ?></label>
								<input
									type="text"
									name="bpm_whatsapp_direct_order_label"
									id="bpm_whatsapp_direct_order_label"
									value="<?php echo esc_attr( $direct_order_label ); ?>"
									class="bpm-input-field"
								>
							</div>

							<div class="bpm-form-group bpm-form-group-reset">
								<label class="bpm-label" for="bpm_whatsapp_direct_order_msg"><?php esc_html_e( 'Order Message (হোয়াটসঅ্যাপে যে মেসেজ যাবে)', 'bangladeshi-payments-mobile' ); ?></label>
								<textarea
									name="bpm_whatsapp_direct_order_msg"
									id="bpm_whatsapp_direct_order_msg"
									rows="10"
									class="bpm-textarea-field"
								><?php echo esc_textarea( $direct_order_msg ); ?></textarea>

								<div style="margin-top: 8px;">
									<span style="font-size: 11px; color: var(--bpm-slate-400); font-weight: 600; display: block; margin-bottom: 2px;">
										<?php esc_html_e( 'Click to add product info:', 'bangladeshi-payments-mobile' ); ?>
									</span>
									<button type="button" class="bpm-tag" data-target="bpm_whatsapp_direct_order_msg" data-tag="{product_name}">{product_name}</button>
									<button type="button" class="bpm-tag" data-target="bpm_whatsapp_direct_order_msg" data-tag="{product_price}">{product_price}</button>
									<button type="button" class="bpm-tag" data-target="bpm_whatsapp_direct_order_msg" data-tag="{product_url}">{product_url}</button>
								</div>
							</div>
						</div>
					</div>
				</div>

				<!-- Right Column: Floating Chat & Auto Cancel -->
				<div>
					<!-- Section 3: Floating Chat -->
					<div class="bpm-setting-card">
						<div class="bpm-card-header">
							<div class="bpm-icon-badge bpm-icon-emerald">
								<svg class="bpm-header-svg" viewBox="0 0 24 24">
									<path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path>
								</svg>
							</div>
							<div>
								<h2><?php esc_html_e( '3. WhatsApp Chat Icon (চ্যাট আইকন)', 'bangladeshi-payments-mobile' ); ?></h2>
								<p><?php esc_html_e( 'Show a floating WhatsApp chat button on your site.', 'bangladeshi-payments-mobile' ); ?></p>
							</div>
						</div>

						<div class="bpm-toggle-row">
							<div>
								<strong class="bpm-toggle-title"><?php esc_html_e( 'Show Floating Chat Icon', 'bangladeshi-payments-mobile' ); ?></strong>
								<p class="bpm-desc"><?php esc_html_e( 'Show a WhatsApp icon in the bottom corner of your website.', 'bangladeshi-payments-mobile' ); ?></p>
							</div>
							<label class="bpm-switch">
								<input type="checkbox" id="bpm_chat_widget_toggle" name="bpm_enable_whatsapp_chat_widget" value="yes" <?php checked( 'yes', $enable_chat_widget ); ?>>
								<span class="bpm-slider"></span>
							</label>
						</div>

						<div id="bpm_chat_widget_wrap" class="bpm-collapsible-box <?php echo 'yes' === $enable_chat_widget ? '' : 'is-hidden'; ?>">
							<div class="bpm-form-group">
								<label class="bpm-label" for="bpm_whatsapp_chat_widget_number"><?php esc_html_e( 'Other WhatsApp Number (ঐচ্ছিক)', 'bangladeshi-payments-mobile' ); ?></label>
								<div class="bpm-prefix-box">
									<span>+880</span>
									<input
										type="text"
										name="bpm_whatsapp_chat_widget_number"
										id="bpm_whatsapp_chat_widget_number"
										value="<?php echo esc_attr( $display_chat_number ); ?>"
										placeholder="<?php esc_attr_e( 'Leave empty to use main number', 'bangladeshi-payments-mobile' ); ?>"
									>
								</div>
								<p class="bpm-desc"><?php esc_html_e( 'Keep empty to use your main number above.', 'bangladeshi-payments-mobile' ); ?></p>
							</div>

							<div class="bpm-form-group">
								<label class="bpm-label" for="bpm_whatsapp_chat_widget_msg"><?php esc_html_e( 'First Chat Message (শুরুর মেসেজ)', 'bangladeshi-payments-mobile' ); ?></label>
								<textarea
									name="bpm_whatsapp_chat_widget_msg"
									id="bpm_whatsapp_chat_widget_msg"
									rows="3"
									class="bpm-textarea-field"
								><?php echo esc_textarea( $chat_widget_msg ); ?></textarea>
							</div>

							<div style="border-top: 1px dashed var(--bpm-slate-200); padding-top: 14px; margin-top: 14px;">
								<div class="bpm-form-group">
									<label class="bpm-label" for="bpm_whatsapp_chat_position"><?php esc_html_e( 'Icon Position (কোন পাশে থাকবে)', 'bangladeshi-payments-mobile' ); ?></label>
									<select name="bpm_whatsapp_chat_position" id="bpm_whatsapp_chat_position" class="bpm-input-field">
										<option value="right" <?php selected( 'right', $chat_position ); ?>><?php esc_html_e( 'Bottom Right (নিচে ডানে)', 'bangladeshi-payments-mobile' ); ?></option>
										<option value="left" <?php selected( 'left', $chat_position ); ?>><?php esc_html_e( 'Bottom Left (নিচে বামে)', 'bangladeshi-payments-mobile' ); ?></option>
									</select>
								</div>

								<div class="bpm-form-group bpm-form-group-reset">
									<label class="bpm-label" for="bpm_whatsapp_chat_device_view"><?php esc_html_e( 'Show On Devices (কোন ডিভাইসে দেখাবে)', 'bangladeshi-payments-mobile' ); ?></label>
									<select name="bpm_whatsapp_chat_device_view" id="bpm_whatsapp_chat_device_view" class="bpm-input-field">
										<option value="all" <?php selected( 'all', $chat_device_view ); ?>><?php esc_html_e( 'Mobile & Desktop (মোবাইল ও কম্পিউটার)', 'bangladeshi-payments-mobile' ); ?></option>
										<option value="mobile_only" <?php selected( 'mobile_only', $chat_device_view ); ?>><?php esc_html_e( 'Mobile Only (শুধু মোবাইলে)', 'bangladeshi-payments-mobile' ); ?></option>
										<option value="desktop_only" <?php selected( 'desktop_only', $chat_device_view ); ?>><?php esc_html_e( 'Desktop Only (শুধু কম্পিউটারে)', 'bangladeshi-payments-mobile' ); ?></option>
									</select>
								</div>
							</div>
						</div>
					</div>

					<!-- Section 4: Auto Cancel Unpaid Orders -->
					<div class="bpm-setting-card">
						<div class="bpm-card-header">
							<div class="bpm-icon-badge bpm-icon-amber">
								<svg class="bpm-header-svg" viewBox="0 0 24 24">
									<circle cx="12" cy="12" r="10"></circle>
									<polyline points="12 6 12 12 16 14"></polyline>
								</svg>
							</div>
							<div>
								<h2><?php esc_html_e( '4. Auto-Cancel Unpaid Orders (অটো ক্যান্সেল)', 'bangladeshi-payments-mobile' ); ?></h2>
								<p><?php esc_html_e( 'Cancel unpaid mobile payment orders after some hours.', 'bangladeshi-payments-mobile' ); ?></p>
							</div>
						</div>

						<div class="bpm-toggle-row">
							<div>
								<strong class="bpm-toggle-title"><?php esc_html_e( 'Auto-Cancel Unpaid Orders', 'bangladeshi-payments-mobile' ); ?></strong>
								<p class="bpm-desc"><?php esc_html_e( 'Cancel unpaid bKash, Nagad, Rocket, and Upay orders automatically.', 'bangladeshi-payments-mobile' ); ?></p>
							</div>
							<label class="bpm-switch">
								<input type="checkbox" id="bpm_autocancel_toggle" class="bpm-amber-switch" name="bpm_enable_unpaid_autocancel" value="yes" <?php checked( 'yes', $enable_autocancel ); ?>>
								<span class="bpm-slider"></span>
							</label>
						</div>

						<div id="bpm_autocancel_wrap" class="bpm-collapsible-box <?php echo 'yes' === $enable_autocancel ? '' : 'is-hidden'; ?>">
							<div class="bpm-form-group bpm-form-group-reset">
								<label class="bpm-label" for="bpm_unpaid_autocancel_hours"><?php esc_html_e( 'Cancel After (কত ঘণ্টা পর ক্যান্সেল হবে)', 'bangladeshi-payments-mobile' ); ?></label>
								<div style="display: flex; align-items: center; gap: 10px;">
									<input
										type="number"
										name="bpm_unpaid_autocancel_hours"
										id="bpm_unpaid_autocancel_hours"
										value="<?php echo esc_attr( $cancel_hours ); ?>"
										class="bpm-input-field"
										min="1"
										max="168"
										style="width: 100px;"
									>
									<span style="font-size: 13px; color: var(--bpm-slate-600); font-weight: 500;"><?php esc_html_e( 'Hours (ঘণ্টা)', 'bangladeshi-payments-mobile' ); ?></span>
								</div>
							</div>
						</div>
					</div>
				</div>
			</div>

			<div class="bpm-submit-row">
				<button type="submit" class="bpm-save-btn">
					<svg class="bpm-btn-svg" viewBox="0 0 24 24">
						<path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"></path>
						<polyline points="17 21 17 13 7 13 7 21"></polyline>
						<polyline points="7 3 7 8 15 8"></polyline>
					</svg>
					<?php esc_html_e( 'Save Settings (সেভ করুন)', 'bangladeshi-payments-mobile' ); ?>
				</button>
			</div>
		</form>
	</div>

	<?php
	$default_label_json = wp_json_encode( __( 'হোয়াটসঅ্যাপে সরাসরি অর্ডার করুন', 'bangladeshi-payments-mobile' ) );
	?>
	<script>
	jQuery(function($) {
		var defaultLabel = <?php echo $default_label_json ? $default_label_json : '"Order via WhatsApp"'; ?>;

		$('#bpm_close_toast_btn').on('click', function() {
			var $anchor = $(this).closest('.bpm-top-toast-anchor');
			if ($anchor.length) {
				$anchor.remove();
			}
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

		function bpmUpdatePreview() {
			var label   = ($('#bpm_whatsapp_direct_order_label').val() || '').trim() || defaultLabel;
			var bg      = $('#bpm_input_bg').val() || '#25D366';
			var text    = $('#bpm_input_text').val() || '#ffffff';
			var radius  = $('#bpm_input_radius').val() || '8';
			var size    = $('#bpm_input_font_size').val() || '14';
			var padding = $('#bpm_input_padding_y').val() || '12';

			$('#bpm_preview_text').text(label);
			$('#bpm_button_live_preview').css({
				'background-color': bg,
				'color': text,
				'border-radius': radius + 'px',
				'font-size': size + 'px',
				'padding-top': padding + 'px',
				'padding-bottom': padding + 'px'
			});
		}

		$('#bpm_color_bg').on('input', function() {
			$('#bpm_input_bg').val($(this).val());
			bpmUpdatePreview();
		});
		$('#bpm_input_bg').on('input', function() {
			$('#bpm_color_bg').val($(this).val());
			bpmUpdatePreview();
		});

		$('#bpm_color_hover').on('input', function() {
			$('#bpm_input_hover').val($(this).val());
		});
		$('#bpm_input_hover').on('input', function() {
			$('#bpm_color_hover').val($(this).val());
		});

		$('#bpm_color_text').on('input', function() {
			$('#bpm_input_text').val($(this).val());
			bpmUpdatePreview();
		});
		$('#bpm_input_text').on('input', function() {
			$('#bpm_color_text').val($(this).val());
			bpmUpdatePreview();
		});

		$('#bpm_whatsapp_direct_order_label, #bpm_input_radius, #bpm_input_font_size, #bpm_input_padding_y').on('input', bpmUpdatePreview);

		$('#bpm_button_live_preview').on('mouseenter', function() {
			var hoverBg = $('#bpm_input_hover').val();
			if (hoverBg) {
				$(this).css('background-color', hoverBg);
			}
		}).on('mouseleave', function() {
			var normalBg = $('#bpm_input_bg').val();
			if (normalBg) {
				$(this).css('background-color', normalBg);
			}
		});

		$('.bpm-tag').on('click', function() {
			var tag      = String($(this).data('tag') || '');
			var targetId = String($(this).data('target') || '');
			var $field   = $('#' + targetId);

			if ($field.length && tag) {
				var el  = $field[0];
				var val = $field.val() || '';
				var pos = (typeof el.selectionStart === 'number') ? el.selectionStart : val.length;
				$field.val(val.substring(0, pos) + ' ' + tag + ' ' + val.substring(pos)).trigger('focus');
			}
		});

		function bpmBindToggle(toggleSelector, wrapSelector, runPreview) {
			$(toggleSelector).on('change', function() {
				var $wrap = $(wrapSelector);
				if ($(this).is(':checked')) {
					$wrap.removeClass('is-hidden').hide().slideDown(200);
					if (runPreview) {
						bpmUpdatePreview();
					}
				} else {
					$wrap.slideUp(200, function() {
						$(this).addClass('is-hidden');
					});
				}
			});
		}

		bpmBindToggle('#bpm_direct_order_toggle', '#bpm_direct_order_wrap', true);
		bpmBindToggle('#bpm_chat_widget_toggle', '#bpm_chat_widget_wrap', false);
		bpmBindToggle('#bpm_autocancel_toggle', '#bpm_autocancel_wrap', false);
	});
	</script>
	<?php
}

/**
 * Hide default Add to Cart button on single product and shop loop when enabled.
 */
add_action( 'wp', 'bpm_maybe_hide_add_to_cart_from_whatsapp_tab' );
function bpm_maybe_hide_add_to_cart_from_whatsapp_tab() {
	if ( is_admin() || 'yes' !== get_option( 'bpm_hide_add_to_cart_btn', 'no' ) ) {
		return;
	}

	remove_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_add_to_cart', 30 );
	remove_action( 'woocommerce_after_shop_loop_item', 'woocommerce_template_loop_add_to_cart', 10 );
	add_filter( 'woocommerce_loop_add_to_cart_link', '__return_empty_string', 99 );
}

/**
 * Output Dynamic Frontend CSS for Direct Order Buttons.
 */
add_action( 'wp_head', 'bpm_output_quick_order_button_styles' );
function bpm_output_quick_order_button_styles() {
	if ( 'yes' !== get_option( 'bpm_enable_whatsapp_direct_order', 'no' ) ) {
		return;
	}

	$raw_bg      = get_option( 'bpm_whatsapp_btn_bg', '#25D366' );
	$raw_hover   = get_option( 'bpm_whatsapp_btn_hover', '#1ebd5a' );
	$raw_text    = get_option( 'bpm_whatsapp_btn_text_color', '#ffffff' );
	$bg_color    = sanitize_hex_color( $raw_bg ) ? sanitize_hex_color( $raw_bg ) : '#25D366';
	$hover_color = sanitize_hex_color( $raw_hover ) ? sanitize_hex_color( $raw_hover ) : '#1ebd5a';
	$text_color  = sanitize_hex_color( $raw_text ) ? sanitize_hex_color( $raw_text ) : '#ffffff';
	$radius      = absint( get_option( 'bpm_whatsapp_btn_radius', 8 ) );
	$font_size   = absint( get_option( 'bpm_whatsapp_btn_font_size', 14 ) );
	$padding_y   = absint( get_option( 'bpm_whatsapp_btn_padding_y', 12 ) );
	$loop_pad_y  = max( 6, (int) round( $padding_y * 0.75 ) );
	$loop_font   = max( 11, $font_size - 2 );
	$loop_radius = max( 4, (int) round( $radius * 0.75 ) );
	?>
	<style id="bpm-quick-order-dynamic-css">
		.bpm-quick-order-btn-single {
			display: flex;
			align-items: center;
			justify-content: center;
			gap: 8px;
			width: 100%;
			margin-top: 10px;
			background-color: <?php echo esc_attr( $bg_color ); ?> !important;
			color: <?php echo esc_attr( $text_color ); ?> !important;
			padding: <?php echo esc_attr( $padding_y ); ?>px 20px !important;
			font-size: <?php echo esc_attr( $font_size ); ?>px !important;
			font-weight: 700 !important;
			border-radius: <?php echo esc_attr( $radius ); ?>px !important;
			text-decoration: none !important;
			box-shadow: 0 4px 12px rgba(37, 211, 102, 0.25);
			transition: all 0.2s ease !important;
			box-sizing: border-box;
			line-height: 1.2;
		}
		.bpm-quick-order-btn-single:hover {
			background-color: <?php echo esc_attr( $hover_color ); ?> !important;
			color: <?php echo esc_attr( $text_color ); ?> !important;
			transform: translateY(-1px);
			box-shadow: 0 6px 16px rgba(37, 211, 102, 0.35);
		}
		.bpm-quick-order-btn-loop {
			display: inline-flex;
			align-items: center;
			justify-content: center;
			gap: 6px;
			width: 100%;
			margin-top: 6px;
			background-color: <?php echo esc_attr( $bg_color ); ?> !important;
			color: <?php echo esc_attr( $text_color ); ?> !important;
			padding: <?php echo esc_attr( $loop_pad_y ); ?>px 12px !important;
			font-size: <?php echo esc_attr( $loop_font ); ?>px !important;
			font-weight: 700 !important;
			border-radius: <?php echo esc_attr( $loop_radius ); ?>px !important;
			text-decoration: none !important;
			box-shadow: 0 2px 6px rgba(37, 211, 102, 0.2);
			transition: all 0.2s ease !important;
			box-sizing: border-box;
			line-height: 1.2;
			text-align: center;
		}
		.bpm-quick-order-btn-loop:hover {
			background-color: <?php echo esc_attr( $hover_color ); ?> !important;
			color: <?php echo esc_attr( $text_color ); ?> !important;
			transform: translateY(-1px);
			box-shadow: 0 4px 10px rgba(37, 211, 102, 0.35);
		}
		.bpm-quick-order-svg {
			width: 18px;
			height: 18px;
			fill: currentColor;
			flex-shrink: 0;
		}
		.bpm-quick-order-loop-svg {
			width: 14px;
			height: 14px;
			fill: currentColor;
			flex-shrink: 0;
		}
	</style>
	<?php
}

/**
 * Helper: Build Dynamic Product WhatsApp Link with clean line-by-line formatting.
 *
 * @param WC_Product $product Product instance.
 * @return string
 */
function bpm_get_product_whatsapp_url( $product ) {
	if ( ! is_a( $product, 'WC_Product' ) ) {
		return '';
	}

	$clean_num = bpm_normalize_whatsapp_number( get_option( 'bpm_whatsapp_number', '' ) );
	if ( '' === $clean_num ) {
		return '';
	}

	$product_name = html_entity_decode( wp_strip_all_tags( $product->get_name() ), ENT_QUOTES, 'UTF-8' );
	$product_name = preg_replace( '/\s+/u', ' ', trim( $product_name ) );

	$display_price = function_exists( 'wc_get_price_to_display' ) ? wc_get_price_to_display( $product ) : $product->get_price();
	$price_html    = function_exists( 'wc_price' ) ? wc_price( $display_price ) : (string) $display_price;
	$product_price = html_entity_decode( wp_strip_all_tags( $price_html ), ENT_QUOTES, 'UTF-8' );
	$product_price = preg_replace( '/\s+/u', ' ', trim( $product_price ) );

	$product_url = get_permalink( $product->get_id() );

	$raw_template = get_option( 'bpm_whatsapp_direct_order_msg', '' );
	if ( ! is_string( $raw_template ) || '' === trim( $raw_template ) ) {
		$raw_template = bpm_get_default_whatsapp_order_template();
	}

	$normalized = str_replace( array( "\r\n", "\r" ), "\n", $raw_template );
	$normalized = preg_replace( "/\n{3,}/", "\n\n", $normalized );

	$message = str_replace(
		array( '{product_name}', '{product_price}', '{product_url}' ),
		array( $product_name, $product_price, $product_url ),
		$normalized
	);

	$encoded_message = rawurlencode( $message );
	$encoded_message = str_replace( array( '%0D%0A', '%0D' ), '%0A', $encoded_message );

	return 'https://api.whatsapp.com/send?phone=' . $clean_num . '&text=' . $encoded_message;
}

/**
 * 1. FRONTEND: Direct WhatsApp Order CTA on Single Product Page.
 */
add_action( 'woocommerce_after_add_to_cart_button', 'bpm_render_single_product_quick_order_button', 25 );
function bpm_render_single_product_quick_order_button() {
	if ( 'yes' !== get_option( 'bpm_enable_whatsapp_direct_order', 'no' ) ) {
		return;
	}

	if ( 'yes' !== get_option( 'bpm_whatsapp_show_on_single', 'no' ) ) {
		return;
	}

	global $product;
	if ( ! is_a( $product, 'WC_Product' ) ) {
		return;
	}

	$whatsapp_url = bpm_get_product_whatsapp_url( $product );
	if ( '' === $whatsapp_url ) {
		return;
	}

	$button_label = get_option( 'bpm_whatsapp_direct_order_label', __( 'হোয়াটসঅ্যাপে সরাসরি অর্ডার করুন', 'bangladeshi-payments-mobile' ) );
	?>
	<a href="<?php echo esc_url( $whatsapp_url ); ?>" target="_blank" rel="noopener noreferrer" class="bpm-quick-order-btn-single">
		<svg class="bpm-quick-order-svg" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 448 512">
			<path d="M380.9 97.1C339 55.1 283.2 32 223.9 32c-122.4 0-222 99.6-222 222 0 39.1 10.2 77.3 29.6 111L0 480l117.7-30.9c32.4 17.7 68.9 27 106.1 27h.1c122.3 0 224.1-99.6 224.1-222 0-59.3-25.2-115-67.1-157zm-157 341.6c-33.2 0-65.7-8.9-94-25.7l-6.7-4-69.8 18.3L72 359.2l-4.4-7c-18.5-29.4-28.2-63.3-28.2-98.2 0-101.7 82.8-184.5 184.6-184.5 49.3 0 95.6 19.2 130.4 54.1 34.8 34.9 56.2 81.2 56.1 130.5 0 101.8-84.9 184.6-186.6 184.6zm101.2-138.2c-5.5-2.8-32.8-16.2-37.9-18-5.1-1.9-8.8-2.8-12.5 2.8-3.7 5.6-14.3 18-17.6 21.8-3.2 3.7-6.5 4.2-12 1.4-32.6-16.3-54-29.1-75.5-66-5.7-9.8 5.7-9.1 16.3-30.3 1.8-3.7.9-6.9-.5-9.7-1.4-2.8-12.5-30.1-17.1-41.2-4.5-10.8-9.1-9.3-12.5-9.5-3.2-.2-6.9-.2-10.6-.2-3.7 0-9.7 1.4-14.8 6.9-5.1 5.6-19.4 19-19.4 46.3 0 27.3 19.9 53.7 22.6 57.4 2.8 3.7 39.1 59.7 94.8 83.8 35.2 15.2 49 16.5 66.6 13.9 10.7-16 32.8-13.4 37.4-26.4 4.6-13 4.6-24.1 3.2-26.4-1.3-2.5-5-3.9-10.5-6.6z"/>
		</svg>
		<span><?php echo esc_html( $button_label ); ?></span>
	</a>
	<?php
}

/**
 * 2. FRONTEND: Direct WhatsApp Order CTA on Shop & Archive Loops.
 */
add_action( 'woocommerce_after_shop_loop_item', 'bpm_render_loop_product_quick_order_button', 15 );
function bpm_render_loop_product_quick_order_button() {
	if ( 'yes' !== get_option( 'bpm_enable_whatsapp_direct_order', 'no' ) ) {
		return;
	}

	if ( 'yes' !== get_option( 'bpm_whatsapp_show_on_archive', 'no' ) ) {
		return;
	}

	global $product;
	if ( ! is_a( $product, 'WC_Product' ) ) {
		return;
	}

	$whatsapp_url = bpm_get_product_whatsapp_url( $product );
	if ( '' === $whatsapp_url ) {
		return;
	}

	$button_label = get_option( 'bpm_whatsapp_direct_order_label', __( 'হোয়াটসঅ্যাপে সরাসরি অর্ডার করুন', 'bangladeshi-payments-mobile' ) );
	?>
	<a href="<?php echo esc_url( $whatsapp_url ); ?>" target="_blank" rel="noopener noreferrer" class="bpm-quick-order-btn-loop">
		<svg class="bpm-quick-order-loop-svg" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 448 512">
			<path d="M380.9 97.1C339 55.1 283.2 32 223.9 32c-122.4 0-222 99.6-222 222 0 39.1 10.2 77.3 29.6 111L0 480l117.7-30.9c32.4 17.7 68.9 27 106.1 27h.1c122.3 0 224.1-99.6 224.1-222 0-59.3-25.2-115-67.1-157zm-157 341.6c-33.2 0-65.7-8.9-94-25.7l-6.7-4-69.8 18.3L72 359.2l-4.4-7c-18.5-29.4-28.2-63.3-28.2-98.2 0-101.7 82.8-184.5 184.6-184.5 49.3 0 95.6 19.2 130.4 54.1 34.8 34.9 56.2 81.2 56.1 130.5 0 101.8-84.9 184.6-186.6 184.6zm101.2-138.2c-5.5-2.8-32.8-16.2-37.9-18-5.1-1.9-8.8-2.8-12.5 2.8-3.7 5.6-14.3 18-17.6 21.8-3.2 3.7-6.5 4.2-12 1.4-32.6-16.3-54-29.1-75.5-66-5.7-9.8 5.7-9.1 16.3-30.3 1.8-3.7.9-6.9-.5-9.7-1.4-2.8-12.5-30.1-17.1-41.2-4.5-10.8-9.1-9.3-12.5-9.5-3.2-.2-6.9-.2-10.6-.2-3.7 0-9.7 1.4-14.8 6.9-5.1 5.6-19.4 19-19.4 46.3 0 27.3 19.9 53.7 22.6 57.4 2.8 3.7 39.1 59.7 94.8 83.8 35.2 15.2 49 16.5 66.6 13.9 10.7-16 32.8-13.4 37.4-26.4 4.6-13 4.6-24.1 3.2-26.4-1.3-2.5-5-3.9-10.5-6.6z"/>
		</svg>
		<span><?php echo esc_html( $button_label ); ?></span>
	</a>
	<?php
}

/**
 * 3. FRONTEND: Clean Floating WhatsApp Live Chat Widget.
 */
add_action( 'wp_footer', 'bpm_render_frontend_whatsapp_chat_bubble' );
function bpm_render_frontend_whatsapp_chat_bubble() {
	if ( is_admin() || 'yes' !== get_option( 'bpm_enable_whatsapp_chat_widget', 'no' ) ) {
		return;
	}

	$chat_number = bpm_normalize_whatsapp_number( get_option( 'bpm_whatsapp_chat_widget_number', '' ) );
	if ( '' === $chat_number ) {
		$chat_number = bpm_normalize_whatsapp_number( get_option( 'bpm_whatsapp_number', '' ) );
	}

	if ( '' === $chat_number ) {
		return;
	}

	$default_msg = get_option( 'bpm_whatsapp_chat_widget_msg', __( 'হ্যালো, অর্ডার বা পেমেন্ট সম্পর্কে জানতে চাই।', 'bangladeshi-payments-mobile' ) );
	$position    = get_option( 'bpm_whatsapp_chat_position', 'right' );
	$device_view = get_option( 'bpm_whatsapp_chat_device_view', 'all' );

	$whatsapp_url = 'https://api.whatsapp.com/send?phone=' . $chat_number;
	if ( is_string( $default_msg ) && '' !== trim( $default_msg ) ) {
		$normalized_msg = str_replace( array( "\r\n", "\r" ), "\n", $default_msg );
		$whatsapp_url  .= '&text=' . str_replace( array( '%0D%0A', '%0D', '%0A' ), '%0A', rawurlencode( $normalized_msg ) );
	}

	$pos_css = ( 'left' === $position ) ? 'left: 24px;' : 'right: 24px;';
	?>
	<style id="bpm-floating-wa-style">
		.bpm-floating-wa-btn {
			position: fixed;
			bottom: 24px;
			<?php echo esc_attr( $pos_css ); ?>
			width: 56px;
			height: 56px;
			background-color: #25D366;
			color: #ffffff !important;
			border-radius: 50%;
			display: flex;
			align-items: center;
			justify-content: center;
			box-shadow: 0 4px 14px rgba(37, 211, 102, 0.45);
			z-index: 9999;
			transition: transform 0.25s cubic-bezier(0.4, 0, 0.2, 1), box-shadow 0.25s ease;
			text-decoration: none;
		}

		.bpm-floating-wa-btn:hover {
			transform: scale(1.08) translateY(-2px);
			box-shadow: 0 6px 20px rgba(37, 211, 102, 0.55);
			color: #ffffff !important;
		}

		.bpm-floating-wa-btn svg {
			width: 32px;
			height: 32px;
			fill: currentColor;
			display: block;
		}

		<?php if ( 'mobile_only' === $device_view ) : ?>
			@media (min-width: 769px) {
				.bpm-floating-wa-btn {
					display: none !important;
				}
			}
		<?php elseif ( 'desktop_only' === $device_view ) : ?>
			@media (max-width: 768px) {
				.bpm-floating-wa-btn {
					display: none !important;
				}
			}
		<?php endif; ?>
	</style>

	<a href="<?php echo esc_url( $whatsapp_url ); ?>" class="bpm-floating-wa-btn" target="_blank" rel="noopener noreferrer" aria-label="<?php esc_attr_e( 'Chat on WhatsApp', 'bangladeshi-payments-mobile' ); ?>">
		<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 448 512">
			<path d="M380.9 97.1C339 55.1 283.2 32 223.9 32c-122.4 0-222 99.6-222 222 0 39.1 10.2 77.3 29.6 111L0 480l117.7-30.9c32.4 17.7 68.9 27 106.1 27h.1c122.3 0 224.1-99.6 224.1-222 0-59.3-25.2-115-67.1-157zm-157 341.6c-33.2 0-65.7-8.9-94-25.7l-6.7-4-69.8 18.3L72 359.2l-4.4-7c-18.5-29.4-28.2-63.3-28.2-98.2 0-101.7 82.8-184.5 184.6-184.5 49.3 0 95.6 19.2 130.4 54.1 34.8 34.9 56.2 81.2 56.1 130.5 0 101.8-84.9 184.6-186.6 184.6zm101.2-138.2c-5.5-2.8-32.8-16.2-37.9-18-5.1-1.9-8.8-2.8-12.5 2.8-3.7 5.6-14.3 18-17.6 21.8-3.2 3.7-6.5 4.2-12 1.4-32.6-16.3-54-29.1-75.5-66-5.7-9.8 5.7-9.1 16.3-30.3 1.8-3.7.9-6.9-.5-9.7-1.4-2.8-12.5-30.1-17.1-41.2-4.5-10.8-9.1-9.3-12.5-9.5-3.2-.2-6.9-.2-10.6-.2-3.7 0-9.7 1.4-14.8 6.9-5.1 5.6-19.4 19-19.4 46.3 0 27.3 19.9 53.7 22.6 57.4 2.8 3.7 39.1 59.7 94.8 83.8 35.2 15.2 49 16.5 66.6 13.9 10.7-16 32.8-13.4 37.4-26.4 4.6-13 4.6-24.1 3.2-26.4-1.3-2.5-5-3.9-10.5-6.6z"/>
		</svg>
	</a>
	<?php
}

/**
 * 4. CRON: Automated Unpaid MFS Orders Auto-Cancel Scheduler.
 */
add_action( 'init', 'bpm_register_unpaid_order_cancellation_cron' );
function bpm_register_unpaid_order_cancellation_cron() {
	if ( ! wp_next_scheduled( 'bpm_hourly_unpaid_order_cancellation' ) ) {
		wp_schedule_event( time(), 'hourly', 'bpm_hourly_unpaid_order_cancellation' );
	}
}

add_action( 'bpm_hourly_unpaid_order_cancellation', 'bpm_execute_unpaid_order_cancellation' );
function bpm_execute_unpaid_order_cancellation() {
	if ( 'yes' !== get_option( 'bpm_enable_unpaid_autocancel', 'no' ) ) {
		return;
	}

	if ( ! function_exists( 'wc_get_orders' ) ) {
		return;
	}

	$hours = absint( get_option( 'bpm_unpaid_autocancel_hours', 12 ) );
	if ( $hours <= 0 ) {
		return;
	}

	$cutoff_timestamp = time() - ( $hours * HOUR_IN_SECONDS );

	$unpaid_orders = wc_get_orders(
		array(
			'status'         => array( 'pending', 'on-hold' ),
			'payment_method' => array( 'bkash', 'nagad', 'rocket', 'upay' ),
			'date_created'   => '<' . $cutoff_timestamp,
			'limit'          => 50,
			'return'         => 'objects',
		)
	);

	if ( ! empty( $unpaid_orders ) && is_array( $unpaid_orders ) ) {
		foreach ( $unpaid_orders as $order ) {
			if ( ! is_a( $order, 'WC_Order' ) ) {
				continue;
			}

			$order->update_status(
				'cancelled',
				sprintf(
					/* translators: %d: number of hours threshold */
					__( 'Cancelled automatically: Payment not received within %d hours.', 'bangladeshi-payments-mobile' ),
					$hours
				)
			);
		}
	}
}