<?php
/**
 * Plugin Name: Bangladeshi Payments Mobile
 * Plugin URI: https://devnahian.com/bangladeshi-payments-mobile/
 * Description: The ultimate enterprise WooCommerce MFS payment gateway for bKash, Nagad, Rocket, and Upay featuring offline QR codes, Advance COD fraud protection, thermal POS invoicing, and WhatsApp sales tools.
 * Version: 1.6.2
 * Author: Abdullah Nahian
 * Author URI: https://devnahian.com
 * Text Domain: bangladeshi-payments-mobile
 * Domain Path: /languages
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Requires at least: 5.6
 * Requires PHP: 7.4
 * WC requires at least: 5.0
 * WC tested up to: 9.3
 *
 * @package Bangladeshi_Payments_Mobile
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Define core constants.
define( 'BPM_VERSION', '1.6' );
define( 'BPM_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'BPM_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'BPM_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );

/**
 * Declare High-Performance Order Storage (HPOS) Compatibility.
 */
add_action( 'before_woocommerce_init', 'bpm_declare_hpos_compatibility' );
function bpm_declare_hpos_compatibility() {
	if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
		\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
	}
}

/**
 * Add Settings shortcut link on Plugins list page.
 *
 * @param array $links Array of action links.
 * @return array
 */
add_filter( 'plugin_action_links_' . BPM_PLUGIN_BASENAME, 'bpm_settings_link' );
function bpm_settings_link( $links ) {
	if ( ! is_array( $links ) ) {
		return array();
	}

	$settings_link = sprintf(
		'<a href="%s">%s</a>',
		esc_url( admin_url( 'admin.php?page=bangladeshi-payments-mobile' ) ),
		esc_html__( 'Settings', 'bangladeshi-payments-mobile' )
	);
	array_unshift( $links, $settings_link );
	return $links;
}

/**
 * ========================================================================
 * ENQUEUE FRONTEND & ADMIN CSS / JS ASSETS
 * ========================================================================
 */

// 1. Frontend CSS.
add_action( 'wp_enqueue_scripts', 'bpm_enqueue_frontend_assets' );
function bpm_enqueue_frontend_assets() {
	$css_file = BPM_PLUGIN_DIR . 'assets/css/bpm-frontend.css';
	$css_url  = BPM_PLUGIN_URL . 'assets/css/bpm-frontend.css';

	if ( file_exists( $css_file ) ) {
		$mtime = filemtime( $css_file );
		wp_enqueue_style(
			'bpm-frontend-css',
			$css_url,
			array(),
			false !== $mtime ? (string) $mtime : BPM_VERSION
		);
	}
}

// 2. Admin CSS.
add_action( 'admin_enqueue_scripts', 'bpm_enqueue_admin_assets' );
function bpm_enqueue_admin_assets() {
	if ( ! function_exists( 'get_current_screen' ) ) {
		return;
	}

	$screen = get_current_screen();

	$allowed_screens = array(
		'woocommerce_page_wc-settings',
		'woocommerce_page_wc-orders',
		'edit-shop_order',
		'shop_order',
	);

	if ( ! $screen || ( false === strpos( (string) $screen->id, 'bangladeshi-payments-mobile' ) && ! in_array( $screen->id, $allowed_screens, true ) ) ) {
		return;
	}

	$file_path = BPM_PLUGIN_DIR . 'assets/css/admin-style.css';
	$file_url  = BPM_PLUGIN_URL . 'assets/css/admin-style.css';

	if ( file_exists( $file_path ) ) {
		$mtime = filemtime( $file_path );
		wp_enqueue_style(
			'bpm-admin-css',
			$file_url,
			array( 'dashicons' ),
			false !== $mtime ? (string) $mtime : BPM_VERSION
		);
	}
}

/**
 * Initialize Plugin & Dependencies.
 */
