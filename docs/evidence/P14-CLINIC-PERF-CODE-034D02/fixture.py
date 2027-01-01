"""Traverse the full synthetic thread via the staff endpoint over HTTPS."""
from pathlib import Path
import subprocess
import sys

out = Path(sys.argv[1])
subprocess.run([sys.executable, "docs/evidence/P14-CLINIC-PERF-CODE-034B04B/fixture.py", str(out)], check=True)
s = (out / "qa034b04b-messages.php").read_text()
from_line = "$page = http148( $owner, $page_path . '?limit=33&cursor=' . rawurlencode( $cursor ), 200 );"
to_line = "$page = http148( $staff, $admin . '/page?limit=33&cursor=' . rawurlencode( $cursor ), 200 );"
assert s.count(from_line) == 1
s = s.replace(from_line, to_line)
s = s.replace("$page = $first;", "$page = $staff_page;", 1)
s = s.replace("http148( $owner, $mine, 200 ), 'id' ), 'legacy array changed'", "http148( $staff, $admin, 200 ), 'id' ), 'legacy array changed'", 1)
s = s.replace("http148( $desk, $admin . '/page', 404 );", """http148( $desk, $admin . '/page', 404 );
	http148( $owner, $admin . '/page', 404 );
	http148( $staff, $admin . '/page?cursor=' . ( $id + 1 ) . '%3A100', 400 );""", 1)
(out / "qa034d02.php").write_text(s)
