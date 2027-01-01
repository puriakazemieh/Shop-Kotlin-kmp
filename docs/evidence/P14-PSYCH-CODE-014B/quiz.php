<?php
if ( 'yes' !== getenv( 'CARMILLA_009B_DISPOSABLE' ) || PHP_SAPI !== 'cli' ) {
	exit( 1 );
}
require '/var/www/html/wp-load.php';
$uid = wp_insert_user( [ 'user_login' => wp_generate_uuid4(), 'user_pass' => wp_generate_password(), 'role' => 'subscriber' ] );
$id = wp_insert_post( [ 'post_type' => 'cb_psychtest', 'post_title' => 'تمرین ساختگی ' . wp_rand(), 'post_status' => 'publish' ] );
update_post_meta( $id, 'cb_questions', "رنگ | آبی=1,سبز=2\nشکل | مربع=1,مثلث=3" );
update_post_meta( $id, 'cb_ranges', '4|4|پایان تمرین' );
\Carmilla\Core\Psych\QuestionnaireRegistry::configure( $id, [
	'owner' => 'QA', 'license' => 'local', 'locale' => 'fa-IR', 'norm' => 'none', 'version' => 'test',
] );
$page = wp_insert_post( [ 'post_type' => 'page', 'post_title' => 'Synthetic ' . wp_rand(), 'post_content' => '[carmilla_psych_test id="' . $id . '"]', 'post_status' => 'publish' ] );
echo wp_json_encode( [
	'name' => LOGGED_IN_COOKIE, 'value' => wp_generate_auth_cookie( $uid, time() + 180, 'logged_in' ), 'url' => get_permalink( $page ),
] );
