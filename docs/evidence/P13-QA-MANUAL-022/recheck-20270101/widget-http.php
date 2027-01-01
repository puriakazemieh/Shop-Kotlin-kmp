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
$private_source = 'https://example.invalid/private-qa.webm';
$public_source = 'https://example.invalid/public-preview.webm';
update_post_meta( $id, 'cb_lessons', "Public preview|$public_source|free\nPrivate lesson|$private_source|paid" );
$student = wp_insert_user( [ 'user_login' => wp_generate_uuid4(), 'user_pass' => wp_generate_password(), 'role' => 'subscriber' ] );
if ( is_wp_error( $student ) ) {
	throw new RuntimeException( 'Could not create student fixture.' );
}
$folder = CARMILLA_LESSON_ROOT . '/' . get_current_blog_id() . '/' . $id;
if ( ! mkdir( $folder, 0755, true ) || ! copy( '/tmp/qa.webm', "$folder/" . hash( 'sha256', $private_source ) . '.webm' ) ) {
	throw new RuntimeException( 'Could not stage private lesson fixture.' );
}
$page = wp_insert_post( [ 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'Course QA',
	'post_content' => '[carmilla_courses] [carmilla_course id="' . $id . '"]' ] );

$widget_page = wp_insert_post( [ 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'Widget QA' ] );
update_post_meta( $widget_page, '_elementor_edit_mode', 'builder' );
update_post_meta( $widget_page, '_elementor_version', ELEMENTOR_VERSION );
$widgets = [];
foreach ( [ 'course_list', 'course_detail', 'course_lessons' ] as $index => $widget ) {
	$widgets[] = [
		'id' => 'aabbcc' . $index,
		'elType' => 'widget',
		'widgetType' => "carmilla_$widget",
		'settings' => [ 'course_id' => $id ],
		'elements' => [],
	];
}
$structure = [ [
	'id' => '112233a', 'elType' => 'container', 'settings' => [],
	'elements' => $widgets,
] ];
update_post_meta( $widget_page, '_elementor_data', wp_slash( wp_json_encode( $structure ) ) );
$widget_url = wp_parse_url( get_permalink( $widget_page ), PHP_URL_PATH );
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
			if ( false !== strpos( wp_remote_retrieve_body( $res ), 'private-qa.webm' ) ) {
				throw new RuntimeException( 'Locked lesson disclosed.' );
			}
			if ( ( $on || 2 === $i ? 200 : ( 3 === $i ? 404 : 403 ) ) !== $status || $on !== ( false !== strpos( wp_remote_retrieve_body( $res ), $title ) ) ) {
				echo "match ", (int) ( false !== strpos( wp_remote_retrieve_body( $res ), $title ) ), " path ", $url, PHP_EOL; throw new RuntimeException( "$case $i HTTP $status" );
			}
		}

		$resp = wp_remote_get( 'http://127.0.0.1' . $widget_url, [ 'headers' => [ 'Host' => 'localhost' ], 'redirection' => 0 ] );
		$html = wp_remote_retrieve_body( $resp );
		$rendered = false !== strpos( $html, $title );
		$widget_status = wp_remote_retrieve_response_code( $resp );
		if ( ! in_array( $widget_status, $on ? [ 200 ] : [ 200, 404 ], true ) || $on !== $rendered || ( $on && ! str_contains( $html, 'elementor-widget-carmilla_course_lessons' ) ) || str_contains( $html, 'private-qa.webm' ) ) {
			echo 'status=', wp_remote_retrieve_response_code( $resp ), ' title=', (int) $rendered, ' lesson_src=', (int) str_contains( $html, 'private-qa.webm' ), PHP_EOL;
			foreach ( explode( "\n", $html ) as $line ) {
				if ( str_contains( $line, $title ) ) {
					echo 'Elementor widget marker present=', (int) str_contains( $line, 'elementor-widget-carmilla_' ), ' body text present=', (int) str_contains( wp_strip_all_tags( $line ), $title ), PHP_EOL;
				}
			}
			throw new RuntimeException( "$case Elementor output unexpected" );
		}
		echo "$case Elementor HTTP $widget_status; course rendered=" . (int) $rendered . PHP_EOL;
		if ( $on ) {
			if ( ! str_contains( $html, $public_source ) || str_contains( $html, 'action=carmilla_lesson' ) ) {
				throw new RuntimeException( 'Guest should see only the preview link.' );
			}
			update_user_meta( $student, "cb_course_policy_$id", [ 'action' => 'grant', 'until' => time() + 120 ] );
			$cookie = LOGGED_IN_COOKIE . '=' . wp_generate_auth_cookie( $student, time() + 120, 'logged_in' );
			$headers = [ 'Host' => 'localhost', 'Cookie' => $cookie ];
			$student_response = wp_remote_get( 'http://127.0.0.1' . $widget_url, [ 'headers' => $headers, 'redirection' => 0 ] );
			$student_html = wp_remote_retrieve_body( $student_response );
			$doc = new DOMDocument();
			$doc->loadHTML( '<?xml encoding="utf-8" ?>' . $student_html, LIBXML_NOERROR | LIBXML_NOWARNING );
			$xpath = new DOMXPath( $doc );
			$link = $xpath->query( '//a[contains(@href,"action=carmilla_lesson")]' )->item( 0 );
			$signed = $link ? $link->getAttribute( 'href' ) : '';
			if ( 200 !== wp_remote_retrieve_response_code( $student_response ) || str_contains( $student_html, $private_source ) ||
				! str_starts_with( $signed, 'http://localhost/wp-admin/admin-post.php?' ) || ! str_contains( $signed, 'action=carmilla_lesson' ) ) {
				throw new RuntimeException( 'Authorized widget should point to the protected media route.' );
			}
			$headers['Range'] = 'bytes=0-9';
			$media = wp_remote_get( str_replace( 'http://localhost/', 'http://127.0.0.1/', $signed ), [ 'headers' => $headers, 'redirection' => 0 ] );
			if ( 206 !== wp_remote_retrieve_response_code( $media ) || 10 !== strlen( wp_remote_retrieve_body( $media ) ) ||
				! str_contains( wp_remote_retrieve_header( $media, 'cache-control' ), 'no-store' ) ) {
				throw new RuntimeException( 'Protected media should serve a private range for the authorized student.' );
			}
			echo 'guest preview only; authorized protected lesson HTTP 206 no-store', PHP_EOL;
		}

	}
} finally {
	update_option( 'carmilla_license_claims', $claims );
	update_option( 'cb_manifest_features', $settings );
	wp_delete_post( $page, true );
	wp_delete_post( $widget_page, true );
	wp_delete_post( $id, true );
}
