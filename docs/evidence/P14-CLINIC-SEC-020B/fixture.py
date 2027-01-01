"""Prepare disposable TLS fixtures. Run from repository root with an empty output directory."""
from pathlib import Path
import sys

out = Path(sys.argv[1])
for key, name in [('A','messages'),('B','uploads')]:
    s = Path(f'docs/evidence/P14-CLINIC-SEC-011{key}/{name}.php').read_text()
    s = s.replace('http://127.0.0.1:8190/', 'https://127.0.0.1/').replace('CURLOPT_HTTPHEADER =>', 'CURLOPT_CAINFO => "/tmp/qa020tls/server.crt", CURLOPT_HTTPHEADER =>')
    if key == 'A':
        s = s.replace("	$rows = http148", """	$path = $file . '/1.json';
	$stored = file_get_contents( $path );
	check_role148( ! str_contains( $stored, 'Synthetic' ) && ! str_contains( $stored, 'senderType' ), 'plaintext' );
	try {
		touch( '/tmp/qa020-missing' );
		http148( $owner, $mine, 503 );
		http148( $owner, $mine, 503, $body );
	} finally {
		unlink( '/tmp/qa020-missing' );
	}
	check_role148( $stored === file_get_contents( $path ), 'write on missing key' );
	$legacy = wp_json_encode( [ 'id' => 1, 'body' => 'legacy' ] );
	file_put_contents( $path, $legacy );
	http148( $owner, $mine, 503 );
	check_role148( $legacy === file_get_contents( $path ), 'legacy overwritten' );
	file_put_contents( $path, $stored );
	$rows = http148""")
    else:
        s = s.replace("	http148( $owner, $mine, 409, $allowed );","""	$stored = file_get_contents( $file . 'patient' );
	check_role148( ! str_contains( $stored, 'base64' ) && ! str_contains( $stored, base64_encode( "allow\\n" ) ), 'plaintext file' );
	try {
		touch( '/tmp/qa020-missing' );
		http148( $staff, $admin, 503 );
		http148( $staff, $admin, 503, $allowed );
	} finally {
		unlink( '/tmp/qa020-missing' );
	}
	check_role148( $stored === file_get_contents( $file . 'patient' ), 'file lost' );
	http148( $owner, $mine, 409, $allowed );""")
        s = s.replace("wp_json_encode( [ 'expiresAt' => time() - 1 ] )",r"""\Carmilla\Core\Clinic\ClinicalStorage::seal( [ 'expiresAt' => time() - 1 ], basename( $path ) )""")
    with (out / f'qa020-{name}.php').open('x') as f:
        f.write(s)
