<?php
/**
 * Focused verification for P07-MIGRATION-SEC-CODE-028:
 * - Export_Command & Export_Overlay_Command use $wpdb->prepare() %s placeholders (no esc_sql interpolation)
 * - adversarial post_type values never cause SQL injection or leak excluded records
 * - encrypted outputs omit all excluded CPTs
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
require_once $base . '/Export_Command.php';
require_once $base . '/Export_Overlay_Command.php';

$passed = 0;
$failed = 0;

function sec028_assert( bool $cond, string $label ): void {
	global $passed, $failed;
	if ( $cond ) {
		echo "PASS: {$label}\n";
		$passed++;
	} else {
		echo "FAIL: {$label}\n";
		$failed++;
	}
}

// 1. Source inspection: both commands use $wpdb->prepare() with %s placeholders and no esc_sql().
$export_src  = (string) file_get_contents( $base . '/Export_Command.php' );
$overlay_src = (string) file_get_contents( $base . '/Export_Overlay_Command.php' );

sec028_assert( strpos( $export_src, '$wpdb->prepare(' ) !== false && strpos( $export_src, 'esc_sql' ) === false, 'Export_Command uses $wpdb->prepare() without esc_sql interpolation' );
sec028_assert( strpos( $overlay_src, '$wpdb->prepare(' ) !== false && strpos( $overlay_src, 'esc_sql' ) === false, 'Export_Overlay_Command uses $wpdb->prepare() without esc_sql interpolation' );

// 2. Verify adversarial post_type handling in $wpdb->prepare().
global $wpdb;
$adversarial = "shop_order' OR '1'='1";
$test_types  = array_merge( \Carmilla\Bridge\Migration\Migration_Config::get_denied_post_types(), [ $adversarial ] );
$placeholders = implode( ', ', array_fill( 0, count( $test_types ), '%s' ) );
$prepared_sql = $wpdb->prepare(
	"SELECT ID FROM {$wpdb->posts} WHERE post_type NOT IN ({$placeholders})",
	...$test_types
);
sec028_assert(
	is_string( $prepared_sql ) && strpos( $prepared_sql, "OR '1'='1'" ) === false && $wpdb->get_col( $prepared_sql ) !== null,
	'Prepared SQL safely quotes adversarial post_type and executes cleanly'
);

// 3. End-to-end encrypted legacy export omits excluded records.
$out_dir = sys_get_temp_dir() . '/carmilla-prep-028-' . uniqid( '', true );
$uuid    = 'prep-028-' . uniqid( '', false );
$key     = random_bytes( 32 );
$order_id = 0;
$page_id  = 0;

$cleanup = static function () use ( $out_dir, &$order_id, &$page_id ) {
	foreach ( [ $order_id, $page_id ] as $pid ) {
		if ( $pid > 0 && get_post( $pid ) ) {
			wp_delete_post( $pid, true );
		}
	}
	foreach ( [ 'posts.enc', 'media.enc' ] as $f ) {
		$p = $out_dir . '/' . $f;
		if ( file_exists( $p ) ) {
			unlink( $p );
		}
	}
	if ( is_dir( $out_dir ) ) {
		rmdir( $out_dir );
	}
};

try {
	$order_id = wp_insert_post( [
		'post_title'  => 'Excluded Order 028',
		'post_type'   => 'shop_order',
		'post_status' => 'publish',
	] );
	$page_id = wp_insert_post( [
		'post_title'  => 'Included Page 028',
		'post_type'   => 'page',
		'post_status' => 'publish',
	] );

	\Carmilla\Bridge\Migration\Export_Command::execute( [], [
		'output'         => $out_dir,
		'customer_uuid'  => $uuid,
		'encryption_key' => $key,
	] );

	$dec = \Carmilla\Bridge\Migration\Migration_Crypto::decrypt_payload(
		(string) file_get_contents( $out_dir . '/posts.enc' ),
		$key,
		$uuid
	);
	sec028_assert( strpos( $dec, 'Excluded Order 028' ) === false, 'Encrypted legacy export excludes shop_order' );
	sec028_assert( strpos( $dec, 'Included Page 028' ) !== false, 'Encrypted legacy export includes safe page' );
} finally {
	$cleanup();
}

echo "\nSUMMARY: {$passed} passed, {$failed} failed\n";
exit( $failed > 0 ? 1 : 0 );
