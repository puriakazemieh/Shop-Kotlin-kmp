"""Extend the disposable HTTPS messaging fixture with bounded read cases."""
import subprocess
import sys
from pathlib import Path

out = Path(sys.argv[1])
subprocess.run([sys.executable, "docs/evidence/P14-CLINIC-SEC-020B/fixture.py", str(out)], check=True)
s = (out / "qa020-messages.php").read_text()
s = s.replace("wp_json_encode( [ 'id' => $seq ] )", r"""\Carmilla\Core\Clinic\ClinicalStorage::seal(
		[ 'id' => $seq, 'senderType' => 'PATIENT', 'body' => 'Synthetic message' ],
		basename( $file ) . '/' . $seq . '.json'
	)""")
s = s.replace("	$r = json_decode( curl_exec( $c ), true );", """	$cache = '';
	curl_setopt( $c, CURLOPT_HEADERFUNCTION, static function ( $curl, $header ) use ( &$cache ) {
		if ( 0 === stripos( $header, 'Cache-Control:' ) ) {
			$cache = $header;
		}
		return strlen( $header );
	} );
	$r = json_decode( curl_exec( $c ), true );
	if ( 200 === $expected && strpos( $suffix, '/messages/page' ) !== false ) {
		check_role148( strpos( $cache, 'no-store' ) !== false, 'page is cacheable' );
	}""")
needle = "	http148( $owner, $mine, 429, $body );"
assert s.count(needle) == 1
s = s.replace(needle, r"""	$page_path = $mine . '/page';
	$first = http148( $owner, $page_path . '?limit=33', 200 );
	$staff_page = http148( $staff, $admin . '/page?limit=33', 200 );
	check_role148( 1 === $first['schemaVersion'] && $first === $staff_page, 'page schema / staff parity' );
	check_role148( $first === http148( $owner, $page_path . '?limit=33', 200 ), 'repeat changed first page' );
	$page = $first;
	$all = [];
	do {
		$page_ids = array_column( $page['items'], 'id' );
		check_role148( count( $page_ids ) <= 33 && $page_ids === array_values( array_unique( $page_ids ) ), 'page bound' );
		$all = array_merge( $page_ids, $all );
		$cursor = $page['nextCursor'];
		if ( null !== $cursor ) {
			$page = http148( $owner, $page_path . '?limit=33&cursor=' . rawurlencode( $cursor ), 200 );
		}
	} while ( null !== $cursor );
	check_role148( range( 1, 200 ) === $all, 'ids skipped, repeated or unordered' );
	check_role148( $all === array_column( http148( $owner, $mine, 200 ), 'id' ), 'legacy array changed' );
	foreach ( [ 'limit=101', 'limit[]=1', 'cursor=0%3A2', 'cursor=' . ( $id + 1 ) . '%3A5', 'cursor=' . $id . '%3A201' ] as $bad ) {
		http148( $owner, $page_path . '?' . $bad, 400 );
	}
	http148( $owner, $page_path, 404, $body );
	http148( $other, $page_path, 404 );
	http148( $desk, $admin . '/page', 404 );
	http148( $owner, $mine, 429, $body );""")
s = s.replace("""time() - 86400 ) );
	http148( $owner, $mine, 404 );""", """time() - 86400 ) );
	http148( $owner, $mine, 404 );
	http148( $owner, $page_path, 404 );""")
(out / "qa034b03-messages.php").write_text(s)
