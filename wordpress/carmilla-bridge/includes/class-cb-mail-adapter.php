<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Carmilla_Bridge_Mail_Adapter {

    public static function init() {
        add_action( 'phpmailer_init', [__CLASS__, 'configure_smtp'] );
    }

    public static function configure_smtp( $phpmailer ) {
        $settings = get_option('carmilla_message_settings', []);
        
        $smtp_host = trim((string) ($settings['smtp_host'] ?? ''));
        if ('' === $smtp_host) {
            return; // Not configured
        }

        $smtp_user      = trim((string) ($settings['smtp_user'] ?? ''));
        $encrypted_pass = (string) ($settings['smtp_pass'] ?? '');
        $smtp_pass      = \Carmilla\Core\Settings\MessageSettings::decrypt_secret($encrypted_pass);
        if ('' !== $smtp_user && '' === $smtp_pass) {
            return;
        }

        $port = (int) ($settings['smtp_port'] ?? 587);
        if ($port < 1 || $port > 65535) {
            $port = 587;
        }

        $secure = strtolower(trim((string) ($settings['smtp_secure'] ?? 'tls')));
        if (!in_array($secure, ['tls', 'ssl'], true)) {
            $secure = 'tls';
        }

        $phpmailer->isSMTP();
        $phpmailer->Host       = $smtp_host;
        $phpmailer->SMTPAuth   = ('' !== $smtp_user);
        $phpmailer->Port       = $port;
        $phpmailer->Username   = $smtp_user;
        $phpmailer->Password   = $smtp_pass;
        $phpmailer->SMTPSecure = $secure;

        $from_email = trim((string) ($settings['email_from'] ?? ''));
        if ('' !== $from_email && is_email($from_email)) {
            $phpmailer->From = $from_email;
            $phpmailer->FromName = trim((string) ($settings['email_from_name'] ?? get_bloginfo('name')));
        }
    }

    public static function send($to, $subject, $message, $headers = '', $attachments = array()) {
        // Fallback to default wp_mail so standard SMTP plugins work.
        return wp_mail($to, $subject, $message, $headers, $attachments);
    }
}

if ( ! class_exists( 'CB_Mail_Adapter', false ) ) { class_alias( 'Carmilla_Bridge_Mail_Adapter', 'CB_Mail_Adapter' ); }
