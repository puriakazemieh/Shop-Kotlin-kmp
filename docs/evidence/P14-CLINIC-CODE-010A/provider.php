<?php
// Test-only MU provider. No calls to external services.
if ( ! defined( 'ABSPATH' ) || 'yes' !== getenv( 'CARMILLA_009B_DISPOSABLE' ) ) {
	return;
}
define( 'CARMILLA_MEETING_HOST', 'meet.example.invalid' );
add_action( 'init', static function () {
	$mode = get_option( 'carmilla_test_meeting' );
	if ( ! $mode || ! interface_exists( '\Carmilla\Core\Clinic\MeetingProvider' ) ) {
		return;
	}
	add_filter( 'carmilla_meeting_provider', static function () {
		return new class implements \Carmilla\Core\Clinic\MeetingProvider {
			public function issue( int $appointment, int $viewer, int $deadline, bool $recording ): array {
				$mode = get_option( 'carmilla_test_meeting' );
				if ( $recording || $viewer !== get_current_user_id() || 'failure' === $mode ) {
					throw new RuntimeException( 'test error' );
				}
				return [
					'url' => 'https://' . ( 'foreign' === $mode ? 'other.invalid' : CARMILLA_MEETING_HOST ) . '/access/' . wp_generate_uuid4(),
					'expiresAt' => 'expired' === $mode ? time() - 1 : ( 'long' === $mode ? $deadline + 10 : $deadline ),
					'recording' => 'record' === $mode,
				];
			}
		};
	} );
}, 99 );
