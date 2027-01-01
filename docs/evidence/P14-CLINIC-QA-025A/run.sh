#!/bin/sh
set -eu
container=${1:?disposable WordPress container}
case "$container" in u12wc[0-9]*) ;; *) exit 2;; esac
root=/var/www/html
dir=$(mktemp -d)
mu="$root/wp-content/mu-plugins/qa-admin-slots-mu.php"
docker exec "$container" test ! -e "$mu"
trap 'docker exec "$container" rm -f "$mu"; rm -rf "$dir"' EXIT
docker exec "$container" sh -ec 'test "$CARMILLA_009B_DISPOSABLE" = yes'
docker exec "$container" php /tmp/switch.php plugin on off
src=wordpress/carmilla-bridge/tests
sed "s/array( 'clinic.booking' => true )/array( 'clinic.booking' => true, 'clinic.therapists' => true, 'clinic.consultation' => true )/" "$src/qa-admin-slots-mu.php" >"$dir/qa-admin-slots-mu.php"
docker cp "$dir/qa-admin-slots-mu.php" "$container:$mu"
python3 - "$src" "$dir" <<'PY_FIXTURE'
from pathlib import Path
import sys
src, out = map(Path, sys.argv[1:])
s = (src / 'probe-clinic-availability-http-real-wp.php').read_text()
s = s.replace("global $wpdb;", """global $wpdb;
$original_claims = get_option( 'carmilla_license_claims' );
$claims = (array) $original_claims;
$claims['skus'] = [ 'sku_plugin_base', 'sku_clinic_booking', 'sku_clinic_therapists', 'sku_clinic_consultation' ];
update_option( 'carmilla_license_claims', $claims );""", 1)
s = s.replace("$base_url =", """wp_set_current_user( 1 );
$_COOKIE[ LOGGED_IN_COOKIE ] = wp_generate_auth_cookie( 1, time() + 120, 'logged_in' );
$base_url =""", 1)
s = s.replace("$headers = array( 'Content-Type' => 'application/json' );", """$headers = array(
		'Host' => 'localhost',
		'Content-Type' => 'application/json',
		'X-WP-Nonce' => wp_create_nonce( 'wp_rest' ),
		'Cookie' => LOGGED_IN_COOKIE . '=' . $_COOKIE[ LOGGED_IN_COOKIE ],
	);""")
s = s.replace("http://127.0.0.1/", "https://127.0.0.1/")
s = s.replace("'timeout' => 15", "'sslcertificates' => '/tmp/qa020tls/server.crt', 'timeout' => 15")
s = s.replace("$code = wp_remote_retrieve_response_code( $response );", """$code = wp_remote_retrieve_response_code( $response );
	echo 'HTTP ' . $code . ' ' . $path . PHP_EOL;""")
s = s.replace("} finally {", "} finally {\n\tupdate_option( 'carmilla_license_claims', $original_claims );", 1)
(out / 'probe.php').write_text(s)
PY_FIXTURE
docker cp "$dir/probe.php" "$container:/tmp/qa025a-probe.php"
docker exec -e CARMILLA_LOGIN_DISPOSABLE=yes "$container" php -d display_errors=stderr -d log_errors=1 -d error_log=/dev/stderr /tmp/qa025a-probe.php
