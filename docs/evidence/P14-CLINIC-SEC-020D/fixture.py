from pathlib import Path
s = Path("docs/evidence/P14-CLINIC-CODE-017B/records.php").read_text()
s = s.replace("http://127.0.0.1:8190/", "https://127.0.0.1/").replace("CURLOPT_HTTPHEADER =>", 'CURLOPT_CAINFO => "/tmp/qa020tls/server.crt", CURLOPT_HTTPHEADER =>')
print(s[:s.index("	$journal =")] + r"""
	$path = 'clinic/journal';
	$marker = wp_generate_uuid4();
	$body = [ 'content' => $marker ];
	$read = static function () use ( $owner ) {
		wp_cache_delete( $owner, 'user_meta' );
		return get_user_meta( $owner, 'cb_journal', true );
	};
	http148( $owner, $path, 201, $body );
	$old = $read();
	check_role148( str_starts_with( $old, 'v1.test-a.' ), 'old key' );
	touch( '/tmp/qa020-rotated' );
	check_role148( $marker === http148( $owner, $path, 200 )[0]['content'], 'old read' );
	touch( '/tmp/qa020-retired' );
	http148( $owner, $path, 503 );
	http148( $owner, $path, 503, $body );
	check_role148( $read() === $old, 'no overwrite' );
	unlink( '/tmp/qa020-retired' );
	http148( $owner, $path, 201, $body );
	check_role148( str_starts_with( $read(), 'v1.test-b.' ), 'new key' );
	touch( '/tmp/qa020-retired' );
	check_role148( [ $marker, $marker ] === array_column( http148( $owner, $path, 200 ), 'content' ), 'rotated read' );
	http148( $other, "admin/therapists/$t/patients/$owner/journal", 403 );
	wp_cache_delete( 'carmilla_clinic_audit', 'options' );
	wp_cache_delete( 'notoptions', 'options' );
	$events = array_slice( get_option( 'carmilla_clinic_audit', [] ), -7 );
	check_role148( array_column( $events, 'status' ) === [ 201, 200, 503, 503, 201, 200, 403 ], 'audit statuses' );
	foreach ( $events as $event ) {
		check_role148( [ 'time', 'operation', 'status' ] === array_keys( $event ) && is_int( $event['time'] )
			&& in_array( $event['operation'], [ 'read', 'write' ], true ), 'audit schema' );
	}
	echo "$count HTTP rotation and audit checks OK\n";
	delete_user_meta( $owner, 'cb_journal' );
	unlink( '/tmp/qa020-retired' );
	unlink( '/tmp/qa020-rotated' );
""" + s[s.index('} finally {'):])
