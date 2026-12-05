<?php
/**
 * Bangladesh 64 Districts (Zilla) & Upazilla Dynamic Checkout Fields.
 *
 * @package Bangladeshi_Payments_Mobile
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Get Bangladesh Zilla => Upazilla/Thana map.
 *
 * @return array<string, array<int, string>>
 */
function bpm_get_bd_zilla_upazilla_data() {
	return array(
		'Dhaka' => array(
			'Adabor', 'Badda', 'Bangshal', 'Bimanbandar', 'Cantonment', 'Chowkbazar', 'Dakshin Khan', 'Darus Salam',
			'Demra', 'Dhamrai', 'Dhanmondi', 'Dohar', 'Gandaria', 'Gulshan', 'Hazaribagh', 'Jatrabari',
			'Kadamtali', 'Kafrul', 'Kalabagan', 'Kamrangirchar', 'Keraniganj', 'Khilgaon', 'Khilkhet', 'Kotwali',
			'Lalbagh', 'Mirpur', 'Mohammadpur', 'Motijheel', 'Nawabganj', 'New Market', 'Pallabi', 'Paltan',
			'Ramna', 'Rampura', 'Sabujbagh', 'Shah Ali', 'Shahbagh', 'Sher-e-Bangla Nagar', 'Shyampur',
			'Tejgaon', 'Tejgaon Industrial Area', 'Turag', 'Uttar Khan', 'Uttara', 'Wari',
		),
		'Gazipur' => array(
			'Gazipur Sadar', 'Kaliakoir', 'Kaliganj', 'Kapasia', 'Sreepur', 'Tongi',
		),
		'Narayanganj' => array(
			'Araihazar', 'Bandar', 'Narayanganj Sadar', 'Rupganj', 'Sonargaon',
		),
		'Narsingdi' => array(
			'Belabo', 'Monohardi', 'Narsingdi Sadar', 'Palash', 'Raipura', 'Shibpur',
		),
		'Manikganj' => array(
			'Daulatpur', 'Ghior', 'Harirampur', 'Manikganj Sadar', 'Saturia', 'Shibalaya', 'Singair',
		),
		'Munshiganj' => array(
			'Gazaria', 'Lohajang', 'Munshiganj Sadar', 'Sirajdikhan', 'Sreenagar', 'Tongibari',
		),
		'Tangail' => array(
			'Basail', 'Bhuapur', 'Delduar', 'Dhanbari', 'Ghatail', 'Gopalpur', 'Kalihati', 'Madhupur',
			'Mirzapur', 'Nagarpur', 'Sakhipur', 'Tangail Sadar',
		),
		'Kishoreganj' => array(
			'Austagram', 'Bajitpur', 'Bhairab', 'Hossainpur', 'Itna', 'Karimganj', 'Katiadi', 'Kishoreganj Sadar',
			'Kuliarchar', 'Mithamain', 'Nikli', 'Pakundia',
		),
		'Faridpur' => array(
			'Alfadanga', 'Bhanga', 'Boalmari', 'Charbhadrasan', 'Faridpur Sadar', 'Madhukhali', 'Nagarkanda', 'Sadarpur', 'Saltha',
		),
		'Gopalganj' => array(
			'Gopalganj Sadar', 'Kashiani', 'Kotalipara', 'Muksudpur', 'Tungipara',
		),
		'Madaripur' => array(
			'Kalkini', 'Madaripur Sadar', 'Rajoir', 'Shibchar',
		),
		'Rajbari' => array(
			'Baliakandi', 'Goalandaghat', 'Kalukhali', 'Pangsha', 'Rajbari Sadar',
		),
		'Shariatpur' => array(
			'Bhedarganj', 'Damudya', 'Gosairhat', 'Naria', 'Shariatpur Sadar', 'Zajira',
		),
		'Chattogram' => array(
			'Anwara', 'Banshkhali', 'Boalkhali', 'Chandanaish', 'Chattogram Sadar', 'Fatikchhari', 'Hathazari',
			'Lohagara', 'Mirsharai', 'Patiya', 'Rangunia', 'Raozan', 'Sandwip', 'Satkania', 'Sitakunda',
		),
		'Cox\'s Bazar' => array(
			'Chakaria', 'Cox\'s Bazar Sadar', 'Eidgaon', 'Kutubdia', 'Maheshkhali', 'Pekua', 'Ramu', 'Teknaf', 'Ukhia',
		),
		'Cumilla' => array(
			'Barura', 'Brahmanpara', 'Burichang', 'Chandina', 'Chauddagram', 'Cumilla Sadar', 'Cumilla Sadar South',
			'Daudkandi', 'Debidwar', 'Homna', 'Laksam', 'Lalmai', 'Meghna', 'Monoharganj', 'Muradnagar', 'Nangalkot', 'Titas',
		),
		'Brahmanbaria' => array(
			'Akhaura', 'Ashuganj', 'Bancharampur', 'Bijoynagar', 'Brahmanbaria Sadar', 'Kasba', 'Nabinagar', 'Nasirnagar', 'Sarail',
		),
		'Chandpur' => array(
			'Chandpur Sadar', 'Faridganj', 'Haimchar', 'Haziganj', 'Kachua', 'Matlab Dakshin', 'Matlab Uttar', 'Shahrasti',
		),
		'Feni' => array(
			'Chhagalnaiya', 'Daganbhuiyan', 'Feni Sadar', 'Fulgazi', 'Parshuram', 'Sonagazi',
		),
		'Lakshmipur' => array(
			'Kamalnagar', 'Lakshmipur Sadar', 'Raipur', 'Ramganj', 'Ramgati',
		),
		'Noakhali' => array(
			'Begumganj', 'Chatkhil', 'Companiganj', 'Hatiya', 'Kabirhat', 'Noakhali Sadar', 'Senbagh', 'Sonaimuri', 'Subarnachar',
		),
		'Bandarban' => array(
			'Ali Kadam', 'Bandarban Sadar', 'Lama', 'Naikhongchhari', 'Rowangchhari', 'Ruma', 'Thanchi',
		),
		'Khagrachhari' => array(
			'Dighinala', 'Guimara', 'Khagrachhari Sadar', 'Lakshmichhari', 'Mahalchhari', 'Manikchhari', 'Matiranga', 'Panchhari', 'Ramgarh',
		),
		'Rangamati' => array(
			'Bagaichhari', 'Barkal', 'Belaichhari', 'Juraichhari', 'Kaptai', 'Kawkhali', 'Langadu', 'Naniarchar', 'Rajasthali', 'Rangamati Sadar',
		),
		'Sylhet' => array(
			'Balaganj', 'Beanibazar', 'Bishwanath', 'Companiganj', 'Dakshin Surma', 'Fenchuganj', 'Golapganj',
			'Gowainghat', 'Jaintiapur', 'Kanaighat', 'Osmani Nagar', 'Sylhet Sadar', 'Zakiganj',
		),
		'Moulvibazar' => array(
			'Barlekha', 'Juri', 'Kamalganj', 'Kulaura', 'Moulvibazar Sadar', 'Rajnagar', 'Sreemangal',
		),
		'Habiganj' => array(
			'Ajmiriganj', 'Bahubal', 'Baniachong', 'Chunarughat', 'Habiganj Sadar', 'Lakhai', 'Madhabpur', 'Nabiganj',
		),
		'Sunamganj' => array(
			'Bishwamvarpur', 'Chhatak', 'Derai', 'Dharampasha', 'Dowarabazar', 'Jagannathpur', 'Jamalganj',
			'Madhyanagar', 'Shalla', 'Sunamganj Sadar', 'Tahirpur',
		),
		'Rajshahi' => array(
			'Bagha', 'Bagmara', 'Charghat', 'Durgapur', 'Godagari', 'Mohanpur', 'Paba', 'Puthia', 'Rajshahi Sadar', 'Tanore',
		),
		'Bogura' => array(
			'Adamdighi', 'Bogura Sadar', 'Dhunat', 'Dhupchanchia', 'Gabtali', 'Kahaloo', 'Nandigram', 'Sariakandi', 'Shajahanpur', 'Sherpur', 'Shibganj', 'Sonatola',
		),
		'Chapainawabganj' => array(
			'Bholahat', 'Chapainawabganj Sadar', 'Gomastapur', 'Nachole', 'Shibganj',
		),
		'Joypurhat' => array(
			'Akkelpur', 'Joypurhat Sadar', 'Kalai', 'Khetlal', 'Panchbibi',
		),
		'Naogaon' => array(
			'Atrai', 'Badalgachhi', 'Dhamoirhat', 'Manda', 'Mohadevpur', 'Naogaon Sadar', 'Niamatpur', 'Patnitala', 'Porsha', 'Raninagar', 'Sapahar',
		),
		'Natore' => array(
			'Bagatipara', 'Baraigram', 'Gurudaspur', 'Lalpur', 'Natore Sadar', 'Naldanga', 'Singra',
		),
		'Pabna' => array(
			'Atgharia', 'Bera', 'Bhangura', 'Chatmohar', 'Faridpur', 'Ishwardi', 'Pabna Sadar', 'Santhia', 'Sujanagar',
		),
		'Sirajganj' => array(
			'Belkuchi', 'Chauhali', 'Kamarkhanda', 'Kazipur', 'Raiganj', 'Shahjadpur', 'Sirajganj Sadar', 'Tarash', 'Ullapara',
		),
		'Rangpur' => array(
			'Badarganj', 'Gangachhara', 'Kaunia', 'Mithapukur', 'Pirgachha', 'Pirganj', 'Rangpur Sadar', 'Taraganj',
		),
		'Dinajpur' => array(
			'Birampur', 'Birganj', 'Biral', 'Bochaganj', 'Chirirbandar', 'Dinajpur Sadar', 'Fulbari', 'Ghoraghat', 'Hakimpur', 'Kaharole', 'Khansama', 'Nawabganj', 'Parbatipur',
		),
		'Gaibandha' => array(
			'Fulchhari', 'Gaibandha Sadar', 'Gobindaganj', 'Palashbari', 'Sadullapur', 'Saghata', 'Sundarganj',
		),
		'Kurigram' => array(
			'Bhurungamari', 'Char Rajibpur', 'Chilmari', 'Fulbari', 'Kurigram Sadar', 'Nageshwari', 'Rajarhat', 'Raomari', 'Ulipur',
		),
		'Lalmonirhat' => array(
			'Aditmari', 'Hatibandha', 'Kaliganj', 'Lalmonirhat Sadar', 'Patgram',
		),
		'Nilphamari' => array(
			'Dimla', 'Domar', 'Jaldhaka', 'Kishoreganj', 'Nilphamari Sadar', 'Saidpur',
		),
		'Panchagarh' => array(
			'Atwari', 'Boda', 'Debiganj', 'Panchagarh Sadar', 'Tetulia',
		),
		'Thakurgaon' => array(
			'Baliadangi', 'Haripur', 'Pirganj', 'Ranisankail', 'Thakurgaon Sadar',
		),
		'Khulna' => array(
			'Batiaghata', 'Dacope', 'Dumuria', 'Dighalia', 'Khulna Sadar', 'Koyra', 'Paikgachha', 'Phultala', 'Rupsa', 'Terokhada',
		),
		'Bagerhat' => array(
			'Bagerhat Sadar', 'Chitalmari', 'Fakirhat', 'Kachua', 'Mollahat', 'Mongla', 'Morrelganj', 'Rampal', 'Sharankhola',
		),
		'Chuadanga' => array(
			'Alamdanga', 'Chuadanga Sadar', 'Damurhuda', 'Jibannagar',
		),
		'Jashore' => array(
			'Abhaynagar', 'Bagherpara', 'Chaugachha', 'Jashore Sadar', 'Jhikargachha', 'Keshabpur', 'Manirampur', 'Sharsha',
		),
		'Jhenaidah' => array(
			'Harinakundu', 'Jhenaidah Sadar', 'Kaliganj', 'Kotchandpur', 'Maheshpur', 'Shailkupa',
		),
		'Kushtia' => array(
			'Bheramara', 'Daulatpur', 'Khoksa', 'Kushtia Sadar', 'Kumarkhali', 'Mirpur',
		),
		'Magura' => array(
			'Magura Sadar', 'Mohammadpur', 'Shalikha', 'Sreepur',
		),
		'Meherpur' => array(
			'Gangni', 'Meherpur Sadar', 'Mujibnagar',
		),
		'Narail' => array(
			'Kalia', 'Lohagara', 'Narail Sadar',
		),
		'Satkhira' => array(
			'Assasuni', 'Debhata', 'Kalaroa', 'Kaliganj', 'Satkhira Sadar', 'Shyamnagar', 'Tala',
		),
		'Barishal' => array(
			'Agailjhara', 'Babuganj', 'Bakerganj', 'Banaripara', 'Barishal Sadar', 'Gaurnadi', 'Hizla', 'Mehendiganj', 'Muladi', 'Wazirpur',
		),
		'Barguna' => array(
			'Amtali', 'Bamna', 'Barguna Sadar', 'Betagi', 'Patharghata', 'Taltali',
		),
		'Bhola' => array(
			'Bhola Sadar', 'Burhanuddin', 'Char Fasson', 'Daulatkhan', 'Lalmohan', 'Manpura', 'Tazumuddin',
		),
		'Jhalokathi' => array(
			'Jhalokathi Sadar', 'Kathalia', 'Nalchity', 'Rajapur',
		),
		'Patuakhali' => array(
			'Bauphal', 'Dashmina', 'Dumki', 'Galachipa', 'Kalapara', 'Mirzaganj', 'Patuakhali Sadar', 'Rangabali',
		),
		'Pirojpur' => array(
			'Bhandaria', 'Kawkhali', 'Mathbaria', 'Nazirpur', 'Nesarabad', 'Pirojpur Sadar', 'Zianagar',
		),
		'Mymensingh' => array(
			'Bhaluka', 'Dhobaura', 'Fulbaria', 'Gaffargaon', 'Gauripur', 'Haluaghat', 'Ishwarganj', 'Muktagachha',
			'Mymensingh Sadar', 'Nandail', 'Phulpur', 'Tarakanda', 'Trishal',
		),
		'Jamalpur' => array(
			'Bakshiganj', 'Dewanganj', 'Islampur', 'Jamalpur Sadar', 'Madarganj', 'Melandaha', 'Sarishabari',
		),
		'Netrokona' => array(
			'Atpara', 'Barhatta', 'Durgapur', 'Kalmakanda', 'Kendua', 'Khaliajuri', 'Madan', 'Mohanganj', 'Netrokona Sadar', 'Purbadhala',
		),
		'Sherpur' => array(
			'Jhenaigati', 'Nakla', 'Nalitabari', 'Sherpur Sadar', 'Sreebardi',
		),
	);
}

