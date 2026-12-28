const assert = require('node:assert/strict');
const { spawnSync } = require('node:child_process');
const { createHash, randomUUID } = require('node:crypto');
const { readFileSync } = require('node:fs');
const path = require('node:path');
const { setTimeout: sleep } = require('node:timers/promises');

const root = path.resolve(__dirname, '../../..');
const directory = path.resolve(process.argv[2] || '.artifacts/P03-MIGRATION-CODE-028');
const bridgeZip = path.join(directory, 'packed-bridge.zip');
const themeZip = path.join(directory, 'packed-theme.zip');
const wooZip = path.resolve(process.argv[3] || '.artifacts/P03-QA-MANUAL-027/woocommerce.8.9.3.zip');
const baseline = 'fb2da349';
const bootFile = 'wordpress/carmilla-bridge/includes/class-cb-standalone-boot.php';
const bootInWordPress = 'wp-content/plugins/carmilla-bridge/includes/class-cb-standalone-boot.php';
const runName = 'carmilla-p03-028-' + randomUUID().slice(0, 8);
const database = runName + '-db';
const wordpress = runName + '-wp';
const password = randomUUID();
const pluginFile = 'carmilla-bridge/carmilla-bridge.php';

function command(executable, args, input, cleanup = false) {
  const result = spawnSync(executable, args, { cwd: root, input, encoding: 'utf8', timeout: 120_000 });
  if (!cleanup && result.status !== 0) {
    throw new Error(`${executable} ${args[0]} failed: ${result.error?.message || result.stderr?.trim()}`);
  }
  return result.stdout?.trim();
}

function docker(args, input, cleanup = false) {
  return command('docker', args, input, cleanup);
}

function wp(code, shortInit = false) {
  const prefix = shortInit ? "define('SHORTINIT', true);\n" : '';
  return docker(['exec', '-i', wordpress, 'php'], '<?php\n' + prefix + 'require "/var/www/html/wp-load.php";\n' + code);
}

function data() {
  // Read options without loading plugins so the observation cannot trigger migration.
  return JSON.parse(wp(`
    $mods = get_option('theme_mods_' . get_option('stylesheet'), []);
    echo json_encode([
      'legacyShop' => $mods['carmilla_enable_shop'] ?? null,
      'legacyBlog' => $mods['carmilla_enable_blog'] ?? null,
      'marker' => (int) get_option('cb_legacy_migration_version', 0),
      'canonical' => get_option('cb_manifest_features', null),
      'active' => in_array('${pluginFile}', get_option('active_plugins', []), true),
      'activatedAt' => get_option('carmilla_activated_at', null),
    ]);
  `, true));
}

function activate() {
  wp(`
    require_once ABSPATH . 'wp-admin/includes/plugin.php';
    $result = activate_plugin('${pluginFile}');
    if (is_wp_error($result)) { fwrite(STDERR, $result->get_error_code()); exit(1); }
  `);
}

function resetFixture(shop, blog, canonical = null, useCarmillaTheme = false) {
  wp(`
    require_once ABSPATH . 'wp-admin/includes/plugin.php';
    deactivate_plugins('${pluginFile}');
    switch_theme('${useCarmillaTheme ? 'carmilla-theme' : 'twentytwentyfour'}');
    delete_option('cb_legacy_migration_version');
    delete_option('cb_manifest_features');
    set_theme_mod('carmilla_enable_shop', ${shop});
    set_theme_mod('carmilla_enable_blog', ${blog});
    ${canonical ? `update_option('cb_manifest_features', json_decode('${JSON.stringify(canonical)}', true), false);` : ''}
  `);
}

async function manifest(origin, mode, commerce) {
  const response = await fetch(origin + '/?rest_route=/carmilla/v1/client-manifest');
  assert.equal(response.status, 200);
  const payload = await response.json();
  assert.equal(payload.hostMode, mode);
  assert.equal(payload.schemaVersion, 1);
  if (commerce !== undefined) {
    assert.equal(payload.features['commerce.core'], commerce, mode + ' Manifest commerce.core');
  }
  return { status: response.status, hostMode: payload.hostMode,
    commerce: payload.features['commerce.core'], blog: payload.features['content.blog'] };
}

