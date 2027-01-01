#!/bin/sh
set -eu
container=${1:?disposable WordPress container}
case "$container" in u12wc[0-9]*) ;; *) exit 2;; esac
mu=/var/www/html/wp-content/mu-plugins/qa-clinic-cancel-mu.php
docker exec "$container" sh -ec 'test "$CARMILLA_009B_DISPOSABLE" = yes; test ! -e /tmp/carmilla-qa-clinic-cancel-enabled'
docker exec "$container" test ! -e "$mu"
dir=$(mktemp -d)
trap 'docker exec "$container" rm -f "$mu" /tmp/carmilla-qa-clinic-cancel-enabled /tmp/qa025b-probe.php; rm -rf "$dir"' EXIT
docker exec "$container" php /tmp/switch.php plugin on off
python3 - "$dir" <<'PY'
from pathlib import Path
import sys
out = Path(sys.argv[1])
root = Path("wordpress/carmilla-bridge/tests")
s = (root / "qa-clinic-cancel-mu.php").read_text()
first = s.index("// Override cancellation route")
last = s.index("// Fault injection", first)
(out / "mu.php").write_text(s[:first] + s[last:])
s = (root / "probe-clinic-cancellation-http-real-wp.php").read_text()
s = s.replace("require_once '/var/www/html/wp-content/plugins/carmilla-bridge/includes/class-cb-jwt.php';", """$original_claims = get_option( 'carmilla_license_claims' );
$claims = (array) $original_claims;
$claims['skus'] = [ 'sku_plugin_base', 'sku_clinic_booking' ];
update_option( 'carmilla_license_claims', $claims );""")
s = s.replace("$token_a = CB_JWT::issue( $user_a_obj, 'access' );", "$token_a = $user_a;")
s = s.replace("$token_b = CB_JWT::issue( $user_b_obj, 'access' );", "$token_b = $user_b;")
s = s.replace("?string $token = null", "?int $token = null")
s = s.replace("$headers['Authorization'] = 'Bearer ' . $token;", """wp_set_current_user( $token );
		$_COOKIE[ LOGGED_IN_COOKIE ] = wp_generate_auth_cookie( $token, time() + 120, 'logged_in' );
		$headers['Host'] = 'localhost';
		$headers['Cookie'] = LOGGED_IN_COOKIE . '=' . $_COOKIE[ LOGGED_IN_COOKIE ];
		$headers['X-WP-Nonce'] = wp_create_nonce( 'wp_rest' );""")
s = s.replace("http://127.0.0.1/", "https://127.0.0.1/")
s = s.replace("'timeout' => 15", "'sslcertificates' => '/tmp/qa020tls/server.crt', 'timeout' => 15")
s = s.replace("} finally {", "} finally {\n\tupdate_option( 'carmilla_license_claims', $original_claims );", 1)
s = s.replace("$code = wp_remote_retrieve_response_code( $response );", """$code = wp_remote_retrieve_response_code( $response );
	echo 'HTTP ' . $code . ' ' . $path . PHP_EOL;""")
(out / "probe.php").write_text(s)
PY
docker cp "$dir/mu.php" "$container:$mu"
docker cp "$dir/probe.php" "$container:/tmp/qa025b-probe.php"
docker exec -e CARMILLA_LOGIN_DISPOSABLE=yes "$container" php -d display_errors=stderr -d log_errors=1 -d error_log=/dev/stderr /tmp/qa025b-probe.php
