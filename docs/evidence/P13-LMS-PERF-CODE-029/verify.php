<?php
if ( PHP_SAPI !== 'cli' || 'yes' !== getenv( 'CARMILLA_009B_DISPOSABLE' ) ) {
	exit( 1 );
}
define( 'SAVEQUERIES', ! isset( $argv[1] ) );
require '/var/www/html/wp-load.php';
$course = (int) get_option( 'qa29_course' );
$lesson = $course * 100000 + 1;
$route = "/carmilla/v1/api/academy/lessons/$lesson/questions";
if ( isset( $argv[1] ) ) {
	$old = rest_do_request( $route )->get_data();
	exit( count( $old ) === 15000 && isset( $old[0]['content'] ) ? 0 : 2 );
}
function page29( $lid, $params, $status = 200 ) {
	$r = new WP_REST_Request( 'GET', "/carmilla/v1/api/academy/lessons/$lid/questions/v2" );
	$r->set_query_params( $params );
	$result = rest_do_request( $r );
	if ( $result->get_status() !== $status ) {
		echo $result->get_status(), PHP_EOL;
		exit( 3 );
	}
	return $result->get_data();
}
$default = page29( $lesson, [] );
if ( 50 !== count( $default['items'] ) ) {
	exit( 4 );
}
page29( $lesson + 1, [ 'cursor' => $default['nextCursor'] ], 400 );
page29( $lesson, [ 'cursor' => 'bad' ], 400 );
page29( $lesson, [ 'size' => '101' ], 400 );
page29( $lesson, [ 'size' => '0' ], 400 );
$expected = $wpdb->get_col( "SELECT comment_ID FROM {$wpdb->comments} WHERE comment_post_ID=$course AND MOD(SUBSTRING(comment_content,2),2)=0 ORDER BY comment_date_gmt,comment_ID" );
$params = [ 'size' => '100' ];
$i = 0;
$times = [];
do {
	$wpdb->queries = [];
	$page = page29( $lesson, $params );
	if ( count( $page['items'] ) !== 100 ) {
		exit( 5 );
	}
	foreach ( $page['items'] as $item ) {
		if ( (int) $expected[ $i++ ] !== $item['id'] ) {
			exit( 6 );
		}
	}
	foreach ( $wpdb->queries as $q ) {
		if ( 0 === strpos( $q[0], 'SELECT c.comment_ID,c.user_id' ) ) {
			$times[] = 1000 * $q[1];
			if ( 1 === count( $times ) || 76 === count( $times ) ) {
				foreach ( $wpdb->get_results( 'EXPLAIN ' . $q[0] ) as $row ) {
					echo $row->table, ' ', $row->type, ' ', $row->key, ' ', $row->Extra, PHP_EOL;
					if ( 'm' === $row->table && 'comment_id' !== $row->key ) {
						exit( 7 );
					}
				}
				if ( $q[1] * 1000 > 20 ) {
					echo $q[1] * 1000, PHP_EOL;
					exit( 8 );
				}
			}
		}
	}
	$params['cursor'] = $page['nextCursor'];
} while ( null !== $params['cursor'] );
sort( $times );
if ( 15000 !== $i || 150 !== count( $times ) ) {
	exit( 9 );
}
printf( "%d records, %d pages, median %.3f ms, p95 %.3f ms, max %.3f ms\n", $i, count( $times ), $times[75], $times[142], max( $times ) );
