import sys
from pathlib import Path

name = sys.argv[1]
key = dict(messages='SEC-011A', records='CODE-017B')[name]
s = Path(f'docs/evidence/P14-CLINIC-{key}/{name}.php').read_text()
s = s.replace('http://127.0.0.1:8190/', 'https://127.0.0.1/').replace('CURLOPT_HTTPHEADER =>', 'CURLOPT_CAINFO => "/tmp/qa020tls/server.crt", CURLOPT_HTTPHEADER =>')
s = s.replace("$count = 0;", """$count = 0;
$marker = 'qa20e-secret-' . wp_generate_uuid4();
umask( 0077 );
$backup = tempnam( '/tmp', 'backup-020e-' );
function backup020e( $data ) {
	global $marker, $backup;
	check_role148( str_starts_with( $data, 'v1.' ) && ! str_contains( $data, $marker ), 'plaintext' );
	foreach ( CARMILLA_CLINIC_KEYS as $secret ) {
		check_role148( ! str_contains( $data, $secret ), 'key in backup' );
	}
	check_role148( strlen( $data ) === file_put_contents( $backup, $data ), 'snapshot' );
}""")
if name == 'messages':
    s = s[:s.index("	check_role148( 'THERAPIST'")].replace("'body' => 'Synthetic'", "'body' => $marker") + r"""
	$target = $file . '/1.json';
	backup020e( file_get_contents( $target ) );
	unlink( $target );
	check_role148( [] === http148( $owner, $mine, 200 ), 'removed' );
	copy( $backup, $target );
	chown( $target, 'www-data' );
	chmod( $target, 0600 );
	touch( '/tmp/qa020-missing' );
	http148( $owner, $mine, 503 );
	unlink( '/tmp/qa020-missing' );
	check_role148( $marker === http148( $owner, $mine, 200 )[0]['body'], 'restore file' );
	http148( $other, $mine, 404 );
	$allow = false;
"""
else:
    s = s[:s.index("	$journal =")] + r"""
	$path = 'clinic/journal';
	http148( $owner, $path, 201, [ 'content' => $marker ] );
	backup020e( get_user_meta( $owner, 'cb_journal', true ) );
	check_role148( delete_user_meta( $owner, 'cb_journal' ), 'delete' );
	check_role148( [] === http148( $owner, $path, 200 ), 'removed' );
	check_role148( add_user_meta( $owner, 'cb_journal', file_get_contents( $backup ), true ), 'restore' );
	touch( '/tmp/qa020-missing' );
	http148( $owner, $path, 503 );
	unlink( '/tmp/qa020-missing' );
	check_role148( $marker === http148( $owner, $path, 200 )[0]['content'], 'restore db' );
	check_role148( [] === http148( $other, $path, 200 ), 'other' );
	$allow = true;
"""
print(s + r"""
	foreach ( [ $owner, $other ] as $uid ) {
		$out = \Carmilla\Core\Privacy\PrivacyManager::export_user_data( get_userdata( $uid )->user_email );
		check_role148( str_contains( wp_json_encode( $out ), $marker ) === ( $allow && $uid === $owner ), 'privacy export' );
	}
	$log = get_option( 'carmilla_clinic_audit', [] );
	check_role148( $log && ! str_contains( wp_json_encode( $log ), $marker ), 'audit' );
	echo "$count HTTP restore and export checks OK\n";
} finally {
	unlink( $backup );
	wp_set_current_user( 1 );
	update_option( 'carmilla_license_claims', $claims );
	update_option( 'cb_manifest_features', $features );
	if ( isset( $target ) && is_file( $target ) ) { unlink( $target ); }
	if ( isset( $file ) && is_dir( $file ) ) { rmdir( $file ); }
	if ( isset( $owner ) ) { delete_user_meta( $owner, 'cb_journal' ); }
	wp_delete_post( $id, true );
	wp_delete_post( $t, true );
}
""")
