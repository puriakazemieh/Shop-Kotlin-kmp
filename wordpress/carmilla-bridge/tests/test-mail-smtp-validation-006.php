<?php
/**
 * Real WordPress verification for P06-MESSAGE-CODE-006 (TLS/port/from/credential validation).
 */

declare(strict_types=1);
define( 'WP_USE_THEMES', false );
require_once '/var/www/html/wp-load.php';

use Carmilla\Core\Settings\MessageSettings;

$passed = 0;
$failed = 0;
function assert_msg_006( bool $cond, string $label ): void {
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
            public string $Host = '';
            public bool $SMTPAuth = false;
            public int $Port = 0;
            public string $Username = '';
            public string $Password = '';
            public string $SMTPSecure = '';
            public string $From = 'default@example.test';
            public string $FromName = '';
            public function isSMTP(): void {
                $this->is_smtp_called = true;
            }
        };
    };

    // 1. Out-of-range port, invalid TLS mode, and invalid From email are safely normalized/rejected
    update_option( MessageSettings::OPTION_NAME, [
        'smtp_host'   => 'smtp.example.test',
        'smtp_port'   => '99999',
        'smtp_secure' => 'none',
        'smtp_user'   => 'mailer@example.test',
        'smtp_pass'   => MessageSettings::encrypt_secret( 'canary-smtp-006' ),
        'email_from'  => 'not-an-email',
    ], false );
    $m1 = $make_mailer();
    CB_Mail_Adapter::configure_smtp( $m1 );
    assert_msg_006(
        $m1->is_smtp_called
        && 587 === $m1->Port
        && 'tls' === $m1->SMTPSecure
        && 'default@example.test' === $m1->From,
        'Invalid port/TLS/From normalized or rejected safely'
    );

    // 2. Port 0 normalized to 587
    update_option( MessageSettings::OPTION_NAME, [
        'smtp_host'   => 'smtp.example.test',
        'smtp_port'   => '0',
        'smtp_secure' => 'ssl',
        'smtp_user'   => 'mailer@example.test',
        'smtp_pass'   => MessageSettings::encrypt_secret( 'canary-smtp-006' ),
        'email_from'  => 'noreply@example.test',
    ], false );
    $m2 = $make_mailer();
    CB_Mail_Adapter::configure_smtp( $m2 );
    assert_msg_006(
        587 === $m2->Port && 'ssl' === $m2->SMTPSecure && 'noreply@example.test' === $m2->From,
        'Port 0 normalized to 587 while valid ssl and From applied'
    );

    // 3. Valid port 465 + ssl + From + encrypted credential
    update_option( MessageSettings::OPTION_NAME, [
        'smtp_host'   => 'smtp.example.test',
        'smtp_port'   => '465',
        'smtp_secure' => 'SSL',
        'smtp_user'   => 'mailer@example.test',
        'smtp_pass'   => MessageSettings::encrypt_secret( 'canary-smtp-006' ),
        'email_from'  => 'shop@example.test',
    ], false );
    $m3 = $make_mailer();
    CB_Mail_Adapter::configure_smtp( $m3 );
    assert_msg_006(
        465 === $m3->Port && 'ssl' === $m3->SMTPSecure && 'shop@example.test' === $m3->From && 'canary-smtp-006' === $m3->Password,
        'Valid port 465, SSL (case-insensitive), From, and decrypted credential accepted'
    );

    // 4. Empty password with username refuses to override PHPMailer
    update_option( MessageSettings::OPTION_NAME, [
        'smtp_host' => 'smtp.example.test',
        'smtp_user' => 'mailer@example.test',
        'smtp_pass' => '',
    ], false );
    $m4 = $make_mailer();
    CB_Mail_Adapter::configure_smtp( $m4 );
    assert_msg_006( ! $m4->is_smtp_called, 'Missing credential with username fails safe' );
} finally {
    if ( null === $orig_opt ) {
        delete_option( MessageSettings::OPTION_NAME );
    } else {
        update_option( MessageSettings::OPTION_NAME, $orig_opt, false );
    }
}

echo "\nSummary: {$passed} passed, {$failed} failed.\n";
exit( $failed > 0 ? 1 : 0 );
