from pathlib import Path
import sys
name = sys.argv[1]
task = dict(draft='CODE-014A', review='CODE-016', registry='DATA-013')[name]
s = Path(f"docs/evidence/P14-PSYCH-{task}/{name}.php").read_text()
s = s.replace("http://127.0.0.1:8190/", "https://127.0.0.1/").replace("CURLOPT_HTTPHEADER =>", 'CURLOPT_CAINFO => "/tmp/qa020tls/server.crt", CURLOPT_HTTPHEADER =>')
if name == 'draft':
    s = s.replace('	$raw = curl_exec( $c );',r"""	if ( $expected === 'race' ) {
		$multi = curl_multi_init();
		$other = curl_copy_handle( $c );
		foreach ( [ $c, $other ] as $h ) { curl_multi_add_handle( $multi, $h ); }
		do {
			$status = curl_multi_exec( $multi, $running );
			if ( $running ) { curl_multi_select( $multi ); }
		} while ( $running && CURLM_OK === $status );
		$codes = [];
		foreach ( [ $c, $other ] as $h ) {
			$code = curl_getinfo( $h, CURLINFO_HTTP_CODE );
			$codes[] = $code;
			if ( 200 === $code ) { $ok = json_decode( curl_multi_getcontent( $h ), true ); }
		}
		sort( $codes );
		check_role148( [ 200, 409 ] === $codes, 'race ' . implode( ',', $codes ) );
		$count += 2;
		return $ok;
	}
	$raw = curl_exec( $c );""").replace('$first = http148( $a, "$path/submit", 200',"""$raw = get_user_meta( $a, 'cb_psych_attempts', true );
	check_role148( is_string( $raw ) && str_starts_with( $raw, 'v1.' ), 'plaintext draft' );
	$first = http148( $a, "$path/submit", 'race'""")
if name == 'registry':
    s = s.replace("$rows = get_user_meta( $a, 'cb_psych_attempts', true );",r"""$store = new \Carmilla\Core\Clinic\ClinicalList( $a, 'cb_psych_attempts' );
	$rows = $store->rows();""").replace("update_user_meta( $a, 'cb_psych_attempts', $rows );","check_role148( $store->save( $rows ), 'fixture' );")
if name == 'review':
    s = s.replace('	echo "$count review',r"""	$raw = get_user_meta( $a, 'cb_psych_attempts', true );
	check_role148( is_string( $raw ) && ! str_contains( $raw, $text['interpretation'] ), 'review storage' );
	try {
		touch( '/tmp/qa020-missing' );
		http148( $a, $path, 404 );
		http148( $a, "psych-tests/$id/submit", 503, [ 'answers' => [ 1, 1 ] ] );
	} finally {
		unlink( '/tmp/qa020-missing' );
	}
	check_role148( $raw === get_user_meta( $a, 'cb_psych_attempts', true ), 'preserve' );
	echo "$count review""")
print(s)
