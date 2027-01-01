<?php
/**
 * Inspect or apply the non-unique appointment ownership index for one WP site.
 * Run with: wp --url=<site> eval-file docs/operations/clinic-appointment-index.php inspect
 * Replace inspect with apply after taking a backup and scheduling the operation.
 */
if ( ! defined( 'WP_CLI' ) || ! WP_CLI || 'cli' !== PHP_SAPI ) {
	exit( 2 );
}

global $wpdb;
$mode = $args[0] ?? 'inspect';
if ( ! in_array( $mode, [ 'inspect', 'apply' ], true ) || count( $args ) > 1 ) {
	WP_CLI::error( 'Use inspect or apply.' );
}

$name = 'carmilla_meta_owner';
$read_index = static function () use ( $wpdb, $name ): array {
	$rows = $wpdb->get_results(
		$wpdb->prepare( 'SHOW INDEX FROM %i WHERE Key_name = %s', $wpdb->postmeta, $name ),
		ARRAY_A
	);
	if ( '' !== $wpdb->last_error || ! is_array( $rows ) ) {
		WP_CLI::error( 'Could not inspect the post metadata index.' );
	}
	$columns = [];
	foreach ( $rows as $row ) {
		$columns[ (int) $row['Seq_in_index'] ] = [
			$row['Column_name'],
			null === $row['Sub_part'] ? null : (int) $row['Sub_part'],
			(int) $row['Non_unique'],
			$row['Index_type'],
		];
	}
	ksort( $columns );
	return array_values( $columns );
};

$expected = [
	[ 'meta_key', 32, 1, 'BTREE' ],
	[ 'meta_value', 24, 1, 'BTREE' ],
	[ 'post_id', null, 1, 'BTREE' ],
];
$current = $read_index();
if ( $current === $expected ) {
	WP_CLI::success( 'Appointment ownership index present.' );
	return;
}
if ( [] !== $current ) {
	WP_CLI::error( 'An index with this name has a different definition. Inspect the schema before retrying.' );
}
if ( 'inspect' === $mode ) {
	WP_CLI::log( 'Appointment ownership index absent. No schema change made.' );
	return;
}

$result = $wpdb->query( $wpdb->prepare(
	'ALTER TABLE %i ADD KEY carmilla_meta_owner (meta_key(32), meta_value(24), post_id)',
	$wpdb->postmeta
) );
if ( false === $result || $read_index() !== $expected ) {
	WP_CLI::error( 'Could not create or verify the appointment ownership index.' );
}
WP_CLI::success( 'Appointment ownership index applied.' );
