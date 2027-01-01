<?php
if ( PHP_SAPI !== 'cli' || getenv( 'CARMILLA_009B_DISPOSABLE' ) !== 'yes' ) {
	exit( 1 );
}
require '/var/www/html/wp-load.php';
function check_role146( $pass, $label ) {
	if ( ! $pass ) {
		throw new RuntimeException( $label );
	}
}
function user146( $role ) {
	$id = wp_insert_user( [ 'role' => $role, 'user_login' => wp_generate_uuid4(), 'user_pass' => wp_generate_password() ] );
	check_role146( is_int( $id ), 'user' );
	return $id;
}
function http146( $uid, $suffix, $expected, $body = null ) {
	global $count;
	wp_set_current_user( $uid );
	$_COOKIE[ LOGGED_IN_COOKIE ] = wp_generate_auth_cookie( $uid, time() + 120, 'logged_in' );
	$c = curl_init( 'http://127.0.0.1:8190/wp-json/carmilla/v1/api/' . $suffix );
	curl_setopt_array( $c, [
		CURLOPT_HTTPHEADER => [ 'Host: localhost', 'Content-Type: application/json', 'X-WP-Nonce: ' . wp_create_nonce( 'wp_rest' ) ],
		CURLOPT_COOKIE => LOGGED_IN_COOKIE . '=' . $_COOKIE[ LOGGED_IN_COOKIE ],
		CURLOPT_TIMEOUT => 12, CURLOPT_RETURNTRANSFER => true,
	] );
	if ( null !== $body ) {
		curl_setopt( $c, CURLOPT_POSTFIELDS, wp_json_encode( $body ) );
	}
	$r = json_decode( curl_exec( $c ), true );
	$status = curl_getinfo( $c, CURLINFO_HTTP_CODE );
	check_role146( $expected === $status, "HTTP $status expected $expected at step $count" );
	++$count;
	return $r;
}
$count = 0;
function editor146( $user, $id, $save = false ) {
	$expires = time() + 120;
	$token = WP_Session_Tokens::get_instance( $user )->create( $expires );
	$cookie = AUTH_COOKIE . '=' . wp_generate_auth_cookie( $user, $expires, 'auth', $token ) . '; ' .
		LOGGED_IN_COOKIE . '=' . wp_generate_auth_cookie( $user, $expires, 'logged_in', $token );
	$c = curl_init( 'http://localhost/wp-admin/post.php?post=' . $id . '&action=edit' );
	curl_setopt_array( $c, [ CURLOPT_COOKIE => $cookie, CURLOPT_TIMEOUT => 25, CURLOPT_RETURNTRANSFER => true ] );
	$body = curl_exec( $c );
	$status = curl_getinfo( $c, CURLINFO_HTTP_CODE );
	if ( $save ) {
		check_role146( 200 === $status, "admin edit $status" );
		$doc = new DOMDocument();
		$doc->loadHTML( $body, LIBXML_NOERROR | LIBXML_NOWARNING | LIBXML_NONET );
		$xpath = new DOMXPath( $doc );
		$panel = $doc->getElementById( 'carmilla-review' );
		check_role146( $panel instanceof DOMElement, 'review panel' );
		$fields = [];
		foreach ( [ '_wpnonce', 'carmilla_review_nonce' ] as $key ) {
			$fields[ $key ] = $xpath->evaluate( "string(//input[@name='$key']/@value)" );
			check_role146( ! empty( $fields[ $key ] ), "form $key" );
		}
		if ( 'screenshot' === getenv( 'REVIEW_006' ) ) {
			foreach ( $xpath->query( './/input[@type="hidden"]', $panel ) as $hidden ) {
				$hidden->parentNode->removeChild( $hidden );
			}
			echo base64_encode( $doc->saveHTML( $panel ) ) . "\n";
		}
		curl_setopt( $c, CURLOPT_URL, 'http://localhost/wp-admin/post.php' );
		curl_setopt( $c, CURLOPT_POSTFIELDS, http_build_query( $fields + [
			'action' => 'editpost', 'post_ID' => $id, 'post_type' => 'cb_therapist',
			'post_title' => 'Synthetic', 'post_status' => 'publish', 'publish' => 'Publish',
			'carmilla_review_ref' => 'PRIVATE-REF-006',
		] ) );
		curl_exec( $c );
		$status = curl_getinfo( $c, CURLINFO_HTTP_CODE );
		check_role146( 302 === $status, "admin publish $status" );
	} else {
		check_role146( 403 === $status && ! str_contains( $body, 'carmilla_review_nonce' ), "editor access $status" );
	}
	WP_Session_Tokens::get_instance( $user )->destroy( $token );
}
$claims = get_option( 'carmilla_license_claims' );
$settings = get_option( 'cb_manifest_features' );
$slug = 'review-' . wp_rand();
try {
	$local = $claims;
	$local['skus'] = [ 'sku_theme_base', 'sku_plugin_base', 'sku_clinic_booking' ];
	update_option( 'carmilla_license_claims', $local );
	update_option( 'cb_manifest_features', [ 'clinic.booking' => true, 'clinic.therapists' => true ] );
	$editor = user146( 'editor' );
	$sub = user146( 'subscriber' );
	$path = 'admin/therapists';
	http146( $editor, $path, 403, [ 'name' => $slug ] );
	$r = http146( 1, $path, 201, [ 'name' => 'Synthetic', 'slug' => $slug, 'slots' => [ '2036-01-01T10:00' ], 'post_status' => 'publish' ] );
	$id = $r['id'];
	check_role146( 'pending' === get_post_status( $id ), 'pending' );
	http146( $sub, "therapists/$slug", 404 );
	http146( $sub, 'clinic/appointments', 404, [ 'slotId' => $r['slots'][0]['id'] ] );
	editor146( $editor, $id );
	editor146( 1, $id, true );
	clean_post_cache( $id );
	check_role146( 'publish' === get_post_status( $id ), 'publish' );
	check_role146( 'PRIVATE-REF-006' === get_post_meta( $id, '_carmilla_review_reference', true ), 'reference' );
	$events = get_post_meta( $id, '_carmilla_profile_transitions' );
	check_role146( [ 'pending', 'publish' ] === array_column( $events, 'to' ) && 1 === end( $events )['actor'], 'audit' );
	$page = wp_insert_post( [ 'post_type' => 'page', 'post_title' => 'Review test',
		'post_status' => 'publish', 'post_content' => "[carmilla_therapist id=$id]" ] );
	$url = "http://localhost/?page_id=$page";
	$html = file_get_contents( $url );
	check_role146( str_contains( $html, "data-therapist-id=\"$id\"" ) && ! str_contains( $html, 'PRIVATE-REF-006' ), 'HTML' );
	$public = http146( $sub, "therapists/$slug", 200 );
	check_role146( ! str_contains( wp_json_encode( $public ), 'PRIVATE-REF-006' ), 'reference in public response' );
	update_option( 'cb_manifest_features', [ 'clinic.therapists' => false ] );
	check_role146( ! str_contains( file_get_contents( $url ), "data-therapist-id=\"$id\"" ), 'disabled page' );
	update_option( 'cb_manifest_features', [ 'clinic.therapists' => true ] );
	http146( 1, "$path/$id", 200, [ 'name' => 'Changed' ] );
	http146( $sub, "therapists/$slug", 404 );
	update_option( 'cb_manifest_features', [ 'clinic.therapists' => false ] );
	http146( 1, $path, 403 );
	update_option( 'cb_manifest_features', [ 'clinic.therapists' => true ] );
	$local['skus'] = [ 'sku_theme_base', 'sku_plugin_base' ];
	update_option( 'carmilla_license_claims', $local );
	http146( 1, $path, 403 );
	echo "$count REST checks, editor denial and dashboard approval OK\n";
} finally {
	wp_set_current_user( 1 );
	update_option( 'carmilla_license_claims', $claims );
	update_option( 'cb_manifest_features', $settings );
	if ( ! empty( $page ) ) {
		wp_delete_post( $page, true );
	}
	if ( ! empty( $id ) ) {
		wp_delete_post( $id, true );
	}
}
