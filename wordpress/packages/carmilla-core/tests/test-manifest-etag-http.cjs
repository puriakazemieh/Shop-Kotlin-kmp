// Live HTTP regression for P03-WPPLUGIN-CODE-009. Run with Node.js and Docker.
const { spawnSync } = require('node:child_process');
const { randomUUID } = require('node:crypto');
const { resolve } = require('node:path');
const { setTimeout: sleep } = require('node:timers/promises');

const root = resolve(__dirname, '../../../..');
const network = 'carmilla-etag-' + randomUUID().slice(0, 8);
const database = network + '-db';
const wordpress = network + '-wp';
const wordpressImage = 'wordpress:6.4.3-php8.1-apache';
const databaseImage = 'mariadb:10.6';
const password = randomUUID();
const adminPassword = randomUUID();
const api = 'http://localhost/wp-json/carmilla/v1';
const results = [];

function docker(args, input, allowFailure = false) {
  const result = spawnSync('docker', args, { input, encoding: 'utf8', timeout: 90_000 });
  if (result.status !== 0 && !allowFailure) {
    throw new Error(`Docker ${args[0]} failed (exit ${result.status ?? 'timeout'}).`);
  }
  return result;
}

function wp(code) {
  return docker(['exec', '-i', wordpress, 'php'], `<?php
require '/var/www/html/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/plugin.php';
${code}
`).stdout.trim();
}

function request(path, etag) {
  const args = ['exec', wordpress, 'curl', '-sS', '-i', '--max-time', '15'];
  if (etag) args.push('-H', `If-None-Match: ${etag}`);
  const response = docker([...args, api + path]).stdout.replace(/\r\n/g, '\n');
  const separator = response.indexOf('\n\n');
  if (separator < 0) throw new Error('HTTP response had no headers.');
  const [statusLine, ...headers] = response.slice(0, separator).split('\n');
  const field = name => headers.find(line => line.toLowerCase().startsWith(name + ':'))?.split(':').slice(1).join(':').trim();
  return {
    status: Number(statusLine.split(' ')[1]),
    etag: field('etag'),
    cacheControl: field('cache-control'),
    body: response.slice(separator + 2)
  };
}

function check(mode, name, passed, detail) {
  results.push({ mode, name, passed: Boolean(passed), ...(detail ? { detail } : {}) });
}

async function verifyMode(mode) {
  wp(`
switch_theme(${mode === 'plugin' ? "'twentytwentyfour'" : "'carmilla-theme'"});
if (${mode === 'theme' ? 'true' : 'false'}) {
    deactivate_plugins('carmilla-bridge/carmilla-bridge.php');
} else {
    $result = activate_plugin('carmilla-bridge/carmilla-bridge.php');
    if (is_wp_error($result)) { exit(2); }
}
update_option('carmilla_license_claims', [
    'site_url' => home_url(), 'status' => 'active',
    'expires_at' => gmdate('c', time() + 86400),
    'skus' => ['sku_theme_base', 'sku_plugin_base', 'sku_academy'],
]);
update_option('cb_manifest_features', ['academy.core' => true]);
update_option('cb_manifest_version', '2026.12.28.1');
update_option('cb_manifest_min_client', '1.2.3');
`);

  // Keep the short revalidation probe clear of the scheduled hourly renewal.
  const millisecondsToRenewal = 3_600_000 - Date.now() % 3_600_000;
  if (millisecondsToRenewal < 12_000) await sleep(millisecondsToRenewal + 1_000);

  const initial = request('/client-manifest');
  const payload = JSON.parse(initial.body);
  check(mode, '200 + ETag', initial.status === 200 && /^"[^"]+"$/.test(initial.etag));
  check(mode, 'canonical public manifest', payload.schemaVersion === 1 &&
    payload.backendProfile === 'WORDPRESS' && payload.hostMode === mode &&
    payload.providerMetadata.mode === mode && payload.tenantId &&
    payload.manifestVersion === '2026.12.28.1' && payload.minimumAppVersion === '1.2.3');
  const issued = Date.parse(payload.issuedAt);
  const expires = Date.parse(payload.expiresAt);
  check(mode, 'valid bounded timestamps', issued <= Date.now() &&
    expires > Date.now() && expires - issued === 86_400_000);
  check(mode, 'no credential fields', !/"[^"]*(?:secret|password|merchant|token|credential|api[_-]?key)[^"]*"\s*:/i.test(initial.body));
  check(mode, 'academy initially available', payload.features['academy.core'] === true);

  await sleep(2_200);
  const unchanged = request('/client-manifest', initial.etag);
  check(mode, 'delayed 304 with matching ETag and empty body',
    unchanged.status === 304 && initial.etag === unchanged.etag && unchanged.body.length === 0,
    { status: unchanged.status, sameETag: initial.etag === unchanged.etag, bytes: Buffer.byteLength(unchanged.body) });
  check(mode, 'mandatory revalidation on both responses',
    initial.cacheControl?.includes('must-revalidate') && unchanged.cacheControl === initial.cacheControl);
  const fresh = request('/client-manifest');
  check(mode, 'unchanged representation on a fresh GET',
    fresh.status === 200 && fresh.etag === initial.etag && fresh.body === initial.body);

  wp("update_option('cb_manifest_features', ['academy.core' => false]);");
  const updated = request('/client-manifest', initial.etag);
  const changed = JSON.parse(updated.body);
  check(mode, 'feature change returns 200 and a new ETag',
    updated.status === 200 && updated.etag && updated.etag !== initial.etag &&
    changed.manifestVersion === payload.manifestVersion && changed.features['academy.core'] === false,
    { status: updated.status, changedETag: updated.etag !== initial.etag });
  const gated = request('/api/courses');
  check(mode, 'disabled feature is rejected by HTTP', gated.status === 403 &&
    JSON.parse(gated.body).code === 'FEATURE_DISABLED', { status: gated.status });
  const revalidated = request('/client-manifest', updated.etag);
  check(mode, 'new ETag revalidates to 304', revalidated.status === 304 && revalidated.etag === updated.etag);
}

