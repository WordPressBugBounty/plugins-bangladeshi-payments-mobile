<?php
/**
 * Local Offline SVG QR Code Generator for Bangladeshi Mobile Wallets.
 * Renders standard-compliant scannable SVG QR codes without external API calls.
 *
 * @package Bangladeshi_Payments_Mobile
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Build a scannable QR matrix (Byte Mode, Version 2, ECC Level L, Mask 0) for up to 32 bytes.
 *
 * @param string $data Payload string (e.g., 017XXXXXXXX).
 * @return array{size:int,modules:array<int,array<int,bool>>}|null
 */
function bpm_local_qr_build_matrix( $data ) {
	$data = (string) $data;
	if ( '' === $data ) {
		return null;
	}

	$bytes = array_values( unpack( 'C*', $data ) );
	$len   = count( $bytes );

	// Use Version 2 (25x25, 32 data codewords, 10 ECC codewords, ECC Level L) for strings up to 32 bytes.
	if ( $len > 32 ) {
		return null;
	}

	$data_cap = 32;
	$ecc_cap  = 10;

	// 1. Data bit stream: Mode (0100 = 4) + 8-bit length + payload bytes + up to 4 zero terminator bits.
	$bits = array();
	$push = static function ( $val, $width ) use ( &$bits ) {
		for ( $i = $width - 1; $i >= 0; $i-- ) {
			$bits[] = ( ( $val >> $i ) & 1 ) ? 1 : 0;
		}
	};

	$push( 4, 4 );
	$push( $len, 8 );
	foreach ( $bytes as $b ) {
		$push( $b, 8 );
	}

	$max_data_bits = $data_cap * 8;
	$term          = min( 4, max( 0, $max_data_bits - count( $bits ) ) );
	$push( 0, $term );

	while ( count( $bits ) % 8 !== 0 ) {
		$bits[] = 0;
	}

	$data_cw = array();
	for ( $i = 0, $n = count( $bits ); $i < $n; $i += 8 ) {
		$byte_val = 0;
		for ( $j = 0; $j < 8; $j++ ) {
			$byte_val = ( $byte_val << 1 ) | $bits[ $i + $j ];
		}
		$data_cw[] = $byte_val;
	}

	$pad_seq = array( 0xEC, 0x11 );
	$p_idx   = 0;
	while ( count( $data_cw ) < $data_cap ) {
		$data_cw[] = $pad_seq[ $p_idx % 2 ];
		$p_idx++;
	}

	// 2. Galois Field GF(2^8) tables for primitive polynomial x^8 + x^4 + x^3 + x^2 + 1 (0x11D).
	$exp = array_fill( 0, 512, 0 );
	$log = array_fill( 0, 256, 0 );
	$val = 1;
	for ( $i = 0; $i < 255; $i++ ) {
		$exp[ $i ] = $val;
		$log[ $val ] = $i;
		$val       <<= 1;
		if ( $val & 0x100 ) {
			$val ^= 0x11D;
		}
	}
	for ( $i = 255; $i < 512; $i++ ) {
		$exp[ $i ] = $exp[ $i - 255 ];
	}

	// Generator polynomial of degree $ecc_cap (10).
	$gen = array( 1 );
	for ( $step = 0; $step < $ecc_cap; $step++ ) {
		$next = array_fill( 0, count( $gen ) + 1, 0 );
		for ( $i = 0, $g_len = count( $gen ); $i < $g_len; $i++ ) {
			$next[ $i ] ^= $gen[ $i ];
			if ( 0 !== $gen[ $i ] ) {
				$prod = $exp[ ( $log[ $gen[ $i ] ] + $step ) % 255 ];
				$next[ $i + 1 ] ^= $prod;
			}
		}
		$gen = $next;
	}

	$work = array_merge( $data_cw, array_fill( 0, $ecc_cap, 0 ) );
	for ( $i = 0; $i < $data_cap; $i++ ) {
		$lead = $work[ $i ];
		if ( 0 !== $lead ) {
			$lead_log = $log[ $lead ];
			for ( $j = 0; $j <= $ecc_cap; $j++ ) {
				if ( 0 !== $gen[ $j ] ) {
					$work[ $i + $j ] ^= $exp[ ( $lead_log + $log[ $gen[ $j ] ] ) % 255 ];
				}
			}
		}
	}
	$ecc_cw = array_slice( $work, $data_cap, $ecc_cap );

	// Full bit stream: 32 data CW + 10 ECC CW + 7 remainder bits for Version 2.
	$stream = array();
	foreach ( array_merge( $data_cw, $ecc_cw ) as $cw ) {
		for ( $b = 7; $b >= 0; $b-- ) {
			$stream[] = ( ( $cw >> $b ) & 1 ) ? 1 : 0;
		}
	}
	for ( $r = 0; $r < 7; $r++ ) {
		$stream[] = 0;
	}

	// 3. Initialize 25x25 Version 2 matrix.
	$dim     = 25;
	$grid    = array_fill( 0, $dim, array_fill( 0, $dim, false ) );
	$reserved = array_fill( 0, $dim, array_fill( 0, $dim, false ) );

	$set_cell = static function ( $r, $c, $is_dark, $is_res = true ) use ( &$grid, &$reserved, $dim ) {
		if ( $r < 0 || $r >= $dim || $c < 0 || $c >= $dim ) {
			return;
		}
		$grid[ $r ][ $c ]     = (bool) $is_dark;
		$reserved[ $r ][ $c ] = (bool) $is_res;
	};

	// Finder patterns (7x7 + 1-module white separator).
	$draw_finder = static function ( $top, $left ) use ( $set_cell ) {
		for ( $r = -1; $r <= 7; $r++ ) {
			for ( $c = -1; $c <= 7; $c++ ) {
				$dark = false;
				if ( $r >= 0 && $r <= 6 && $c >= 0 && $c <= 6 ) {
					$on_ring = ( 0 === $r || 6 === $r || 0 === $c || 6 === $c );
					$on_core = ( $r >= 2 && $r <= 4 && $c >= 2 && $c <= 4 );
					$dark    = ( $on_ring || $on_core );
				}
				$set_cell( $top + $r, $left + $c, $dark, true );
			}
		}
	};

	$draw_finder( 0, 0 );
	$draw_finder( 0, $dim - 7 );
	$draw_finder( $dim - 7, 0 );

	// Alignment pattern centered at (18, 18) for Version 2.
	for ( $r = -2; $r <= 2; $r++ ) {
		for ( $c = -2; $c <= 2; $c++ ) {
			$dark = ( abs( $r ) === 2 || abs( $c ) === 2 || ( 0 === $r && 0 === $c ) );
			$set_cell( 18 + $r, 18 + $c, $dark, true );
		}
	}

	// Timing patterns on row 6 and col 6.
	for ( $i = 8; $i <= 16; $i++ ) {
		$dark = ( 0 === ( $i % 2 ) );
		$set_cell( 6, $i, $dark, true );
		$set_cell( $i, 6, $dark, true );
	}

	// Dark module at (4 * 2 + 9, 8) = (17, 8).
	$set_cell( 17, 8, true, true );

	// Reserve format information cells.
	for ( $i = 0; $i < 8; $i++ ) {
		$set_cell( 8, $i, false, true );
		$set_cell( $i, 8, false, true );
		$set_cell( 8, $dim - 1 - $i, false, true );
		$set_cell( $dim - 1 - $i, 8, false, true );
	}
	$set_cell( 8, 8, false, true );

	// 4. Zigzag data placement with Mask 0: (r + c) % 2 === 0.
	$s_idx = 0;
	$s_max = count( $stream );
	$going_up = true;

	for ( $col = $dim - 1; $col >= 1; $col -= 2 ) {
		if ( 6 === $col ) {
			$col = 5;
		}

		if ( $going_up ) {
			for ( $row = $dim - 1; $row >= 0; $row-- ) {
				foreach ( array( $col, $col - 1 ) as $c ) {
					if ( ! $reserved[ $row ][ $c ] ) {
						$bit  = ( $s_idx < $s_max ) ? $stream[ $s_idx ] : 0;
						$mask = ( 0 === ( ( $row + $c ) % 2 ) ) ? 1 : 0;
						$grid[ $row ][ $c ] = ( 1 === ( $bit ^ $mask ) );
						$s_idx++;
					}
				}
			}
		} else {
			for ( $row = 0; $row < $dim; $row++ ) {
				foreach ( array( $col, $col - 1 ) as $c ) {
					if ( ! $reserved[ $row ][ $c ] ) {
						$bit  = ( $s_idx < $s_max ) ? $stream[ $s_idx ] : 0;
						$mask = ( 0 === ( ( $row + $c ) % 2 ) ) ? 1 : 0;
						$grid[ $row ][ $c ] = ( 1 === ( $bit ^ $mask ) );
						$s_idx++;
					}
				}
			}
		}

		$going_up = ! $going_up;
	}

	// 5. Format bits for ECC Level L (01) + Mask 0 (000) -> 111011111000100.
	$fmt = array( 1, 1, 1, 0, 1, 1, 1, 1, 1, 0, 0, 0, 1, 0, 0 );

	$tl_map = array(
		array( 0, 8 ),
		array( 1, 8 ),
		array( 2, 8 ),
		array( 3, 8 ),
		array( 4, 8 ),
		array( 5, 8 ),
		array( 7, 8 ),
		array( 8, 8 ),
		array( 8, 7 ),
		array( 8, 5 ),
		array( 8, 4 ),
		array( 8, 3 ),
		array( 8, 2 ),
		array( 8, 1 ),
		array( 8, 0 ),
	);

	for ( $i = 0; $i < 15; $i++ ) {
		list( $r, $c ) = $tl_map[ $i ];
		$grid[ $r ][ $c ] = ( 1 === $fmt[ $i ] );
	}

	for ( $i = 0; $i < 7; $i++ ) {
		$grid[ $dim - 1 - $i ][ 8 ] = ( 1 === $fmt[ $i ] );
	}
	for ( $i = 7; $i < 15; $i++ ) {
		$grid[ 8 ][ $dim - 15 + $i ] = ( 1 === $fmt[ $i ] );
	}

	return array(
		'size'    => $dim,
		'modules' => $grid,
	);
}

