const assert = require('node:assert/strict');
const { withWordPressFixture } = require('../P03-MANIFEST-CODE-029B/verify-live.cjs');

withWordPressFixture(async ({ origin, versions, php }) => {
  const rows = [];
  for (const [host, theme, active] of [['theme', 'carmilla-theme', false],
    ['plugin', 'twentytwentyfour', true], ['co-install', 'carmilla-theme', true]]) {
    php(`require_once ABSPATH . 'wp-admin/includes/plugin.php'; switch_theme('${theme}');
      ${active ? "if (is_wp_error(activate_plugin('carmilla-bridge/carmilla-bridge.php'))) exit(6);" :
        "deactivate_plugins('carmilla-bridge/carmilla-bridge.php');"}`);
    assert.equal((await (await fetch(origin + '/wp-json/carmilla/v1/client-manifest')).json()).hostMode, host);
    const row = JSON.parse(php(`global $wpdb;
      $queue = class_exists('CB_Message_Queue');
      $result = ['schedulerAvailable' => function_exists('as_enqueue_async_action'), 'queueAvailable' => $queue];
      if ($queue) {
        $to = '${host}-disposable@example.test';
        $body = 'synthetic-queue-payload-${host}';
        $id = CB_Message_Queue::queue_email($to, 'synthetic subject', $body);
        if (!is_numeric($id) || (int) $id < 1) exit(3);
        $args = $wpdb->get_var($wpdb->prepare('SELECT args FROM %i WHERE action_id = %d', $wpdb->prefix . 'actionscheduler_actions', $id));
        $next = CB_Message_Queue::queue_email($to, 'synthetic subject', $body);
        $result += [ 'bodyStoredInArgs' => strpos((string) $args, $body) !== false,
          'recipientStoredInArgs' => strpos((string) $args, $to) !== false,
          'pendingDuplicateRejected' => is_wp_error($next) && $next->get_error_code() === 'duplicate' ];
      }
      echo wp_json_encode($result);`));
    assert.equal(row.schedulerAvailable, true);
    rows.push({ host, ...row });
  }
  console.log(JSON.stringify({ versions, rows }, null, 2));
  if (rows.some(row => !row.queueAvailable || row.bodyStoredInArgs || row.recipientStoredInArgs)) process.exitCode = 1;
}).catch(error => { console.error(error.stack); process.exitCode = 1; });
