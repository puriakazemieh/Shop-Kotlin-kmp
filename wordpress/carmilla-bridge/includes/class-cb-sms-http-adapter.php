<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Carmilla_Bridge_SMS_HTTP_Adapter {
    /**
     * Validates an outbound webhook/SMS URL against SSRF vectors before dispatching HTTP requests.
     */
    public static function validate_outbound_url(string $url): bool {
        $trimmed = trim($url);
        if ('' === $trimmed || !function_exists('wp_parse_url')) {
            return false;
        }
        $parts = wp_parse_url($trimmed);
        if (!is_array($parts)) {
            return false;
        }
        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        $host   = strtolower(trim((string) ($parts['host'] ?? ''), '[]'));
        if ('https' !== $scheme || '' === $host) {
            return false;
        }
        if (isset($parts['user']) || isset($parts['pass'])) {
            return false;
        }
        if ('localhost' === $host
            || 'metadata.google.internal' === $host
            || 'metadata.goog' === $host
            || (strlen($host) > 6 && substr($host, -6) === '.local')) {
            return false;
        }
        if (false !== filter_var($host, FILTER_VALIDATE_IP)) {
            if (false === filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                return false;
            }
        }
        return true;
    }

    /**
     * Sends an SMS via a generic HTTP provider.
     *
     * @param string $to Phone number
     * @param string $message Message body
     * @return array|WP_Error Response or Error
     */
    public static function send($to, $message) {
        $settings = get_option('carmilla_message_settings', []);
        $api_url = trim((string) ($settings['sms_api_url'] ?? ''));
        if (!self::validate_outbound_url($api_url)) {
            return new WP_Error('invalid_config', 'SMS provider URL must be configured, use HTTPS, and target a public host.');
        }
        if (!class_exists(\Carmilla\Core\Messaging\MessageSender::class)) {
            return new WP_Error('invalid_config', 'Shared messaging service is unavailable.');
        }
        return \Carmilla\Core\Messaging\MessageSender::send_sms($to, $message, true);
    }
}

if ( ! class_exists( 'CB_SMS_HTTP_Adapter', false ) ) { class_alias( 'Carmilla_Bridge_SMS_HTTP_Adapter', 'CB_SMS_HTTP_Adapter' ); }