/**
 * Generate a local SVG QR Code for mobile wallet account numbers.
 *
 * @param string $text  Mobile number.
 * @param int    $size  Size in pixels.
 * @param string $color Hex color.
 * @return string
 */
function bpm_generate_qr_svg( $text, $size = 130, $color = '#E2136E' ) {
	$clean_number = preg_replace( '/[^0-9]/', '', (string) $text );
	if ( '' === $clean_number ) {
		return '';
	}

	$matrix = bpm_local_qr_build_matrix( $clean_number );
	if ( ! is_array( $matrix ) || empty( $matrix['modules'] ) ) {
		return '';
	}

	$pixel_size = max( 80, min( 400, absint( $size ) ) );
	$hex_color  = sanitize_hex_color( (string) $color );
	$fill_color = $hex_color ? $hex_color : '#0f172a';

	$dim         = (int) $matrix['size'];
	$quiet_zone  = 3;
	$total_units = $dim + ( $quiet_zone * 2 );
	$aria_label  = esc_attr__( 'Wallet QR Code', 'bangladeshi-payments-mobile' );

	$rects = '';
	for ( $r = 0; $r < $dim; $r++ ) {
		for ( $c = 0; $c < $dim; $c++ ) {
			if ( ! empty( $matrix['modules'][ $r ][ $c ] ) ) {
				$x      = $c + $quiet_zone;
				$y      = $r + $quiet_zone;
				$rects .= '<rect x="' . esc_attr( $x ) . '" y="' . esc_attr( $y ) . '" width="1" height="1" />';
			}
		}
	}

	return sprintf(
		'<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 %1$d %1$d" width="%2$d" height="%2$d" class="bpm-wallet-qr-code" role="img" aria-label="%3$s"><rect width="100%%" height="100%%" fill="#ffffff" /><g fill="%4$s">%5$s</g></svg>',
		$total_units,
		$pixel_size,
		$aria_label,
		esc_attr( $fill_color ),
		$rects // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	);
}

/**
 * Enqueue Internal Styles for Local QR Code Component.
 */
add_action( 'admin_head', 'bpm_enqueue_qr_component_styles' );
add_action( 'wp_head', 'bpm_enqueue_qr_component_styles' );
function bpm_enqueue_qr_component_styles() {
	?>
	<style id="bpm-wallet-qr-code-style">
		.bpm-wallet-qr-code {
			display: inline-block;
			border-radius: 6px;
			background: #ffffff;
			padding: 4px;
			border: 1px solid #e2e8f0;
			box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
			max-width: 100%;
			height: auto;
		}
	</style>
	<?php
}