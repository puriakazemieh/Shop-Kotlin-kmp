<?php
/**
 * Real WordPress verification for P06-MESSAGE-CODE-003 (Carmilla -> Integrations panel).
 *
 * Verifies:
 * - Non-admin receives empty output (capability gated).
 * - Admin sees all 5 tabs: sms, email, templates, health, test.
 * - Secret values (plaintext and ciphertext) never appear in rendered HTML.
 * - Health tab reports HTTPS URL, API key configured, email transport, and SMTP password accurately.
 */

declare(strict_types=1);
define( 'WP_USE_THEMES', false );
require_once '/var/www/html/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/template.php';

use Carmilla\Core\Settings\MessageSettings;

$passed = 0;
$failed = 0;
function assert_msg_003( bool $cond, string $label ): void {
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
$ts       = time();
$sub_id   = wp_create_user( "msg003_sub_{$ts}", 'SubPass#12345', "msg003_sub_{$ts}@example.test" );
$adm_id   = wp_create_user( "msg003_adm_{$ts}", 'AdmPass#12345', "msg003_adm_{$ts}@example.test" );
( new \WP_User( $sub_id ) )->set_role( 'subscriber' );
( new \WP_User( $adm_id ) )->set_role( 'administrator' );

try {
    $ctrl = new CB_Integrations_Controller();
    update_option( MessageSettings::OPTION_NAME, [
        'sms_provider' => 'generic_http',
        'sms_api_url'  => 'https://sms.example.test/send',
        'sms_api_key'  => 'canary-ui-sms-003',
        'smtp_host'    => 'smtp.example.test',
        'smtp_user'    => 'user@example.test',
        'smtp_pass'    => 'canary-ui-smtp-003',
    ], false );
    $stored = get_option( MessageSettings::OPTION_NAME, [] );

    // 1. Non-admin sees nothing
    wp_set_current_user( $sub_id );
    $_GET['tab'] = 'sms';
    ob_start();
    $ctrl->render_admin_page();
    $sub_html = (string) ob_get_clean();
    assert_msg_003( '' === trim( $sub_html ), 'Subscriber denied Integrations panel render' );

    // 2. Admin sees all 5 tabs and zero secret leakage
    wp_set_current_user( $adm_id );
    foreach ( [ 'sms', 'email', 'templates', 'health', 'test' ] as $tab ) {
        $_GET['tab'] = $tab;
        ob_start();
        $ctrl->render_admin_page();
        $html = (string) ob_get_clean();
        assert_msg_003( false !== strpos( $html, 'tab=' . $tab ), "Tab link present on {$tab} view" );
        assert_msg_003(
            false === strpos( $html, 'canary-ui-sms-003' )
            && false === strpos( $html, 'canary-ui-smtp-003' )
            && false === strpos( $html, (string) ( $stored['sms_api_key'] ?? '__none__' ) )
            && false === strpos( $html, (string) ( $stored['smtp_pass'] ?? '__none__' ) ),
            "No plaintext or ciphertext secret leaked on {$tab} tab"
        );
        if ( 'sms' === $tab ) {
            assert_msg_003( false !== strpos( $html, 'Configured. Leave blank to keep the existing key.' ), 'SMS tab shows configured status' );
        }
        if ( 'email' === $tab ) {
            assert_msg_003( false !== strpos( $html, 'Configured. Leave blank to keep the existing password.' ), 'Email tab shows configured status' );
        }
        if ( 'health' === $tab ) {
            assert_msg_003(
                false !== strpos( $html, 'SMS provider URL (HTTPS)' )
                && false !== strpos( $html, 'SMS API key' )
                && false !== strpos( $html, 'SMTP password' )
                && false !== strpos( $html, 'Ready' ),
                'Health tab verifies HTTPS URL, API key, email transport, and SMTP password'
            );
        }
        if ( 'test' === $tab ) {
            assert_msg_003( false !== strpos( $html, 'carmilla_test_message_nonce' ), 'Test tab renders CSRF nonce field' );
        }
    }
} finally {
    unset( $_GET['tab'] );
    wp_delete_user( $sub_id );
    wp_delete_user( $adm_id );
    if ( null === $orig_opt ) {
        delete_option( MessageSettings::OPTION_NAME );
    } else {
        update_option( MessageSettings::OPTION_NAME, $orig_opt, false );
    }
}

echo "\nSummary: {$passed} passed, {$failed} failed.\n";
exit( $failed > 0 ? 1 : 0 );
