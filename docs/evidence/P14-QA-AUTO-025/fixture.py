"""Prepare the shared kernel's authorized synthetic role/SKU test matrix."""
from pathlib import Path
import subprocess
import sys

out = Path(sys.argv[1])
subprocess.run([sys.executable, "docs/evidence/P14-QA-AUTO-024/fixture.py", str(out)], check=True)
subprocess.run([sys.executable, "docs/evidence/P14-CLINIC-PERF-CODE-034B04B/fixture.py", str(out)], check=True)
for src, target in [
    ("P14-CLINIC-CODE-033A/matrix.php", "qa025-matrix.php"),
    ("P14-CLINIC-SEC-004/roles.php", "qa025-roles.php"),
]:
    s = Path("docs/evidence", src).read_text()
    s = s.replace("http://127.0.0.1:8190/", "https://127.0.0.1/").replace("http://127.0.0.1/", "https://127.0.0.1/")
    s = s.replace("CURLOPT_HTTPHEADER =>", 'CURLOPT_CAINFO => "/tmp/qa020tls/server.crt", CURLOPT_HTTPHEADER =>')
    if target == "qa025-matrix.php":
        old = "verify33( $records === ! empty( $mine[0]['notes'] ), 'notes' );"
        assert s.count(old) == 1
        s = s.replace(old, "verify33( empty( $mine[0]['notes'] ), 'legacy plaintext notes remain hidden' );")
    (out / target).write_text(s)
