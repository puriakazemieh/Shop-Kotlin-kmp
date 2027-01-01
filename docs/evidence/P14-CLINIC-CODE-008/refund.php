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
$t = post148( 'cb_therapist' );
$id = post148( 'cb_appointment' );
try {
	$local = $claims;
	$local['skus'] = [ 'sku_theme_base', 'sku_plugin_base', 'sku_clinic_booking', 'sku_commerce' ];
	update_option( 'carmilla_license_claims', $local );
	update_option( 'cb_manifest_features', [ 'clinic.booking' => true, 'commerce.core' => true ] );
	$product = get_page_by_path( 'qa25', OBJECT, 'product' );
	update_post_meta( $t, 'cb_session_price', 55555555 );
	update_post_meta( $id, 'cb_therapist_id', $t );
	update_post_meta( $id, 'cb_user_id', $owner );
	update_post_meta( $id, 'cb_slot', '2036-01-01T10:00' );
	update_post_meta( $id, 'cb_status', 'CANCELLED' );
	$receipt = "clinic/appointments/$id/receipt";
	http148( 1, $receipt, 404 );
	$verify = static function ( $state, $net ) use ( $owner, $receipt ) {
		$r = http148( $owner, $receipt, 200 );
		check_role148( (float) $net === (float) $r['amountPaid'] && $state === ( $r['refundStatus'] ?? null ), $state );
	};
	$verify( 'UNVERIFIED', 0 );
	$order = wc_create_order( [ 'customer_id' => $owner ] );
	$order->add_product( wc_get_product( $product->ID ), 1 );
	$order->calculate_totals();
	$order->update_status( 'completed' );
	$oid = $order->get_id();
	$total = (float) $order->get_total();
	check_role148( $total > 2, 'product price' );
	update_post_meta( $id, '_carmilla_clinic_order', $oid );
	update_post_meta( $id, '_carmilla_session_product', $product->ID );
	update_post_meta( $id, '_carmilla_refund_state', 'OPEN' );
	$verify( 'UNVERIFIED', 0 );
	$order->update_meta_data( '_carmilla_appointment_id', $id );
	$order->save();
	$verify( 'REVIEW', $total );
	update_post_meta( $id, 'cb_status', 'NO_SHOW' );
	$verify( 'REVIEW', $total );
	update_post_meta( $id, 'cb_status', 'COMPLETED' );
	$verify( 'NONE', $total );
	update_post_meta( $id, 'cb_status', 'CANCELLED' );
	update_post_meta( $id, '_carmilla_session_product', $product->ID + 1 );
	$verify( 'UNVERIFIED', 0 );
	update_post_meta( $id, '_carmilla_session_product', $product->ID );
	$order->set_customer_id( 1 );
	$order->save();
	$verify( 'UNVERIFIED', 0 );
	$order->set_customer_id( $owner );
	$order->save();
	$first = wc_create_refund( [ 'order_id' => $oid, 'amount' => 1, 'refund_payment' => false ] );
	check_role148( ! is_wp_error( $first ), 'partial' );
	$verify( 'PARTIAL', $total - 1 );
	check_role148( ! \Carmilla\Core\Clinic\SessionRefund::record( $oid, $first->get_id() ), 'partial duplicate' );
	$last = wc_create_refund( [ 'order_id' => $oid, 'amount' => $total - 1, 'refund_payment' => false ] );
	check_role148( ! is_wp_error( $last ), 'full' );
	$verify( 'REFUNDED', 0 );
	check_role148( 'REFUNDED' === get_post_meta( $id, '_carmilla_refund_state', true ), 'hook' );
	check_role148( ! \Carmilla\Core\Clinic\SessionRefund::record( $oid, $last->get_id() ), 'duplicate' );
	check_role148( ! \Carmilla\Core\Clinic\SessionRefund::record( $oid, $oid ), 'wrong object' );
	check_role148( 2 === count( wc_get_order( $oid )->get_refunds() ), 'no extra refund' );
	echo "$count receipt checks, ownership, partial, full and replay OK\n";
} finally {
	wp_set_current_user( 1 );
	update_option( 'carmilla_license_claims', $claims );
	update_option( 'cb_manifest_features', $settings );
	wp_delete_post( $id, true );
	wp_delete_post( $t, true );
}