async function provision(origin) {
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
      weblog_title: 'Bridge migration QA', user_name: 'qa_migration', admin_password: password,
      admin_password2: password, admin_email: 'qa@example.test', pw_weak: '1',
    }),
  });
  assert.equal(installation.status, 200);
  docker(['cp', bridgeZip, wordpress + ':/tmp/bridge.zip']);
  docker(['cp', themeZip, wordpress + ':/tmp/theme.zip']);
  docker(['cp', wooZip, wordpress + ':/tmp/woocommerce.zip']);
  wp(`
    require_once ABSPATH . 'wp-admin/includes/file.php';
    if (!WP_Filesystem(false, WP_CONTENT_DIR, true)) exit(2);
    foreach (['/tmp/bridge.zip' => WP_PLUGIN_DIR, '/tmp/theme.zip' => get_theme_root(),
      '/tmp/woocommerce.zip' => WP_PLUGIN_DIR] as $zip => $target) {
      $result = unzip_file($zip, $target);
      if (is_wp_error($result)) { fwrite(STDERR, $result->get_error_code()); exit(3); }
    }
    require_once ABSPATH . 'wp-admin/includes/plugin.php';
    $result = activate_plugin('woocommerce/woocommerce.php');
    if (is_wp_error($result)) { fwrite(STDERR, $result->get_error_code()); exit(4); }
    update_option('woocommerce_allow_tracking', 'no');
    update_option('carmilla_license_claims', [
      'site_url' => home_url(), 'status' => 'active', 'expires_at' => gmdate('c', time() + 86400),
      'skus' => ['sku_theme_base', 'sku_plugin_base', 'sku_commerce'],
    ]);
  `);
  return JSON.parse(wp(`
    global $wpdb;
    echo wp_json_encode(['wordpress' => get_bloginfo('version'), 'php' => PHP_VERSION, 'woocommerce' => WC_VERSION,
      'database' => $wpdb->get_var('SELECT VERSION()')]);
  `));
}