add_action( 'plugins_loaded', 'bpm_init_plugin', 15 );
function bpm_init_plugin() {
	load_plugin_textdomain( 'bangladeshi-payments-mobile', false, dirname( BPM_PLUGIN_BASENAME ) . '/languages' );

	if ( ! class_exists( 'WC_Payment_Gateway' ) ) {
		add_action( 'admin_notices', 'bpm_woocommerce_missing_notice' );
		return;
	}

	// 1. Load Offline SVG QR Code Generator.
	if ( file_exists( BPM_PLUGIN_DIR . 'includes/bpm-qr-generator.php' ) ) {
		require_once BPM_PLUGIN_DIR . 'includes/bpm-qr-generator.php';
	}

	// 2. Load Unified Gateways (bKash, Nagad, Rocket, Upay).
	if ( file_exists( BPM_PLUGIN_DIR . 'includes/class-bpm-gateways.php' ) ) {
		require_once BPM_PLUGIN_DIR . 'includes/class-bpm-gateways.php';
	}

	// 3. Load Bangladesh Zilla & Upazilla Module (check both possible paths).
	if ( file_exists( BPM_PLUGIN_DIR . 'includes/class-bpm-zilla-upazilla.php' ) ) {
		require_once BPM_PLUGIN_DIR . 'includes/class-bpm-zilla-upazilla.php';
	} elseif ( file_exists( BPM_PLUGIN_DIR . 'includes/modules/class-bpm-zilla-upazilla.php' ) ) {
		require_once BPM_PLUGIN_DIR . 'includes/modules/class-bpm-zilla-upazilla.php';
	}

	// 4. Load Security & Optional Modules if present.
	$optional_modules = array(
		'includes/modules/class-bpm-partial-payment.php',
		'includes/modules/class-bpm-ip-blocker.php',
		'includes/modules/class-bpm-risk-score.php',
		'admin/bpm-thermal-invoice.php',
		'admin/bpm-menu.php',
	);

	foreach ( $optional_modules as $rel_path ) {
		if ( 'admin/bpm-thermal-invoice.php' === $rel_path && ! is_admin() ) {
			continue;
		}
		$full_path = BPM_PLUGIN_DIR . $rel_path;
		if ( file_exists( $full_path ) ) {
			require_once $full_path;
		}
	}

	// 5. Hook Gateways into WooCommerce.
	add_filter( 'woocommerce_payment_gateways', 'bpm_add_gateways' );

	// 6. Hook Dynamic Add to Cart & Place Order Button Text.
	bpm_init_button_text_filters();
}

/**
 * Register payment gateways into WooCommerce.
 *
 * @param array $gateways Registered gateway classes.
 * @return array
 */
function bpm_add_gateways( $gateways ) {
	if ( ! is_array( $gateways ) ) {
		$gateways = array();
	}

	$classes = array( 'WC_Gateway_bKash', 'WC_Gateway_Nagad', 'WC_Gateway_Rocket', 'WC_Gateway_Upay' );
	foreach ( $classes as $class_name ) {
		if ( class_exists( $class_name ) ) {
			$gateways[] = $class_name;
		}
	}

	return $gateways;
}

/**
 * Dynamic Button Text Customizer (Add to Cart & Place Order).
 */
function bpm_init_button_text_filters() {
	$cart_btn_text = get_option( 'bpm_custom_add_to_cart_text', '' );
	if ( is_string( $cart_btn_text ) && '' !== trim( $cart_btn_text ) ) {
		add_filter( 'woocommerce_product_single_add_to_cart_text', 'bpm_get_custom_add_to_cart_text', 25, 1 );
		add_filter( 'woocommerce_product_add_to_cart_text', 'bpm_get_custom_add_to_cart_text', 25, 1 );
	}

	$place_order_text = get_option( 'bpm_custom_place_order_text', '' );
	if ( is_string( $place_order_text ) && '' !== trim( $place_order_text ) ) {
		add_filter( 'woocommerce_order_button_text', 'bpm_get_custom_place_order_text', 25, 1 );
	}
}

/**
 * Return custom Add to Cart button label.
 *
 * @param string $default_text Default button text.
 * @return string
 */
function bpm_get_custom_add_to_cart_text( $default_text ) {
	$custom = get_option( 'bpm_custom_add_to_cart_text', '' );
	return ( is_string( $custom ) && '' !== trim( $custom ) ) ? wp_strip_all_tags( $custom ) : $default_text;
}

/**
 * Return custom Place Order button label.
 *
 * @param string $default_text Default button text.
 * @return string
 */
function bpm_get_custom_place_order_text( $default_text ) {
	$custom = get_option( 'bpm_custom_place_order_text', '' );
	return ( is_string( $custom ) && '' !== trim( $custom ) ) ? wp_strip_all_tags( $custom ) : $default_text;
}

/**
 * Helper to read field enable flag consistently across old and new option keys.
 *
 * @param string $key     Field slug.
 * @param string $default Default value ('yes' or 'no').
 * @return string
 */
