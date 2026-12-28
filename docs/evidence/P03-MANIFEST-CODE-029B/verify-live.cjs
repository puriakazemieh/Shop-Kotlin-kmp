const assert = require('node:assert/strict');
const { spawnSync } = require('node:child_process');
const { createHash, createPublicKey, randomUUID, verify } = require('node:crypto');
const { readFileSync } = require('node:fs');
const path = require('node:path');
const { setTimeout: sleep } = require('node:timers/promises');

const packages = path.resolve(process.argv[2] || '.artifacts/P03-MANIFEST-CODE-029B');
const baseline = process.argv.includes('--baseline');
const archive = name => path.join(packages, name);
const network = 'carmilla-029b-' + randomUUID().slice(0, 8);
const db = network + '-db';
const wp = network + '-wp';
const password = randomUUID();
const tenant = 'fixture-wp-029b';
const route = '/wp-json/carmilla/v1/client-manifest';
const lockbox = '/run/manifest-fixture';
const rows = [];
const examples = {};
let origin;

function docker(args, input, cleanup = false) {
  const result = spawnSync('docker', args, { input, encoding: 'utf8', timeout: 120_000 });
  if (!cleanup && result.status !== 0) {
    throw new Error(`Docker ${args[0]} failed: ${result.error?.message || result.stderr?.trim()}`);
  }
  return result.stdout?.trim();
}

function php(code) {
  return docker(['exec', '-i', wp, 'php'], '<?php\nrequire "/var/www/html/wp-load.php";\n' + code);
}

async function provision({ loopbackDatabase = false } = {}) {
  docker(['run', '-d', '--pull', 'never', '--name', db, '--network', network, '--tmpfs', '/var/lib/mysql',
    ...(loopbackDatabase ? ['-p', '127.0.0.1::80'] : []),
    '-e', `MARIADB_ROOT_PASSWORD=${password}`, '-e', 'MARIADB_DATABASE=qa', '-e', 'MARIADB_USER=qa',
    '-e', `MARIADB_PASSWORD=${password}`, 'mariadb:10.6']);
  docker(['run', '-d', '--pull', 'never', '--name', wp, '--network', loopbackDatabase ? `container:${db}` : network, '--tmpfs', '/var/www/html',
    '--tmpfs', lockbox, ...(loopbackDatabase ? [] : ['-p', '127.0.0.1::80']),
    '-e', `WORDPRESS_DB_HOST=${loopbackDatabase ? '127.0.0.1:3306' : db}`, '-e', 'WORDPRESS_DB_NAME=qa',
    '-e', 'WORDPRESS_DB_USER=qa', '-e', `WORDPRESS_DB_PASSWORD=${password}`,
    '-e', `WORDPRESS_CONFIG_EXTRA=define('WP_HTTP_BLOCK_EXTERNAL', true); define('DISABLE_WP_CRON', true); if (is_file('${lockbox}/config.php')) { require '${lockbox}/config.php'; }`,
    'wordpress:6.4.3-php8.1-apache']);
  const address = docker(['port', loopbackDatabase ? db : wp, '80/tcp']);
  assert.match(address, /^127\.0\.0\.1:\d+$/);
  origin = 'http://' + address;
  const installUrl = origin + '/wp-admin/install.php';
  let ready = false;
  for (let attempt = 0; attempt < 45 && !ready; attempt++) {
    const response = await fetch(installUrl, { redirect: 'manual' }).catch(() => null);
    ready = response?.ok && (await response.text()).includes('weblog_title');
    if (!ready) await sleep(1500);
  }
  assert.ok(ready, 'Fixture WordPress was not ready');
  const adminPassword = randomUUID();
  const installation = await fetch(installUrl + '?step=2', {
    method: 'POST',
    body: new URLSearchParams({
      weblog_title: 'Manifest signing QA', user_name: 'qa_signing', admin_password: adminPassword,
      admin_password2: adminPassword, admin_email: 'qa@example.test', pw_weak: '1',
    }),
  });
  assert.equal(installation.status, 200);
  for (const [file, name] of [[archive('packed-bridge.zip'), 'bridge'], [archive('packed-theme.zip'), 'theme'],
    ['.artifacts/P03-QA-MANUAL-027/woocommerce.8.9.3.zip', 'woo']]) {
    docker(['cp', file, wp + ':/tmp/' + name + '.zip']);
  }
  php(`
    require_once ABSPATH . 'wp-admin/includes/file.php';
    require_once ABSPATH . 'wp-admin/includes/plugin.php';
    if (!WP_Filesystem(false, WP_CONTENT_DIR, true)) exit(2);
    foreach (['/tmp/theme.zip' => get_theme_root(), '/tmp/bridge.zip' => WP_PLUGIN_DIR, '/tmp/woo.zip' => WP_PLUGIN_DIR] as $zip => $target) {
      if (is_wp_error(unzip_file($zip, $target))) exit(3);
    }
    if (is_wp_error(activate_plugin('woocommerce/woocommerce.php'))) exit(4);
    update_option('woocommerce_allow_tracking', 'no');
    update_option('cb_manifest_tenant_id', '${tenant}');
    update_option('cb_manifest_version', '2026.12.29');
    update_option('carmilla_license_claims', [
      'site_url' => home_url(), 'status' => 'active', 'expires_at' => gmdate('c', time() + 86400),
      'skus' => ['sku_theme_base', 'sku_plugin_base', 'sku_commerce'],
    ]);
    global $wp_rewrite;
    $wp_rewrite->set_permalink_structure('/%postname%/');
    flush_rewrite_rules(false);
    file_put_contents(ABSPATH . '.htaccess', $wp_rewrite->mod_rewrite_rules());
  `);
  docker(['exec', wp, 'a2enmod', 'rewrite']);
  docker(['exec', wp, 'apache2ctl', 'graceful']);
  return JSON.parse(php(`global $wpdb; echo wp_json_encode(['wordpress' => get_bloginfo('version'),
    'php' => PHP_VERSION, 'sodium' => SODIUM_LIBRARY_VERSION, 'woocommerce' => WC_VERSION,
    'database' => $wpdb->get_var('SELECT VERSION()')]);`));
}

