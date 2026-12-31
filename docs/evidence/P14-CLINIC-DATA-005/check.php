<?php
use Carmilla\Core\Clinic\AppointmentBookingService as Booking;
use Carmilla\Core\Clinic\TherapistCatalogService as Catalog;

if ( 'cli' !== PHP_SAPI || 'yes' !== getenv( 'CARMILLA_009B_DISPOSABLE' ) ) {
	exit( 1 );
}
require '/var/www/html/wp-load.php';
function check145( $condition, $label ) {
	if ( ! $condition ) {
		throw new RuntimeException( $label );
	}
}
global $wpdb;
$legacy = 'wp' === $argv[1];
$state = get_option( 'carmilla_145_ids' );
$table = Booking::bookings_table();
check145( Booking::is_enabled(), 'booking unavailable' );
$routes = array_keys( rest_get_server()->get_routes() );
check145( in_array( '/carmilla/v1/api/clinic/appointments', $routes, true ), 'missing route' );
check145( ! preg_grep( '~^/carmilla/v1/api/.*(psych|notes|patients|homework|journal|mood-checkins)~', $routes ), 'private routes' );
check145( ! preg_grep( '/^wp_cb_(psych|patient|journal|clinic_records)/', $wpdb->get_col( 'SHOW TABLES' ) ), 'private tables' );
$slot = '2037-05-16T12:30';
wp_set_current_user( 1 );
if ( ! $state ) {
	check145( is_wp_error( Catalog::create_therapist( [ 'name' => 'QA', 'timezone' => 'Invalid/Location' ] ) ), 'invalid zone' );
	$t = Catalog::create_therapist( [ 'name' => 'QA', 'timezone' => 'Asia/Tehran', 'slots' => [ $slot ] ] );
	$tid = $t['id'];
	wp_update_post( [ 'ID' => $tid, 'post_status' => 'publish' ] );
	$input = [ 'slotId' => $t['slots'][0]['id'] ];
	if ( $legacy ) {
		check145( ! Booking::has_slot_constraint(), 'legacy fixture' );
		$r = Booking::book( 1, $input );
		check145( is_wp_error( $r ) && 'BOOKING_UNAVAILABLE' === $r->get_error_code(), 'unsafe booking' );
		wp_set_current_user( 0 );
		check145( ! Booking::repair_slot_constraint(), 'anonymous repair' );
		wp_set_current_user( 1 );
		check145( Booking::repair_slot_constraint(), 'repair' );
	}
	check145( Booking::has_slot_constraint(), 'fresh index' );
	$r = Booking::book( 1, $input );
	check145( is_array( $r ) && $r['id'] > 0, 'book' );
	$state = [ $tid, $input['slotId'], $r['id'] ];
	update_option( 'carmilla_145_ids', $state );
}
[ $tid, $sid, $aid ] = $state;
check145( Booking::repair_slot_constraint(), 'replay' );
if ( $legacy ) {
	check145( '222' === $wpdb->get_var( "SELECT appointment_id FROM $table WHERE id=12" ), 'preserve' );
}
check145( 'Asia/Tehran' === Catalog::resolve_timezone( $tid )->getName(), 'timezone' );
check145( $sid === Catalog::slot_id( $tid, 0 ) && $slot === Catalog::future_slots( $tid )[0], 'slot' );
check145( (int) get_post_meta( $aid, 'cb_therapist_id', true ) === $tid, 'relationship' );
check145( $aid === (int) $wpdb->get_var( $wpdb->prepare( "SELECT appointment_id FROM $table WHERE therapist_id=%d AND slot_time=%s", $tid, $slot ) ), 'identity' );
$repeat = Booking::book( 1, [ 'slotId' => $sid ] );
check145( is_wp_error( $repeat ) && 'SLOT_TAKEN' === $repeat->get_error_code(), 'duplicate' );
echo "identity, timezone, replay, duplicate, private boundaries OK\n";
