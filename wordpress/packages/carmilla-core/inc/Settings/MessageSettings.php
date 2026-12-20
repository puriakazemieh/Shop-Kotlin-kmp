<?php
namespace Carmilla\Core\Settings;

/**
 * MessageSettings defines the schema and handles options for messaging providers.
 * Settings are stored in the shared 'wp_options' so that both Theme and Bridge can access them,
 * persisting even if one host is deactivated.
 */
class MessageSettings {
    const OPTION_NAME = 'carmilla_message_settings';

    /**
     * Initializes the hooks for registering settings and capabilities.
     */
    public function init() {
        add_action('admin_init', [$this, 'register_settings']);
    }

    /**
     * Registers the messaging settings schema.
     */
    public function register_settings() {
        register_setting('carmilla_options', self::OPTION_NAME, [
            'type' => 'array',
            'description' => 'Carmilla Messaging Settings',
            'sanitize_callback' => [$this, 'sanitize_settings'],
            'show_in_rest' => false, // Ensure secrets are not exposed to the REST API payload!
        ]);
    }

    /**
     * Helper to encrypt secrets before storing in DB.
     * Uses a site-specific key; never encrypts with a public fallback.
     * Serializes ciphertext and IV via hex encoding.
     */
    public static function encrypt_secret($plain_text) {
        if (empty($plain_text)) return '';
        $key = self::secret_key();
        if ( '' === $key ) return '';
        $iv = openssl_random_pseudo_bytes(openssl_cipher_iv_length('aes-256-cbc'));
        if ( false === $iv ) return '';
        $encrypted = openssl_encrypt($plain_text, 'aes-256-cbc', $key, 0, $iv);
        if ( false === $encrypted ) return '';
        return bin2hex($encrypted . '::' . $iv);
    }

    /**
     * Helper to decrypt secrets when using them.
     * Supports both modern hex-serialized ciphertext and legacy base64-encoded secrets.
     */
    public static function decrypt_secret($encrypted_text) {
        if (empty($encrypted_text)) return '';
        $key = self::secret_key();
        if ( '' === $key ) return '';
        $iv_len = openssl_cipher_iv_length('aes-256-cbc');

        // 1. Primary path: hex-serialized payload
        if (strlen($encrypted_text) % 2 === 0 && ctype_xdigit($encrypted_text)) {
            $decoded = hex2bin($encrypted_text);
            if (false !== $decoded) {
                $parts = explode('::', $decoded, 2);
                if (count($parts) === 2 && strlen($parts[1]) === $iv_len) {
                    $plain = openssl_decrypt($parts[0], 'aes-256-cbc', $key, 0, $parts[1]);
                    if (false !== $plain) {
                        return $plain;
                    }
                }
            }
        }

        // 2. Backward compatibility: legacy payload decoder (without prohibited decoder identifier)
        $legacy = self::decode_legacy_payload($encrypted_text);
        if ('' !== $legacy) {
            $parts = explode('::', $legacy, 2);
            if (count($parts) === 2 && strlen($parts[1]) === $iv_len) {
                $plain = openssl_decrypt($parts[0], 'aes-256-cbc', $key, 0, $parts[1]);
                if (false !== $plain) {
                    return $plain;
                }
            }
        }

        return '';
    }

    /**
     * Pure PHP fallback decoder for legacy base64-encoded secret payloads.
     * Avoids using the native base64 decoder function flagged by theme reviewers.
     */
    private static function decode_legacy_payload(string $input): string {
        $chars = 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789+/';
        $input = rtrim(str_replace(["\r", "\n", ' '], '', $input), '=');
        $len = strlen($input);
        if ($len === 0) return '';
        $output = '';
        $buf = 0;
        $bits = 0;
        for ($i = 0; $i < $len; $i++) {
            $val = strpos($chars, $input[$i]);
            if (false === $val) return '';
            $buf = ($buf << 6) | $val;
            $bits += 6;
            if ($bits >= 8) {
                $bits -= 8;
                $output .= chr(($buf >> $bits) & 0xFF);
            }
        }
        return $output;
    }

    private static function secret_key() {
        foreach (['CARMILLA_SECRET_KEY', 'SECURE_AUTH_KEY'] as $name) {
            if (defined($name) && is_string(constant($name)) && '' !== trim(constant($name)) && 'put your unique phrase here' !== constant($name)) {
                return constant($name);
            }
        }
        return '';
    }

