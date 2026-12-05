<?php
/**
 * Fraud Shield & Advance COD Settings Tab & Protection Engine.
 *
 * @package Bangladeshi_Payments_Mobile
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Handle form submission for Fraud Shield & COD settings.
 */
function bpm_save_security_settings() {
	if ( ! isset( $_POST['bpm_security_settings_nonce'] ) ) {
		return;
	}

	if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['bpm_security_settings_nonce'] ) ), 'bpm_save_security_settings_action' ) ) {
		echo '<div class="notice notice-error is-dismissible bpm-notice-error"><p>' . esc_html__( 'Security check failed. Please refresh the page and try again.', 'bangladeshi-payments-mobile' ) . '</p></div>';
		return;
	}

	if ( ! current_user_can( 'manage_woocommerce' ) && ! current_user_can( 'manage_options' ) ) {
		echo '<div class="notice notice-error is-dismissible bpm-notice-error"><p>' . esc_html__( 'You do not have permission to change these settings.', 'bangladeshi-payments-mobile' ) . '</p></div>';
		return;
	}

	// 1. Duplicate TrxID Protection.
	$enable_trx_blocker = isset( $_POST['bpm_enable_duplicate_trx_blocker'] ) ? 'yes' : 'no';
	update_option( 'bpm_enable_duplicate_trx_blocker', $enable_trx_blocker );

	// 2. Advance COD Settings.
	$enable_advance_cod = isset( $_POST['bpm_enable_advance_cod'] ) ? 'yes' : 'no';
	$cod_fee_inside     = isset( $_POST['bpm_cod_fee_inside'] ) ? absint( wp_unslash( $_POST['bpm_cod_fee_inside'] ) ) : 70;
	$cod_fee_outside    = isset( $_POST['bpm_cod_fee_outside'] ) ? absint( wp_unslash( $_POST['bpm_cod_fee_outside'] ) ) : 130;
	$cod_min_amount     = isset( $_POST['bpm_cod_min_amount'] ) ? absint( wp_unslash( $_POST['bpm_cod_min_amount'] ) ) : 0;

	update_option( 'bpm_enable_advance_cod', $enable_advance_cod );
	update_option( 'bpm_cod_fee_inside', $cod_fee_inside );
	update_option( 'bpm_cod_fee_outside', $cod_fee_outside );
	update_option( 'bpm_cod_min_amount', $cod_min_amount );

	// 3. Blacklists (Phone & IP).
	$blacklisted_numbers = isset( $_POST['bpm_blacklisted_numbers'] ) ? sanitize_textarea_field( wp_unslash( $_POST['bpm_blacklisted_numbers'] ) ) : '';
	$blacklisted_ips     = isset( $_POST['bpm_blacklisted_ips'] ) ? sanitize_textarea_field( wp_unslash( $_POST['bpm_blacklisted_ips'] ) ) : '';

	update_option( 'bpm_blacklisted_numbers', $blacklisted_numbers );
	update_option( 'bpm_blacklisted_ips', $blacklisted_ips );

	// 4. Rate Limiting & Velocity Controls.
	$max_orders_per_phone = isset( $_POST['bpm_max_orders_per_phone'] ) ? max( 1, min( 50, absint( wp_unslash( $_POST['bpm_max_orders_per_phone'] ) ) ) ) : 3;
	$rate_limit_hours     = isset( $_POST['bpm_rate_limit_hours'] ) ? max( 1, min( 168, absint( wp_unslash( $_POST['bpm_rate_limit_hours'] ) ) ) ) : 24;

	update_option( 'bpm_max_orders_per_phone', $max_orders_per_phone );
	update_option( 'bpm_rate_limit_hours', $rate_limit_hours );

	echo '<div class="notice notice-success is-dismissible bpm-notice-success"><p><strong>' . esc_html__( 'Saved (সেভ হয়েছে)! Security settings have been updated.', 'bangladeshi-payments-mobile' ) . '</strong></p></div>';
}

/**
 * Render Fraud Shield & Advance COD Settings Tab.
 */
