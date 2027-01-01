<?php
use Carmilla\Core\Academy\CourseEnrollmentService as Progress;
use Carmilla\Core\Academy\CourseCatalogService as Catalog;

if ( 'cli' !== PHP_SAPI || 'yes' !== getenv( 'CARMILLA_009B_DISPOSABLE' ) ) {
	exit( 1 );
}
require '/var/www/html/wp-load.php';

if ( isset( $argv[1] ) ) {
	$uid = (int) $argv[1];
	$id = (int) $argv[2];
	$i = (int) $argv[3];
	// Prime independent process-local caches before releasing the barrier.
	get_user_meta( $uid, "cb_course_prog_$id", true );
	echo "ready\n";
	if ( ! fgets( STDIN ) ) {
		exit( 2 );
	}
	$result = Progress::update_lesson_progress( Catalog::lesson_id( $id, min( $i, 2 ) ), $uid, $i < 2 ? true : null, 100 - $i );
	if ( is_wp_error( $result ) ) { fwrite( STDERR, $result->get_error_code() . PHP_EOL ); }
	exit( is_wp_error( $result ) ? 3 : 0 );
}
$uid = wp_insert_user( [ 'user_login' => wp_generate_uuid4(), 'user_pass' => wp_generate_password(), 'role' => 'subscriber' ] );
$id = wp_insert_post( [ 'post_type' => 'cb_course', 'post_title' => 'Progress fixture', 'post_status' => 'publish' ] );
update_post_meta( $id, 'cb_lessons', "A||paid\nB||paid\nC||paid" );
$key = "cb_course_prog_$id";
update_user_meta( $uid, $key, [] );
$workers = [];
foreach ( range( 0, 4 ) as $i ) {
	$proc = proc_open( [ PHP_BINARY, __FILE__, $uid, $id, $i ], [ [ 'pipe', 'r' ], [ 'pipe', 'w' ], STDERR ], $pipes );
	$workers[] = [ $proc, $pipes ];
}
foreach ( $workers as [ $proc, $pipes ] ) {
	if ( "ready\n" !== fgets( $pipes[1] ) ) {
		exit( 4 );
	}
}
foreach ( $workers as [ $proc, $pipes ] ) {
	fwrite( $pipes[0], "go\n" );
	fclose( $pipes[0] );
}
foreach ( $workers as [ $proc, $pipes ] ) {
	fclose( $pipes[1] );
	if ( proc_close( $proc ) ) {
		exit( 5 );
	}
}
wp_cache_delete( $uid, 'user_meta' );
$done = get_user_meta( $uid, $key, true );
sort( $done );
$third = Catalog::lesson_id( $id, 2 );
$position = "cb_lesson_position_$third";
if ( [ 0, 1 ] !== $done || [ '98' ] !== get_user_meta( $uid, $position, false ) ) {
	echo "concurrent merge failed\n";
	exit( 6 );
}
foreach ( [ [ null, 98 ], [ null, 15 ], [ true, null ], [ true, null ], [ false, 40 ], [ null, 150 ] ] as [ $completed, $seconds ] ) {
	$r = Progress::update_lesson_progress( $third, $uid, $completed, $seconds );
	if ( is_wp_error( $r ) || ( null !== $completed && 100 !== $r['progressPercent'] ) ) {
		exit( 7 );
	}
}
if ( metadata_exists( 'user', $uid, $position ) || 3 !== $r['completedLessons'] ) {
	exit( 8 );
}
echo "concurrency 5, replay 6 OK\n";
