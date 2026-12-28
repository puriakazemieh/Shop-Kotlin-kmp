const assert = require('node:assert/strict');
const { withWordPressFixture } = require('../P03-MANIFEST-CODE-029B/verify-live.cjs');

withWordPressFixture(async ({ php, versions }) => {
  const rows = [];
  const activate = (theme, bridge) => php(`require_once ABSPATH . 'wp-admin/includes/plugin.php';
    switch_theme('${theme}');
    ${bridge ? "if (is_wp_error(activate_plugin('carmilla-bridge/carmilla-bridge.php'))) exit(6);" :
      "deactivate_plugins('carmilla-bridge/carmilla-bridge.php');"}`);
  for (const [host, theme, bridge] of [['theme', 'carmilla-theme', false], ['plugin', 'twentytwentyfour', true],
    ['co-install', 'carmilla-theme', true]]) {
    activate(theme, bridge);
    const row = JSON.parse(php(`
      $settings_api = new \\Carmilla\\Core\\Settings\\MessageSettings();
      $option = \\Carmilla\\Core\\Settings\\MessageSettings::OPTION_NAME;
      $secret = 'qa-only-' . bin2hex(random_bytes(8));
      $mapped = $settings_api->sanitize_settings([
        'sms_api_url' => 'https://sms.example.test/send', 'sms_api_key' => $secret,
        'sms_method' => 'PUT', 'sms_success_code' => '201', 'sms_message_id_field' => 'tracking_id',
        'sms_auth_header' => 'X-Provider-Key', 'sms_auth_scheme' => '',
        'sms_recipient_field' => 'destination', 'sms_text_field' => 'content',
      ]);
      update_option($option, $mapped);
      $good = false;
      $intercept = static function($pre, $args, $url) use ($secret, &$good) {
        if ($url !== 'https://sms.example.test/send') return $pre;
        $good = $args['method'] === 'PUT' && ($args['headers']['X-Provider-Key'] ?? null) === $secret
          && !isset($args['headers']['Authorization']) && $args['redirection'] === 0
          && json_decode($args['body'], true) === ['destination' => '0000000000', 'content' => 'synthetic QA'];
        return ['response' => ['code' => 201], 'body' => '{"tracking_id":"fixture-id"}'];
      };
      add_filter('pre_http_request', $intercept, 100, 3);
      $send = ${bridge ? "['CB_SMS_HTTP_Adapter', 'send']" : "['\\Carmilla\\Core\\Messaging\\MessageSender', 'send_sms']"};
      $result = call_user_func($send, '0000000000', 'synthetic QA');
      remove_filter('pre_http_request', $intercept, 100);
      $redacted = $settings_api::get_redacted_settings();
      ob_start();
      if (method_exists($settings_api, 'render_sms_mapping_fields')) $settings_api::render_sms_mapping_fields($redacted);
      $form = ob_get_clean();
      $rejected = method_exists($settings_api, 'sms_mapping') ? $settings_api::sms_mapping([
        'sms_method' => 'TRACE', 'sms_auth_header' => 'Host',
        'sms_recipient_field' => 'same', 'sms_text_field' => 'same',
      ]) : [];
      echo wp_json_encode([
        'requestMapped' => $good,
        'messageIdMapped' => is_array($result) && ($result['message_id'] ?? '') === 'fixture-id',
        'settingsSafe' => !isset($redacted['sms_api_key']) && strpos(wp_json_encode($redacted), $secret) === false,
        'credentialSafe' => strpos(wp_json_encode($result), $secret) === false,
        'formMappingVisible' => strpos($form, 'value="X-Provider-Key"') !== false && strpos($form, $secret) === false,
        'invalidMappingDefaults' => ($rejected['sms_method'] ?? null) === 'POST' && ($rejected['sms_auth_header'] ?? null) === 'Authorization'
          && ($rejected['sms_recipient_field'] ?? null) === 'recipient' && ($rejected['sms_text_field'] ?? null) === 'text',
      ]);`));
    rows.push({ host, ...row });
  }
  console.log(JSON.stringify({ versions, rows }, null, 2));
  assert(rows.every(row => row.requestMapped && row.messageIdMapped && row.settingsSafe && row.credentialSafe &&
    row.formMappingVisible && row.invalidMappingDefaults));
}).catch(error => { console.error(error.stack); process.exitCode = 1; });