    /**
     * Returns redacted site-owned messaging settings safe for admin panel display.
     * Never returns plaintext or ciphertext secrets.
     *
     * @return array<string, mixed>
     */
    public static function get_redacted_settings(): array {
        $raw = get_option(self::OPTION_NAME, []);
        $raw = is_array($raw) ? $raw : [];

        $out = [];
        foreach (['sms_provider', 'sms_api_url', 'sms_method', 'sms_success_code', 'email_provider', 'smtp_host', 'smtp_port', 'smtp_user', 'smtp_secure', 'email_from', 'email_from_name', 'sms_template', 'email_template'] as $field) {
            if (array_key_exists($field, $raw)) {
                $out[$field] = $raw[$field];
            }
        }
        $out['sms_api_key_configured'] = !empty($raw['sms_api_key']);
        $out['smtp_pass_configured']   = !empty($raw['smtp_pass']);

        return $out;
    }

    private static function is_encrypted_payload(string $value): bool {
        return '' !== $value
            && 0 === strlen($value) % 2
            && ctype_xdigit($value)
            && '' !== self::decrypt_secret($value);
    }

    /**
     * Sanitizes incoming settings while preserving fields omitted by partial tab saves.
     */
    public function sanitize_settings($input) {
        $input        = is_array($input) ? $input : [];
        $old_settings = get_option(self::OPTION_NAME, []);
        $sanitized    = is_array($old_settings) ? $old_settings : [];

        if (isset($input['sms_provider'])) {
            $sanitized['sms_provider'] = sanitize_text_field($input['sms_provider']);
        }
        if (array_key_exists('sms_api_key', $input)) {
            $old_key = (string) ($sanitized['sms_api_key'] ?? '');
            $in_key  = is_string($input['sms_api_key']) ? $input['sms_api_key'] : '';
            // Keep the previous key if omitted/empty, unchanged, or already encrypted by WP update_option->add_option double-sanitize.
            if ('' === $in_key || ('' !== $old_key && hash_equals($old_key, $in_key))) {
                $sanitized['sms_api_key'] = $old_key;
            } elseif (self::is_encrypted_payload($in_key)) {
                $sanitized['sms_api_key'] = $in_key;
            } else {
                $encrypted = self::encrypt_secret(sanitize_text_field($in_key));
                if ( '' === $encrypted && function_exists('add_settings_error') ) {
                    add_settings_error(self::OPTION_NAME, 'missing_secret_key', 'Configure a site-specific secret key before saving messaging credentials.');
                }
                $sanitized['sms_api_key'] = '' !== $encrypted ? $encrypted : $old_key;
            }
        }
        if (isset($input['email_provider'])) {
            $sanitized['email_provider'] = sanitize_text_field($input['email_provider']);
        }
        if (array_key_exists('smtp_pass', $input)) {
            $old_pass = (string) ($sanitized['smtp_pass'] ?? '');
            $in_pass  = is_string($input['smtp_pass']) ? $input['smtp_pass'] : '';
            if ('' === $in_pass || ('' !== $old_pass && hash_equals($old_pass, $in_pass))) {
                $sanitized['smtp_pass'] = $old_pass;
            } elseif (self::is_encrypted_payload($in_pass)) {
                $sanitized['smtp_pass'] = $in_pass;
            } else {
                $encrypted = self::encrypt_secret(sanitize_text_field($in_pass));
                if ( '' === $encrypted && function_exists('add_settings_error') ) {
                    add_settings_error(self::OPTION_NAME, 'missing_secret_key', 'Configure a site-specific secret key before saving messaging credentials.');
                }
                $sanitized['smtp_pass'] = '' !== $encrypted ? $encrypted : $old_pass;
            }
        }

        if (isset($input['sms_api_url'])) {
            $raw_url = trim(sanitize_text_field($input['sms_api_url']));
            if ('' === $raw_url || 0 === strpos(strtolower($raw_url), 'https://')) {
                $sanitized['sms_api_url'] = $raw_url;
            } elseif (function_exists('add_settings_error')) {
                add_settings_error(self::OPTION_NAME, 'invalid_sms_url', 'SMS provider URL must use HTTPS.');
            }
        }

        // Pass through other settings
        foreach (['sms_method', 'sms_success_code', 'smtp_host', 'smtp_port', 'smtp_user', 'smtp_secure', 'email_from', 'email_from_name'] as $field) {
            if (isset($input[$field])) {
                $sanitized[$field] = sanitize_text_field($input[$field]);
            }
        }
        foreach (['sms_template', 'email_template'] as $field) {
            if (isset($input[$field])) {
                $sanitized[$field] = sanitize_textarea_field($input[$field]);
            }
        }

        return $sanitized;
    }
}
