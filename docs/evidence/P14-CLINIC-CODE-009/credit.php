<?php
if ( PHP_SAPI !== 'cli' || getenv( 'CARMILLA_009B_DISPOSABLE' ) !== 'yes' ) {
	exit( 1 );
}
require '/var/www/html/wp-load.php';
add_filter( 'pre_wp_mail', '__return_true' );
function check_role148( $pass, $label ) {
	if ( ! $pass ) {
		throw new RuntimeException( $label );
	}
}
function user148( $role ) {
	$id = wp_insert_user( [ 'role' => $role, 'user_login' => wp_generate_uuid4(), 'user_pass' => wp_generate_password() ] );
	check_role148( is_int( $id ), 'user' );
	return $id;
}
function post148( $type ) {
	$id = wp_insert_post( [ 'post_type' => $type, 'post_status' => 'publish', 'post_title' => 'Synthetic ' . wp_rand() ] );
	check_role148( $id > 0, 'post' );
	return $id;
}
function http148( $uid, $suffix, $expected, $body = null ) {
	global $count;
	wp_set_current_user( $uid );
	$_COOKIE[ LOGGED_IN_COOKIE ] = wp_generate_auth_cookie( $uid, time() + 120, 'logged_in' );
	$c = curl_init( 'http://127.0.0.1:8190/wp-json/carmilla/v1/api/' . $suffix );
	curl_setopt_array( $c, [
		CURLOPT_HTTPHEADER => [ 'Host: localhost', 'Content-Type: application/json', 'X-WP-Nonce: ' . wp_create_nonce( 'wp_rest' ) ],
		CURLOPT_COOKIE => LOGGED_IN_COOKIE . '=' . $_COOKIE[ LOGGED_IN_COOKIE ],
		CURLOPT_TIMEOUT => 12, CURLOPT_RETURNTRANSFER => true,
	] );
	if ( null !== $body ) {
		curl_setopt( $c, CURLOPT_POSTFIELDS, wp_json_encode( $body ) );
	}
	$r = json_decode( curl_exec( $c ), true );
	$status = curl_getinfo( $c, CURLINFO_HTTP_CODE );
	check_role148( $expected === $status, "HTTP $status expected $expected at step $count" );
	++$count;
	return $r;
}
$count = 0;
$claims = get_option( 'carmilla_license_claims' );
$settings = get_option( 'cb_manifest_features' );
$owner = user148( 'subscriber' );
$other = user148( 'subscriber' );
$t = post148( 'cb_therapist' );
$table = $wpdb->prefix . 'cb_bookings';
try {
	$local = $claims;
	$local['skus'] = [ 'sku_theme_base', 'sku_plugin_base', 'sku_clinic_booking', 'sku_clinic_consultation', 'sku_commerce' ];
	update_option( 'carmilla_license_claims', $local );
	update_option( 'cb_manifest_features', [ 'clinic.booking' => true, 'clinic.consultation' => true, 'commerce.core' => true ] );
	$product = get_page_by_path( 'qa25', OBJECT, 'product' );
	update_post_meta( $t, 'cb_product_slug', 'qa25' );
	update_post_meta( $t, 'cb_slots', "2036-01-01T09:00\n2036-01-02T09:00" );
	$page = wp_insert_post( [ 'post_type' => 'page', 'post_title' => 'Synthetic session',
		'post_content' => "[carmilla_booking therapist_id=$t]", 'post_status' => 'publish' ] );
	$check_form = static function ( bool $eligible ) use ( $owner, $page ) {
		$url = get_permalink( $page );
		check_role148( str_starts_with( $url, "http://localhost/" ), "local page" );
		$c = curl_init( $url );
		curl_setopt_array( $c, [ CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 15,
			CURLOPT_COOKIE => LOGGED_IN_COOKIE . '=' . wp_generate_auth_cookie( $owner, time() + 120, 'logged_in' ) ] );
		$html = curl_exec( $c );
		$doc = new DOMDocument();
		$doc->loadHTML( $html, LIBXML_NOERROR | LIBXML_NOWARNING | LIBXML_NONET );
		$xpath = new DOMXPath( $doc );
		$surface = $eligible ? 'booking-form' : 'session-credit';
		check_role148( 1 === $xpath->query( "//*[@data-carmilla-surface='$surface']" )->length, $surface );
	};
	$check_form( false );
	$first = [ 'slotId' => $t * 100000 ];
	$second = [ 'slotId' => $t * 100000 + 1 ];
	$route = 'clinic/appointments';
	$locks = static function () use ( $table, $wpdb, $t ) {
		return (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i WHERE therapist_id=%d', $table, $t ) );
	};
	http148( $owner, $route, 402, $first + [ 'paid' => true, 'amount' => 99 ] );
	$hold = http148( $owner, 'clinic/holds', 201, $first );
	$order = wc_create_order( [ 'customer_id' => $owner ] );
	$order->add_product( wc_get_product( $product->ID ), 1 );
	$order->calculate_totals();
	$oid = $order->get_id();
	$claim = $first + [ 'holdId' => $hold['holdId'] ];
	http148( $owner, $route, 402, $claim );
	check_role148( ! $locks(), 'unpaid lock' );
	$order->update_status( 'completed' );
	$check_form( true );
	http148( $other, $route, 402, $second + [ 'orderId' => $oid ] );
	http148( $owner, $route, 409, $first );
	check_role148( ! $locks(), 'paid before slot' );
	$r = http148( $owner, $route, 201, $claim );
	$id = $r['id'];
	$check_form( false );
	http148( $owner, $route, 402, $second );
	check_role148( 1 === $locks(), 'single consumption' );
	$receipt = "$route/$id/receipt";
	$paid = http148( $owner, $receipt, 200 );
	check_role148( (float) $paid['amountPaid'] === (float) $order->get_total() && $paid['refundStatus'] === 'NONE', 'verified amount' );
	http148( 1, "admin/therapists/appointments/$id/confirm", 200, [ 'videoRoomUrl' => 'https://example.invalid/room' ] );
	$mine = http148( $owner, 'clinic/my-appointments', 200 );
	check_role148( empty( $mine[0]['canJoin'] ) && empty( $mine[0]['videoRoomUrl'] ), 'future visit cannot join early' );
	$refund = wc_create_refund( [ 'order_id' => $oid, 'amount' => $order->get_total(), 'refund_payment' => false ] );
	check_role148( ! is_wp_error( $refund ), 'refund' );
	$mine = http148( $owner, 'clinic/my-appointments', 200 );
	check_role148( empty( $mine[0]['canJoin'] ) && empty( $mine[0]['videoRoomUrl'] ), 'revoked' );
	check_role148( 'REFUNDED' === http148( $owner, $receipt, 200 )['refundStatus'], 'refunded' );
	http148( $owner, $route, 402, $second );
	// One credit competing for two different provider rows must still create only one visit.
	$another = post148( 'cb_therapist' );
	update_post_meta( $another, 'cb_product_slug', 'qa25' );
	update_post_meta( $another, 'cb_slots', '2036-01-01T12:00' );
	$order = wc_create_order( [ 'customer_id' => $owner ] );
	$order->add_product( wc_get_product( $product->ID ), 1 );
	$order->calculate_totals();
	$order->update_status( 'completed' );
	wp_set_current_user( $owner );
	$_COOKIE[ LOGGED_IN_COOKIE ] = wp_generate_auth_cookie( $owner, time() + 90, 'logged_in' );
	$multi = curl_multi_init();
	foreach ( [ $second['slotId'], $another * 100000 ] as $slot ) {
		$c = curl_init( 'http://localhost/?rest_route=/carmilla/v1/api/clinic/appointments' );
		curl_setopt_array( $c, [
			CURLOPT_COOKIE => LOGGED_IN_COOKIE . '=' . $_COOKIE[ LOGGED_IN_COOKIE ],
			CURLOPT_HTTPHEADER => [ 'Content-Type: application/json', 'X-WP-Nonce: ' . wp_create_nonce( 'wp_rest' ) ],
			CURLOPT_POSTFIELDS => wp_json_encode( [ 'slotId' => $slot ] ),
			CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 20,
		] );
		$pair[] = $c;
		curl_multi_add_handle( $multi, $c );
	}
	do {
		curl_multi_exec( $multi, $active );
		if ( $active ) {
			curl_multi_select( $multi, 0.1 );
		}
	} while ( $active );
	$codes = array_map( static fn( $c ) => curl_getinfo( $c, CURLINFO_HTTP_CODE ), $pair );
	sort( $codes );
	check_role148( [ 201, 402 ] === $codes || [ 201, 409 ] === $codes, 'race ' . implode( ',', $codes ) );
	check_role148( 1 === (int) $wpdb->get_var( $wpdb->prepare(
		"SELECT COUNT(*) FROM %i WHERE meta_key='_carmilla_clinic_order' AND meta_value=%s", $wpdb->postmeta, $order->get_id()
	) ), 'duplicate credit' );
	echo "concurrent redemption OK\n";
	echo "$count HTTP payment and entitlement checks OK\n";
} finally {
	wp_set_current_user( 1 );
	if ( ! empty( $another ) ) {
		foreach ( $wpdb->get_col( $wpdb->prepare( 'SELECT appointment_id FROM %i WHERE therapist_id=%d', $table, $another ) ) as $visit ) {
			wp_delete_post( $visit, true );
		}
		$wpdb->delete( $table, [ 'therapist_id' => $another ] );
		wp_delete_post( $another, true );
	}
	foreach ( $wpdb->get_col( $wpdb->prepare( 'SELECT appointment_id FROM %i WHERE therapist_id=%d', $table, $t ) ) as $id ) {
		wp_delete_post( $id, true );
	}
	$wpdb->delete( $table, [ 'therapist_id' => $t ] );
	if ( ! empty( $page ) ) {
		wp_delete_post( $page, true );
	}
	wp_delete_post( $t, true );
	update_option( 'carmilla_license_claims', $claims );
	update_option( 'cb_manifest_features', $settings );
}
