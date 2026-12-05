<?php
/**
 * WooCommerce Orders Custom Columns (Pure Internal CSS Enterprise Edition).
 *
 * @package Bangladeshi_Payments_Mobile
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Register custom order list table columns (Legacy CPT & HPOS).
 *
 * @param array $columns Existing table columns.
 * @return array
 */
function bpm_register_order_columns( $columns ) {
	if ( ! is_array( $columns ) ) {
		return array();
	}

	$new_columns = array();

	foreach ( $columns as $key => $title ) {
		$new_columns[ $key ] = $title;
		if ( 'order_status' === $key ) {
			$new_columns['bpm_payment_info'] = esc_html__( 'Mobile Payment', 'bangladeshi-payments-mobile' );
		}
	}

	if ( ! isset( $new_columns['bpm_payment_info'] ) ) {
		$target_index = min( 4, count( $columns ) );
		$new_columns  = array_slice( $columns, 0, $target_index, true )
			+ array( 'bpm_payment_info' => esc_html__( 'Mobile Payment', 'bangladeshi-payments-mobile' ) )
			+ array_slice( $columns, $target_index, null, true );
	}

	return $new_columns;
}
add_filter( 'manage_edit-shop_order_columns', 'bpm_register_order_columns', 20 );
add_filter( 'manage_woocommerce_page_wc-orders_columns', 'bpm_register_order_columns', 20 );

/**
 * Make Mobile Payment column sortable.
 *
 * @param array $sortable_columns Sortable columns map.
 * @return array
 */
function bpm_sortable_order_columns( $sortable_columns ) {
	if ( ! is_array( $sortable_columns ) ) {
		$sortable_columns = array();
	}

	$sortable_columns['bpm_payment_info'] = 'payment_method';
	return $sortable_columns;
}
add_filter( 'manage_edit-shop_order_sortable_columns', 'bpm_sortable_order_columns' );
add_filter( 'woocommerce_shop_order_list_table_sortable_columns', 'bpm_sortable_order_columns' );

/**
 * Enqueue lightweight styles for custom order columns on order list screens.
 */