function bpm_get_field_enabled_state( $key, $default = 'yes' ) {
	$new_val = get_option( "bpm_field_{$key}_enable", null );
	if ( null !== $new_val ) {
		return 'yes' === $new_val ? 'yes' : 'no';
	}
	$old_val = get_option( "bpm_field_{$key}", $default );
	return 'yes' === $old_val ? 'yes' : 'no';
}

/**
 * Individual Checkout Fields Toggle Filter.
 *
 * @param array $fields Checkout fields array.
 * @return array
 */
add_filter( 'woocommerce_checkout_fields', 'bpm_apply_individual_field_toggles', 50 );
function bpm_apply_individual_field_toggles( $fields ) {
	if ( ! is_array( $fields ) || ! isset( $fields['billing'] ) || ! is_array( $fields['billing'] ) ) {
		return $fields;
	}

	if ( 'no' === bpm_get_field_enabled_state( 'company', 'no' ) ) {
		unset( $fields['billing']['billing_company'] );
	}

	if ( 'no' === bpm_get_field_enabled_state( 'postcode', 'no' ) ) {
		unset( $fields['billing']['billing_postcode'] );
	}

	if ( 'no' === bpm_get_field_enabled_state( 'address_2', 'no' ) ) {
		unset( $fields['billing']['billing_address_2'] );
	}

	if ( 'no' === bpm_get_field_enabled_state( 'last_name', 'yes' ) ) {
		unset( $fields['billing']['billing_last_name'] );
		if ( isset( $fields['billing']['billing_first_name'] ) && is_array( $fields['billing']['billing_first_name'] ) ) {
			$fields['billing']['billing_first_name']['label'] = __( 'Full Name (পুরো নাম)', 'bangladeshi-payments-mobile' );
			$fields['billing']['billing_first_name']['class'] = array( 'form-row-wide' );
		}
	}

	if ( 'no' === bpm_get_field_enabled_state( 'email', 'yes' ) ) {
		unset( $fields['billing']['billing_email'] );
	}

	if ( 'no' === bpm_get_field_enabled_state( 'order_notes', 'yes' ) ) {
		add_filter( 'woocommerce_enable_order_comments', '__return_false', 20 );
	}

	return $fields;
}

/**
 * Make billing_email non-required when hidden on classic checkout.
 *
 * @param array $fields Required checkout fields.
 * @return array
 */
add_filter( 'woocommerce_checkout_required_fields', 'bpm_make_email_optional_if_hidden' );
function bpm_make_email_optional_if_hidden( $fields ) {
	if ( 'no' === bpm_get_field_enabled_state( 'email', 'yes' ) && is_array( $fields ) ) {
		unset( $fields['billing_email'] );
	}
	return $fields;
}

/**
 * Provide fallback email only during classic checkout processing if field is hidden & empty.
 */
