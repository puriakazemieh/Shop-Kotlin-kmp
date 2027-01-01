from pathlib import Path
s = Path("docs/evidence/P14-CLINIC-CODE-017B/records.php").read_text()
s = s.replace("http://127.0.0.1:8190/", "https://127.0.0.1/").replace("CURLOPT_HTTPHEADER =>", 'CURLOPT_CAINFO => "/tmp/qa020tls/server.crt", CURLOPT_HTTPHEADER =>')
s = s.replace("'moodScore' => 4", "'moodScore' => 4, 'note' => 'mood-marker'")
i = s.index("	update_post_meta( $id, 'cb_status', 'CANCELLED'")
print(s[:i] + r"""
	foreach ( [ 'cb_moods', 'cb_journal', 'cb_homework' ] as $key ) {
		$v = get_user_meta( $owner, $key, true );
		check_role148( is_string( $v ) && str_starts_with( $v, 'v1.' ), 'unsealed ' . $key );
	}
	$export = wp_json_encode( \Carmilla\Core\Privacy\PrivacyManager::export_user_data( get_userdata( $owner )->user_email ) );
	foreach ( [ 'private', 'synthetic', 'mood-marker' ] as $marker ) {
		check_role148( str_contains( $export, $marker ), 'export ' . $marker );
	}
	$saved = get_user_meta( $owner, 'cb_journal', true );
	try {
		touch( '/tmp/qa020-missing' );
		http148( $owner, $journal, 503 );
		http148( $owner, $journal, 503, [ 'content' => 'failed' ] );
	} finally {
		unlink( '/tmp/qa020-missing' );
	}
	check_role148( $saved === get_user_meta( $owner, 'cb_journal', true ), 'data lost' );
	$legacy = [ [ 'content' => 'legacy' ] ];
	update_user_meta( $other, 'cb_journal', $legacy );
	http148( $other, $journal, 503, [ 'content' => 'failed' ] );
	check_role148( $legacy === get_user_meta( $other, 'cb_journal', true ), 'legacy lost' );
	check_role148( count( http148( $owner, $journal, 200 ) ) === 2, 'journal' );
""" + s[i:])
