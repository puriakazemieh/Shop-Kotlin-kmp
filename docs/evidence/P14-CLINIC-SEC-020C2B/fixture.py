from pathlib import Path
s = Path("docs/evidence/P14-CLINIC-CODE-017B/records.php").read_text()
s = s.replace("http://127.0.0.1:8190/", "https://127.0.0.1/").replace("CURLOPT_HTTPHEADER =>", 'CURLOPT_CAINFO => "/tmp/qa020tls/server.crt", CURLOPT_HTTPHEADER =>')
s = s.replace("curl_setopt( $c, CURLOPT_POSTFIELDS", """if ( str_ends_with( $suffix, '/tags' ) ) { curl_setopt( $c, CURLOPT_CUSTOMREQUEST, 'PUT' ); }
		curl_setopt( $c, CURLOPT_POSTFIELDS""")
print(s[:s.index("	$journal =")] + r"""
	$path = "admin/therapists/$t/patients/$owner";
	$shop = user148( 'shop_manager' );
	$req = 'clinic/switch-requests';
	$admin = 'admin/' . $req;
	$body = [ 'fromTherapistId' => $t, 'reason' => 'private-change' ];
	$body['reason'] .= wp_generate_uuid4();
	$one = http148( $owner, $req, 201, $body )['id'];
	$reason = $body['reason'];
	$body['reason'] = 'different';
	$two = http148( $other, $req, 201, $body )['id'];
	check_role148( $one !== $two, 'id collision' );
	http148( $shop, $admin, 403 );
	http148( $shop, "$admin/$one/review", 403, [ 'approve' => true ] );
	http148( $shop, "$path/tags", 403, [ 'tags' => [ 'blocked' ] ] );
	http148( 1, "$path/tags", 200, [ 'tags' => [ 'secret-label' ] ] );
	check_role148( [ 'secret-label' ] === http148( 1, $path, 200 )['tags'], 'tags' );
	$list = http148( 1, $admin, 200 );
	check_role148( in_array( $one, array_column( $list, 'id' ), true ), 'admin list' );
	$page = http148( 1, "$admin?paginated=1", 200 );
	check_role148( str_contains( wp_json_encode( $page ), $reason ), 'paginated' );
	http148( 1, "$admin/$one/review", 200, [ 'approve' => true, 'adminNote' => 'secret-review' ] );
	$reviewed = http148( $owner, "$req/mine", 200 )[0];
	check_role148( 'secret-review' === $reviewed['adminNote'] && 'APPROVED' === $reviewed['status'], 'owner' );
	check_role148( 'PENDING' === http148( $other, "$req/mine", 200 )[0]['status'], 'other' );
	foreach ( [ "cb_patient_tags_$t", 'cb_switch_requests' ] as $key ) {
		$raw = wp_json_encode( get_user_meta( $owner, $key, true ) );
		check_role148( str_contains( $raw, 'v1.' ) && ! preg_match( '/secret-|private-change/', $raw ), 'storage' );
	}
	try {
		touch( '/tmp/qa020-missing' );
		http148( $owner, "$req/mine", 503 );
		http148( 1, "$path/tags", 503, [ 'tags' => [] ] );
	} finally {
		unlink( '/tmp/qa020-missing' );
	}
""" + s[s.index('	echo "$count'):])