function createKey(id) {
  return php(`
    $pair = sodium_crypto_sign_keypair();
    $file = '${lockbox}/${id}.key';
    file_put_contents($file, sodium_bin2base64(sodium_crypto_sign_secretkey($pair), SODIUM_BASE64_VARIANT_URLSAFE_NO_PADDING) . "\\n");
    chmod($file, 0640);
    if (!chgrp($file, 'www-data')) exit(5);
    echo sodium_bin2base64(sodium_crypto_sign_publickey($pair), SODIUM_BASE64_VARIANT_URLSAFE_NO_PADDING);
    sodium_memzero($pair);
  `);
}

function configure(id, file = id + '.key', signerOrigin = origin, signerTenant = tenant) {
  php(`
    $config = [get_current_blog_id() => ['tenantId' => '${signerTenant}', 'origin' => '${signerOrigin}',
      'keyId' => '${id}', 'secretKeyFile' => '${lockbox}/${file}']];
    file_put_contents('${lockbox}/config.next', '<?php define("CARMILLA_MANIFEST_SIGNERS", ' . var_export($config, true) . ');');
    rename('${lockbox}/config.next', '${lockbox}/config.php');
  `);
}

function setFeatures(enabled) {
  php(`update_option('cb_manifest_features', ['content.blog' => true, 'commerce.core' => ${enabled}], false);`);
}

async function request(mode, name, expected, etag, query = '') {
  const response = await fetch(origin + route + query, {
    headers: etag ? { 'If-None-Match': etag } : {},
    redirect: 'error',
  });
  const body = Buffer.from(await response.arrayBuffer());
  const result = { status: response.status, etag: response.headers.get('etag'),
    cache: response.headers.get('cache-control'), bytes: body.length };
  assert.equal(result.status, expected, mode + '/' + name);
  rows.push({ mode, name, ...result });
  return { ...result, body };
}

function canonical(value) {
  if (Array.isArray(value)) return '[' + value.map(canonical).join(',') + ']';
  if (value !== null && typeof value === 'object') {
    return '{' + Object.keys(value).sort().map(key => JSON.stringify(key) + ':' + canonical(value[key])).join(',') + '}';
  }
  return JSON.stringify(value);
}

function checkSignature(mode, result, publicKey, keyId, commerce) {
  const { integrity, ...payload } = JSON.parse(result.body);
  assert.equal(payload.hostMode, mode);
  assert.equal(payload.tenantId, tenant);
  assert.equal(payload.backendProfile, 'WORDPRESS');
  assert.equal(payload.features['commerce.core'], commerce);
  assert.equal(integrity?.algorithm, 'Ed25519', mode + ' must return a signed Manifest');
  assert.equal(integrity.keyId, keyId);
  assert.match(integrity.signature, /^[A-Za-z0-9_-]{86}$/);
  const key = createPublicKey({ format: 'der', type: 'spki',
    key: Buffer.concat([Buffer.from('302a300506032b6570032100', 'hex'), Buffer.from(publicKey, 'base64url')]) });
  assert.ok(verify(null, Buffer.from(canonical(payload)), key, Buffer.from(integrity.signature, 'base64url')));
  assert.equal(result.etag, '"' + createHash('sha256').update(result.body).digest('hex') + '"');
  assert.match(result.cache, /must-revalidate/);
  Object.assign(rows[rows.length - 1], { verified: true, keyId, commerce });
  return { ...payload, integrity };
}

