#!/bin/bash
set -eu
n=${1:?disposable-container}
docker exec "$n" sh -ec 'test "$CARMILLA_009B_DISPOSABLE" = yes && test -s /dev/shm/qa020-key'
e=docs/evidence/P14-CLINIC-SEC-020C1
python3 "$e/fixture.py" | docker exec -i "$n" sh -ec 'cat >/tmp/test020c1.php'
docker exec -i "$n" sh -es <<'SCRIPT'
set -eu
mu=wp-content/mu-plugins/qa020c1.php
test ! -e "$mu"
trap 'rm -f "$mu"' EXIT
cat > "$mu" <<'PHP'
<?php
if ( PHP_SAPI === 'cli' && basename( $_SERVER['SCRIPT_FILENAME'] ) === 'test020c1.php' ) {
	add_filter( 'option_carmilla_license_claims', $filters['option_carmilla_license_claims'] = static function ( $claims ) {
		$claims['skus'] = [ 'sku_theme_base', 'sku_plugin_base', 'sku_clinic_booking', 'sku_clinic_consultation', 'sku_clinic_records' ];
		return $claims;
	} );
	add_filter( 'option_cb_manifest_features', $filters['option_cb_manifest_features'] = static function () {
		return [ 'clinic.booking' => true, 'clinic.consultation' => true, 'clinic.records' => true, 'clinic.therapists' => true ];
	} );
	add_action( "wp_loaded", static function () use ( $filters ) { foreach ( $filters as $hook => $callback ) { remove_filter( $hook, $callback ); } } );
}
PHP
for m in plugin theme both;do
 php /tmp/switch.php "$m" on off
 echo "$m"
 php -d memory_limit=768M /tmp/test020c1.php
done
SCRIPT
