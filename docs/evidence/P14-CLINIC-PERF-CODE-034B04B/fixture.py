"""Add capability advertisement assertions to the disposable page test."""
import subprocess
import sys
from pathlib import Path

out = Path(sys.argv[1])
subprocess.run([sys.executable, "docs/evidence/P14-CLINIC-PERF-CODE-034B03/fixture.py", str(out)], check=True)
source = (out / "qa034b03-messages.php").read_text()
previous = "check_role148( http148( $owner, $status, 200 )['active'], 'status' );"
assert source.count(previous) == 1
source = source.replace(previous, """$state = http148( $owner, $status, 200 );
	check_role148( true === $state['active'] && 0 === $state['freeMessagesRemaining'], 'legacy status' );
	check_role148( 1 === $state['messagePageSchemaVersion'], 'page capability' );
	$other_state = http148( $other, $status, 404 );
	check_role148( ! isset( $other_state['messagePageSchemaVersion'] ), 'status exposed to another user' );""")
(out / "qa034b04b-messages.php").write_text(source)