function bpm_render_security_settings_tab() {
	bpm_save_security_settings();

	$enable_trx_blocker   = get_option( 'bpm_enable_duplicate_trx_blocker', 'yes' );
	$enable_advance_cod   = get_option( 'bpm_enable_advance_cod', 'no' );
	$cod_fee_inside       = absint( get_option( 'bpm_cod_fee_inside', 70 ) );
	$cod_fee_outside      = absint( get_option( 'bpm_cod_fee_outside', 130 ) );
	$cod_min_amount       = absint( get_option( 'bpm_cod_min_amount', 0 ) );

	$blacklisted_numbers  = get_option( 'bpm_blacklisted_numbers', '' );
	$blacklisted_ips      = get_option( 'bpm_blacklisted_ips', '' );

	$max_orders_per_phone = absint( get_option( 'bpm_max_orders_per_phone', 3 ) );
	$rate_limit_hours     = absint( get_option( 'bpm_rate_limit_hours', 24 ) );
	?>

	<div class="bpm-security-shell">
		<form method="POST">
			<?php wp_nonce_field( 'bpm_save_security_settings_action', 'bpm_security_settings_nonce' ); ?>

			<div class="bpm-settings-2col">
				<!-- Left Column: Duplicate TrxID & Blocked List -->
				<div>
					<!-- Section 1: Duplicate TrxID Check -->
					<div class="bpm-setting-card">
						<div class="bpm-card-header">
							<div class="bpm-icon-badge bpm-icon-red">
								<svg class="bpm-header-svg" viewBox="0 0 24 24" aria-hidden="true">
									<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path>
									<path d="M9 12l2 2 4-4"></path>
								</svg>
							</div>
							<div>
								<h2><?php esc_html_e( '1. Duplicate TrxID Block (একই TrxID আটকে দিন)', 'bangladeshi-payments-mobile' ); ?></h2>
								<p><?php esc_html_e( 'Stop buyers from using the same TrxID more than once.', 'bangladeshi-payments-mobile' ); ?></p>
							</div>
						</div>

						<div class="bpm-toggle-row">
							<div>
								<strong class="bpm-toggle-title"><?php esc_html_e( 'Block Used Transaction IDs', 'bangladeshi-payments-mobile' ); ?></strong>
								<p class="bpm-desc">
									<?php esc_html_e( 'If a TrxID is already used in an order, show an error and stop the order.', 'bangladeshi-payments-mobile' ); ?>
								</p>
								<span class="bpm-shield-badge">
									<svg class="bpm-badge-svg" viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect><path d="M7 11V7a5 5 0 0 1 10 0v4"></path></svg>
									<?php esc_html_e( 'Works for bKash, Nagad, Rocket & Upay', 'bangladeshi-payments-mobile' ); ?>
								</span>
							</div>
							<label class="bpm-switch">
								<input type="checkbox" name="bpm_enable_duplicate_trx_blocker" value="yes" <?php checked( 'yes', $enable_trx_blocker ); ?>>
								<span class="bpm-slider"></span>
							</label>
						</div>
					</div>

					<!-- Section 2: Block Phone & IP -->
					<div class="bpm-setting-card">
						<div class="bpm-card-header">
							<div class="bpm-icon-badge bpm-icon-red">
								<svg class="bpm-header-svg" viewBox="0 0 24 24" aria-hidden="true">
									<circle cx="12" cy="12" r="10"></circle>
									<line x1="4.93" y1="4.93" x2="19.07" y2="19.07"></line>
								</svg>
							</div>
							<div>
								<h2><?php esc_html_e( '2. Block Phone & IP (নম্বর ও IP ব্লক)', 'bangladeshi-payments-mobile' ); ?></h2>
								<p><?php esc_html_e( 'Stop fake buyers or spam orders from checkout.', 'bangladeshi-payments-mobile' ); ?></p>
							</div>
						</div>

						<div class="bpm-form-group">
							<label class="bpm-label" for="bpm_blacklisted_numbers">
								<?php esc_html_e( 'Blocked Phone Numbers (কমা দিয়ে আলাদা করে লিখুন)', 'bangladeshi-payments-mobile' ); ?>
							</label>
							<textarea
								name="bpm_blacklisted_numbers"
								id="bpm_blacklisted_numbers"
								rows="3"
								class="bpm-textarea-field"
								placeholder="01700000000, 01800000000"
							><?php echo esc_textarea( $blacklisted_numbers ); ?></textarea>
							<p class="bpm-desc">
								<?php esc_html_e( 'People with these phone numbers cannot place orders.', 'bangladeshi-payments-mobile' ); ?>
							</p>
						</div>

						<div class="bpm-form-group bpm-form-group-padded">
							<label class="bpm-label" for="bpm_blacklisted_ips">
								<?php esc_html_e( 'Blocked IP Addresses (কমা দিয়ে আলাদা করে লিখুন)', 'bangladeshi-payments-mobile' ); ?>
							</label>
							<textarea
								name="bpm_blacklisted_ips"
								id="bpm_blacklisted_ips"
								rows="2"
								class="bpm-textarea-field"
								placeholder="103.100.10.1, 192.168.1.1"
							><?php echo esc_textarea( $blacklisted_ips ); ?></textarea>
							<p class="bpm-desc">
								<?php esc_html_e( 'Block orders coming from these IP addresses.', 'bangladeshi-payments-mobile' ); ?>
							</p>
						</div>
					</div>
				</div>

				<!-- Right Column: Advance Delivery Fee & Order Limit -->
				<div>
					<!-- Section 3: Advance Delivery Charge for COD -->
					<div class="bpm-setting-card">
						<div class="bpm-card-header">
							<div class="bpm-icon-badge bpm-icon-emerald">
								<svg class="bpm-header-svg" viewBox="0 0 24 24" aria-hidden="true">
									<line x1="12" y1="1" x2="12" y2="23"></line>
									<path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"></path>
								</svg>
							</div>
							<div>
								<h2><?php esc_html_e( '3. Advance Delivery Charge (অগ্রিম ডেলিভারি চার্জ)', 'bangladeshi-payments-mobile' ); ?></h2>
								<p><?php esc_html_e( 'Auto-select Inside/Outside Dhaka from district & add to subtotal.', 'bangladeshi-payments-mobile' ); ?></p>
							</div>
						</div>

						<div class="bpm-toggle-row">
							<div>
								<strong class="bpm-toggle-title"><?php esc_html_e( 'Enable Auto Advance Charge by District', 'bangladeshi-payments-mobile' ); ?></strong>
								<p class="bpm-desc">
									<?php esc_html_e( 'Automatically applies Inside Dhaka or Outside Dhaka charge on COD and adds it to subtotal.', 'bangladeshi-payments-mobile' ); ?>
								</p>
							</div>
							<label class="bpm-switch">
								<input type="checkbox" id="bpm_cod_toggle" class="bpm-cod-switch" name="bpm_enable_advance_cod" value="yes" <?php checked( 'yes', $enable_advance_cod ); ?>>
								<span class="bpm-slider"></span>
							</label>
						</div>

						<div id="bpm_cod_fields_wrap" class="bpm-collapsible-box <?php echo 'yes' === $enable_advance_cod ? '' : 'is-hidden'; ?>">
							<div class="bpm-field-grid-2col">
								<div class="bpm-form-group bpm-form-group-reset">
									<label class="bpm-label" for="bpm_cod_fee_inside"><?php esc_html_e( 'Inside Dhaka (ঢাকার ভেতর টাকা)', 'bangladeshi-payments-mobile' ); ?></label>
									<input
										type="number"
										name="bpm_cod_fee_inside"
										id="bpm_cod_fee_inside"
										value="<?php echo esc_attr( $cod_fee_inside ); ?>"
										class="bpm-input-field"
										min="0"
										placeholder="70"
									>
								</div>
								<div class="bpm-form-group bpm-form-group-reset">
									<label class="bpm-label" for="bpm_cod_fee_outside"><?php esc_html_e( 'Outside Dhaka (ঢাকার বাইরে টাকা)', 'bangladeshi-payments-mobile' ); ?></label>
									<input
										type="number"
										name="bpm_cod_fee_outside"
										id="bpm_cod_fee_outside"
										value="<?php echo esc_attr( $cod_fee_outside ); ?>"
										class="bpm-input-field"
										min="0"
										placeholder="130"
									>
								</div>
							</div>

							<div class="bpm-form-group bpm-form-group-reset">
								<label class="bpm-label" for="bpm_cod_min_amount"><?php esc_html_e( 'Minimum Order Amount (সর্বনিম্ন অর্ডার টাকা)', 'bangladeshi-payments-mobile' ); ?></label>
								<input
									type="number"
									name="bpm_cod_min_amount"
									id="bpm_cod_min_amount"
									value="<?php echo esc_attr( $cod_min_amount ); ?>"
									class="bpm-input-field"
									min="0"
									placeholder="0"
								>
								<p class="bpm-desc"><?php esc_html_e( 'Put 0 for all orders. Put 1000 to apply only when order subtotal is ৳1,000 or more.', 'bangladeshi-payments-mobile' ); ?></p>
							</div>
						</div>
					</div>

					<!-- Section 4: Daily Order Limit Per Phone -->
					<div class="bpm-setting-card">
						<div class="bpm-card-header">
							<div class="bpm-icon-badge bpm-icon-blue">
								<svg class="bpm-header-svg" viewBox="0 0 24 24" aria-hidden="true">
									<polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"></polygon>
								</svg>
							</div>
							<div>
								<h2><?php esc_html_e( '4. Order Limit Per Phone (অর্ডার সীমা)', 'bangladeshi-payments-mobile' ); ?></h2>
								<p><?php esc_html_e( 'Limit how many orders one phone number can place.', 'bangladeshi-payments-mobile' ); ?></p>
							</div>
						</div>

						<div class="bpm-field-grid-rate">
							<div class="bpm-form-group bpm-form-group-reset">
								<label class="bpm-label" for="bpm_max_orders_per_phone"><?php esc_html_e( 'Max Orders (সর্বোচ্চ অর্ডার)', 'bangladeshi-payments-mobile' ); ?></label>
								<input
									type="number"
									name="bpm_max_orders_per_phone"
									id="bpm_max_orders_per_phone"
									value="<?php echo esc_attr( $max_orders_per_phone ); ?>"
									class="bpm-input-field"
									min="1"
									max="50"
								>
							</div>
							<div class="bpm-form-group bpm-form-group-reset">
								<label class="bpm-label" for="bpm_rate_limit_hours"><?php esc_html_e( 'Time (কত ঘণ্টায়)', 'bangladeshi-payments-mobile' ); ?></label>
								<input
									type="number"
									name="bpm_rate_limit_hours"
									id="bpm_rate_limit_hours"
									value="<?php echo esc_attr( $rate_limit_hours ); ?>"
									class="bpm-input-field"
									min="1"
									max="168"
								>
							</div>
						</div>
						<p class="bpm-desc bpm-rate-desc">
							<?php esc_html_e( 'Example: 3 orders in 24 hours means one phone number can place up to 3 orders in 24 hours.', 'bangladeshi-payments-mobile' ); ?>
						</p>
					</div>
				</div>
			</div>

			<div class="bpm-submit-row">
				<button type="submit" class="bpm-save-btn">
					<svg class="bpm-btn-svg" viewBox="0 0 24 24" aria-hidden="true">
						<path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"></path>
						<polyline points="17 21 17 13 7 13 7 21"></polyline>
						<polyline points="7 3 7 8 15 8"></polyline>
					</svg>
					<?php esc_html_e( 'Save Settings (সেভ করুন)', 'bangladeshi-payments-mobile' ); ?>
				</button>
			</div>
		</form>
	</div>

	<script>
	jQuery(function($) {
		$('#bpm_cod_toggle').on('change', function() {
			var $wrap = $('#bpm_cod_fields_wrap');
			if ($(this).is(':checked')) {
				$wrap.removeClass('is-hidden').hide().slideDown(200);
			} else {
				$wrap.slideUp(200, function() {
					$(this).addClass('is-hidden');
				});
			}
		});
	});
	</script>
	<?php
}

