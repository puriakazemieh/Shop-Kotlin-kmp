<?php
/**
 * Real WordPress verification for P06-MESSAGE-CODE-004 (CB_Mail_Adapter).
 *
 * Verifies:
 * - Leaves PHPMailer untouched when smtp_host is empty (compatible with external SMTP plugins).
 * - Leaves PHPMailer untouched when smtp_user is set but smtp_pass is empty/corrupt.
 * - Configures SMTP fields with decrypted password when valid settings exist.
 * - CB_Mail_Adapter::send() delegates through wp_mail() (verified via pre_wp_mail hook).
 */

declare(strict_types=1);
define( 'WP_USE_THEMES', false );
require_once '/var/www/html/wp-load.php';

use Carmilla\Core\Settings\MessageSettings;

$passed = 0;
$failed = 0;
function assert_msg_004( bool $cond, string $label ): void {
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

try {
    $make_mailer = static function (): object {
        return new class {
            public bool $is_smtp_called = false;
            public string $Host = 'plugin-default.example.test';
            public bool $SMTPAuth = false;
            public int $Port = 25;
            public string $Username = '';
            public string $Password = '';
            public string $SMTPSecure = '';
            public string $From = '';
            public string $FromName = '';
            public function isSMTP(): void {
                $this->is_smtp_called = true;
            }
        };
    };

    // 1. Empty smtp_host leaves external SMTP plugin config untouched
    delete_option( MessageSettings::OPTION_NAME );
    $m1 = $make_mailer();
    CB_Mail_Adapter::configure_smtp( $m1 );
    assert_msg_004( ! $m1->is_smtp_called && 'plugin-default.example.test' === $m1->Host, 'Empty smtp_host preserves external SMTP plugin PHPMailer config' );

    // 2. Corrupt/empty smtp_pass with smtp_user leaves PHPMailer untouched
    update_option( MessageSettings::OPTION_NAME, [
        'smtp_host' => 'smtp.example.test',
        'smtp_user' => 'mailer@example.test',
        'smtp_pass' => '',
    ], false );
    $m2 = $make_mailer();
    CB_Mail_Adapter::configure_smtp( $m2 );
    assert_msg_004( ! $m2->is_smtp_called, 'Missing smtp_pass with smtp_user fails safe without overriding PHPMailer' );

    // 3. Valid encrypted SMTP settings configure PHPMailer accurately
    update_option( MessageSettings::OPTION_NAME, [
        'smtp_host'       => 'smtp.example.test',
        'smtp_port'       => '465',
        'smtp_user'       => 'mailer@example.test',
        'smtp_pass'       => MessageSettings::encrypt_secret( 'canary-smtp-004' ),
        'smtp_secure'     => 'ssl',
        'email_from'      => 'noreply@example.test',
        'email_from_name' => 'Carmilla Test',
    ], false );
    $m3 = $make_mailer();
    CB_Mail_Adapter::configure_smtp( $m3 );
    assert_msg_004(
        $m3->is_smtp_called
        && 'smtp.example.test' === $m3->Host
        && 465 === $m3->Port
        && true === $m3->SMTPAuth
        && 'mailer@example.test' === $m3->Username
        && 'canary-smtp-004' === $m3->Password
        && 'ssl' === $m3->SMTPSecure
        && 'noreply@example.test' === $m3->From
        && 'Carmilla Test' === $m3->FromName,
        'Valid encrypted SMTP settings configure PHPMailer cleanly (smtp=' . ( $m3->is_smtp_called ? '1' : '0' ) . ', host=' . $m3->Host . ', port=' . $m3->Port . ', sec=' . $m3->SMTPSecure . ', from=' . $m3->From . ', pass_match=' . ( 'canary-smtp-004' === $m3->Password ? '1' : '0' ) . ')'
    );

    // 4. send() delegates through wp_mail()
    $captured = null;
    $hook     = static function ( $null, $atts ) use ( &$captured ) {
        $captured = $atts;
        return true;
    };
    add_filter( 'pre_wp_mail', $hook, 10, 2 );
    $sent = CB_Mail_Adapter::send( 'buyer@example.test', 'Subject 004', 'Body 004', [ 'Content-Type: text/plain' ] );
    remove_filter( 'pre_wp_mail', $hook, 10 );
    assert_msg_004(
        true === $sent
        && is_array( $captured )
        && 'buyer@example.test' === ( $captured['to'] ?? '' )
        && 'Subject 004' === ( $captured['subject'] ?? '' )
        && 'Body 004' === ( $captured['message'] ?? '' ),
        'CB_Mail_Adapter::send() routes through wp_mail() filter pipeline'
    );
} finally {
    if ( null === $orig_opt ) {
        delete_option( MessageSettings::OPTION_NAME );
    } else {
        update_option( MessageSettings::OPTION_NAME, $orig_opt, false );
    }
}

echo "\nSummary: {$passed} passed, {$failed} failed.\n";
exit( $failed > 0 ? 1 : 0 );
