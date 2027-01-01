<?php
use Carmilla\Core\Import\Carmilla_Importer as Importer;
if ( 'cli' !== PHP_SAPI || getenv( 'CARMILLA_009B_DISPOSABLE' ) !== 'yes' ) {
	exit( 1 );
}
require '/var/www/html/wp-load.php';
wp_set_current_user( 1 );
function check17( $ok, $label ) {
	if ( ! $ok ) {
		echo "failed $label\n";
		exit( 1 );
	}
}
$file = '/tmp/academy-fa-v1.json';
$imp = new Importer( $file );
function draft_count17() {
	global $wpdb;
	return (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_type='cb_course' AND post_status='draft'" );
}
$before = draft_count17();
foreach ( [ 1, 2 ] as $round ) {
	foreach ( [ 1, 2 ] as $_ ) {
		$dry = $imp->process_import( true );
		check17( 6 === $dry['create'] && $before === draft_count17(), 'dry' );
	}
	$interrupt = static function () { throw new RuntimeException( 'pause' ); };
	add_action( 'carmilla_academy_seed_saved', $interrupt );
	try {
		$imp->process_import();
		check17( false, 'pause' );
	} catch ( RuntimeException $e ) {
		check17( 'pause' === $e->getMessage(), 'interrupt' );
	} finally {
		remove_action( 'carmilla_academy_seed_saved', $interrupt );
	}
	check17( $before + 1 === draft_count17(), 'cursor' );
	$res = ( new Importer( $file ) )->process_import();
	check17( 0 === $res['conflict'] && $before + 4 === draft_count17(), 'resume' );
	$journal = get_option( 'carmilla_academy_seed_v1' );
	check17( count( $journal ) === 4, 'journal' );
	$lessons = 0;
	foreach ( $journal as $entry ) {
		$id = $entry['id'];
		check17( 'draft' === get_post_status( $id ) && get_post_meta( $id, 'cb_quiz', true ), 'quiz' );
		$lessons += count( Carmilla\Core\Academy\CourseCatalogService::parse_lessons( $id ) );
	}
	check17( 10 === $lessons && 6 === $imp->process_import()['skip'], 'repeat' );
	$changed = json_decode( file_get_contents( $file ), true );
	$changed['chunks'][0]['data'][0]['title'] = 'Version two';
	$path = '/tmp/updated17.json';
	file_put_contents( $path, wp_json_encode( $changed ) );
	$update = new Importer( $path );
	$first = $journal['course-free-1']['id'];
	check17( $update->process_import()['update'] > 0 && 'Version two' === get_the_title( $first ), 'update' );
	check17( 6 === $update->process_import()['skip'], 'repeat update' );
	$old = get_post_meta( $first, 'cb_price', true );
	update_post_meta( $first, 'cb_price', '123' );
	check17( $imp->process_import()['conflict'] > 0 && '123' === get_post_meta( $first, 'cb_price', true ), 'preserve' );
	$result = $imp->rollback_import();
	check17( 3 === $result['deleted'] && 1 === $result['skipped_modified'] && get_post( $first ), 'safe rollback' );
	update_post_meta( $first, 'cb_price', $old );
	check17( 1 === $imp->rollback_import()['deleted'] && 0 === $imp->rollback_import()['deleted'], 'repeat rollback' );
	check17( $before === draft_count17(), 'baseline restored' );
	echo "round $round OK\n";
}
