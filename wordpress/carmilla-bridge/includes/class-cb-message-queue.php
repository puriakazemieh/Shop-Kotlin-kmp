<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Carmilla_Bridge_Message_Queue {

    public static function init() {
        add_action('cb_process_sms_queue', [__CLASS__, 'process_sms'], 10, 2);
        add_action('cb_process_email_queue', [__CLASS__, 'process_email'], 10, 3);
    }

    /**
     * Queues an SMS.
     */
    public static function queue_sms($to, $message) {
        if (!function_exists('as_enqueue_async_action')) {
            return CB_SMS_HTTP_Adapter::send($to, $message);
        }

        $args = ['to' => $to, 'message' => $message];
        // dedupe
        if (as_has_scheduled_action('cb_process_sms_queue', $args)) {
            return new WP_Error('duplicate', 'SMS already queued');
        }

        return as_enqueue_async_action('cb_process_sms_queue', $args);
    }

    /**
     * Queues an Email.
     */
    public static function queue_email($to, $subject, $message) {
        if (!function_exists('as_enqueue_async_action')) {
            return CB_Mail_Adapter::send($to, $subject, $message);
        }

        $args = ['to' => $to, 'subject' => $subject, 'message' => $message];
        // dedupe
        if (as_has_scheduled_action('cb_process_email_queue', $args)) {
            return new WP_Error('duplicate', 'Email already queued');
        }

        return as_enqueue_async_action('cb_process_email_queue', $args);
    }

    public static function process_sms($to, $message) {
        $result = CB_SMS_HTTP_Adapter::send($to, $message);
        if (is_wp_error($result)) {
            $code = (string) $result->get_error_code();
            $msg  = (string) $result->get_error_message();
            $non_retryable_status = false;
            if (preg_match('/Status:\s*(400|401|403|404|422)\b/', $msg, $m)) {
                $non_retryable_status = true;
            }
            // Non-retryable errors: config or permanent 4xx client/auth errors.
            if ($code === 'invalid_config' || $code === 'missing_config' || strpos($code, '400') !== false || $non_retryable_status) {
                $safe_code = $non_retryable_status ? ('http_' . $m[1]) : (($code === 'invalid_config' || $code === 'missing_config') ? $code : 'http_400');
                // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- Operational non-retryable SMS error code telemetry (no PII).
                error_log('CB SMS Non-retryable error: ' . $safe_code);
                return; // don't throw, so Action Scheduler does not retry
            }
            throw new Exception('SMS sending failed (retryable adapter error).'); // throw to retry
        }
    }

    public static function process_email($to, $subject, $message) {
        $result = CB_Mail_Adapter::send($to, $subject, $message);
        if ($result === false) {
            // wp_mail returns false on failure, but we don't have detailed error codes unless phpmailer_init catches it
            throw new Exception('Email sending failed.');
        }
    }
}

if ( ! class_exists( 'CB_Message_Queue', false ) ) { class_alias( 'Carmilla_Bridge_Message_Queue', 'CB_Message_Queue' ); }
