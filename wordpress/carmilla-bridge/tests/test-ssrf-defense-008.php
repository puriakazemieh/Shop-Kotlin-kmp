<?php
/**
 * Real WordPress SSRF defense negative test suite for P06-SECURITY-SEC-008.
 */

declare(strict_types=1);
define( 'WP_USE_THEMES', false );
require_once '/var/www/html/wp-load.php';

use Carmilla\Core\Settings\MessageSettings;

$passed = 0;
$failed = 0;
function assert_sec_008( bool $cond, string $label ): void {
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
$blocked_urls = [
    'http://sms.example.test/send'          => 'HTTP scheme',
    'file:///etc/passwd'                    => 'file scheme',
    'https://user:pass@sms.example.test/x'  => 'embedded credentials',
    'https://localhost/send'                => 'localhost',
    'https://127.0.0.1/send'                => 'IPv4 loopback',
    'https://[::1]/send'                    => 'IPv6 loopback',
    'https://10.0.0.5/send'                 => 'RFC1918 10/8',
    'https://172.16.0.10/send'              => 'RFC1918 172.16/12',
    'https://192.168.1.1/send'              => 'RFC1918 192.168/16',
    'https://169.254.169.254/latest/meta'   => 'cloud metadata IP',
    'https://metadata.google.internal/x'    => 'GCP metadata host',
    'https://0.0.0.0/send'                  => 'unspecified 0.0.0.0',
];

try {
    foreach ( $blocked_urls as $bad_url => $label ) {
        assert_sec_008( false === CB_SMS_HTTP_Adapter::validate_outbound_url( $bad_url ), "Blocks {$label} ({$bad_url})" );
    }

    // Redirect target test: 302 must NOT be chased (redirection=0)
    $calls     = 0;
    $http_mock = static function ( $preempt, $args, $url ) use ( &$calls ) {
        if ( false === strpos( (string) $url, 'sms.example.test' ) ) {
            return $preempt;
        }
        $calls++;
        return [
            'headers'  => [ 'location' => 'http://169.254.169.254/latest/meta-data/' ],
            'body'     => '',
            'response' => [ 'code' => 302, 'message' => 'Found' ],
        ];
    };
    add_filter( 'pre_http_request', $http_mock, 10, 3 );
    update_option( MessageSettings::OPTION_NAME, [
        'sms_api_url'      => 'https://sms.example.test/send',
        'sms_api_key'      => MessageSettings::encrypt_secret( 'canary-ssrf-008' ),
        'sms_success_code' => '200',
    ], false );
    $res = CB_SMS_HTTP_Adapter::send( '09120000000', 'ssrf-test' );
    remove_filter( 'pre_http_request', $http_mock, 10 );
    assert_sec_008( is_wp_error( $res ) && 'sms_failed' === $res->get_error_code() && 1 === $calls, '302 redirect to metadata is NOT followed (redirection=0)' );

    // Safe public HTTPS URL passes validator (note: wp_http_validate_url skips DNS block when resolvable/public)
    assert_sec_008( false !== CB_SMS_HTTP_Adapter::validate_outbound_url( 'https://api.example.com/sms' ), 'Allows public HTTPS URL' );
} finally {
    if ( null === $orig_opt ) {
        delete_option( MessageSettings::OPTION_NAME );
    } else {
        update_option( MessageSettings::OPTION_NAME, $orig_opt, false );
    }
}

echo "\nSummary: {$passed} passed, {$failed} failed.\n";
exit( $failed > 0 ? 1 : 0 );
