<?php
use Carmilla\Core\Academy\CourseEnrollmentService as Enrollment;
use Carmilla\Core\Academy\CourseCatalogService as Catalog;
if ( 'cli' !== PHP_SAPI || 'yes' !== getenv( 'CARMILLA_009B_DISPOSABLE' ) ) {
	exit( 1 );
}
require '/var/www/html/wp-load.php';
$hook = 'carmilla_academy_notify';
$sent = [];
$fail = true;
add_filter( 'pre_wp_mail', static function ( $result, $mail ) use ( &$sent, &$fail ) {
	$sent[] = $mail['subject'] . ' ' . $mail['message'];
	return ! $fail;
}, 999, 2 );
function check16( $test, $label ) {
	if ( ! $test ) {
		echo "failed $label\n";
		exit( 1 );
	}
}
$uid = wp_insert_user( [ 'user_login' => wp_generate_uuid4(), 'user_email' => wp_generate_uuid4() . '@example.invalid', 'user_pass' => wp_generate_password(), 'role' => 'subscriber' ] );
wp_set_current_user( $uid );
$id = wp_insert_post( [ 'post_title' => 'PrivateName', 'post_type' => 'cb_course', 'post_status' => 'publish' ] );
update_post_meta( $id, 'cb_lessons', 'PrivateLesson||paid' );
$until = time() + 2 * DAY_IN_SECONDS;
update_post_meta( $id, 'cb_course_due_at', $until );
check16( has_action( $hook ), 'listener' );
function pending16( $type, $retry = 0 ) {
	global $uid, $id, $hook;
	$jobs = as_get_scheduled_actions( [ 'hook' => $hook, 'status' => 'pending', 'per_page' => -1 ] );
	foreach ( $jobs as $job_id => $job ) {
		$args = $job->get_args();
		if ( [ $uid, $id, $type, $retry ] === array_slice( $args, 0, 4 ) ) {
			return $job_id;
		}
	}
	return false;
}
function run16( $type, $retry = 0 ) {
	$job = pending16( $type, $retry );
	check16( $job, $type );
	ActionScheduler::runner()->process_action( $job, 'qa' );
}
function preference16( $enabled ) {
	global $uid;
	$_POST['email'] = get_userdata( $uid )->user_email;
	$_POST['carmilla_notice_nonce'] = wp_create_nonce( 'carmilla_notice_preference' );
	$_POST['carmilla_notice_enabled'] = $enabled ? '1' : '0';
	do_action( 'personal_options_update', $uid );
}
do_action( $hook, $uid, $id, 'enrolled', 0, 0, 'empty' );
check16( ! $sent, 'default off' );
ob_start();
do_action( 'woocommerce_edit_account_form' );
$profile = ob_get_clean();
check16( str_contains( $profile, 'carmilla_notice_enabled' ), 'preference' );
preference16( true );
Enrollment::enroll( $id, $uid );
Enrollment::enroll( $id, $uid );
check16( !!get_user_meta( $uid, 'carmilla_academy_mail_1', true ), 'consent' );
check16( pending16( 'enrolled' ), 'queue' );
check16( pending16( 'due' ), 'due' );
run16( 'enrolled' );
check16( ! pending16( 'enrolled' ) && 1 === count( $sent ), 'no duplicate' );
$fail = false;
run16( 'enrolled', 1 );
check16( 2 === count( $sent ) && ! pending16( 'enrolled', 2 ), 'retry' );
preference16( false );
run16( 'due' );
check16( 2 === count( $sent ), 'opt out' );
preference16( true );
$lesson = Catalog::lesson_id( $id, 0 );
Enrollment::update_lesson_progress( $lesson, $uid, true );
Enrollment::update_lesson_progress( $lesson, $uid, true );
run16( 'completed' );
check16( 3 === count( $sent ) && ! pending16( 'completed' ), 'completion' );
check16( ! preg_match( '/Private|@|https?:|[0-9]/', implode( '', $sent ) ), 'redaction' );
$task = new WP_REST_Request( 'POST' );
$task->set_url_params( [ 'student' => $uid, 'id' => $id ] );
$task->set_body_params( [ 'action' => 'grant', 'until' => time() + 1800 ] );
Carmilla\Core\Academy\CourseEnrollmentRestController::set_access( $task );
$task->set_body_params( [ 'action' => 'revoke', 'until' => 0 ] );
Carmilla\Core\Academy\CourseEnrollmentRestController::set_access( $task );
run16( 'enrolled' );
run16( 'due' );
check16( 3 === count( $sent ), 'revocation' );
echo "Action Scheduler enrollment, retry, opt-out, completion, privacy OK\n";
$id = wp_insert_post( [ 'post_title' => 'PrivateOther', 'post_type' => 'cb_course', 'post_status' => 'publish' ] );
update_post_meta( $id, 'cb_course_due_at', time() + 3600 );
$fail = true;
Enrollment::enroll( $id, $uid );
foreach ( [ 0, 1, 2, 3 ] as $round ) {
	run16( 'enrolled', $round );
}
check16( ! pending16( 'enrolled', 4 ) && count( $sent ) === 7, 'bounded retries' );
$fail = false;
run16( 'due' );
check16( count( $sent ) === 8 && str_contains( end( $sent ), 'موعد' ), 'reminder delivered' );
preference16( false );
echo "bounded retry and due OK\n";