/**
 * Add Zilla & Upazilla fields to WooCommerce Checkout.
 *
 * @param array $fields Checkout fields.
 * @return array
 */
add_filter( 'woocommerce_checkout_fields', 'bpm_add_bd_zilla_upazilla_checkout_fields', 60 );
function bpm_add_bd_zilla_upazilla_checkout_fields( $fields ) {
	if ( ! is_array( $fields ) || ! isset( $fields['billing'] ) || ! is_array( $fields['billing'] ) ) {
		return $fields;
	}

	$data         = bpm_get_bd_zilla_upazilla_data();
	$zilla_keys   = array_keys( $data );
	$zilla_opts   = array( '' => __( 'জেলা নির্বাচন করুন (Select Zilla)', 'bangladeshi-payments-mobile' ) );
	foreach ( $zilla_keys as $zilla ) {
		$zilla_opts[ $zilla ] = $zilla;
	}

	$upazilla_opts = array( '' => __( 'আগে জেলা নির্বাচন করুন (Select Upazilla)', 'bangladeshi-payments-mobile' ) );

	$fields['billing']['bpm_zilla'] = array(
		'type'     => 'select',
		'label'    => __( 'জেলা (Zilla)', 'bangladeshi-payments-mobile' ),
		'required' => true,
		'class'    => array( 'form-row-first' ),
		'priority' => 65,
		'options'  => $zilla_opts,
	);

	$fields['billing']['bpm_upazilla'] = array(
		'type'     => 'select',
		'label'    => __( 'উপজেলা / থানা (Upazilla)', 'bangladeshi-payments-mobile' ),
		'required' => true,
		'class'    => array( 'form-row-last' ),
		'priority' => 66,
		'options'  => $upazilla_opts,
	);

	return $fields;
}