/**
 * ========================================================================
 * FRONTEND: SECURITY & FRAUD SHIELD ENFORCEMENT HOOKS
 * ========================================================================
 */

/**
 * Helper: Verify checkout process nonce.
 *
 * @return bool
 */
function bpm_verify_security_checkout_nonce() {
	$nonce = isset( $_REQUEST['woocommerce-process-checkout-nonce'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['woocommerce-process-checkout-nonce'] ) ) : '';
	return '' !== $nonce && false !== wp_verify_nonce( $nonce, 'woocommerce-process_checkout' );
}

/**
 * Helper: Extract accurate client IP (handling Cloudflare & Proxies).
 *
 * @return string
 */
function bpm_get_client_ip_address() {
	$ip_keys = array( 'HTTP_CF_CONNECTING_IP', 'HTTP_X_REAL_IP', 'HTTP_X_FORWARDED_FOR', 'REMOTE_ADDR' );
	foreach ( $ip_keys as $key ) {
		if ( ! empty( $_SERVER[ $key ] ) ) {
			$ip_list = explode( ',', sanitize_text_field( wp_unslash( $_SERVER[ $key ] ) ) );
			$ip      = trim( $ip_list[0] );
			if ( filter_var( $ip, FILTER_VALIDATE_IP ) ) {
				return $ip;
			}
		}
	}
	return '0.0.0.0';
}

