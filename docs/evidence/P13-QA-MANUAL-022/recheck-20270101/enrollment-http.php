<?php
use Carmilla\Core\Academy\CourseCatalogService as Catalog;
use Carmilla\Core\Academy\CourseEnrollmentService as Enrollment;
use Carmilla\Core\Academy\CourseQuizService as Quiz;

if ( PHP_SAPI !== 'cli' || 'yes' !== getenv( 'CARMILLA_009B_DISPOSABLE' ) ) {
	exit( 1 );
}
require '/tmp/local.php';
require '/var/www/html/wp-load.php';
add_filter( 'pre_wp_mail', '__return_true' );
wp_set_current_user( 1 );
$student = wp_insert_user( [ 'user_login' => wp_generate_uuid4(), 'user_pass' => wp_generate_password(), 'role' => 'subscriber' ] );
if ( is_wp_error( $student ) ) {
	exit( 2 );
}
$id = wp_insert_post( [ 'post_type' => 'cb_course', 'post_status' => 'publish', 'post_title' => 'QA enrollment' ] );
update_post_meta( $id, 'cb_lessons', 'Private|https://example.invalid/file.mp4|paid' );
update_post_meta( $id, 'cb_quiz', 'Test|A*|B' );
$dir = CARMILLA_LESSON_ROOT . "/1/$id";
mkdir( $dir, 0700, true );
file_put_contents( "$dir/" . hash( 'sha256', 'https://example.invalid/file.mp4' ) . '.mp4', 'sample' );
$verify = static function ( bool $allowed, string $stage ) use ( $id, $student ) {
	$before = get_current_user_id();
	// The Apache write happened in a different process. Reload WordPress user metadata.
	wp_cache_delete( $student, 'user_meta' );
	wp_set_current_user( $student );
	$dto = Catalog::detail_dto( get_post( $id ), $student );
	if ( $allowed !== Enrollment::is_enrolled( $id, $student )
		|| $allowed !== (bool) $dto['sections'][0]['lessons'][0]['videoUrl']
		|| $allowed === is_wp_error( Quiz::get_course_quiz( $id, $student ) )
		|| $allowed === is_wp_error( Enrollment::update_lesson_progress( Catalog::lesson_id( $id, 0 ), $student, true ) ) ) {
		throw new RuntimeException( $stage );
	}
	wp_set_current_user( $before );
};
$policy = static function ( string $action, int $until, int $status ) use ( $id, $student ) {
	$user = get_current_user_id();
	$cookie = wp_generate_auth_cookie( $user, time() + 120, 'logged_in' );
	$session = wp_parse_auth_cookie( $cookie, 'logged_in' )['token'];
	$_COOKIE[ LOGGED_IN_COOKIE ] = $cookie;
	$nonce = wp_create_nonce( 'wp_rest' );
	unset( $_COOKIE[ LOGGED_IN_COOKIE ] );
	$response = wp_remote_post( "http://127.0.0.1/wp-json/carmilla/v1/api/admin/courses/$id/access/$student", [
		'headers' => [
			'Host' => 'localhost',
			'Cookie' => LOGGED_IN_COOKIE . '=' . $cookie,
			'X-WP-Nonce' => $nonce,
			'Content-Type' => 'application/json',
		],
		'body' => wp_json_encode( compact( 'action', 'until' ) ),
	] );
	$actual = wp_remote_retrieve_response_code( $response );
	if ( $actual !== $status ) {
		throw new RuntimeException( "$action expected $status got $actual " . ( json_decode( wp_remote_retrieve_body( $response ), true )['code'] ?? '' ) );
	}
	echo "Apache REST $action HTTP $actual", PHP_EOL;
};
$verify( false, 'not enrolled' );
Enrollment::enroll( $id, $student );
$verify( true, 'free' );
$product = get_page_by_path( 'qa25', OBJECT, 'product' );
if ( ! $product ) {
	exit( 3 );
}
update_post_meta( $id, 'cb_product_slug', $product->post_name );
$verify( false, 'paid without purchase' );
wp_set_current_user( $student );
$policy( 'grant', time() + 30, 403 );
wp_set_current_user( 1 );
$policy( 'grant', time() - 1, 400 );
$policy( 'grant', time() + 3, 200 );
$verify( true, 'manual' );
sleep( 3 );
$verify( false, 'expired' );
$policy( 'reset', 0, 200 );
$order = wc_create_order( [ 'customer_id' => $student ] );
$order->add_product( wc_get_product( $product->ID ), 1 );
$order->calculate_totals();
$order->update_status( 'completed' );
$verify( true, 'purchased' );
$policy( 'revoke', 0, 200 );
$verify( false, 'revoked' );
$policy( 'reset', 0, 200 );
$verify( true, 'restored' );
$refund = wc_create_refund( [ 'order_id' => $order->get_id(), 'amount' => $order->get_total(), 'refund_payment' => false ] );
if ( is_wp_error( $refund ) ) {
	exit( 4 );
}
$verify( false, 'refunded' );
if ( [ 0 ] !== get_user_meta( $student, "cb_course_prog_$id", true ) ) {
	exit( 5 );
}
echo "free, manual, expiry, Woo, revoke, refund and preservation OK\n";
