<?php
/** Compare the real WP_Query shape on temporary tables using synthetic rows. */
if ( PHP_SAPI !== 'cli' || 'yes' !== getenv( 'CARMILLA_PERF_DISPOSABLE' ) ) {
	exit( 2 );
}
require '/var/www/html/wp-load.php';

function require_success( $ok, string $message ): void {
	if ( ! $ok ) {
		throw new RuntimeException( $message );
	}
}

$live_posts = $wpdb->posts;
$live_meta = $wpdb->postmeta;
$posts = 'carmilla_qa034_posts';
$meta = 'carmilla_qa034_meta';
require_success( false !== $wpdb->query( "CREATE TEMPORARY TABLE $posts LIKE $live_posts" ), 'Create posts fixture' );
require_success( false !== $wpdb->query( "CREATE TEMPORARY TABLE $meta LIKE $live_meta" ), 'Create metadata fixture' );

try {
	wp_suspend_cache_addition( true );
	$wpdb->posts = $posts;
	$wpdb->postmeta = $meta;
	foreach ( [ 30, 3000, 30000 ] as $count ) {
		require_success( false !== $wpdb->query( "TRUNCATE $posts" ), 'Reset temporary posts' );
		require_success( false !== $wpdb->query( "TRUNCATE $meta" ), 'Reset temporary metadata' );
		// post_author deliberately differs from the canonical owner for every row.
		require_success( $count === $wpdb->query(
			"INSERT INTO $posts (ID, post_author, post_title, post_type, post_status, post_date, post_date_gmt)
			 SELECT 2000000000+seq, 19, 'Synthetic appointment', 'cb_appointment', 'publish',
			 TIMESTAMPADD(SECOND, seq, '2026-12-01'), TIMESTAMPADD(SECOND, seq, '2026-12-01')
			 FROM seq_1_to_$count"
		), 'Insert synthetic appointments' );
		require_success( $count === $wpdb->query(
			"INSERT INTO $meta (post_id, meta_key, meta_value)
			 SELECT ID, 'cb_user_id', IF(MOD(ID, 5)=0, '7', '19') FROM $posts"
		), 'Insert synthetic ownership' );
		$expected = array_slice( array_reverse( range( 2000000005, 2000000000 + $count, 5 ) ), 0, 100 );
		foreach ( [ 'baseline', 'indexed' ] as $phase ) {
			if ( 'indexed' === $phase ) {
				require_success( false !== $wpdb->query(
					"ALTER TABLE $meta ADD KEY carmilla_meta_owner (meta_key(32), meta_value(24), post_id)"
				), 'Add non-unique index' );
			}
			$sql = '';
			$capture = static function ( string $statement ) use ( &$sql, $posts, $meta ): string {
				if ( 0 === stripos( $statement, 'SELECT' ) && false !== strpos( $statement, $posts )
					&& false !== strpos( $statement, $meta ) && false !== strpos( $statement, 'cb_user_id' ) ) {
					$sql = $statement;
				}
				return $statement;
			};
			wp_cache_set_posts_last_changed();
			add_filter( 'query', $capture );
			try {
				$visible = \Carmilla\Core\Clinic\AppointmentBookingService::my_appointments( 7 );
			} finally {
				remove_filter( 'query', $capture );
			}
			require_success( array_column( $visible, 'id' ) === $expected, 'Service exposed the wrong appointments' );
			require_success( '' !== $sql, 'Service query was not captured' );
			$measurements = [];
			for ( $i = 0; $i < 7; $i++ ) {
				$start = hrtime( true );
				$found = array_map( 'intval', $wpdb->get_col( $sql ) );
				$measurements[] = round( ( hrtime( true ) - $start ) / 1000000, 3 );
				require_success( $found === $expected, 'Wrong owner, ordering, or result limit' );
			}
			sort( $measurements );
			$plan = $wpdb->get_results( 'EXPLAIN ' . $sql, ARRAY_A );
			$actual = json_decode( (string) $wpdb->get_var( 'ANALYZE FORMAT=JSON ' . $sql ), true );
			require_success( $plan && $actual, 'Missing query plans' );
			echo wp_json_encode( [
				'rows' => $count, 'phase' => $phase, 'returned' => count( $expected ),
				'median_ms' => $measurements[3], 'explain' => $plan, 'actual' => $actual,
			] ) . PHP_EOL;
		}
		require_success( false !== $wpdb->query( "ALTER TABLE $meta DROP KEY carmilla_meta_owner" ), 'Drop fixture index' );
	}
} finally {
	wp_suspend_cache_addition( false );
	$wpdb->posts = $live_posts;
	$wpdb->postmeta = $live_meta;
	$wpdb->query( "DROP TEMPORARY TABLE IF EXISTS $meta, $posts" );
}
