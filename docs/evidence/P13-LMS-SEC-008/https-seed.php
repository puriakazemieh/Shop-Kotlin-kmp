<?php
use Carmilla\Core\Academy\CourseCatalogService as Catalog;

if ( PHP_SAPI !== 'cli' || 'yes' !== getenv( 'CARMILLA_009B_DISPOSABLE' ) ||
	'local' !== wp_get_environment_type() || 'https://localhost:18443' !== get_site_url() ) {
	exit( 1 );
}

$actors = [];
foreach ( [ 'owner', 'peer' ] as $role ) {
	$login = 'media-' . wp_generate_uuid4();
	$password = wp_generate_password();
	$uid = wp_insert_user( [ 'user_login' => $login, 'user_pass' => $password, 'role' => 'subscriber' ] );
	if ( is_wp_error( $uid ) ) {
		exit( 2 );
	}
	$actors[ $role ] = [ 'username' => $login, 'password' => $password, 'id' => $uid ];
}

$source = 'https://example.invalid/qa.webm';
$courses = [];
foreach ( [ 'one', 'two' ] as $suffix ) {
	$id = wp_insert_post( [ 'post_type' => 'cb_course', 'post_status' => 'publish', 'post_title' => 'Media QA ' . wp_generate_uuid4() ] );
	if ( ! $id ) {
		exit( 3 );
	}
	update_post_meta( $id, 'cb_lessons', "Access QA|$source|paid" );
	update_user_meta( $actors['owner']['id'], "cb_course_prog_$id", [] );
	$dir = CARMILLA_LESSON_ROOT . "/1/$id";
	wp_mkdir_p( $dir );
	if ( ! copy( '/tmp/qa.webm', "$dir/" . hash( 'sha256', $source ) . '.webm' ) ) {
		exit( 4 );
	}
	chmod( $dir, 0755 );
	chmod( "$dir/" . hash( 'sha256', $source ) . '.webm', 0644 );
	$courses[ $suffix ] = [ 'id' => $id, 'slug' => get_post_field( 'post_name', $id ) ];
}

wp_set_current_user( $actors['owner']['id'] );
add_filter( 'carmilla_media_ttl', static function () { return 1; } );
$short = Catalog::detail_dto( get_post( $courses['one']['id'] ), $actors['owner']['id'] )['sections'][0]['lessons'][0]['videoUrl'];
if ( ! $short ) {
	exit( 5 );
}

// Pass the synthetic fixture only to the test process through a private pipe.
echo wp_json_encode( [ 'actors' => $actors, 'courses' => $courses, 'short' => $short ] );
