<?php
/**
 * Focused verification for P07-MIGRATION-DATA-020 (Export_Overlay_Command):
 * - unmodified seeded post is EXCLUDED from customer overlay
 * - customer-modified seeded post is INCLUDED (is_overlay=true)
 * - purely customer-created post is INCLUDED (is_overlay=true)
 * - overlay file is encrypted via Migration_Crypto and decrypts cleanly
 */

if ( ! class_exists( 'WP_CLI' ) ) {
	class WP_CLI {
		public static array $messages = [];
		public static function error( $msg ) {
			self::$messages[] = 'ERROR: ' . $msg;
		}
		public static function success( $msg ) {
			self::$messages[] = 'SUCCESS: ' . $msg;
		}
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

function ov020_assert( bool $cond, string $label ): void {
	global $passed, $failed;
	if ( $cond ) {
		echo "PASS: {$label}\n";
		$passed++;
	} else {
		echo "FAIL: {$label}\n";
		$failed++;
	}
}

global $wpdb;
$seed_table = $wpdb->prefix . 'carmilla_seed_objects';
$out_dir    = sys_get_temp_dir() . '/carmilla-overlay-020-' . uniqid( '', true );
$uuid       = 'customer-020-' . uniqid( '', false );
$key        = random_bytes( 32 );
$ids        = [];

$cleanup = static function () use ( $wpdb, $seed_table, $out_dir, &$ids ) {
	foreach ( $ids as $pid ) {
		if ( $pid > 0 && get_post( $pid ) ) {
			wp_delete_post( $pid, true );
		}
	}
	$wpdb->delete( $seed_table, [ 'pack_id' => 'overlay-test-020' ] );
	$enc = $out_dir . '/customer-overlay.enc';
	if ( file_exists( $enc ) ) {
		unlink( $enc );
	}
	if ( is_dir( $out_dir ) ) {
		rmdir( $out_dir );
	}
};

try {
	// 1. Unmodified seeded post (post_modified_gmt <= s.created_at).
	$clean_seed_id = wp_insert_post( [
		'post_title'   => 'Clean Seed 020',
		'post_content' => 'Untouched',
		'post_type'    => 'page',
		'post_status'  => 'publish',
	] );
	$wpdb->update(
		$wpdb->posts,
		[ 'post_date_gmt' => '2025-01-01 00:00:00', 'post_modified_gmt' => '2025-01-01 00:00:00' ],
		[ 'ID' => $clean_seed_id ]
	);
	$wpdb->insert( $seed_table, [
		'pack_id'        => 'overlay-test-020',
		'feature'        => 'core',
		'wp_entity_type' => 'post',
		'wp_entity_id'   => $clean_seed_id,
		'seed_entity_id' => 'seed-clean-020',
		'created_at'     => '2025-01-02 00:00:00',
	] );

	// 2. Customer-modified seeded post (post_modified_gmt > s.created_at).
	$dirty_seed_id = wp_insert_post( [
		'post_title'   => 'Dirty Seed 020',
		'post_content' => 'Edited by customer',
		'post_type'    => 'page',
		'post_status'  => 'publish',
	] );
	$wpdb->update(
		$wpdb->posts,
		[ 'post_date_gmt' => '2025-01-01 00:00:00', 'post_modified_gmt' => '2026-01-01 00:00:00' ],
		[ 'ID' => $dirty_seed_id ]
	);
	$wpdb->insert( $seed_table, [
		'pack_id'        => 'overlay-test-020',
		'feature'        => 'core',
		'wp_entity_type' => 'post',
		'wp_entity_id'   => $dirty_seed_id,
		'seed_entity_id' => 'seed-dirty-020',
		'created_at'     => '2025-01-02 00:00:00',
	] );

	// 3. Purely customer-created post (not in seed registry).
	$custom_id = wp_insert_post( [
		'post_title'   => 'Customer Created 020',
		'post_content' => 'Custom page',
		'post_type'    => 'page',
		'post_status'  => 'publish',
	] );
	$ids = [ $clean_seed_id, $dirty_seed_id, $custom_id ];

	// Execute overlay export.
	\Carmilla\Bridge\Migration\Export_Overlay_Command::execute( [], [
		'output'         => $out_dir,
		'customer_uuid'  => $uuid,
		'encryption_key' => $key,
	] );

	$enc_file = $out_dir . '/customer-overlay.enc';
	ov020_assert( file_exists( $enc_file ), 'Encrypted customer-overlay.enc created' );

	$raw_enc = (string) file_get_contents( $enc_file );
	ov020_assert( strpos( $raw_enc, 'Customer Created 020' ) === false, 'Overlay file does not contain plaintext content' );

	$decrypted = \Carmilla\Bridge\Migration\Migration_Crypto::decrypt_payload( $raw_enc, $key, $uuid );
	$exported_ids = [];
	$all_flagged = true;
	foreach ( preg_split( '/\r\n|\r|\n/', trim( $decrypted ) ) as $line ) {
		if ( '' === trim( $line ) ) {
			continue;
		}
		$rec = json_decode( $line, true );
		if ( is_array( $rec ) ) {
			$exported_ids[] = (int) ( $rec['id'] ?? 0 );
			if ( empty( $rec['is_overlay'] ) ) {
				$all_flagged = false;
			}
		}
	}

	ov020_assert( ! in_array( $clean_seed_id, $exported_ids, true ), 'Unmodified seed post excluded from overlay' );
	ov020_assert( in_array( $dirty_seed_id, $exported_ids, true ), 'Customer-modified seed post included in overlay' );
	ov020_assert( in_array( $custom_id, $exported_ids, true ), 'Customer-created post included in overlay' );
	ov020_assert( $all_flagged, 'All exported records carry is_overlay=true' );
} finally {
	$cleanup();
}

echo "\nSUMMARY: {$passed} passed, {$failed} failed\n";
exit( $failed > 0 ? 1 : 0 );