/**
 * Validate Zilla & Upazilla selection on checkout submit.
 */
add_action( 'woocommerce_checkout_process', 'bpm_validate_bd_zilla_upazilla_checkout' );
function bpm_validate_bd_zilla_upazilla_checkout() {
	if ( ! isset( $_POST['woocommerce-process-checkout-nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['woocommerce-process-checkout-nonce'] ) ), 'woocommerce-process_checkout' ) ) {
		return;
	}

	if ( ! function_exists( 'wc_add_notice' ) ) {
		return;
	}

	$data     = bpm_get_bd_zilla_upazilla_data();
	$zilla    = isset( $_POST['bpm_zilla'] ) ? sanitize_text_field( wp_unslash( $_POST['bpm_zilla'] ) ) : '';
	$upazilla = isset( $_POST['bpm_upazilla'] ) ? sanitize_text_field( wp_unslash( $_POST['bpm_upazilla'] ) ) : '';

	if ( '' === $zilla || ! isset( $data[ $zilla ] ) ) {
		wc_add_notice( __( 'অনুগ্রহ করে একটি সঠিক জেলা (Zilla) নির্বাচন করুন।', 'bangladeshi-payments-mobile' ), 'error' );
		return;
	}

	if ( '' === $upazilla || ! in_array( $upazilla, $data[ $zilla ], true ) ) {
		wc_add_notice( __( 'অনুগ্রহ করে নির্বাচিত জেলার একটি উপজেলা/থানা (Upazilla) নির্বাচন করুন।', 'bangladeshi-payments-mobile' ), 'error' );
	}
}

/**
 * Save Zilla & Upazilla to order meta and sync with billing_state / billing_city.
 *
 * @param WC_Order $order Order instance.
 * @param array    $data  Posted checkout data.
 */
add_action( 'woocommerce_checkout_create_order', 'bpm_save_bd_zilla_upazilla_to_order', 20, 2 );
function bpm_save_bd_zilla_upazilla_to_order( $order, $data ) {
	if ( ! is_a( $order, 'WC_Order' ) ) {
		return;
	}

	$map      = bpm_get_bd_zilla_upazilla_data();
	$zilla    = isset( $_POST['bpm_zilla'] ) ? sanitize_text_field( wp_unslash( $_POST['bpm_zilla'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing
	$upazilla = isset( $_POST['bpm_upazilla'] ) ? sanitize_text_field( wp_unslash( $_POST['bpm_upazilla'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing

	if ( '' !== $zilla && isset( $map[ $zilla ] ) ) {
		$order->update_meta_data( '_bpm_zilla', $zilla );
		$order->set_billing_state( $zilla );
	}

	if ( '' !== $upazilla ) {
		$order->update_meta_data( '_bpm_upazilla', $upazilla );
		$order->set_billing_city( $upazilla );
	}
}

/**
 * Display Zilla & Upazilla in WooCommerce Admin Order Billing Details.
 *
 * @param WC_Order $order Order instance.
 */
add_action( 'woocommerce_admin_order_data_after_billing_address', 'bpm_display_bd_zilla_upazilla_admin_meta', 15, 1 );
function bpm_display_bd_zilla_upazilla_admin_meta( $order ) {
	if ( ! is_a( $order, 'WC_Order' ) ) {
		return;
	}

	$zilla    = (string) $order->get_meta( '_bpm_zilla', true );
	$upazilla = (string) $order->get_meta( '_bpm_upazilla', true );

	if ( '' === $zilla && '' === $upazilla ) {
		return;
	}
	?>
	<div class="bpm-bd-location-meta" style="margin-top: 10px; padding: 8px 12px; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 6px; font-size: 12.5px;">
		<?php if ( '' !== $zilla ) : ?>
			<div><strong><?php esc_html_e( 'Zilla (জেলা):', 'bangladeshi-payments-mobile' ); ?></strong> <?php echo esc_html( $zilla ); ?></div>
		<?php endif; ?>
		<?php if ( '' !== $upazilla ) : ?>
			<div><strong><?php esc_html_e( 'Upazilla (উপজেলা):', 'bangladeshi-payments-mobile' ); ?></strong> <?php echo esc_html( $upazilla ); ?></div>
		<?php endif; ?>
	</div>
	<?php
}

/**
 * Enqueue dynamic Zilla -> Upazilla dropdown script on checkout page.
 */
add_action( 'wp_footer', 'bpm_render_bd_zilla_upazilla_checkout_script' );
function bpm_render_bd_zilla_upazilla_checkout_script() {
	if ( ! function_exists( 'is_checkout' ) || ! is_checkout() ) {
		return;
	}
	if ( function_exists( 'is_order_received_page' ) && is_order_received_page() ) {
		return;
	}

	$data_json        = wp_json_encode( bpm_get_bd_zilla_upazilla_data() );
	$placeholder_json = wp_json_encode( __( 'উপজেলা / থানা নির্বাচন করুন (Select Upazilla)', 'bangladeshi-payments-mobile' ) );
	?>
	<script>
	jQuery(function($) {
		var zillaMap = <?php echo $data_json ? $data_json : '{}'; ?>;
		var defaultUpazillaText = <?php echo $placeholder_json ? $placeholder_json : '"Select Upazilla"'; ?>;

		function bpmPopulateUpazillas(selectedZilla, preselectedValue) {
			var $upazilla = $('#bpm_upazilla');
			if (!$upazilla.length) {
				return;
			}

			$upazilla.empty().append($('<option>', {
				value: '',
				text: defaultUpazillaText
			}));

			if (selectedZilla && Array.isArray(zillaMap[selectedZilla])) {
				zillaMap[selectedZilla].forEach(function(upazillaName) {
					$upazilla.append($('<option>', {
						value: upazillaName,
						text: upazillaName
					}));
				});
			}

			if (preselectedValue) {
				$upazilla.val(preselectedValue);
			}

			$upazilla.trigger('change');
		}

		$(document).on('change', '#bpm_zilla', function() {
			bpmPopulateUpazillas($(this).val(), '');
		});

		$(document.body).on('updated_checkout', function() {
			var currentZilla = $('#bpm_zilla').val();
			var currentUpa   = $('#bpm_upazilla').val();
			if (currentZilla) {
				bpmPopulateUpazillas(currentZilla, currentUpa);
			}
		});
	});
	</script>
	<?php
}