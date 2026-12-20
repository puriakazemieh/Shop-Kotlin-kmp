<?php
/**
 * Focused verification for P07-MIGRATION-SEC-022 (Migration_Config denylist):
 * - sensitive CPTs (orders, payments, health, psych results, secrets) denied by default
 * - sensitive meta keys (billing, shipping, payment, password, secret, token) denied by default
 * - Export_Overlay_Command strictly excludes denied CPTs and strips denied meta keys
 */

if ( ! class_exists( 'WP_CLI' ) ) {
	class WP_CLI {
		public static function error( $msg ) {}
		public static function success( $msg ) {}
		public static function add_command( $name, $cb ) {}
	}
}

$wp_load = '/var/www/html/wp-load.php';
if ( ! file_exists( $wp_load ) ) {
	fwrite( STDERR, "wp-load.php not found\n" );
	exit( 1 );
}
require_once $wp_load;

$base = dirname( __DIR__ ) . '/includes/Migration';
require_once $base . '/Migration_Config.php';
require_once $base . '/Migration_Crypto.php';
require_once $base . '/Export_Overlay_Command.php';

$passed = 0;
$failed = 0;

function sec022_assert( bool $cond, string $label ): void {
	global $passed, $failed;
	if ( $cond ) {
		echo "PASS: {$label}\n";
		$passed++;
	} else {
		echo "FAIL: {$label}\n";
		$failed++;
	}
}

$cfg = \Carmilla\Bridge\Migration\Migration_Config::class;

// 1. Post type denylist.
$denied_cpts = [ 'shop_order', 'shop_order_refund', 'cb_health_record', 'cb_psych_result', 'cb_payment', 'cb_user_secret', 'revision' ];
$all_cpts_denied = true;
foreach ( $denied_cpts as $cpt ) {
	if ( ! $cfg::is_denied_post_type( $cpt ) ) {
		$all_cpts_denied = false;
	}
}
sec022_assert( $all_cpts_denied, 'All sensitive CPTs denied by default' );
sec022_assert( ! $cfg::is_denied_post_type( 'page' ) && ! $cfg::is_denied_post_type( 'post' ), 'Safe content types (page, post) allowed' );

// 2. Meta key denylist.
$denied_metas = [ '_billing_email', '_billing_phone', '_shipping_address_1', '_transaction_id', 'user_password', 'api_secret_key', 'access_token' ];
$all_metas_denied = true;
foreach ( $denied_metas as $mk ) {
	if ( ! $cfg::is_denied_meta_key( $mk ) ) {
		$all_metas_denied = false;
	}
}
sec022_assert( $all_metas_denied, 'Sensitive billing/shipping/payment/secret/token meta keys denied' );
sec022_assert( ! $cfg::is_denied_meta_key( 'safe_display_label_022' ), 'Safe custom meta key allowed' );

// 3. End-to-end export inspection via Export_Overlay_Command.
$out_dir = sys_get_temp_dir() . '/carmilla-deny-022-' . uniqid( '', true );
$uuid    = 'deny-022-' . uniqid( '', false );
$key     = random_bytes( 32 );
$ids     = [];

$cleanup = static function () use ( $out_dir, &$ids ) {
	foreach ( $ids as $pid ) {
		if ( $pid > 0 && get_post( $pid ) ) {
			wp_delete_post( $pid, true );
		}
	}
	$enc = $out_dir . '/customer-overlay.enc';
	if ( file_exists( $enc ) ) {
		unlink( $enc );
	}
	if ( is_dir( $out_dir ) ) {
		rmdir( $out_dir );
	}
};

try {
	$order_id = wp_insert_post( [
		'post_title'  => 'Order Leak Test 022',
		'post_type'   => 'shop_order',
		'post_status' => 'publish',
	] );
	$health_id = wp_insert_post( [
		'post_title'  => 'Health Leak Test 022',
		'post_type'   => 'cb_health_record',
		'post_status' => 'publish',
	] );
	$page_id = wp_insert_post( [
		'post_title'  => 'Safe Page 022',
		'post_type'   => 'page',
		'post_status' => 'publish',
	] );
	update_post_meta( $page_id, '_billing_email', 'leak@example.test' );
	update_post_meta( $page_id, 'api_secret_key', 'SECRET-022' );
	update_post_meta( $page_id, 'safe_display_label_022', 'visible' );
	$ids = [ $order_id, $health_id, $page_id ];

	\Carmilla\Bridge\Migration\Export_Overlay_Command::execute( [], [
		'output'         => $out_dir,
		'customer_uuid'  => $uuid,
		'encryption_key' => $key,
	] );

	$dec = \Carmilla\Bridge\Migration\Migration_Crypto::decrypt_payload(
		(string) file_get_contents( $out_dir . '/customer-overlay.enc' ),
		$key,
		$uuid
	);

	sec022_assert( strpos( $dec, 'Order Leak Test 022' ) === false, 'shop_order excluded from export' );
	sec022_assert( strpos( $dec, 'Health Leak Test 022' ) === false, 'cb_health_record excluded from export' );
	sec022_assert( strpos( $dec, 'leak@example.test' ) === false && strpos( $dec, 'SECRET-022' ) === false, 'Denied meta values stripped from exported page' );
	sec022_assert( strpos( $dec, 'Safe Page 022' ) !== false && strpos( $dec, 'safe_display_label_022' ) !== false, 'Safe page and safe meta key exported' );
} finally {
	$cleanup();
}

echo "\nSUMMARY: {$passed} passed, {$failed} failed\n";
exit( $failed > 0 ? 1 : 0 );
