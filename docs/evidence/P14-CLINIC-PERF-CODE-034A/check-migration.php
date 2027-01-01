<?php
/** Run with WP-CLI in the disposable fixture container. */
if ( ! defined( 'WP_CLI' ) || ! WP_CLI || 'yes' !== getenv( 'CARMILLA_PERF_DISPOSABLE' ) ) {
	exit( 2 );
}
global $wpdb;
$table = 'carmilla_qa034_migration';
$original = $wpdb->postmeta;
if ( false === $wpdb->query( $wpdb->prepare( 'CREATE TEMPORARY TABLE %i LIKE %i', $table, $original ) ) ) {
	WP_CLI::error( 'Temporary migration table could not be created.' );
}
try {
	$wpdb->postmeta = $table;
	foreach ( [ 7, 19, 19 ] as $owner ) {
		if ( false === $wpdb->insert( $table, [ 'post_id' => 1, 'meta_key' => 'cb_user_id', 'meta_value' => (string) $owner ] ) ) {
			WP_CLI::error( 'Synthetic row insert failed.' );
		}
	}
	$read = static function () use ( $wpdb, $table ): array {
		return $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM %i ORDER BY meta_id', $table ), ARRAY_A );
	};
	$before = $read();
	foreach ( [ 'inspect', 'apply', 'apply', 'inspect' ] as $mode ) {
		$args = [ $mode ];
		require '/tmp/carmilla-appointment-index.php';
	}
	if ( $before !== $read() || 3 !== count( $before ) ) {
		WP_CLI::error( 'Migration altered synthetic data.' );
	}
	if ( false === $wpdb->query( $wpdb->prepare( 'ALTER TABLE %i DROP INDEX carmilla_meta_owner', $table ) ) || $before !== $read() ) {
		WP_CLI::error( 'Rollback altered synthetic data or failed.' );
	}
	WP_CLI::success( 'All rows preserved across apply, repeat and rollback.' );
} finally {
	$wpdb->postmeta = $original;
	$wpdb->query( $wpdb->prepare( 'DROP TEMPORARY TABLE IF EXISTS %i', $table ) );
}