/**
 * Helper: Clean phone numbers for exact comparisons.
 *
 * @param string $phone Raw phone input.
 * @return string
 */
function bpm_clean_phone_number( $phone ) {
	$bangla  = array( '০', '১', '২', '৩', '৪', '৫', '৬', '৭', '৮', '৯' );
	$english = array( '0', '1', '2', '3', '4', '5', '6', '7', '8', '9' );
	$phone   = str_replace( $bangla, $english, (string) $phone );
	$clean   = preg_replace( '/[^0-9]/', '', $phone );

	if ( '' === $clean ) {
		return '';
	}

	if ( 0 === strpos( $clean, '880' ) ) {
		$clean = '0' . substr( $clean, 3 );
	} elseif ( 10 === strlen( $clean ) && 0 !== strpos( $clean, '0' ) ) {
		$clean = '0' . $clean;
	}

	return $clean;
}

/**
 * Helper: Check whether district/state represents Dhaka.
 *
 * @param string $district Raw district or billing state value.
 * @return bool
 */
function bpm_is_dhaka_district( $district ) {
	$normalized = strtolower( trim( (string) $district ) );
	if ( '' === $normalized ) {
		return false;
	}

	$dhaka_tokens = array( 'dhaka', 'bd-13', 'ঢাকা', 'dhaka district' );
	return in_array( $normalized, $dhaka_tokens, true );
}

/**
 * Helper: Resolve current selected district from POST, WC Customer, or WC Session.
 *
 * @return string
 */
