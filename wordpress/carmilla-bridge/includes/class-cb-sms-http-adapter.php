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
        
        $api_url       = trim((string) ($settings['sms_api_url'] ?? ''));
        $encrypted_key = $settings['sms_api_key'] ?? '';
        $api_key       = \Carmilla\Core\Settings\MessageSettings::decrypt_secret($encrypted_key);
        $method        = strtoupper(trim((string) ($settings['sms_method'] ?? 'POST')));
        if (!in_array($method, ['POST', 'PUT', 'GET'], true)) {
            $method = 'POST';
        }

        if (!self::validate_outbound_url($api_url)) {
            return new WP_Error('invalid_config', 'SMS provider URL must be configured, use HTTPS, and target a public host.');
        }
        if ('' === $api_key) {
            return new WP_Error('invalid_config', 'SMS provider key is unavailable; configure a site-specific secret key and re-enter the credential.');
        }

        // Mask the API key safely (never expose full short keys).
        $masked_key = strlen($api_key) > 6 ? substr($api_key, 0, 4) . '***' : '***';

        $headers = [
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer ' . $api_key
        ];

        $body = [
            'recipient' => $to,
            'text'      => $message
        ];

        $args = [
            'method'      => $method,
            'headers'     => $headers,
            'body'        => wp_json_encode($body),
            'timeout'     => 15,
            'redirection' => 0 // Prevent unsafe redirects
        ];

        // Use wp_safe_remote_request for SSRF defense (rejects loopback, private IPs)
        $response = wp_safe_remote_request($api_url, $args);

        if (is_wp_error($response)) {
            return $response;
        }

        $status_code = wp_remote_retrieve_response_code($response);
        // configurable success code, default 200
        $success_code = intval($settings['sms_success_code'] ?? 200);

        if ($status_code !== $success_code) {
            return new WP_Error('sms_failed', 'SMS failed to send. Status: ' . $status_code);
        }

        $body_response = json_decode(wp_remote_retrieve_body($response), true);
        $id_field      = sanitize_key((string) ($settings['sms_message_id_field'] ?? 'message_id'));
        if ('' === $id_field) {
            $id_field = 'message_id';
        }
        $message_id = (is_array($body_response) && isset($body_response[$id_field]))
            ? (string) $body_response[$id_field]
            : ((is_array($body_response) && isset($body_response['message_id'])) ? (string) $body_response['message_id'] : 'unknown');

        return [
            'success'         => true,
            'message_id'      => $message_id,
            'masked_key_used' => $masked_key
        ];
    }
}

if ( ! class_exists( 'CB_SMS_HTTP_Adapter', false ) ) { class_alias( 'Carmilla_Bridge_SMS_HTTP_Adapter', 'CB_SMS_HTTP_Adapter' ); }
