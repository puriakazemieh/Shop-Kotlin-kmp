<?php
/** Independent Bridge fallback without the shared REST controllers. */
define( 'ABSPATH', __DIR__ . '/' );
define( 'CB_REST_NAMESPACE', 'carmilla/v1' );
require dirname( __DIR__ ) . '/includes/class-cb-admin-content-controller.php';

function apply_filters( $tag, $value ) {
	return 'carmilla_bridge_enable_health_lms' === $tag ? $GLOBALS['enabled'] : $value;
}
function register_rest_route( $namespace, $route, $args ) {
	$GLOBALS['registrations'][] = $route;
}

foreach ( array( false, true ) as $enabled ) {
	$registrations = array();
	( new CB_Admin_Content_Controller() )->register_routes();
	$counts = array_count_values( $registrations );
	if ( 1 !== ( $counts['/api/admin/stories'] ?? 0 ) || max( $counts ) > 1 ) {
		fwrite( STDERR, "Duplicate registration or missing Stories\n" ); exit( 1 );
	}
	$verticals = preg_grep( '~^/api/admin/(academy|courses|clinic|therapists|psych-tests)(/|$)~', $registrations );
	if ( ! $enabled && $verticals ) {
		fwrite( STDERR, "Unexpected disabled admin endpoints\n" );
		exit( 1 );
	}
	if ( $enabled ) {
		foreach ( array( 'clinic/switch-requests', 'therapists/appointments', 'psych-tests', 'courses' ) as $suffix ) {
			if ( ! isset( $counts[ '/api/admin/' . $suffix ] ) ) {
				fwrite( STDERR, "Missing enabled admin endpoint\n" );
				exit( 1 );
			}
		}
	}
}
echo "PASS disabled and enabled admin routes\n";
