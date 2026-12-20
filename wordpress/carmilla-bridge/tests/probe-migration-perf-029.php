<?php
/**
 * Disposable performance probe for P07-MIGRATION-PERF-REVIEW-029.
 * Measures query count, elapsed time, peak memory, and encrypted payload size
 * for Export_Command and Export_Overlay_Command at small (20) and higher (250) cardinalities.
 * Cleans up all synthetic records and temporary files automatically.
 */

if ( ! defined( 'SAVEQUERIES' ) ) {
	define( 'SAVEQUERIES', true );
}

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

global $wpdb;

function perf029_run_export( string $label, callable $fn ): array {
	global $wpdb;
	$wpdb->queries = [];
	$mem_before = memory_get_usage( true );
	$t0 = microtime( true );
	$fn();
	$elapsed_ms = ( microtime( true ) - $t0 ) * 1000;
	$mem_after = memory_get_usage( true );
	$peak_mb = memory_get_peak_usage( true ) / 1048576;
	$q_count = is_array( $wpdb->queries ) ? count( $wpdb->queries ) : 0;
	echo sprintf(
		"PROBE %s: queries=%d elapsed_ms=%.2f mem_delta_kb=%.1f peak_mb=%.2f\n",
		$label,
		$q_count,
		$elapsed_ms,
		( $mem_after - $mem_before ) / 1024,
		$peak_mb
	);
	return [ 'queries' => $q_count, 'elapsed_ms' => $elapsed_ms, 'peak_mb' => $peak_mb ];
}

$baseline_posts = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->posts}" );
$baseline_att   = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_type = 'attachment'" );
echo "BASELINE: posts={$baseline_posts} attachments={$baseline_att}\n";

$uuid    = 'perf-029-' . uniqid( '', false );
$key     = random_bytes( 32 );
$out_dir = sys_get_temp_dir() . '/carmilla-perf-029-' . uniqid( '', true );
$created = [];

try {
	foreach ( [ 20, 250 ] as $target_n ) {
		while ( count( $created ) < $target_n ) {
			$idx = count( $created ) + 1;
			$pid = wp_insert_post( [
				'post_title'   => "Perf Synthetic {$idx}",
				'post_content' => str_repeat( 'Synthetic migration content. ', 8 ),
				'post_type'    => 'page',
				'post_status'  => 'publish',
			] );
			if ( $pid > 0 ) {
				update_post_meta( $pid, 'perf_k1', "val1_{$idx}" );
				update_post_meta( $pid, 'perf_k2', "val2_{$idx}" );
				update_post_meta( $pid, 'perf_k3', "val3_{$idx}" );
				$created[] = $pid;
			}
		}

		$legacy = perf029_run_export(
			"legacy_n{$target_n}",
			static function () use ( $out_dir, $uuid, $key ) {
				\Carmilla\Bridge\Migration\Export_Command::execute( [], [
					'output'         => $out_dir . '/legacy',
					'customer_uuid'  => $uuid,
					'encryption_key' => $key,
				] );
			}
		);
		$legacy_bytes = file_exists( $out_dir . '/legacy/posts.enc' ) ? filesize( $out_dir . '/legacy/posts.enc' ) : 0;
		echo "SIZE legacy_n{$target_n}_posts_enc_bytes={$legacy_bytes}\n";

		$overlay = perf029_run_export(
			"overlay_n{$target_n}",
			static function () use ( $out_dir, $uuid, $key ) {
				\Carmilla\Bridge\Migration\Export_Overlay_Command::execute( [], [
					'output'         => $out_dir . '/overlay',
					'customer_uuid'  => $uuid,
					'encryption_key' => $key,
				] );
			}
		);
		$overlay_bytes = file_exists( $out_dir . '/overlay/customer-overlay.enc' ) ? filesize( $out_dir . '/overlay/customer-overlay.enc' ) : 0;
		echo "SIZE overlay_n{$target_n}_enc_bytes={$overlay_bytes}\n";
	}
} finally {
	foreach ( $created as $pid ) {
		wp_delete_post( $pid, true );
	}
	foreach ( [ 'legacy/posts.enc', 'legacy/media.enc', 'overlay/customer-overlay.enc' ] as $rel ) {
		$f = $out_dir . '/' . $rel;
		if ( file_exists( $f ) ) {
			unlink( $f );
		}
	}
	foreach ( [ 'legacy', 'overlay', '' ] as $sub ) {
		$d = $sub === '' ? $out_dir : $out_dir . '/' . $sub;
		if ( is_dir( $d ) ) {
			rmdir( $d );
		}
	}
}

echo "DONE: cleaned " . count( $created ) . " synthetic posts\n";
exit( 0 );