async function withWordPressFixture(test, options) {
  docker(['network', 'create', network]);
  try {
    const versions = await provision(options);
    return await test({ origin, versions, php, createKey, configure, setFeatures });
  } finally {
    docker(['rm', '-f', '-v', wp, db], undefined, true);
    docker(['network', 'rm', network], undefined, true);
  }
}

async function run() {
  await withWordPressFixture(async ({ versions }) => {
    const key1 = createKey('fixture-v1');
    const key2 = createKey('fixture-v2');
    php(`file_put_contents('${lockbox}/invalid.key', str_repeat('A', 86));`);
    for (const [mode, theme, bridge] of [['theme', 'carmilla-theme', false],
      ['plugin', 'twentytwentyfour', true], ['co-install', 'carmilla-theme', true]]) {
      php(`require_once ABSPATH . 'wp-admin/includes/plugin.php'; switch_theme('${theme}');
        ${bridge ? "if (is_wp_error(activate_plugin('carmilla-bridge/carmilla-bridge.php'))) exit(6);" :
          "deactivate_plugins('carmilla-bridge/carmilla-bridge.php');"}`);
      setFeatures(true);
      docker(['exec', wp, 'rm', '-f', lockbox + '/config.php']);
      const unsigned = await request(mode, 'unsigned before opt-in', 200);
      assert.equal(JSON.parse(unsigned.body).integrity, undefined);
      configure('fixture-v1');
      const signed = await request(mode, 'signed response', 200);
      if (baseline) {
        rows[rows.length - 1].hasIntegrity = Object.hasOwn(JSON.parse(signed.body), 'integrity');
        continue;
      }
      examples[mode] = checkSignature(mode, signed, key1, 'fixture-v1', true);
      const cached = await request(mode, 'matching signed ETag', 304, signed.etag);
      assert.equal(cached.etag, signed.etag);
      assert.equal(cached.bytes, 0);
      const projection = await request(mode, 'partial representation rejected', 400, null, '?_fields=features');
      assert.equal(JSON.parse(projection.body).code, 'MANIFEST_REPRESENTATION_UNSUPPORTED');
      assert.equal(projection.etag, null);
      setFeatures(false);
      const toggled = await request(mode, 'feature toggle', 200, signed.etag);
      checkSignature(mode, toggled, key1, 'fixture-v1', false);
      assert.notEqual(toggled.etag, signed.etag);
      configure('fixture-v2');
      const rotated = await request(mode, 'rotated key', 200, toggled.etag);
      checkSignature(mode, rotated, key2, 'fixture-v2', false);
      assert.notEqual(rotated.etag, toggled.etag);
      assert.equal((await request(mode, 'matching rotated ETag', 304, rotated.etag)).bytes, 0);
      for (const [name, id, keyfile, siteOrigin, siteTenant] of [
        ['missing key', 'fixture-v2', 'missing.key'],
        ['invalid key material', 'fixture-v2', 'invalid.key'],
        ['wrong origin', 'fixture-v2', 'fixture-v2.key', 'https://other.fixture.test'],
        ['wrong tenant', 'fixture-v2', 'fixture-v2.key', origin, 'another-fixture'],
      ]) {
        configure(id, keyfile, siteOrigin, siteTenant);
        const failed = await request(mode, name, 503, rotated.etag);
        assert.equal(JSON.parse(failed.body).code, 'MANIFEST_SIGNING_UNAVAILABLE');
        assert.equal(JSON.parse(failed.body).features, undefined);
        assert.equal(failed.etag, null);
        assert.match(failed.cache, /no-store/);
      }
    }
    const sha256 = name => createHash('sha256').update(readFileSync(archive(name))).digest('hex');
    console.log(JSON.stringify({ baseline, versions, archiveSha256: {
      bridge: sha256('packed-bridge.zip'), theme: sha256('packed-theme.zip') },
    publicFixtureKeys: { 'fixture-v1': key1, 'fixture-v2': key2 }, rows, examples }, null, 2));
    if (baseline && rows.some(row => row.hasIntegrity === false)) process.exitCode = 1;
  });
}

module.exports = { withWordPressFixture, canonical };

if (require.main === module) {
  run().catch(error => {
    console.error(error.stack || error.message);
    process.exitCode = 1;
  });
}