async function run() {
  const hashes = { bridge: createHash('sha256').update(readFileSync(bridgeZip)).digest('hex'),
    theme: createHash('sha256').update(readFileSync(themeZip)).digest('hex') };
  docker(['network', 'create', runName]);
  try {
    docker(['run', '-d', '--pull', 'never', '--name', database, '--network', runName,
      '--tmpfs', '/var/lib/mysql', '-e', `MARIADB_ROOT_PASSWORD=${password}`, '-e', 'MARIADB_DATABASE=qa',
      '-e', 'MARIADB_USER=qa', '-e', `MARIADB_PASSWORD=${password}`, 'mariadb:10.6']);
    docker(['run', '-d', '--pull', 'never', '--name', wordpress, '--network', runName,
      '--tmpfs', '/var/www/html', '-p', '127.0.0.1::80',
      '-e', `WORDPRESS_DB_HOST=${database}`, '-e', 'WORDPRESS_DB_NAME=qa', '-e', 'WORDPRESS_DB_USER=qa',
      '-e', `WORDPRESS_DB_PASSWORD=${password}`,
      '-e', "WORDPRESS_CONFIG_EXTRA=define('WP_HTTP_BLOCK_EXTERNAL', true); define('DISABLE_WP_CRON', true);",
      'wordpress:6.4.3-php8.1-apache', 'sh', '-ec',
      "printf 'opcache.enable=0\\n' > /usr/local/etc/php/conf.d/zz-qa-opcache.ini; exec docker-entrypoint.sh apache2-foreground"]);
    const address = docker(['port', wordpress, '80/tcp']);
    assert.match(address, /^127\.0\.0\.1:\d+$/);
    const origin = 'http://' + address;
    const versions = await provision(origin);

    resetFixture(false, true);
    const beforeActivation = data();
    assert.equal(beforeActivation.marker, 0);
    assert.equal(beforeActivation.canonical, null);
    activate();
    const faultFile = 'wp-content/mu-plugins/qa-migration-write-failure.php';
    docker(['exec', wordpress, 'mkdir', '-p', 'wp-content/mu-plugins']);
    docker(['exec', '-i', wordpress, 'sh', '-ec', `cat > "${faultFile}"`], `<?php
      add_filter('pre_update_option_cb_manifest_features', static function ($value, $old) {
        return $old;
      }, 10, 2);
    `);
    await manifest(origin, 'plugin');
    const afterWriteFailure = data();
    assert.equal(afterWriteFailure.marker, 0);
    assert.equal(afterWriteFailure.canonical, null);
    docker(['exec', wordpress, 'rm', '-f', faultFile]);
    const firstHttp = await Promise.all([manifest(origin, 'plugin'), manifest(origin, 'plugin')]);
    const afterActivation = data();
    assert.deepEqual(afterActivation.canonical, { 'commerce.core': false, 'content.blog': true });
    assert.equal(afterActivation.marker, 1);
    assert.equal(afterActivation.legacyShop, false);
    assert.equal(afterActivation.legacyBlog, true);
    assert.deepEqual(firstHttp.map(result => result.commerce), [false, false],
      'Concurrent initial Manifest responses must include the migrated setting');
    await manifest(origin, 'plugin', false);
    assert.deepEqual(data(), afterActivation);

    const canonical = { 'content.blog': false, 'commerce.core': true, 'academy.core': false };
    resetFixture(false, true, canonical);
    const beforePreservation = data();
    activate();
    const preservedHttp = await manifest(origin, 'plugin', true);
    const afterPreservation = data();
    assert.deepEqual(afterPreservation.canonical, canonical);
    assert.equal(afterPreservation.marker, 1);

    resetFixture(true, false, null, true);
    const themeOnlyHttp = await manifest(origin, 'theme');
    assert.equal(data().marker, 0);
    docker(['exec', wordpress, 'cp', bootInWordPress, '/tmp/current-boot.php']);
    const previousBoot = command('git', ['show', baseline + ':' + bootFile]);
    docker(['exec', '-i', wordpress, 'sh', '-ec', `cat > "${bootInWordPress}"`], previousBoot + '\n');
    activate();
    await manifest(origin, 'co-install');
    const beforeUpgrade = data();
    assert.equal(beforeUpgrade.marker, 0);
    assert.equal(beforeUpgrade.canonical, null);
    assert.equal(beforeUpgrade.active, true);
    docker(['exec', wordpress, 'cp', '/tmp/current-boot.php', bootInWordPress]);
    const upgradedHttp = await manifest(origin, 'co-install', true);
    const afterUpgrade = data();
    assert.deepEqual(afterUpgrade.canonical, { 'commerce.core': true, 'content.blog': false });
    assert.equal(afterUpgrade.marker, 1);
    assert.equal(afterUpgrade.active, true);
    assert.equal(afterUpgrade.activatedAt, beforeUpgrade.activatedAt);
    assert.equal(afterUpgrade.legacyShop, true);
    assert.equal(afterUpgrade.legacyBlog, false);
    await manifest(origin, 'co-install', true);
    assert.deepEqual(data(), afterUpgrade);

    console.log(JSON.stringify({ baseline, versions, hashes, beforeActivation, afterWriteFailure,
      firstHttp, afterActivation,
      beforePreservation, preservedHttp, afterPreservation, themeOnlyHttp, beforeUpgrade, upgradedHttp,
      afterUpgrade, passed: ['write retry', 'activation', 'canonical preservation', 'co-install upgrade'] }, null, 2));
  } finally {
    docker(['rm', '-f', '-v', wordpress, database], undefined, true);
    docker(['network', 'rm', runName], undefined, true);
  }
}

run().catch(error => {
  console.error(error.stack || error.message);
  process.exitCode = 1;
});
