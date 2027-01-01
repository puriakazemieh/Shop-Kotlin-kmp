<?php
use Carmilla\Core\Academy\AcademyQuizSchema as Archive;
if ( PHP_SAPI !== 'cli' || 'yes' !== getenv( 'CARMILLA_009B_DISPOSABLE' ) ) {
	exit( 1 );
}
require '/var/www/html/wp-load.php';
require '/tmp/AcademyQuizSchema.php';
wp_set_current_user( 0 );
try {
	Archive::install();
	exit( 2 );
} catch ( RuntimeException $denied ) {
	// Guest cannot install.
}
wp_set_current_user( 1 );
$id = wp_insert_post( [ 'post_type' => 'cb_course', 'post_title' => 'Quiz', 'post_status' => 'publish' ] );
update_post_meta( $id, 'cb_quiz', "یک|A*|B\nدو|A|B*" );
update_post_meta( $id, 'cb_pass_score', 50 );
update_post_meta( $id, 'cb_lessons', 'درس||free' );
update_post_meta( $id, 'cb_lesson_quiz_0', [ 'questions' => 'درس|A*|B' ] );
$student = wp_insert_user( [ 'user_login' => 'learner-' . wp_generate_uuid4(), 'user_pass' => wp_generate_password() ] );
if ( is_wp_error( $student ) ) {
	exit( 3 );
}
update_user_meta( $student, 'cb_certs', [ [
	'courseId' => $id, 'certNumber' => wp_generate_uuid4(), 'issuedAt' => gmdate( 'c' ),
] ] );
Archive::install();
Archive::install();
Archive::certificates( $student );
Archive::certificates( $student );
$v1 = Archive::snapshot( $id );
if ( Archive::snapshot( $id ) !== $v1 || Archive::snapshot( $id, 0 ) === $v1 ) {
	exit( 4 );
}
$key = wp_generate_uuid4();
$expected = [ 'score' => 50, 'passed' => true ];
for ( $i = 0; $i < 2; ++$i ) {
	if ( $expected !== Archive::record( $key, $student, $v1, [ 0, 0 ] ) ) {
		exit( 5 );
	}
}
update_post_meta( $id, 'cb_quiz', "جدید|A|B*\nدو|A|B*" );
update_post_meta( $id, 'cb_pass_score', 80 );
$v2 = Archive::snapshot( $id );
if ( $v2 === $v1 || [ 'score' => 0, 'passed' => false ] !== Archive::record( wp_generate_uuid4(), $student, $v2, [ 0, 0 ] )
	|| $expected !== Archive::replay( $key ) ) {
	exit( 6 );
}
try {
	Archive::record( $key, $student, $v2, [ 0, 0 ] );
	exit( 7 );
} catch ( RuntimeException $conflict ) {
	if ( 'Attempt conflict.' !== $conflict->getMessage() ) {
		throw $conflict;
	}
}
update_post_meta( $id, 'cb_quiz', 'bad|A*|B*' );
try {
	Archive::snapshot( $id );
	exit( 8 );
} catch ( InvalidArgumentException $bad ) {
	// Ambiguous key is not a revision.
}
$p = $wpdb->prefix . 'cb_lms_';
if ( 1 !== (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$p}certificate WHERE student_id=$student" )
	|| 2 !== (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$p}attempt WHERE student_id=$student" ) ) {
	exit( 9 );
}
echo "version, replay, deduplication, conflict, certificate OK\n";
