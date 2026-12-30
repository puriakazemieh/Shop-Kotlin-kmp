<?php
use Carmilla\Core\Entitlement\FeatureLifecycleService as Gate;
use Carmilla\Core\Entitlement\FeatureToggleService as Toggle;

if ( PHP_SAPI !== 'cli' || getenv( 'CARMILLA_009B_DISPOSABLE' ) !== 'yes' ) {
	exit( 1 );
}
require '/var/www/html/wp-load.php';
$host = $argv[1];
$expected = 'both' === $host ? 'co-install' : $host;
$ceiling = Gate::get_packaging_ceiling();
if ( ( $ceiling['host'] ?? '' ) !== $expected ) {
	echo "Unexpected ceiling for $host\n";
	exit( 7 );
}
wp_set_current_user( 1 );
update_option( 'carmilla_license_claims', [
	'status' => 'active', 'site_url' => get_site_url(),
	'skus' => [ 'sku_theme_base', 'sku_plugin_base', 'sku_academy' ],
] );
$id = wp_insert_post( [ 'post_type' => 'post', 'post_title' => 'QA24', 'post_status' => 'publish' ] );
if ( ! $id ) {
	exit( 2 );
}
$candidate = array_fill_keys( array_keys( Toggle::get_panel_state()['features'] ), false );
$invalid = Toggle::save_toggles( [ 'content.stories' => true ] + $candidate, 1, wp_create_nonce( 'wp_rest' ) );
if ( ! empty( $invalid['ok'] ) ) {
	exit( 8 );
}
foreach ( [ true, false, true ] as $on ) {
	$saved = Toggle::save_toggles( [ 'content.core' => $on ] + $candidate, 1, wp_create_nonce( 'wp_rest' ) );
	if ( empty( $saved['ok'] ) ) {
		echo $host, ' save ', $saved['code'], PHP_EOL;
		exit( 3 );
	}
	foreach ( [ 'ui', 'route', 'api', 'write', 'job' ] as $surface ) {
		$r = Gate::enforce_gate( 'academy.core', $surface );
		if ( ! is_wp_error( $r ) || 'FEATURE_NOT_IN_ARTIFACT' !== $r->get_error_code() ) {
			exit( 4 );
		}
		$r = Gate::enforce_gate( 'content.core', $surface );
		if ( $on ? true !== $r : ( ! is_wp_error( $r ) || 'FEATURE_DISABLED_BY_ADMIN' !== $r->get_error_code() ) ) {
			echo $host, ' ', $surface, ' ', is_wp_error( $r ) ? $r->get_error_code() : 'allowed', PHP_EOL;
			exit( 5 );
		}
	}
	clean_post_cache( $id );
	if ( 'QA24' !== get_post_field( 'post_title', $id ) ) {
		exit( 6 );
	}
}
echo "$host PASS\n";
