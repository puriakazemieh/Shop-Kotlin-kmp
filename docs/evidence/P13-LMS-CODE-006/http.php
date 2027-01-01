<?php
if ( PHP_SAPI !== 'cli' || 'yes' !== getenv( 'CARMILLA_009B_DISPOSABLE' ) ) {
	exit( 1 );
}
require '/var/www/html/wp-load.php';
$claims = get_option( 'carmilla_license_claims' );
$settings = get_option( 'cb_manifest_features' );
$title = 'Sample' . wp_rand( 1000000, 9999999 );
$slug = strtolower( $title );
$id = wp_insert_post( [ 'post_type' => 'cb_course', 'post_status' => 'publish', 'post_title' => $title ] );
update_post_meta( $id, 'cb_product_slug', 'paid-synthetic' );
update_post_meta( $id, 'cb_lessons', 'Lesson|https://example.invalid/private-qa.mp4|paid' );
$page = wp_insert_post( [ 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'Course QA',
	'post_content' => '[carmilla_courses] [carmilla_course id="' . $id . '"]' ] );
$urls = [ '/wp-json/carmilla/v1/api/courses', '/wp-json/carmilla/v1/api/courses/' . $slug, wp_parse_url( get_permalink( $page ), PHP_URL_PATH ) ];
$urls[] = wp_parse_url( get_permalink( $id ), PHP_URL_PATH );
try {
	foreach ( [ 'licensed', 'disabled', 'unlicensed', 'missing' ] as $case ) {
		$on = 'licensed' === $case;
		$local = $claims;
		if ( 'unlicensed' === $case ) {
			$local['skus'] = [ 'sku_theme_base', 'sku_plugin_base' ];
		}
		if ( 'missing' === $case ) {
			delete_option( 'carmilla_license_claims' );
		} else {
			update_option( 'carmilla_license_claims', $local );
		}
		update_option( 'cb_manifest_features', [ 'academy.core' => true, 'academy.courses' => 'disabled' !== $case ] + $settings );
		foreach ( $urls as $i => $url ) {
			$res = wp_remote_get( 'http://127.0.0.1' . $url, [ 'headers' => [ 'Host' => 'localhost' ], 'redirection' => 0 ] );
			$status = wp_remote_retrieve_response_code( $res );
			if ( false !== strpos( wp_remote_retrieve_body( $res ), 'private-qa.mp4' ) ) {
				throw new RuntimeException( 'Locked lesson disclosed.' );
			}
			if ( ( $on || 2 === $i ? 200 : ( 3 === $i ? 404 : 403 ) ) !== $status || $on !== ( false !== strpos( wp_remote_retrieve_body( $res ), $title ) ) ) {
				echo "match ", (int) ( false !== strpos( wp_remote_retrieve_body( $res ), $title ) ), " path ", $url, PHP_EOL; throw new RuntimeException( "$case $i HTTP $status" );
			}
		}
		echo "$case OK\n";
	}
} finally {
	update_option( 'carmilla_license_claims', $claims );
	update_option( 'cb_manifest_features', $settings );
	wp_delete_post( $page, true );
	wp_delete_post( $id, true );
}
