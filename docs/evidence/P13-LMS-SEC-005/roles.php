<?php
use Carmilla\Core\Academy\CourseCatalogService as Courses;
if ( PHP_SAPI !== 'cli' || 'yes' !== getenv( 'CARMILLA_009B_DISPOSABLE' ) ) {
	exit( 1 );
}
require '/var/www/html/wp-load.php';
$users = [ 'administrator' => 1, 'guest' => 0 ];
foreach ( [ 'subscriber', 'editor', 'carmilla_instructor' ] as $role ) {
	$uid = wp_insert_user( [ 'user_login' => wp_generate_uuid4(), 'user_pass' => wp_generate_password(), 'role' => $role ] );
	if ( is_wp_error( $uid ) ) {
		exit( 2 );
	}
	$users[ $role ] = $uid;
}
$course = wp_insert_post( [ 'post_title' => 'QA role', 'post_status' => 'draft', 'post_type' => 'cb_course', 'post_author' => $users['carmilla_instructor'] ] );
$other = wp_insert_post( [ 'post_title' => 'Other', 'post_status' => 'draft', 'post_type' => 'cb_course', 'post_author' => 1 ] );
$checks = 0;
foreach ( $users as $role => $uid ) {
	wp_set_current_user( $uid );
	foreach ( [
		[ 'GET', '', 0, [] ],
		[ 'POST', '', 0, [] ],
		[ 'GET', '', $course, [] ],
		[ 'PUT', '', $course, [ 'title' => 'A' ] ],
		[ 'PUT', '', $course, [ 'price' => 1 ] ],
		[ 'POST', '/lessons', $course, [] ],
		[ 'PUT', '/quiz', $course, [] ],
		[ 'DELETE', '', $course, [] ],
		[ 'GET', '', $other, [] ],
		[ 'PUT', '/quiz', $other, [] ],
	] as [ $method, $suffix, $id, $body ] ) {
		$request = new WP_REST_Request( $method, '/carmilla/v1/api/admin/courses' . ( $id ? "/$id" : '' ) . $suffix );
		$request->set_url_params( $id ? [ 'id' => (string) $id ] : [] );
		$request->set_body_params( $body );
		$expected = 'administrator' === $role || ( 'carmilla_instructor' === $role && $id === $course && 'DELETE' !== $method && ! isset( $body['price'] ) );
		if ( Courses::can_manage_courses( $request ) !== $expected ) {
			echo "Unexpected permission at $checks\n";
			exit( 3 );
		}
		++$checks;
	}
	$list = Courses::list_courses( $uid, [ 'include_drafts' => true ] );
	if ( in_array( $course, array_column( $list, 'id' ), true ) !== ( 'administrator' === $role ) ) {
		exit( 4 );
	}
	++$checks;
}
echo "$checks permission checks passed\n";
foreach ( $users as $role => $uid ) {
	wp_set_current_user( $uid );
	foreach ( [ $course, $other ] as $target ) {
		$r = rest_do_request( new WP_REST_Request( 'GET', '/carmilla/v1/api/admin/courses/' . $target ) );
		$allow = 'administrator' === $role || ( 'carmilla_instructor' === $role && $target === $course );
		if ( $allow ? 200 !== $r->get_status() : ! in_array( $r->get_status(), [ 401, 403 ], true ) ) {
			echo $role, ' ', $r->get_status(), PHP_EOL;
			exit( 5 );
		}
	}
}
echo "10 REST authorization checks passed\n";
