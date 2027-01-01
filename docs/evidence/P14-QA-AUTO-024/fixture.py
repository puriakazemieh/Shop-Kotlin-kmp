"""Prepare the disposable HTTPS booking and assessment regression fixtures."""
from pathlib import Path
import sys

out = Path(sys.argv[1])
s = Path("docs/evidence/P14-CLINIC-CODE-007/race.php").read_text()
s = s.replace("http://localhost/?rest_route=", "https://127.0.0.1/?rest_route=")
s = s.replace("CURLOPT_HTTPHEADER => [", 'CURLOPT_CAINFO => "/tmp/qa020tls/server.crt",\n\t\tCURLOPT_HTTPHEADER => [ "Host: localhost",')
(out / "qa024-race.php").write_text(s)

s = Path("wordpress/packages/carmilla-core/tests/test-psych-test-029.php").read_text()
s = s.replace("<?php", """<?php
if ( PHP_SAPI !== 'cli' || 'yes' !== getenv( 'CARMILLA_009B_DISPOSABLE' ) ) {
	exit( 2 );
}""", 1)
s = s.replace("$orig_features = get_option", """$orig_claims = get_option( 'carmilla_license_claims', null );
$claims = (array) $orig_claims;
$claims['skus'] = [ 'sku_theme_base', 'sku_plugin_base', 'sku_psych' ];
update_option( 'carmilla_license_claims', $claims );
$orig_features = get_option""", 1)
s = s.replace("} finally {", """} finally {
	if ( null === $orig_claims ) {
		delete_option( 'carmilla_license_claims' );
	} else {
		update_option( 'carmilla_license_claims', $orig_claims );
	}""", 1)
needle = "// 4. Theme psychtest.js route"
assert s.count(needle) == 1
s = s.replace(needle, """$req_sub1->set_body( wp_json_encode( [ 'answers' => [ 0, 0 ] ] ) );
	$res_replay = $server->dispatch( $req_sub1 );
	$saved = $server->dispatch( new WP_REST_Request( 'GET', '/carmilla/v1/api/my-psych-tests/' . $auto_attempt_id . '/result' ) );
	assert_029( 409 === $res_replay->get_status() && 10 === (int) ( $saved->get_data()['totalScore'] ?? -1 ), 'Replay leaves the original score intact' );

	""" + needle, 1)
(out / "qa024-psych.php").write_text(s)
