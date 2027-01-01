"""Instrument the existing disposable HTTPS acceptance fixture."""
from pathlib import Path
import subprocess
import sys

out = Path(sys.argv[1])
subprocess.run([sys.executable, "docs/evidence/P14-CLINIC-PERF-CODE-034B04B/fixture.py", str(out)], check=True)
s = (out / "qa034b04b-messages.php").read_text()
s = s.replace("global $count;", "global $count, $page_samples;", 1)
s = s.replace("$cache = '';", "$cache = '';\n\t$peak = 0;", 1)
s = s.replace("use ( &$cache ) {", """use ( &$cache, &$peak ) {
		if ( 0 === stripos( $header, 'X-Carmilla-Fixture-Peak-Memory:' ) ) {
			$peak = (int) trim( explode( ':', $header, 2 )[1] );
		}""", 1)
s = s.replace("check_role148( strpos( $cache, 'no-store' ) !== false, 'page is cacheable' );", """check_role148( strpos( $cache, 'no-store' ) !== false, 'page is cacheable' );
		check_role148( $peak > 0 && $peak <= 128 * 1024 * 1024, 'missing or excessive PHP peak memory' );
		$page_samples[] = [ 'peak_bytes' => $peak, 'items' => count( $r['items'] ), 'ms' => round( curl_getinfo( $c, CURLINFO_TOTAL_TIME ) * 1000, 3 ) ];""", 1)
needle = r'echo "$count private messaging checks OK\n";'
assert s.count(needle) == 1
s = s.replace(needle, needle + "\n\techo wp_json_encode( $page_samples ) . PHP_EOL;", 1)
(out / "qa034b05-messages.php").write_text(s)