add_action( 'admin_head', 'bpm_enqueue_order_column_styles' );
function bpm_enqueue_order_column_styles() {
	if ( ! function_exists( 'get_current_screen' ) ) {
		return;
	}

	$screen = get_current_screen();
	if ( ! $screen || ! in_array( $screen->id, array( 'edit-shop_order', 'woocommerce_page_wc-orders' ), true ) ) {
		return;
	}
	?>
	<style id="bpm-order-column-inline-style">
		.column-bpm_payment_info { width: 190px; }
		.bpm-cell-wrapper { display: flex; flex-direction: column; gap: 5px; }
		.bpm-cell-header-row { display: flex; align-items: center; gap: 6px; flex-wrap: wrap; }
		.bpm-cell-gateway-pill { display: inline-flex; align-items: center; gap: 5px; padding: 2px 8px; border-radius: 999px; font-size: 11px; font-weight: 700; line-height: 1.3; }
		.bpm-cell-pill-dot { width: 6px; height: 6px; border-radius: 50%; display: inline-block; }
		.bpm-cell-acc-type { font-size: 11px; color: #64748b; }
		.bpm-cell-phone-row { display: inline-flex; align-items: center; gap: 5px; font-size: 12px; color: #334155; }
		.bpm-cell-phone-svg { width: 13px; height: 13px; fill: none; stroke: currentColor; stroke-width: 2; flex-shrink: 0; }
		.bpm-copy-pill { display: inline-flex; align-items: center; gap: 5px; padding: 2px 8px; border-radius: 6px; border: 1px solid #cbd5e1; background: #f8fafc; color: #0f172a; font-size: 11.5px; font-family: monospace; cursor: pointer; }
		.bpm-copy-pill:hover { border-color: #94a3b8; background: #f1f5f9; }
		.bpm-copy-icon { width: 12px; height: 12px; fill: none; stroke: currentColor; stroke-width: 2; flex-shrink: 0; }
		.bpm-cell-empty-dash, .bpm-cell-empty-proof { color: #94a3b8; font-size: 12px; }
	</style>
	<?php
}

/**
 * Populate column values for orders (Legacy CPT & HPOS).
 *
 * @param string       $column_name       Name of the column being displayed.
 * @param int|WC_Order $order_or_order_id Order instance or Order ID.
 */
function bpm_render_order_columns( $column_name, $order_or_order_id ) {
	if ( 'bpm_payment_info' !== $column_name ) {
		return;
	}

	if ( ! function_exists( 'wc_get_order' ) ) {
		return;
	}

	$order = ( $order_or_order_id instanceof WC_Order ) ? $order_or_order_id : wc_get_order( $order_or_order_id );

	if ( ! is_a( $order, 'WC_Order' ) ) {
		return;
	}

	$payment_method     = sanitize_key( (string) $order->get_payment_method() );
	$supported_gateways = array( 'bkash', 'nagad', 'rocket', 'upay' );

	if ( ! in_array( $payment_method, $supported_gateways, true ) ) {
		echo '<span class="bpm-cell-empty-dash">&ndash;</span>';
		return;
	}

	$brand_meta = array(
		'bkash'  => array( 'color' => '#E2136E', 'bg' => '#fdf2f8', 'border' => '#fbcfe8' ),
		'nagad'  => array( 'color' => '#ED1C24', 'bg' => '#fef2f2', 'border' => '#fecaca' ),
		'rocket' => array( 'color' => '#8C3494', 'bg' => '#faf5ff', 'border' => '#f3e8ff' ),
		'upay'   => array( 'color' => '#004B87', 'bg' => '#f0f9ff', 'border' => '#bae6fd' ),
	);

	$phone    = (string) $order->get_meta( "_{$payment_method}_phone", true );
	$trx_id   = (string) $order->get_meta( "_{$payment_method}_transaction_id", true );
	$meta_acc = (string) $order->get_meta( "_{$payment_method}_account_type", true );
	$brand    = isset( $brand_meta[ $payment_method ] ) ? $brand_meta[ $payment_method ] : array( 'color' => '#0f172a', 'bg' => '#f8fafc', 'border' => '#e2e8f0' );
	$title    = (string) $order->get_payment_method_title();
	$acc_type = '' !== $meta_acc ? ucfirst( $meta_acc ) : '';
	?>
	<div class="bpm-cell-wrapper">
		<div class="bpm-cell-header-row">
			<span class="bpm-cell-gateway-pill" style="background: <?php echo esc_attr( $brand['bg'] ); ?>; color: <?php echo esc_attr( $brand['color'] ); ?>; border: 1px solid <?php echo esc_attr( $brand['border'] ); ?>;">
				<span class="bpm-cell-pill-dot" style="background: <?php echo esc_attr( $brand['color'] ); ?>;"></span>
				<?php echo esc_html( '' !== $title ? $title : ucfirst( $payment_method ) ); ?>
			</span>

			<?php if ( '' !== $acc_type ) : ?>
				<span class="bpm-cell-acc-type">
					(<?php echo esc_html( $acc_type ); ?>)
				</span>
			<?php endif; ?>
		</div>

		<?php if ( '' !== $phone ) : ?>
			<div class="bpm-cell-phone-row">
				<svg class="bpm-cell-phone-svg" viewBox="0 0 24 24" aria-hidden="true"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"></path></svg>
				<span class="bpm-cell-phone-num"><?php echo esc_html( $phone ); ?></span>
			</div>
		<?php endif; ?>

		<?php if ( '' !== $trx_id ) : ?>
			<div>
				<button
					type="button"
					class="bpm-copy-pill bpm-col-copy-btn"
					title="<?php esc_attr_e( 'Click to copy TrxID', 'bangladeshi-payments-mobile' ); ?>"
					data-trx="<?php echo esc_attr( $trx_id ); ?>"
				>
					<span><?php echo esc_html( $trx_id ); ?></span>
					<svg class="bpm-copy-icon" viewBox="0 0 24 24" aria-hidden="true"><rect x="9" y="9" width="13" height="13" rx="2" ry="2"></rect><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"></path></svg>
				</button>
			</div>
		<?php endif; ?>

		<?php if ( '' === $phone && '' === $trx_id ) : ?>
			<span class="bpm-cell-empty-proof"><?php esc_html_e( 'No proof entered', 'bangladeshi-payments-mobile' ); ?></span>
		<?php endif; ?>
	</div>
	<?php
}
add_action( 'manage_shop_order_posts_custom_column', 'bpm_render_order_columns', 25, 2 );
add_action( 'manage_woocommerce_page_wc-orders_custom_column', 'bpm_render_order_columns', 25, 2 );

/**
 * Enqueue unified lightweight JavaScript copy handler in admin footer.
 */
add_action( 'admin_footer', 'bpm_order_columns_script' );
function bpm_order_columns_script() {
	if ( ! function_exists( 'get_current_screen' ) ) {
		return;
	}

	$screen = get_current_screen();
	if ( ! $screen || ! in_array( $screen->id, array( 'edit-shop_order', 'woocommerce_page_wc-orders' ), true ) ) {
		return;
	}
	?>
	<script>
	jQuery(function($) {
		function bpmColFallbackCopy(text) {
			var $ta = $('<textarea>').val(text).css({ position: 'fixed', left: '-9999px' }).appendTo('body');
			$ta[0].select();
			try {
				document.execCommand('copy');
			} catch (err) {}
			$ta.remove();
		}

		$(document).on('click', '.bpm-col-copy-btn', function() {
			var $btn = $(this);
			var text = String($btn.data('trx') || '');
			if (!text || $btn.data('copying')) {
				return;
			}
			$btn.data('copying', true);

			var markCopied = function() {
				var originalHtml = $btn.html();
				$btn.html('<span style="color:#059669;font-weight:700;">&#10003; Copied</span>').css({
					borderColor: '#10b981',
					background: '#ecfdf5'
				});
				setTimeout(function() {
					$btn.html(originalHtml).css({
						borderColor: '#cbd5e1',
						background: '#f8fafc'
					});
					$btn.data('copying', false);
				}, 1400);
			};

			if (navigator.clipboard && navigator.clipboard.writeText) {
				navigator.clipboard.writeText(text).then(markCopied).catch(function() {
					bpmColFallbackCopy(text);
					markCopied();
				});
			} else {
				bpmColFallbackCopy(text);
				markCopied();
			}
		});
	});
	</script>
	<?php
}