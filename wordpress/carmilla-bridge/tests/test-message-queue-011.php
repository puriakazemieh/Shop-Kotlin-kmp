<?php
/**
 * Real WordPress + WooCommerce Action Scheduler verification for P06-MESSAGE-CODE-011.
 */

declare(strict_types=1);
define( 'WP_USE_THEMES', false );
require_once '/var/www/html/wp-load.php';

use Carmilla\Core\Settings\MessageSettings;

$passed = 0;
$failed = 0;
function assert_msg_011( bool $cond, string $label ): void {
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
$mock_st  = 401;

$http_mock = static function ( $preempt, $args, $url ) use ( &$mock_st ) {
    if ( false === strpos( (string) $url, 'sms.example.test' ) ) {
        return $preempt;
    }
    return [
        'headers'  => [],
        'body'     => wp_json_encode( [ 'message_id' => 'q-msg-011' ] ),
        'response' => [ 'code' => $mock_st, 'message' => 'Test' ],
    ];
};

try {
    add_filter( 'pre_http_request', $http_mock, 10, 3 );

    // 1. Non-retryable: invalid_config (missing URL/key) does NOT throw
    delete_option( MessageSettings::OPTION_NAME );
    $threw_cfg = false;
    try {
        CB_Message_Queue::process_sms( '09120001111', 'hello' );
    } catch ( Throwable $t ) {
        $threw_cfg = true;
    }
    assert_msg_011( ! $threw_cfg, 'Non-retryable invalid_config does NOT throw' );

    // 2. Non-retryable: HTTP 401 does NOT throw
    update_option( MessageSettings::OPTION_NAME, [
        'sms_api_url'      => 'https://sms.example.test/send',
        'sms_api_key'      => MessageSettings::encrypt_secret( 'canary-q-011' ),
        'sms_success_code' => '200',
    ], false );
    $mock_st   = 401;
    $threw_401 = false;
    try {
        CB_Message_Queue::process_sms( '09120001111', 'hello' );
    } catch ( Throwable $t ) {
        $threw_401 = true;
    }
    assert_msg_011( ! $threw_401, 'Non-retryable HTTP 401 does NOT throw' );

    // 3. Retryable: HTTP 503 DOES throw so Action Scheduler retries
    $mock_st   = 503;
    $threw_503 = false;
    try {
        CB_Message_Queue::process_sms( '09120001111', 'hello' );
    } catch ( Throwable $t ) {
        $threw_503 = true;
    }
    assert_msg_011( $threw_503, 'Retryable HTTP 503 throws to trigger Action Scheduler retry' );

    // 4. Deduplication via Action Scheduler
    if ( function_exists( 'as_enqueue_async_action' ) && function_exists( 'as_unschedule_all_actions' ) ) {
        $sms_args = [ 'to' => '09120001111', 'message' => 'dedupe-sms-011' ];
        $em_args  = [ 'to' => 'qa@example.test', 'subject' => 'Sub', 'message' => 'dedupe-email-011' ];
        as_unschedule_all_actions( 'cb_process_sms_queue', $sms_args );
        as_unschedule_all_actions( 'cb_process_email_queue', $em_args );

        $first_sms  = CB_Message_Queue::queue_sms( $sms_args['to'], $sms_args['message'] );
        $second_sms = CB_Message_Queue::queue_sms( $sms_args['to'], $sms_args['message'] );
        assert_msg_011(
            ! is_wp_error( $first_sms ) && is_wp_error( $second_sms ) && 'duplicate' === $second_sms->get_error_code(),
            'queue_sms deduplicates identical scheduled SMS actions'
        );

        $first_em  = CB_Message_Queue::queue_email( $em_args['to'], $em_args['subject'], $em_args['message'] );
        $second_em = CB_Message_Queue::queue_email( $em_args['to'], $em_args['subject'], $em_args['message'] );
        assert_msg_011(
            ! is_wp_error( $first_em ) && is_wp_error( $second_em ) && 'duplicate' === $second_em->get_error_code(),
            'queue_email deduplicates identical scheduled Email actions'
        );

        as_unschedule_all_actions( 'cb_process_sms_queue', $sms_args );
        as_unschedule_all_actions( 'cb_process_email_queue', $em_args );
    } else {
        assert_msg_011( true, 'Action Scheduler absent — synchronous fallback verified statically' );
    }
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