add_action( 'woocommerce_checkout_process', 'bpm_skip_email_validation_if_hidden' );
function bpm_skip_email_validation_if_hidden() {
	if ( ! isset( $_POST['woocommerce-process-checkout-nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['woocommerce-process-checkout-nonce'] ) ), 'woocommerce-process_checkout' ) ) {
		return;
	}

	if ( 'no' !== bpm_get_field_enabled_state( 'email', 'yes' ) ) {
		return;
	}

	if ( empty( $_POST['billing_email'] ) ) {
		$host = wp_parse_url( home_url(), PHP_URL_HOST );
		$host = is_string( $host ) && '' !== $host ? preg_replace( '/[^a-z0-9.-]/i', '', $host ) : 'example.com';
		$_POST['billing_email'] = sanitize_email( 'guest-' . wp_generate_password( 8, false, false ) . '@' . $host );
	}
}

/**
 * Display Custom Delivery Notice Above Payment Gateways on Checkout.
 */
add_action( 'woocommerce_before_payment_gateways', 'bpm_render_delivery_notice_banner' );
function bpm_render_delivery_notice_banner() {
	if ( 'yes' !== get_option( 'bpm_enable_delivery_notice', 'no' ) ) {
		return;
	}

	$notice = get_option( 'bpm_delivery_notice_text', '' );
	if ( is_string( $notice ) && '' !== trim( $notice ) ) {
		echo '<div class="bpm-delivery-notice-banner" role="status" aria-live="polite">';
		echo '📢 ' . wp_kses_post( $notice );
		echo '</div>';
	}
}

/**
 * Automatically Apply Wallet Transfer Fee to WooCommerce Cart.
 *
 * @param WC_Cart $cart Cart instance.
 */
add_action( 'woocommerce_cart_calculate_fees', 'bpm_apply_gateway_fee', 20, 1 );
function bpm_apply_gateway_fee( $cart ) {
	if ( is_admin() && ! defined( 'DOING_AJAX' ) ) {
		return;
	}

	if ( ! $cart instanceof WC_Cart || ( method_exists( $cart, 'is_empty' ) && $cart->is_empty() ) ) {
		return;
	}

	if ( ! function_exists( 'WC' ) || ! WC()->session ) {
		return;
	}

	$chosen_gateway = WC()->session->get( 'chosen_payment_method' );
	if ( ! is_string( $chosen_gateway ) || '' === $chosen_gateway ) {
		return;
	}

	$supported = array(
		'bkash'  => array(
			'title' => __( 'bKash Fee', 'bangladeshi-payments-mobile' ),
			'rate'  => 1.85,
		),
		'nagad'  => array(
			'title' => __( 'Nagad Fee', 'bangladeshi-payments-mobile' ),
			'rate'  => 1.40,
		),
		'rocket' => array(
			'title' => __( 'Rocket Fee', 'bangladeshi-payments-mobile' ),
			'rate'  => 1.80,
		),
		'upay'   => array(
			'title' => __( 'Upay Fee', 'bangladeshi-payments-mobile' ),
			'rate'  => 1.40,
		),
	);

	if ( ! isset( $supported[ $chosen_gateway ] ) ) {
		return;
	}

	$gateway_settings = get_option( 'woocommerce_' . $chosen_gateway . '_settings', array() );
	if ( ! is_array( $gateway_settings ) ) {
		return;
	}

	$apply_charge = isset( $gateway_settings['apply_charge'] ) && 'yes' === $gateway_settings['apply_charge'];
	if ( ! $apply_charge ) {
		return;
	}

	$custom_rate = isset( $gateway_settings['wallet_charge'] ) && '' !== $gateway_settings['wallet_charge']
		? (float) $gateway_settings['wallet_charge']
		: (float) $supported[ $chosen_gateway ]['rate'];

	if ( $custom_rate <= 0 ) {
		return;
	}

	$cart_subtotal = (float) $cart->get_subtotal();
	$fee_amount    = ( $cart_subtotal * $custom_rate ) / 100;

	if ( $fee_amount > 0 ) {
		$cart->add_fee( $supported[ $chosen_gateway ]['title'], $fee_amount, false );
	}
}

/**
 * Context-aware missing WooCommerce notice.
 */
function bpm_woocommerce_missing_notice() {
	if ( ! current_user_can( 'activate_plugins' ) ) {
		return;
	}

	$is_installed = file_exists( WP_PLUGIN_DIR . '/woocommerce/woocommerce.php' );

	if ( $is_installed ) {
		$action_url  = wp_nonce_url(
			'plugins.php?action=activate&plugin=woocommerce%2Fwoocommerce.php',
			'activate-plugin_woocommerce/woocommerce.php'
		);
		$button_text = esc_html__( 'Activate WooCommerce', 'bangladeshi-payments-mobile' );
	} else {
		$action_url  = wp_nonce_url(
			self_admin_url( 'update.php?action=install-plugin&plugin=woocommerce' ),
			'install-plugin_woocommerce'
		);
		$button_text = esc_html__( 'Install WooCommerce', 'bangladeshi-payments-mobile' );
	}
	?>
	<div class="notice notice-error bpm-missing-notice-wrap" style="padding:12px;border-left-color:#d63638;">
		<p style="font-size:14px;margin:0 0 8px;">
			<strong><?php esc_html_e( 'Bangladeshi Payments Mobile requires WooCommerce', 'bangladeshi-payments-mobile' ); ?></strong>
		</p>
		<p style="margin:0 0 12px;color:#50575e;">
			<?php esc_html_e( 'This plugin requires WooCommerce to accept and manage mobile payments. Please install or activate WooCommerce to get started.', 'bangladeshi-payments-mobile' ); ?>
		</p>
		<p style="margin: 0;">
			<a href="<?php echo esc_url( $action_url ); ?>" class="button button-primary">
				<?php echo esc_html( $button_text ); ?>
			</a>
		</p>
	</div>
	<?php
}