function bpm_resolve_checkout_district() {
	// phpcs:disable WordPress.Security.NonceVerification.Missing
	if ( ! empty( $_POST['bpm_zilla'] ) ) {
		return sanitize_text_field( wp_unslash( $_POST['bpm_zilla'] ) );
	}
	if ( ! empty( $_POST['billing_state'] ) ) {
		return sanitize_text_field( wp_unslash( $_POST['billing_state'] ) );
	}
	// phpcs:enable WordPress.Security.NonceVerification.Missing

	if ( ! empty( $_POST['post_data'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$parsed = array();
		parse_str( sanitize_text_field( wp_unslash( $_POST['post_data'] ) ), $parsed ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
		if ( ! empty( $parsed['bpm_zilla'] ) ) {
			return sanitize_text_field( (string) $parsed['bpm_zilla'] );
		}
		if ( ! empty( $parsed['billing_state'] ) ) {
			return sanitize_text_field( (string) $parsed['billing_state'] );
		}
	}

	if ( function_exists( 'WC' ) && WC()->customer ) {
		$cust_state = (string) WC()->customer->get_billing_state();
		if ( '' !== trim( $cust_state ) ) {
			return $cust_state;
		}
	}

	return '';
}

/**
 * Helper: Resolve active payment method on checkout/cart.
 *
 * @return string
 */
function bpm_resolve_selected_payment_method() {
	// phpcs:disable WordPress.Security.NonceVerification.Missing
	if ( ! empty( $_POST['payment_method'] ) ) {
		return sanitize_key( wp_unslash( $_POST['payment_method'] ) );
	}
	if ( ! empty( $_POST['post_data'] ) ) {
		$parsed = array();
		parse_str( sanitize_text_field( wp_unslash( $_POST['post_data'] ) ), $parsed );
		if ( ! empty( $parsed['payment_method'] ) ) {
			return sanitize_key( (string) $parsed['payment_method'] );
		}
	}
	// phpcs:enable WordPress.Security.NonceVerification.Missing

	if ( function_exists( 'WC' ) && WC()->session ) {
		$chosen = (string) WC()->session->get( 'chosen_payment_method', '' );
		if ( '' !== $chosen ) {
			return sanitize_key( $chosen );
		}
	}

	return '';
}

/**
 * Helper: Calculate Advance COD fee info based on district & subtotal.
 *
 * @param string $district District name.
 * @param float  $subtotal Cart subtotal.
 * @return array{enabled:bool,active:bool,zone:string,zone_label:string,amount:int,min_amount:int}
 */
function bpm_get_advance_cod_calculation( $district = '', $subtotal = 0.0 ) {
	$enabled     = ( 'yes' === get_option( 'bpm_enable_advance_cod', 'no' ) );
	$fee_inside  = absint( get_option( 'bpm_cod_fee_inside', 70 ) );
	$fee_outside = absint( get_option( 'bpm_cod_fee_outside', 130 ) );
	$min_amount  = absint( get_option( 'bpm_cod_min_amount', 0 ) );

	$is_dhaka   = bpm_is_dhaka_district( $district );
	$zone       = $is_dhaka ? 'inside' : 'outside';
	$zone_label = $is_dhaka
		? __( 'Inside Dhaka (ঢাকার ভেতর)', 'bangladeshi-payments-mobile' )
		: __( 'Outside Dhaka (ঢাকার বাইরে)', 'bangladeshi-payments-mobile' );

	$amount = $is_dhaka ? $fee_inside : $fee_outside;
	$active = $enabled && $amount > 0 && ( $min_amount <= 0 || $subtotal >= $min_amount );

	return array(
		'enabled'    => $enabled,
		'active'     => $active,
		'zone'       => $zone,
		'zone_label' => $zone_label,
		'amount'     => $active ? $amount : 0,
		'min_amount' => $min_amount,
	);
}

/**
 * 1. CHECKOUT VALIDATION: Blacklists & Velocity Limiters.
 */
add_action( 'woocommerce_checkout_process', 'bpm_enforce_blacklist_and_velocity_rules' );
function bpm_enforce_blacklist_and_velocity_rules() {
	if ( ! bpm_verify_security_checkout_nonce() || ! function_exists( 'wc_add_notice' ) ) {
		return;
	}

	$phone       = isset( $_POST['billing_phone'] ) ? sanitize_text_field( wp_unslash( $_POST['billing_phone'] ) ) : '';
	$clean_phone = bpm_clean_phone_number( $phone );
	$client_ip   = bpm_get_client_ip_address();

	// 1A. Phone Blacklist Check.
	$raw_blocked_numbers = (string) get_option( 'bpm_blacklisted_numbers', '' );
	if ( '' !== $raw_blocked_numbers && '' !== $clean_phone ) {
		$blocked_list = array_filter( array_map( 'trim', explode( ',', $raw_blocked_numbers ) ) );
		foreach ( $blocked_list as $blocked_num ) {
			$clean_blocked = bpm_clean_phone_number( $blocked_num );
			if ( '' !== $clean_blocked && $clean_phone === $clean_blocked ) {
				wc_add_notice(
					__( 'দুঃখিত, এই মোবাইল নম্বর থেকে অর্ডার করা যাবে না। সাহায্যের জন্য আমাদের সাথে যোগাযোগ করুন।', 'bangladeshi-payments-mobile' ),
					'error'
				);
				return;
			}
		}
	}

	// 1B. IP Blacklist Check.
	$raw_blocked_ips = (string) get_option( 'bpm_blacklisted_ips', '' );
	if ( '' !== $raw_blocked_ips && '0.0.0.0' !== $client_ip ) {
		$blocked_ips = array_filter( array_map( 'trim', explode( ',', $raw_blocked_ips ) ) );
		if ( in_array( $client_ip, $blocked_ips, true ) ) {
			wc_add_notice(
				__( 'দুঃখিত, এই আইপি থেকে এখন নতুন অর্ডার নেওয়া যাচ্ছে না।', 'bangladeshi-payments-mobile' ),
				'error'
			);
			return;
		}
	}

	// 1C. Order Velocity / Rate Limiting per Phone.
	$max_orders = absint( get_option( 'bpm_max_orders_per_phone', 3 ) );
	$time_hours = absint( get_option( 'bpm_rate_limit_hours', 24 ) );

	if ( $max_orders > 0 && $time_hours > 0 && '' !== $clean_phone && function_exists( 'wc_get_orders' ) ) {
		$time_cutoff = time() - ( $time_hours * HOUR_IN_SECONDS );

		// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key, WordPress.DB.SlowDBQuery.slow_db_query_meta_value
		$recent_orders = wc_get_orders(
			array(
				'limit'        => $max_orders + 2,
				'date_created' => '>=' . $time_cutoff,
				'meta_key'     => '_billing_phone',
				'meta_value'   => $clean_phone,
				'meta_compare' => '=',
				'return'       => 'ids',
			)
		);

		if ( is_array( $recent_orders ) && count( $recent_orders ) >= $max_orders ) {
			wc_add_notice(
				sprintf(
					/* translators: 1: time window hours, 2: max orders count */
					__( 'আপনি শেষ %1$d ঘণ্টায় সর্বোচ্চ %2$d টি অর্ডার করেছেন। একটু পরে আবার চেষ্টা করুন।', 'bangladeshi-payments-mobile' ),
					$time_hours,
					$max_orders
				),
				'error'
			);
		}
	}
}

/**
 * 2. DUPLICATE TRANSACTION ID BLOCKER (bKash, Nagad, Rocket, Upay).
 */
add_action( 'woocommerce_checkout_process', 'bpm_enforce_duplicate_trx_id_blocker' );
function bpm_enforce_duplicate_trx_id_blocker() {
	if ( ! bpm_verify_security_checkout_nonce() || ! function_exists( 'wc_add_notice' ) || ! function_exists( 'wc_get_orders' ) ) {
		return;
	}

	if ( 'yes' !== get_option( 'bpm_enable_duplicate_trx_blocker', 'yes' ) ) {
		return;
	}

	$payment_method   = isset( $_POST['payment_method'] ) ? sanitize_key( wp_unslash( $_POST['payment_method'] ) ) : '';
	$allowed_gateways = array( 'bkash', 'nagad', 'rocket', 'upay' );

	if ( ! in_array( $payment_method, $allowed_gateways, true ) ) {
		return;
	}

	$trx_field_key = $payment_method . '_trx_id';
	$raw_trx_id    = isset( $_POST[ $trx_field_key ] ) ? sanitize_text_field( wp_unslash( $_POST[ $trx_field_key ] ) ) : '';

	if ( '' === trim( $raw_trx_id ) ) {
		return;
	}

	$clean_trx_id = strtoupper( trim( $raw_trx_id ) );
	$meta_key     = '_' . $payment_method . '_transaction_id';

	// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key, WordPress.DB.SlowDBQuery.slow_db_query_meta_value
	$existing_orders = wc_get_orders(
		array(
			'limit'        => 1,
			'status'       => array( 'wc-pending', 'wc-on-hold', 'wc-processing', 'wc-completed' ),
			'meta_key'     => $meta_key,
			'meta_value'   => $clean_trx_id,
			'meta_compare' => '=',
			'return'       => 'ids',
		)
	);

	if ( ! empty( $existing_orders ) ) {
		wc_add_notice(
			sprintf(
				/* translators: %s: Transaction ID */
				__( 'এই TrxID (%s) আগে অন্য একটি অর্ডারে ব্যবহার করা হয়েছে। সঠিক TrxID দিন।', 'bangladeshi-payments-mobile' ),
				$clean_trx_id
			),
			'error'
		);
	}
}

/**
 * 3. ADVANCE COD ENGINE: Add calculated Inside/Outside Dhaka fee to cart subtotal.
 *
 * @param WC_Cart $cart Cart object.
 */
add_action( 'woocommerce_cart_calculate_fees', 'bpm_apply_advance_cod_fee_to_subtotal', 25, 1 );
function bpm_apply_advance_cod_fee_to_subtotal( $cart ) {
	if ( is_admin() && ! defined( 'DOING_AJAX' ) ) {
		return;
	}

	if ( ! $cart instanceof WC_Cart || ( method_exists( $cart, 'is_empty' ) && $cart->is_empty() ) ) {
		return;
	}

	$payment_method = bpm_resolve_selected_payment_method();
	if ( 'cod' !== $payment_method ) {
		return;
	}

	$district = bpm_resolve_checkout_district();
	$subtotal = (float) $cart->get_subtotal();
	$calc     = bpm_get_advance_cod_calculation( $district, $subtotal );

	if ( $calc['active'] && $calc['amount'] > 0 ) {
		$fee_label = sprintf(
			/* translators: %s: Inside Dhaka or Outside Dhaka label */
			__( 'Advance Delivery Charge (%s)', 'bangladeshi-payments-mobile' ),
			$calc['zone_label']
		);
		$cart->add_fee( $fee_label, (float) $calc['amount'], false );
	}
}

/**
 * 4. ADVANCE COD ENGINE: Validate advance delivery charge confirmation on submit.
 */
add_action( 'woocommerce_checkout_process', 'bpm_enforce_advance_cod_rules' );
function bpm_enforce_advance_cod_rules() {
	if ( ! bpm_verify_security_checkout_nonce() || ! function_exists( 'wc_add_notice' ) ) {
		return;
	}

	$payment_method = isset( $_POST['payment_method'] ) ? sanitize_key( wp_unslash( $_POST['payment_method'] ) ) : '';
	if ( 'cod' !== $payment_method ) {
		return;
	}

	$district = bpm_resolve_checkout_district();
	$subtotal = ( function_exists( 'WC' ) && WC()->cart ) ? (float) WC()->cart->get_subtotal() : 0.0;
	$calc     = bpm_get_advance_cod_calculation( $district, $subtotal );

	if ( ! $calc['active'] || $calc['amount'] <= 0 ) {
		return;
	}

	$confirmed = isset( $_POST['bpm_advance_cod_confirm'] ) && 'yes' === sanitize_key( wp_unslash( $_POST['bpm_advance_cod_confirm'] ) );
	if ( ! $confirmed ) {
		wc_add_notice(
			sprintf(
				/* translators: 1: Zone label, 2: Advance delivery charge amount */
				__( '%1$s এর জন্য অগ্রিম ডেলিভারি চার্জ ৳%2$s এর বক্সে টিক দিন অথবা বিকাশ, নগদ বা রকেট বেছে নিন।', 'bangladeshi-payments-mobile' ),
				$calc['zone_label'],
				number_format_i18n( $calc['amount'] )
			),
			'error'
		);
	}
}

/**
 * 5. FRONTEND DISPLAY: Distinct, clean Advance COD card above payment gateways on checkout.
 */
add_action( 'woocommerce_before_payment_gateways', 'bpm_render_distinct_advance_cod_checkout_banner', 15 );
function bpm_render_distinct_advance_cod_checkout_banner() {
	if ( ! function_exists( 'is_checkout' ) || ! is_checkout() ) {
		return;
	}

	if ( 'yes' !== get_option( 'bpm_enable_advance_cod', 'no' ) ) {
		return;
	}

	$district = bpm_resolve_checkout_district();
	$subtotal = ( function_exists( 'WC' ) && WC()->cart ) ? (float) WC()->cart->get_subtotal() : 0.0;
	$calc     = bpm_get_advance_cod_calculation( $district, $subtotal );

	$fee_inside  = absint( get_option( 'bpm_cod_fee_inside', 70 ) );
	$fee_outside = absint( get_option( 'bpm_cod_fee_outside', 130 ) );
	$is_inside   = ( 'inside' === $calc['zone'] );
	?>
	<style id="bpm-advance-cod-checkout-style">
		.bpm-cod-zone-card {
			margin: 0 0 18px 0;
			padding: 16px 18px;
			border-radius: 12px;
			border: 1.5px solid <?php echo $is_inside ? '#10b981' : '#f59e0b'; ?>;
			background: <?php echo $is_inside ? 'linear-gradient(135deg, #ecfdf5 0%, #f0fdf4 100%)' : 'linear-gradient(135deg, #fffbeb 0%, #fef3c7 100%)'; ?>;
			box-shadow: 0 4px 14px rgba(15, 23, 42, 0.05);
		}
		.bpm-cod-zone-top {
			display: flex;
			align-items: center;
			justify-content: space-between;
			gap: 12px;
			flex-wrap: wrap;
			margin-bottom: 8px;
		}
		.bpm-cod-zone-badge {
			display: inline-flex;
			align-items: center;
			gap: 6px;
			padding: 4px 12px;
			border-radius: 999px;
			font-size: 12px;
			font-weight: 700;
			background: <?php echo $is_inside ? '#059669' : '#d97706'; ?>;
			color: #ffffff;
		}
		.bpm-cod-zone-amount {
			font-size: 16px;
			font-weight: 800;
			color: #0f172a;
		}
		.bpm-cod-zone-text {
			margin: 0;
			font-size: 13px;
			color: #334155;
			line-height: 1.5;
		}
		.bpm-cod-zone-sub {
			margin-top: 6px;
			font-size: 11.5px;
			color: #64748b;
		}
	</style>
	<div id="bpm_advance_cod_zone_banner" class="bpm-cod-zone-card">
		<div class="bpm-cod-zone-top">
			<span class="bpm-cod-zone-badge">
				<?php echo esc_html( $calc['zone_label'] ); ?>
				<?php if ( '' !== trim( $district ) ) : ?>
					&bull; <?php echo esc_html( $district ); ?>
				<?php endif; ?>
			</span>
			<span class="bpm-cod-zone-amount">
				+৳<?php echo esc_html( number_format_i18n( $is_inside ? $fee_inside : $fee_outside ) ); ?>
			</span>
		</div>
		<p class="bpm-cod-zone-text">
			<?php
			if ( $is_inside ) {
				printf(
					/* translators: %s: Inside Dhaka fee */
					esc_html__( 'আপনার জেলা ঢাকা সিলেক্ট থাকায় স্বয়ংক্রিয়ভাবে Inside Dhaka (৳%s) ডেলিভারি চার্জ সাবটোটালের সাথে যোগ হবে।', 'bangladeshi-payments-mobile' ),
					esc_html( number_format_i18n( $fee_inside ) )
				);
			} else {
				printf(
					/* translators: %s: Outside Dhaka fee */
					esc_html__( 'আপনার জেলা ঢাকার বাইরে থাকায় স্বয়ংক্রিয়ভাবে Outside Dhaka (৳%s) ডেলিভারি চার্জ সাবটোটালের সাথে যোগ হবে।', 'bangladeshi-payments-mobile' ),
					esc_html( number_format_i18n( $fee_outside ) )
				);
			}
			?>
		</p>
		<div class="bpm-cod-zone-sub">
			<?php
			printf(
				/* translators: 1: Inside Dhaka fee, 2: Outside Dhaka fee */
				esc_html__( 'নির্ধারিত হার: Inside Dhaka ৳%1$s | Outside Dhaka ৳%2$s (COD সিলেক্ট করলে সাবটোটালের সাথে যুক্ত হবে)।', 'bangladeshi-payments-mobile' ),
				esc_html( number_format_i18n( $fee_inside ) ),
				esc_html( number_format_i18n( $fee_outside ) )
			);
			?>
		</div>
	</div>
	<?php
}

/**
 * 6. COD GATEWAY DESCRIPTION: Append confirmation checkbox inside COD payment gateway description.
 *
 * @param string $description Gateway description HTML.
 * @param string $gateway_id  Gateway ID.
 * @return string
 */
add_filter( 'woocommerce_gateway_description', 'bpm_append_advance_cod_gateway_notice', 20, 2 );
function bpm_append_advance_cod_gateway_notice( $description, $gateway_id ) {
	if ( 'cod' !== $gateway_id || 'yes' !== get_option( 'bpm_enable_advance_cod', 'no' ) ) {
		return $description;
	}

	$district = bpm_resolve_checkout_district();
	$subtotal = ( function_exists( 'WC' ) && WC()->cart ) ? (float) WC()->cart->get_subtotal() : 0.0;
	$calc     = bpm_get_advance_cod_calculation( $district, $subtotal );

	$fee_inside  = absint( get_option( 'bpm_cod_fee_inside', 70 ) );
	$fee_outside = absint( get_option( 'bpm_cod_fee_outside', 130 ) );
	$selected_cd = ( 'inside' === $calc['zone'] ) ? $fee_inside : $fee_outside;

	$notice  = '<div class="bpm-advance-cod-box" style="margin-top:10px;padding:12px 14px;background:#fef2f2;border:1px solid #fecaca;border-radius:8px;color:#991b1b;font-size:12.5px;line-height:1.5;">';
	$notice .= '<strong>' . esc_html( $calc['zone_label'] ) . ' — ৳' . esc_html( number_format_i18n( $selected_cd ) ) . '</strong><br>';
	$notice .= sprintf(
		/* translators: 1: Inside Dhaka fee, 2: Outside Dhaka fee */
		esc_html__( 'ঢাকার ভেতর ৳%1$s এবং ঢাকার বাইরে ৳%2$s স্বয়ংক্রিয়ভাবে সাবটোটালের সাথে যুক্ত হবে।', 'bangladeshi-payments-mobile' ),
		esc_html( number_format_i18n( $fee_inside ) ),
		esc_html( number_format_i18n( $fee_outside ) )
	);

	$notice .= '<label style="display:flex;align-items:flex-start;gap:8px;margin-top:8px;cursor:pointer;font-weight:600;">';
	$notice .= '<input type="checkbox" name="bpm_advance_cod_confirm" value="yes" style="margin-top:3px;">';
	$notice .= '<span>' . esc_html__( 'আমি ডেলিভারি চার্জের নিয়ম মানতে রাজি আছি।', 'bangladeshi-payments-mobile' ) . '</span>';
	$notice .= '</label>';
	$notice .= '</div>';

	return $description . $notice;
}

/**
 * 7. CHECKOUT REACTIVITY: Trigger update_checkout when Zilla/State or payment method changes.
 */
add_action( 'wp_footer', 'bpm_enqueue_advance_cod_checkout_trigger' );
function bpm_enqueue_advance_cod_checkout_trigger() {
	if ( ! function_exists( 'is_checkout' ) || ! is_checkout() ) {
		return;
	}
	if ( function_exists( 'is_order_received_page' ) && is_order_received_page() ) {
		return;
	}
	if ( 'yes' !== get_option( 'bpm_enable_advance_cod', 'no' ) ) {
		return;
	}
	?>
	<script>
	jQuery(function($) {
		$(document.body).on('change', '#bpm_zilla, #billing_state, input[name="payment_method"]', function() {
			$(document.body).trigger('update_checkout');
		});
	});
	</script>
	<?php
}