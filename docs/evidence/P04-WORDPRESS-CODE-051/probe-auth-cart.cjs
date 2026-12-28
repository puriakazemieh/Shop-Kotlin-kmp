const assert = require('node:assert/strict');
const { withWordPressFixture } = require('../P03-MANIFEST-CODE-029B/verify-live.cjs');

withWordPressFixture(async ({ origin, versions, php, setFeatures }) => {
  const localhost = new URL(origin);
  localhost.hostname = 'localhost';
  const browserOrigin = localhost.origin;
  php(`update_option('home', '${browserOrigin}'); update_option('siteurl', '${browserOrigin}');
    $claims = get_option('carmilla_license_claims');
    $claims['site_url'] = '${browserOrigin}';
    update_option('carmilla_license_claims', $claims);
    wp_mkdir_p(WPMU_PLUGIN_DIR);
    file_put_contents(WPMU_PLUGIN_DIR . '/qa051-web-session.php', <<<'PHP'
<?php
define('CB_WEB_SESSION_ENABLED', true);
define('CB_WEB_SESSION_ENVIRONMENT', 'local');
define('CB_WEB_SESSION_LOCAL_QA', true);
define('CB_WEB_SESSION_TRUSTED_INGRESS', true);
define('CB_WEB_SESSION_SITE_URL', '${browserOrigin}');
define('CB_WEB_SESSION_ALLOWED_ORIGINS', ['${browserOrigin}']);
define('CB_WEB_SESSION_LOCAL_QA_CLIENT_IPS', ['127.0.0.1']);
define('CB_WEB_SESSION_SECRET_HEX', hash('sha256', AUTH_KEY . "\\0qa051-fixture"));
PHP
    );
    require_once WP_PLUGIN_DIR . '/carmilla-bridge/includes/class-cb-web-session-migration.php';
    $db = new mysqli('127.0.0.1', DB_USER, DB_PASSWORD, DB_NAME, 3306);
    (new CB_Web_Session_Migration($db, $GLOBALS['wpdb']->prefix))->ensure_v1();
    $db->close();`);
  const rows = [];
  for (const [host, theme, active] of [['theme', 'carmilla-theme', false],
    ['plugin', 'twentytwentyfour', true], ['co-install', 'carmilla-theme', true]]) {
    php(`require_once ABSPATH . 'wp-admin/includes/plugin.php'; switch_theme('${theme}');
      ${active ? "if (is_wp_error(activate_plugin('carmilla-bridge/carmilla-bridge.php'))) exit(6);" :
        "deactivate_plugins('carmilla-bridge/carmilla-bridge.php');"}`);
    setFeatures(true);
    const base = browserOrigin + '/wp-json/carmilla/v1/';
    assert.equal((await (await fetch(base + 'client-manifest')).json()).hostMode, host);
    const index = await fetch(base);
    assert.equal(index.status, 200);
    const available = (await index.json()).routes;
    const required = ['api/auth/login', 'api/auth/web/login', 'api/auth/web/logout', 'api/cart/items'];
    const routes = Object.fromEntries(required.map(route => [route, Boolean(available['/carmilla/v1/' + route])]));
    const unauthenticated = await fetch(base + 'api/cart/items', {
      method: 'POST', headers: { 'Content-Type': 'application/json' }, body: '{}',
    });
    const code = (await unauthenticated.json()).code;
    assert.equal(routes['api/auth/login'], true);
    assert.equal(routes['api/cart/items'], true);
    assert.equal(unauthenticated.status, 401);
    rows.push({ host, routes, anonymousCartWrite: { status: unauthenticated.status, code } });
  }
  console.log(JSON.stringify({ versions, browserSessionEnabled: true, rows }, null, 2));
  assert(rows.slice(1).every(row => row.routes['api/auth/web/login'] && row.routes['api/auth/web/logout']),
    'Bridge control did not register browser session routes');
  if (rows.some(row => !row.routes['api/auth/web/login'] || !row.routes['api/auth/web/logout'])) process.exitCode = 1;
}, { loopbackDatabase: true }).catch(error => { console.error(error.stack); process.exitCode = 1; });
