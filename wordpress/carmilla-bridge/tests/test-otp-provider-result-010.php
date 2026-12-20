<?php
/**
 * Real WordPress verification for P06-MESSAGE-CODE-010 (OTP bound to ProviderResult).
 */

declare(strict_types=1);
define( 'WP_USE_THEMES', false );
require_once '/var/www/html/wp-load.php';

use Carmilla\Core\Settings\MessageSettings;

$passed = 0;
$failed = 0;
function assert_msg_010( bool $cond, string $label ): void {
    global $passed, $failed;
    if ( $cond ) {
        $passed++;
        fwrite( STDOUT, "  [PASS] {$label}\n" );
    } else {
        $failed++;
        fwrite( STDERR, "  [FAIL] {$label}\n" );
    }
}

$orig_opt = get_option( MessageSettings::OPTION_NAME, null );
$mobile   = '09120001010';
$hash_key = md5( $mobile . '_login' );
$mock_st  = 500;

$http_mock = static function ( $preempt, $args, $url ) use ( &$mock_st ) {
    if ( false === strpos( (string) $url, 'sms.example.test' ) ) {
        return $preempt;
    }
    return [
        'headers'  => [],
        'body'     => wp_json_encode( [ 'message_id' => 'otp-msg-010' ] ),
        'response' => [ 'code' => $mock_st, 'message' => 'Test' ],
    ];
};

try {
    global $wp_filter;
    $orig_ovr_filter = $wp_filter['carmilla_bridge_send_otp_override'] ?? null;
    remove_all_filters( 'carmilla_bridge_send_otp_override' );
    add_filter( 'pre_http_request', $http_mock, 10, 3 );
    delete_transient( 'cb_otp_cooldown_' . $hash_key );
    delete_transient( 'cb_otp_' . $hash_key );
    update_option( MessageSettings::OPTION_NAME, [
        'sms_api_url'      => 'https://sms.example.test/send',
        'sms_api_key'      => MessageSettings::encrypt_secret( 'canary-otp-010' ),
        'sms_success_code' => '200',
    ], false );

    $ctrl = new CB_Auth_Controller();
    $req  = new WP_REST_Request( 'POST', '/carmilla/v1/api/auth/send-login-otp' );
    $req->set_param( 'mobile', $mobile );

    // 1. Provider HTTP 500 -> MUST return 503 OTP_UNAVAILABLE and clear cooldown/otp transients
    $mock_st = 500;
    $r_fail  = $ctrl->send_login_otp( $req );
    assert_msg_010(
        503 === $r_fail->get_status()
        && false === get_transient( 'cb_otp_cooldown_' . $hash_key )
        && false === get_transient( 'cb_otp_' . $hash_key ),
        'Provider failure returns 503 and clears OTP/cooldown transients'
    );

    // 2. Immediate retry after failure is allowed and succeeds when provider returns 200
    $mock_st = 200;
    $r_ok    = $ctrl->send_login_otp( $req );
    $data_ok = (array) $r_ok->get_data();
    assert_msg_010(
        200 === $r_ok->get_status()
        && true === ( $data_ok['sent'] ?? false )
        && false !== get_transient( 'cb_otp_cooldown_' . $hash_key )
        && false !== get_transient( 'cb_otp_' . $hash_key ),
        'Provider acceptance returns 200 {sent:true} and sets OTP/cooldown transients'
    );

    // 3. Duplicate immediate call after accepted send returns 429 RATE_LIMIT
    $r_rate = $ctrl->send_login_otp( $req );
    assert_msg_010( 429 === $r_rate->get_status(), 'Immediate retry after accepted send returns 429 RATE_LIMIT' );

    // 4. Override filter returning WP_Error -> 503 and clears transients
    delete_transient( 'cb_otp_cooldown_' . $hash_key );
    delete_transient( 'cb_otp_' . $hash_key );
    $ovr = static function () {
        return new WP_Error( 'override_fail', 'synthetic failure' );
    };
    add_filter( 'carmilla_bridge_send_otp_override', $ovr );
    $r_ovr = $ctrl->send_login_otp( $req );
    remove_filter( 'carmilla_bridge_send_otp_override', $ovr );
    assert_msg_010(
        503 === $r_ovr->get_status() && false === get_transient( 'cb_otp_' . $hash_key ),
        'Override WP_Error returns 503 and clears OTP transient'
    );
} finally {
    remove_filter( 'pre_http_request', $http_mock, 10 );
    if ( null !== $orig_ovr_filter ) {
        $wp_filter['carmilla_bridge_send_otp_override'] = $orig_ovr_filter;
    }
    delete_transient( 'cb_otp_cooldown_' . $hash_key );
    delete_transient( 'cb_otp_' . $hash_key );
    delete_transient( 'cb_otp_attempts_' . $hash_key );
    if ( null === $orig_opt ) {
        delete_option( MessageSettings::OPTION_NAME );
    } else {
        update_option( MessageSettings::OPTION_NAME, $orig_opt, false );
    }
}

echo "\nSummary: {$passed} passed, {$failed} failed.\n";
exit( $failed > 0 ? 1 : 0 );
