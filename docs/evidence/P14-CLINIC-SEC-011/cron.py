"""Build from the HTTPS fixture for disposable WordPress, preserving its host and role checks."""
import sys
from pathlib import Path
import subprocess
out=Path(sys.argv[1])
subprocess.run([sys.executable,'docs/evidence/P14-CLINIC-SEC-020B/fixture.py',str(out)],check=True)
p=out/'qa020-uploads.php'
s=p.read_text()
before="\t\t$until = $r['expiresAt'] + 3;\n\t\tsleep( max( 0, $until - time() ) );"
assert s.count(before)==1
s=s.replace(before,r"""		wp_cache_delete( 'cron', 'options' );
		wp_cache_delete( 'alloptions', 'options' );
		$due = [];
		foreach ( [ 'therapist', 'patient' ] as $role ) {
			$due[] = wp_next_scheduled( 'carmilla_expire_session_file', [ $id, $role ] );
			check_role148( is_file( $file . $role ), 'initial file missing' );
		}
		check_role148( min( $due ) > time() && max( $due ) <= time() + 120, 'deadlines' );
		echo "Both files exist, both events scheduled. Waiting for expiry.\n";
		sleep( max( 0, max( $due ) + 3 - time() ) );
		// Do not call GET until a fresh WP-CLI process has run only the due hook.
		clearstatcache();
		check_role148( is_file( $file . 'patient' ) && is_file( $file . 'therapist' ), 'already cleaned' );
		passthru( 'php /tmp/wp-cli.phar --allow-root cron event run carmilla_expire_session_file --due-now --quiet', $rc );
		clearstatcache();
		check_role148( 0 === $rc && ! file_exists( $file . 'patient' ) && ! file_exists( $file . 'therapist' ), 'cron cleanup failed' );
		echo "Both files removed before GET\n";""")
(out/'cron.php').write_text(s)
