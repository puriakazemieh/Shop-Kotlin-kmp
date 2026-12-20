<?php
/**
 * Real WordPress verification for P06-MESSAGE-CODE-005 (CB_SMS_HTTP_Adapter).
 */

declare(strict_types=1);
define( 'WP_USE_THEMES', false );
require_once '/var/www/html/wp-load.php';

use Carmilla\Core\Settings\MessageSettings;

$passed = 0;
$failed = 0;
function assert_msg_005( bool $cond, string $label ): void {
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
$captured = null;
$mock_code = 201;
$mock_body = [ 'tracking_id' => 'sms-trk-005' ];

$http_mock = static function ( $preempt, $args, $url ) use ( &$captured, &$mock_code, &$mock_body ) {
    if ( false === strpos( (string) $url, 'sms.example.test' ) ) {
        return $preempt;
    }
    $captured = [ 'args' => $args, 'url' => $url ];
    return [
        'headers'  => [],
        'body'     => wp_json_encode( $mock_body ),
        'response' => [ 'code' => $mock_code, 'message' => 'OK' ],
    ];
};

try {
    add_filter( 'pre_http_request', $http_mock, 10, 3 );

    // 1. Reject HTTP (non-HTTPS) URL
    update_option( MessageSettings::OPTION_NAME, [
        'sms_api_url' => 'http://sms.example.test/send',
        'sms_api_key' => MessageSettings::encrypt_secret( 'canary-sms-key-005' ),
    ], false );
    $r_http = CB_SMS_HTTP_Adapter::send( '09120000000', 'test' );
    assert_msg_005( is_wp_error( $r_http ) && 'invalid_config' === $r_http->get_error_code(), 'Rejects non-HTTPS SMS URL' );

    // 2. Reject missing/corrupt API key
    update_option( MessageSettings::OPTION_NAME, [
        'sms_api_url' => 'https://sms.example.test/send',
        'sms_api_key' => '',
    ], false );
    $r_nokey = CB_SMS_HTTP_Adapter::send( '09120000000', 'test' );
    assert_msg_005( is_wp_error( $r_nokey ) && 'invalid_config' === $r_nokey->get_error_code(), 'Rejects missing SMS API key' );

    // 3. Valid HTTPS request with custom method, success code 201, custom message ID field, masked key
    update_option( MessageSettings::OPTION_NAME, [
        'sms_api_url'          => 'https://sms.example.test/send',
        'sms_api_key'          => MessageSettings::encrypt_secret( 'canary-sms-key-005' ),
        'sms_method'           => 'PUT',
        'sms_success_code'     => '201',
        'sms_message_id_field' => 'tracking_id',
    ], false );
    $r_ok = CB_SMS_HTTP_Adapter::send( '09120000000', 'کد تأیید: 1234' );
    assert_msg_005(
        is_array( $r_ok )
        && true === ( $r_ok['success'] ?? false )
        && 'sms-trk-005' === ( $r_ok['message_id'] ?? '' )
        && 'cana***' === ( $r_ok['masked_key_used'] ?? '' )
        && is_array( $captured )
        && 'PUT' === ( $captured['args']['method'] ?? '' )
        && 0 === ( $captured['args']['redirection'] ?? -1 )
        && 'Bearer canary-sms-key-005' === ( $captured['args']['headers']['Authorization'] ?? '' ),
        'Configurable method, success code 201, message ID field, redirection=0, and masked key verified'
    );

    // 4. Unexpected status code fails cleanly
    $mock_code = 200;
    $r_bad_code = CB_SMS_HTTP_Adapter::send( '09120000000', 'test' );
    assert_msg_005( is_wp_error( $r_bad_code ) && 'sms_failed' === $r_bad_code->get_error_code(), 'Non-matching HTTP status code fails cleanly' );

    // 5. Short API key is completely masked
    $mock_code = 201;
    update_option( MessageSettings::OPTION_NAME, [
        'sms_api_url'      => 'https://sms.example.test/send',
        'sms_api_key'      => MessageSettings::encrypt_secret( 'abcd' ),
        'sms_success_code' => '201',
    ], false );
    $r_short = CB_SMS_HTTP_Adapter::send( '09120000000', 'test' );
    assert_msg_005( is_array( $r_short ) && '***' === ( $r_short['masked_key_used'] ?? '' ), 'Short API key fully masked as ***' );
} finally {
    remove_filter( 'pre_http_request', $http_mock, 10 );
    if ( null === $orig_opt ) {
        delete_option( MessageSettings::OPTION_NAME );
    } else {
        update_option( MessageSettings::OPTION_NAME, $orig_opt, false );
    }
}

echo "\nSummary: {$passed} passed, {$failed} failed.\n";
exit( $failed > 0 ? 1 : 0 );
