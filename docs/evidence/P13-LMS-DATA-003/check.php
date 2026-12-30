<?php
use Carmilla\Core\Academy\AcademySchema as Schema;
use Carmilla\Core\Academy\CourseCatalogService as Catalog;
if ( PHP_SAPI !== 'cli' || 'yes' !== getenv( 'CARMILLA_009B_DISPOSABLE' ) ) {
	exit( 1 );
}
require '/var/www/html/wp-load.php';
require '/tmp/AcademySchema.php';
wp_set_current_user( 0 );
try {
	Schema::install();
	exit( 2 );
} catch ( RuntimeException $expected ) {
	// Guest denied.
}
wp_set_current_user( 1 );
$id = wp_insert_post( [ 'post_type' => 'cb_course', 'post_title' => 'QA13', 'post_status' => 'publish' ] );
$lines = "A||free\nB||paid";
update_post_meta( $id, 'cb_lessons', $lines );
$key = "cb_course_prog_$id";
update_user_meta( 1, $key, [ 1 ] );
Schema::install();
Schema::import_course( $id );
Schema::install();
Schema::import_course( $id );
$p = $wpdb->prefix . 'cb_lms_';
foreach ( [ 'course' => 1, 'section' => 1, 'lesson' => 2, 'enrollment' => 1, 'progress' => 1 ] as $table => $count ) {
	if ( $count !== (int) $wpdb->get_var( "SELECT COUNT(*) FROM $p$table WHERE course_id=$id" ) ) {
		exit( 3 );
	}
}
foreach ( [ 'order', 'orphan' ] as $fault ) {
	update_post_meta( $id, 'cb_lessons', 'order' === $fault ? "B||paid\nA||free" : $lines );
	update_user_meta( 1, $key, 'order' === $fault ? [ 1 ] : [ 0, 9 ] );
	try {
		Schema::import_course( $id );
		exit( 4 );
	} catch ( RuntimeException $e ) {
		if ( $e->getMessage() !== ( 'order' === $fault ? 'Syllabus requires manual reconciliation.' : 'Unmapped lesson.' ) ) {
			throw $e;
		}
	}
	$progress = $wpdb->get_col( "SELECT lesson_id FROM {$p}progress WHERE course_id=$id" );
	if ( [ (string) Catalog::lesson_id( $id, 1 ) ] !== $progress ) {
		exit( 5 );
	}
}
update_user_meta( 1, $key, [] );
Schema::import_course( $id );
if ( 0 !== (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$p}progress WHERE course_id=$id" )
	|| 1 !== (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$p}enrollment WHERE course_id=$id" )
	|| [] !== get_user_meta( 1, $key, true ) || 2 !== count( Catalog::parse_lessons( $id ) ) ) {
	exit( 6 );
}
echo "install, upgrade, repeat, rollback, empty enrollment OK\n";
