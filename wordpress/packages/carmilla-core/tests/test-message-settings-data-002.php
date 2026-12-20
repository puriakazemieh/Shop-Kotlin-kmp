<?php
/**
 * Real WordPress verification suite for P06-MESSAGE-DATA-002:
 * - Partial tab saves preserve fields & encrypted credentials from other tabs.
 * - Empty secret submission keeps existing encrypted secret intact.
 * - Non-HTTPS sms_api_url is rejected while preserving previous HTTPS URL.
 * - get_redacted_settings() exposes configured booleans with zero secret leakage.
 * - Option remains registered with show_in_rest = false and persists across 3 hosts.
 *
 * Run inside WordPress Docker container:
 *   docker exec test-env-wordpress-test-1 php /var/www/html/wp-content/plugins/carmilla-bridge/packages/carmilla-core/tests/test-message-settings-data-002.php
 */

declare(strict_types=1);
define( 'WP_USE_THEMES', false );
require_once '/var/www/html/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/plugin.php';

use Carmilla\Core\Settings\MessageSettings;

$passed = 0;
$failed = 0;
function assert_msg_002( bool $cond, string $label ): void {
    global $passed, $failed;
    if ( $cond ) {
        $passed++;
        fwrite( STDOUT, "  [PASS] {$label}\n" );
    } else {
        $failed++;
        fwrite( STDERR, "  [FAIL] {$label}\n" );
    }
}

$orig_opt     = get_option( MessageSettings::OPTION_NAME, null );
$orig_theme   = get_stylesheet();
$plugin_file  = 'carmilla-bridge/carmilla-bridge.php';
$orig_plugins = get_option( 'active_plugins', [] );

try {
    delete_option( MessageSettings::OPTION_NAME );
    $svc = new MessageSettings();
    if ( ! has_filter( 'sanitize_option_' . MessageSettings::OPTION_NAME ) ) {
        $svc->register_settings();
    }

    $registered = get_registered_settings();
    assert_msg_002(
        isset( $registered[ MessageSettings::OPTION_NAME ] )
        && false === ( $registered[ MessageSettings::OPTION_NAME ]['show_in_rest'] ?? true ),
        'Option registered with show_in_rest = false'
    );

    // 1. Save SMS tab through WordPress update_option() (triggers sanitize_callback once)
    update_option( MessageSettings::OPTION_NAME, [
        'sms_provider' => 'generic_http',
        'sms_api_url'  => 'https://sms.example.test/send',
        'sms_api_key'  => 'canary-sms-key-002',
    ], false );
    $sms_saved = get_option( MessageSettings::OPTION_NAME, [] );
    assert_msg_002(
        ! empty( $sms_saved['sms_api_key'] )
        && 'canary-sms-key-002' !== $sms_saved['sms_api_key']
        && 'canary-sms-key-002' === MessageSettings::decrypt_secret( (string) $sms_saved['sms_api_key'] ),
        'SMS key stored encrypted and decrypts cleanly'
    );

    // 2. Save Email tab partially -> MUST preserve SMS fields & encrypted key (no double-encrypt)
    update_option( MessageSettings::OPTION_NAME, [
        'email_provider' => 'smtp',
        'smtp_host'      => 'smtp.example.test',
        'smtp_port'      => '587',
        'smtp_user'      => 'mailer@example.test',
        'smtp_pass'      => 'canary-smtp-pass-002',
    ], false );
    $email_saved = get_option( MessageSettings::OPTION_NAME, [] );
    assert_msg_002(
        'https://sms.example.test/send' === ( $email_saved['sms_api_url'] ?? '' )
        && ( $email_saved['sms_api_key'] ?? '' ) === ( $sms_saved['sms_api_key'] ?? '' )
        && 'smtp.example.test' === ( $email_saved['smtp_host'] ?? '' )
        && ! empty( $email_saved['smtp_pass'] )
        && 'canary-smtp-pass-002' !== $email_saved['smtp_pass']
        && 'canary-smtp-pass-002' === MessageSettings::decrypt_secret( (string) $email_saved['smtp_pass'] ),
        'Partial Email tab save preserves SMS URL and encrypted key without double-encryption'
    );

    // 3. Submitting empty secrets preserves existing encrypted values & rejects non-HTTPS sms_api_url
    update_option( MessageSettings::OPTION_NAME, [
        'sms_api_key' => '',
        'smtp_pass'   => '',
        'sms_api_url' => 'http://insecure.example.test/send',
    ], false );
    $keep_saved = get_option( MessageSettings::OPTION_NAME, [] );
    assert_msg_002(
        ( $keep_saved['sms_api_key'] ?? '' ) === ( $sms_saved['sms_api_key'] ?? '' )
        && ( $keep_saved['smtp_pass'] ?? '' ) === ( $email_saved['smtp_pass'] ?? '' )
        && 'https://sms.example.test/send' === ( $keep_saved['sms_api_url'] ?? '' ),
        'Empty secrets preserved and non-HTTPS sms_api_url rejected'
    );

    // 4. Redacted view exposes booleans only, zero plaintext or ciphertext secrets
    $redacted = MessageSettings::get_redacted_settings();
    $json     = (string) wp_json_encode( $redacted );
    assert_msg_002(
        true === ( $redacted['sms_api_key_configured'] ?? false )
        && true === ( $redacted['smtp_pass_configured'] ?? false )
        && false === strpos( $json, 'canary-sms-key-002' )
        && false === strpos( $json, 'canary-smtp-pass-002' )
        && false === strpos( $json, (string) $sms_saved['sms_api_key'] )
        && false === strpos( $json, (string) $email_saved['smtp_pass'] ),
        'get_redacted_settings() exposes configured flags with zero secret leakage'
    );

    // 5. Persistence across all 3 host modes
    foreach ( [ 'plugin', 'co-install', 'theme' ] as $mode ) {
        if ( 'theme' === $mode ) {
            if ( is_plugin_active( $plugin_file ) ) {
                deactivate_plugins( $plugin_file, true );
            }
            switch_theme( 'carmilla-theme' );
        } elseif ( 'plugin' === $mode ) {
            if ( ! is_plugin_active( $plugin_file ) ) {
                activate_plugin( $plugin_file, '', false, true );
            }
            switch_theme( 'twentytwentyfour' );
        } else {
            if ( ! is_plugin_active( $plugin_file ) ) {
                activate_plugin( $plugin_file, '', false, true );
            }
            switch_theme( 'carmilla-theme' );
        }
        $host_view = MessageSettings::get_redacted_settings();
        assert_msg_002(
            true === ( $host_view['sms_api_key_configured'] ?? false )
            && true === ( $host_view['smtp_pass_configured'] ?? false )
            && 'https://sms.example.test/send' === ( $host_view['sms_api_url'] ?? '' ),
            "Host {$mode}: shared messaging settings and credentials persist across host switch"
        );
    }
} finally {
    switch_theme( $orig_theme );
    update_option( 'active_plugins', $orig_plugins );
    if ( null === $orig_opt ) {
        delete_option( MessageSettings::OPTION_NAME );
    } else {
        update_option( MessageSettings::OPTION_NAME, $orig_opt, false );
    }
}

echo "\nSummary: {$passed} passed, {$failed} failed.\n";
exit( $failed > 0 ? 1 : 0 );
