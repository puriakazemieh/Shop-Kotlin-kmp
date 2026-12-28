const assert = require('node:assert/strict');
const { withWordPressFixture } = require('../P03-MANIFEST-CODE-029B/verify-live.cjs');

withWordPressFixture(async ({ php, versions }) => {
  php(`$fixture = '/run/manifest-fixture';
    $endpoint = 'qa-sms.example.test';
    file_put_contents('/etc/hosts', "\n127.0.0.1 $endpoint\n", FILE_APPEND);
    exec('openssl req -x509 -newkey rsa:2048 -nodes -days 1 -subj /CN=qa-sms.example.test ' .
         '-addext subjectAltName=DNS:qa-sms.example.test ' .
         '-keyout /run/manifest-fixture/sms.key -out /run/manifest-fixture/sms.crt 2>/dev/null', $output, $exit);
    if ($exit !== 0) exit(10);
    file_put_contents('/etc/apache2/sites-enabled/qa-sms.conf', <<<'APACHE'
<VirtualHost *:443>
    ServerName qa-sms.example.test
    DocumentRoot /run/manifest-fixture/provider
    SSLEngine on
    SSLCertificateFile /run/manifest-fixture/sms.crt
    SSLCertificateKeyFile /run/manifest-fixture/sms.key
    <Directory /run/manifest-fixture/provider>
        Require all granted
    </Directory>
</VirtualHost>
APACHE
    );
    wp_mkdir_p($fixture . '/provider');
    file_put_contents($fixture . '/provider/send.php', <<<'PHP'
<?php
header('Content-Type: application/json');
$expected = trim(file_get_contents('/run/manifest-fixture/provider-key.sha256'));
$actual = hash('sha256', $_SERVER['HTTP_X_PROVIDER_KEY'] ?? '');
$body = json_decode(file_get_contents('php://input'), true);
if ($_SERVER['REQUEST_METHOD'] !== 'PUT' || !hash_equals($expected, $actual) ||
    $body !== ['destination' => '0000000000', 'content' => 'synthetic HTTPS QA']) {
    http_response_code(400);
    echo '{"error":"unexpected_request"}';
    return;
}
http_response_code(201);
echo '{"tracking_id":"https-fixture-id"}';
PHP
    );
    exec('a2enmod ssl >/dev/null 2>&1 && apache2ctl graceful >/dev/null 2>&1', $output, $exit);
    if ($exit !== 0) exit(11);`);

  const rows = [];
  for (const [host, theme, bridge] of [['theme', 'carmilla-theme', false],
    ['plugin', 'twentytwentyfour', true], ['co-install', 'carmilla-theme', true]]) {
    php(`require_once ABSPATH . 'wp-admin/includes/plugin.php'; switch_theme('${theme}');
      ${bridge ? "if (is_wp_error(activate_plugin('carmilla-bridge/carmilla-bridge.php'))) exit(6);" :
        "deactivate_plugins('carmilla-bridge/carmilla-bridge.php');"}`);
    const result = JSON.parse(php(`
      define('WP_ACCESSIBLE_HOSTS', 'qa-sms.example.test');
      add_filter('http_request_host_is_external', static function($allowed, $host) {
        return $host === 'qa-sms.example.test' ? true : $allowed;
      }, 10, 2);
      add_filter('http_request_args', static function($args, $url) {
        if ($url === 'https://qa-sms.example.test/send.php') {
          $args['sslcertificates'] = '/run/manifest-fixture/sms.crt';
        }
        return $args;
      }, 10, 2);
      $settings = new \\Carmilla\\Core\\Settings\\MessageSettings();
      $option = \\Carmilla\\Core\\Settings\\MessageSettings::OPTION_NAME;
      $fake_key = 'qa-https-' . bin2hex(random_bytes(8));
      file_put_contents('/run/manifest-fixture/provider-key.sha256', hash('sha256', $fake_key));
      update_option($option, $settings->sanitize_settings([
        'sms_api_url' => 'https://qa-sms.example.test/send.php', 'sms_api_key' => $fake_key,
        'sms_method' => 'PUT', 'sms_success_code' => '201', 'sms_message_id_field' => 'tracking_id',
        'sms_auth_header' => 'X-Provider-Key', 'sms_auth_scheme' => '',
        'sms_recipient_field' => 'destination', 'sms_text_field' => 'content',
      ]));
      $send = ${bridge ? "['CB_SMS_HTTP_Adapter', 'send']" : "['\\Carmilla\\Core\\Messaging\\MessageSender', 'send_sms']"};
      $sent = call_user_func($send, '0000000000', 'synthetic HTTPS QA');
      $rejected = call_user_func($send, '0000000000', 'different synthetic body');
      echo wp_json_encode([
        'accepted' => is_array($sent) && ($sent['message_id'] ?? '') === 'https-fixture-id',
        'failedDeliveryReported' => is_wp_error($rejected) && $rejected->get_error_code() === 'sms_failed',
        'successErrorCode' => is_wp_error($sent) ? $sent->get_error_code() : null,
        'credentialRedacted' => strpos(wp_json_encode($sent), $fake_key) === false,
      ]);`));
    rows.push({ host, ...result });
  }
  console.log(JSON.stringify({ versions, transport: 'local HTTPS with fixture CA', rows }, null, 2));
  assert(rows.every(row => row.accepted && row.failedDeliveryReported && row.credentialRedacted));
}).catch(error => { console.error(error.stack); process.exitCode = 1; });