async function run() {
  docker(['network', 'create', '--internal', network]);
  try {
    docker(['run', '-d', '--pull', 'never', '--name', database, '--network', network,
      '--tmpfs', '/var/lib/mysql', '-e', `MARIADB_ROOT_PASSWORD=${password}`, '-e', 'MARIADB_DATABASE=audit',
      '-e', 'MARIADB_USER=audit', '-e', `MARIADB_PASSWORD=${password}`, databaseImage]);
    docker(['run', '-d', '--pull', 'never', '--name', wordpress, '--network', network,
      '--tmpfs', '/var/www/html', '--mount', `type=bind,source=${root},target=/source,readonly`,
      '-e', `WORDPRESS_DB_HOST=${database}`, '-e', 'WORDPRESS_DB_NAME=audit', '-e', 'WORDPRESS_DB_USER=audit',
      '-e', `WORDPRESS_DB_PASSWORD=${password}`, '-e', "WORDPRESS_CONFIG_EXTRA=define('WP_HTTP_BLOCK_EXTERNAL', true);",
      wordpressImage]);

    let ready = false;
    for (let attempt = 0; attempt < 45 && !ready; attempt++) {
      ready = docker(['exec', wordpress, 'curl', '-fsS', '--max-time', '3', '-o', '/dev/null',
        'http://localhost/wp-admin/install.php'], undefined, true).status === 0;
      if (!ready) await sleep(2_000);
    }
    if (!ready) throw new Error('Disposable WordPress did not become ready.');

    docker(['exec', wordpress, 'curl', '-fsS', '-o', '/dev/null',
      '--data-urlencode', 'weblog_title=Carmilla ETag QA', '--data-urlencode', 'user_name=qa_admin',
      '--data-urlencode', `admin_password=${adminPassword}`, '--data-urlencode', `admin_password2=${adminPassword}`,
      '--data-urlencode', 'admin_email=qa@example.test', '--data-urlencode', 'pw_weak=1',
      'http://localhost/wp-admin/install.php?step=2']);

    docker(['exec', wordpress, 'sh', '-ec', `
cp -a /source/wordpress/carmilla-theme wp-content/themes/
cp -a /source/wordpress/carmilla-bridge wp-content/plugins/
for product in wp-content/themes/carmilla-theme wp-content/plugins/carmilla-bridge; do
    mkdir -p "$product/packages"
    cp -a /source/wordpress/packages/carmilla-core "$product/packages/"
done
a2enmod rewrite >/dev/null
apache2ctl graceful >/dev/null
`]);
    wp(`
global $wp_rewrite;
$wp_rewrite->set_permalink_structure('/%postname%/');
flush_rewrite_rules(false);
file_put_contents(ABSPATH . '.htaccess', $wp_rewrite->mod_rewrite_rules());
`);

    for (const mode of ['theme', 'plugin', 'co-install']) await verifyMode(mode);
    const passed = results.filter(test => test.passed).length;
    console.log(JSON.stringify({ wordpressImage, databaseImage, passed, failed: results.length - passed, results }, null, 2));
    process.exitCode = passed === results.length ? 0 : 1;
  } finally {
    docker(['rm', '-f', '-v', wordpress, database], undefined, true);
    docker(['network', 'rm', network], undefined, true);
  }
}

run().catch(error => {
  console.error(error.message);
  process.exitCode = 1;
});
