const assert = require('node:assert/strict');
const { spawnSync } = require('node:child_process');
const { randomUUID } = require('node:crypto');
const path = require('node:path');
const { setTimeout: sleep } = require('node:timers/promises');

const root = path.resolve(__dirname, '../../..');
const network = 'carmilla-p03-022-' + randomUUID().slice(0, 8);
const database = network + '-db';
const wordpress = network + '-wp';
const password = randomUUID();

function docker(args, input, cleanup = false) {
  const result = spawnSync('docker', args, { input, encoding: 'utf8', timeout: 120_000 });
  if (!cleanup && result.status !== 0) {
    throw new Error(`Docker ${args[0]} failed: ${result.stderr.trim()}`);
  }
  return result.stdout.trim();
}

function wp(code) {
  return docker(['exec', '-i', wordpress, 'php'], '<?php\nrequire "/var/www/html/wp-load.php";\n' + code);
}

function migrationState() {
  return JSON.parse(wp(`
    echo wp_json_encode([
      'legacyShop' => get_theme_mod('carmilla_enable_shop', null),
      'legacyBlog' => get_theme_mod('carmilla_enable_blog', null),
      'marker' => (int) get_option('cb_legacy_migration_version', 0),
      'canonical' => get_option('cb_manifest_features', null),
    ]);
  `));
}

async function run() {
  docker(['network', 'create', network]);
  try {
    docker(['run', '-d', '--pull', 'never', '--name', database, '--network', network,
      '--tmpfs', '/var/lib/mysql', '-e', `MARIADB_ROOT_PASSWORD=${password}`, '-e', 'MARIADB_DATABASE=qa',
      '-e', 'MARIADB_USER=qa', '-e', `MARIADB_PASSWORD=${password}`, 'mariadb:10.6']);
    docker(['run', '-d', '--pull', 'never', '--name', wordpress, '--network', network,
      '--tmpfs', '/var/www/html', '-p', '127.0.0.1::80',
      '--mount', `type=bind,source=${root},target=/source,readonly`,
      '-e', `WORDPRESS_DB_HOST=${database}`, '-e', 'WORDPRESS_DB_NAME=qa', '-e', 'WORDPRESS_DB_USER=qa',
      '-e', `WORDPRESS_DB_PASSWORD=${password}`,
      '-e', "WORDPRESS_CONFIG_EXTRA=define('WP_HTTP_BLOCK_EXTERNAL', true); define('DISABLE_WP_CRON', true);",
      'wordpress:6.4.3-php8.1-apache']);
    const address = docker(['port', wordpress, '80/tcp']);
    assert.match(address, /^127\.0\.0\.1:\d+$/);
    const origin = 'http://' + address;
    const installUrl = origin + '/wp-admin/install.php';
    let ready = false;
    for (let attempt = 0; attempt < 45 && !ready; attempt++) {
      const response = await fetch(installUrl, { redirect: 'manual' }).catch(() => null);
      ready = response?.ok && (await response.text()).includes('weblog_title');
      if (!ready) await sleep(1500);
    }
    assert.ok(ready, 'WordPress installation form did not open');
    const installation = await fetch(installUrl + '?step=2', {
      method: 'POST',
      body: new URLSearchParams({
        weblog_title: 'Phase 03 migration QA', user_name: 'qa_migration',
        admin_password: password, admin_password2: password, admin_email: 'qa@example.test', pw_weak: '1',
      }),
    });
    assert.equal(installation.status, 200);
    docker(['exec', wordpress, 'sh', '-ec', `
      plugin=wp-content/plugins/carmilla-bridge
      cp -a /source/wordpress/carmilla-bridge "$plugin"
      mkdir -p "$plugin/packages"
      cp -a /source/wordpress/packages/carmilla-core "$plugin/packages/"
    `]);
    wp(`set_theme_mod('carmilla_enable_shop', false); set_theme_mod('carmilla_enable_blog', true);`);
    const before = migrationState();
    assert.deepEqual(before, { legacyShop: false, legacyBlog: true, marker: 0, canonical: null });
    wp(`
      require_once ABSPATH . 'wp-admin/includes/plugin.php';
      $result = activate_plugin('carmilla-bridge/carmilla-bridge.php');
      if (is_wp_error($result)) { fwrite(STDERR, $result->get_error_code()); exit(1); }
    `);
    const response = await fetch(origin + '/?rest_route=/carmilla/v1/client-manifest');
    assert.equal(response.status, 200);
    const manifest = await response.json();
    assert.equal(manifest.schemaVersion, 1);
    const afterActivationAndHttp = migrationState();
    const automaticMigrationPassed = afterActivationAndHttp.marker === 1 &&
      afterActivationAndHttp.canonical?.['commerce.core'] === false &&
      afterActivationAndHttp.canonical?.['content.blog'] === true;
    const manualRun = JSON.parse(wp(`
      require_once WP_PLUGIN_DIR . '/carmilla-bridge/includes/class-cb-legacy-migration.php';
      echo wp_json_encode(CB_Legacy_Migration::run());
    `));
    const afterExplicitRun = migrationState();
    const repeatedRun = JSON.parse(wp(`
      require_once WP_PLUGIN_DIR . '/carmilla-bridge/includes/class-cb-legacy-migration.php';
      echo wp_json_encode(CB_Legacy_Migration::run());
    `));
    assert.equal(afterExplicitRun.marker, 1);
    assert.deepEqual(afterExplicitRun.canonical, { 'commerce.core': false, 'content.blog': true });
    assert.equal(repeatedRun.status, 'already_migrated');
    const hasIntegrity = Object.hasOwn(manifest, 'integrity');
    console.log(JSON.stringify({
      wordpress: '6.4.3',
      hostMode: manifest.hostMode,
      manifestHttpStatus: response.status,
      manifestHasIntegrity: hasIntegrity,
      before, afterActivationAndHttp, automaticMigrationPassed, manualRun, afterExplicitRun, repeatedRun,
    }, null, 2));
    if (!automaticMigrationPassed || !hasIntegrity) process.exitCode = 1;
  } finally {
    docker(['rm', '-f', '-v', wordpress, database], undefined, true);
    docker(['network', 'rm', network], undefined, true);
  }
}

run().catch(error => {
  console.error(error.message);
  process.exitCode = 1;
});
