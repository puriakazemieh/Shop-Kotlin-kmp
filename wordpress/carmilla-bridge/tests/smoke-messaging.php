<?php
// smoke-messaging.php - Standalone tests for P06-MESSAGE capabilities
echo "Running Messaging Smoke Tests...\n";

if (!defined('ABSPATH')) {
    define('ABSPATH', __DIR__ . '/');
}
if (!defined('SECURE_AUTH_KEY')) {
    define('SECURE_AUTH_KEY', hash('sha256', 'synthetic-bridge-message-test'));
}

// 1. Mock dependencies
$GLOBALS['wp_options'] = [
    'carmilla_message_settings' => [
        'sms_api_url' => 'https://api.sms.com/send',
        'sms_api_key' => 'fake_key', // Not encrypted for simplicity of test
        'sms_method' => 'POST'
    ]
];

function get_option($key, $default = false) {
    return $GLOBALS['wp_options'][$key] ?? $default;
}

function esc_html($str) { return htmlspecialchars($str); }
function sanitize_text_field($str) { return trim(strip_tags($str)); }
function sanitize_key($key) { return preg_replace('/[^a-z0-9_\-]/', '', strtolower((string) $key)); }
function wp_parse_url($url, $component = -1) { return parse_url($url, $component); }
function wp_json_encode($data, $options = 0, $depth = 512) { return json_encode($data, $options, $depth); }
function wp_kses_post($str) { return strip_tags($str, '<b><i><strong><em><a>'); }

$GLOBALS['remote_requests'] = [];
if (!class_exists('WP_Error')) {
    class WP_Error {
        private $code;
        private $message;
        public function __construct($code = '', $message = '') { $this->code = $code; $this->message = $message; }
        public function get_error_code() { return $this->code; }
        public function get_error_message() { return $this->message; }
    }
}
function wp_safe_remote_request($url, $args) {
    // SSRF check
    if (strpos($url, '127.0.0.1') !== false || strpos($url, 'localhost') !== false) {
        return ['error' => 'SSRF rejected'];
    }
    if (strpos($url, 'https://') !== 0) {
        return ['error' => 'HTTPS required'];
    }
    
    $GLOBALS['remote_requests'][] = [
        'url' => $url,
        'args' => $args
    ];
    return ['response' => ['code' => 200], 'body' => '{"message_id": "test_123"}'];
}

function is_wp_error($obj) { return $obj instanceof WP_Error; }
function wp_remote_retrieve_response_code($response) { return $response['response']['code']; }
function wp_remote_retrieve_body($response) { return $response['body']; }

// Load classes
require_once __DIR__ . '/../../packages/carmilla-core/inc/Settings/MessageSettings.php';
require_once __DIR__ . '/../../packages/carmilla-core/inc/Messaging/MessageSender.php';
require_once __DIR__ . '/../includes/class-cb-sms-http-adapter.php';
require_once __DIR__ . '/../includes/class-cb-template-engine.php';
require_once __DIR__ . '/../includes/class-cb-message-queue.php';

$GLOBALS['wp_options']['carmilla_message_settings']['sms_api_key'] =
    \Carmilla\Core\Settings\MessageSettings::encrypt_secret('fake_key');

// Test 1: SSRF Defense
echo "Test 1: SSRF Defense (Localhost)...\n";
$GLOBALS['wp_options']['carmilla_message_settings']['sms_api_url'] = 'http://127.0.0.1/admin';
$result = CB_SMS_HTTP_Adapter::send('09123456789', 'test');
if (is_wp_error($result) && strpos($result->get_error_message(), 'HTTPS') !== false) {
    echo "PASS: Non-HTTPS rejected.\n";
} else {
    echo "FAIL: SSRF Check failed.\n";
    exit(1);
}

// Test 1b: SSRF Defense (HTTPS loopback must also be rejected)
echo "Test 1b: SSRF Defense (HTTPS Loopback)...\n";
$GLOBALS['wp_options']['carmilla_message_settings']['sms_api_url'] = 'https://127.0.0.1/internal';
$result = CB_SMS_HTTP_Adapter::send('09123456789', 'test');
if (is_wp_error($result) && $result->get_error_code() === 'invalid_config') {
    echo "PASS: HTTPS loopback rejected by validate_outbound_url.\n";
} else {
    echo "FAIL: HTTPS loopback SSRF check failed.\n";
    exit(1);
}

// Test 2: Valid HTTPS Request & Masking
echo "Test 2: Valid HTTPS Request and Masking...\n";
$GLOBALS['wp_options']['carmilla_message_settings']['sms_api_url'] = 'https://api.sms.com/send';
$result = CB_SMS_HTTP_Adapter::send('09123456789', 'test');
if (!is_wp_error($result) && is_array($result) && ($result['success'] ?? false) === true && ($result['masked_key_used'] ?? '') === 'fake***') {
    echo "PASS: Sent successfully with masked key.\n";
} else {
    echo "FAIL: Valid request failed.\n";
    if (is_wp_error($result)) {
        echo "  WP_Error(" . $result->get_error_code() . "): " . $result->get_error_message() . "\n";
    }
    exit(1);
}

// Test 3: Template Engine RTL & Sanitization
echo "Test 3: Template Engine RTL & Sanitization...\n";
$html = CB_Template_Engine::render('Hello {{name}}', ['name' => '<script>alert(1)</script>'], [], true);
if (strpos($html, '<script>') === false && strpos($html, 'dir="rtl"') !== false) {
    echo "PASS: Template sanitized and RTL applied.\n";
} else {
    echo "FAIL: Template sanitization failed.\n";
    exit(1);
}

echo "All Messaging Smoke Tests PASSED.\n";
exit(0);
