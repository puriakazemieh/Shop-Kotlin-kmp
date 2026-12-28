const assert = require('node:assert/strict');
const { spawnSync } = require('node:child_process');
const { createHash, randomUUID } = require('node:crypto');
const fs = require('node:fs/promises');
const path = require('node:path');
const { setTimeout: sleep } = require('node:timers/promises');
const { chromium, expect } = require('@playwright/test');

const root = path.resolve(__dirname, '../../..');
const work = path.join(root, '.artifacts/P04-WORDPRESS-CODE-051');
const output = path.join(work, 'live');
const apk = path.join(work, 'qa051-wordpress-debug.apk');
const bundle = path.join(root, '.artifacts/P03-MANIFEST-CODE-011/fresh-pwa');
const serial = process.argv[2] || 'emulator-5570';
const pwaOnly = process.argv.includes('--pwa-only');
const androidOnly = process.argv.includes('--android-only');
const packageId = 'com.kazemieh.shop.qa051';
const origin = 'http://127.0.0.1:8080';
const prefix = 'carmilla-051-android-' + randomUUID().slice(0, 8);
const database = prefix + '-db';
const wordpress = prefix + '-wp';
const password = randomUUID();
const wooPath = path.join(root, '.artifacts/P03-QA-MANUAL-027/woocommerce.8.9.3.zip');
const adminPassword = randomUUID();
const cases = [];
const manifestPath = '/wp-json/carmilla/v1/client-manifest';
const productPath = '/wp-json/carmilla/v1/api/products/qa051-product';
const fallback = 'پیکربندی راه‌دور در دسترس نیست؛ حالت امن فعال است.';
const productName = 'QA051 Native Product';
const catalogSource = path.join(root, 'core/config/capabilities/src/commonMain/kotlin/com/kazemieh/config/capabilities/FeatureCatalog.kt');

function command(program, args, options = {}) {
  const { encoding = 'utf8', input, allowFailure = false } = options;
  const result = spawnSync(program, args, { encoding, input, timeout: 90_000, maxBuffer: 8 * 1024 * 1024 });
  if ((result.error || result.status !== 0) && !allowFailure) {
    throw new Error(`${program} ${args[0]} failed: ${result.error || String(result.stderr).trim()}`);
  }
  return result.stdout;
}

function docker(args, options) {
  return command('docker', args, options).trim();
}

function adb(args, options) {
  return command('adb', ['-s', serial, ...args], options);
}

function wp(code) {
  return docker(['exec', '-i', wordpress, 'php'], { input: `<?php
require '/var/www/html/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/plugin.php';
${code}
` });
}

async function provision() {
  const wpArchive = path.join(work, 'wordpress-fixture.tar');
  const pwaArchive = path.join(work, 'pwa-fixture.tar');
  command('tar.exe', ['-cf', wpArchive, '-C', path.join(root, 'wordpress'),
    'carmilla-theme', 'carmilla-bridge', 'packages/carmilla-core']);
  if (!androidOnly) command('tar.exe', ['-cf', pwaArchive, '-C', bundle, '.']);
  docker(['network', 'create', prefix]);
  docker(['run', '-d', '--pull', 'never', '--name', database, '--network', prefix, '--tmpfs', '/var/lib/mysql',
    '-e', `MARIADB_ROOT_PASSWORD=${password}`, '-e', 'MARIADB_DATABASE=qa', '-e', 'MARIADB_USER=qa',
    '-e', `MARIADB_PASSWORD=${password}`, 'mariadb:10.6']);
  docker(['run', '-d', '--pull', 'never', '--name', wordpress, '--network', prefix, '--tmpfs', '/var/www/html',
    '-p', '127.0.0.1:8080:80',
    '-e', `WORDPRESS_DB_HOST=${database}`, '-e', 'WORDPRESS_DB_NAME=qa', '-e', 'WORDPRESS_DB_USER=qa',
    '-e', `WORDPRESS_DB_PASSWORD=${password}`,
    '-e', "WORDPRESS_CONFIG_EXTRA=define('WP_HTTP_BLOCK_EXTERNAL', true); define('DISABLE_WP_CRON', true);",
    'wordpress:6.4.3-php8.1-apache']);
  let ready = false;
  for (let attempt = 0; attempt < 45 && !ready; attempt++) {
    const response = await fetch(origin + '/wp-admin/install.php', { redirect: 'manual' }).catch(() => null);
    ready = response?.ok && (await response.text()).includes('weblog_title');
    if (!ready) await sleep(1500);
  }
  assert.ok(ready, 'WordPress staging installation form unavailable');

  const installation = await fetch(origin + '/wp-admin/install.php?step=2', {
    method: 'POST',
    body: new URLSearchParams({
      weblog_title: 'Carmilla QA051 Android', user_name: 'qa_admin', admin_email: 'qa@example.test',
      admin_password: adminPassword, admin_password2: adminPassword, pw_weak: '1',
    }),
  });
  assert.equal(installation.status, 200);
  docker(['cp', wpArchive, wordpress + ':/tmp/wordpress-fixture.tar']);
  if (!androidOnly) docker(['cp', pwaArchive, wordpress + ':/tmp/pwa-fixture.tar']);
  docker(['cp', wooPath, wordpress + ':/tmp/woocommerce.zip']);
  docker(['exec', wordpress, 'sh', '-ec', `
    mkdir -p /tmp/qa051-source pwa
    tar -xf /tmp/wordpress-fixture.tar -C /tmp/qa051-source
    if test -f /tmp/pwa-fixture.tar; then tar -xf /tmp/pwa-fixture.tar -C pwa; fi
    cp -a /tmp/qa051-source/carmilla-theme wp-content/themes/
    cp -a /tmp/qa051-source/carmilla-bridge wp-content/plugins/
    for product in wp-content/themes/carmilla-theme wp-content/plugins/carmilla-bridge; do
      mkdir -p "$product/packages"
      cp -a /tmp/qa051-source/packages/carmilla-core "$product/packages/"
    done
    a2enmod rewrite >/dev/null
    apache2ctl graceful >/dev/null
  `]);
  wp(`
    require_once ABSPATH . 'wp-admin/includes/file.php';
    if (! WP_Filesystem(false, WP_PLUGIN_DIR, true)) { exit(2); }
    if (is_wp_error(unzip_file('/tmp/woocommerce.zip', WP_PLUGIN_DIR))) { exit(3); }
    if (is_wp_error(activate_plugin('woocommerce/woocommerce.php'))) { exit(4); }
    global $wp_rewrite;
    $wp_rewrite->set_permalink_structure('/%postname%/');
    flush_rewrite_rules(false);
    file_put_contents(ABSPATH . '.htaccess', $wp_rewrite->mod_rewrite_rules());
    update_option('cb_manifest_tenant_id', 'local-default');
    update_option('cb_manifest_min_client', '1.0.0');
    update_option('woocommerce_currency', 'IRR');
    update_option('carmilla_license_claims', [
      'site_url' => home_url(), 'status' => 'active', 'expires_at' => gmdate('c', time() + 86400),
      'skus' => ['sku_theme_base', 'sku_plugin_base', 'sku_commerce'],
    ]);
  `);
  return JSON.parse(wp(`
    $product = new WC_Product_Simple();
    $product->set_name('${productName}');
    $product->set_slug('qa051-product');
    $product->set_regular_price('1000');
    $product->set_status('publish');
    $product->save();
    echo wp_json_encode(['wordpress' => get_bloginfo('version'), 'php' => PHP_VERSION, 'woo' => WC_VERSION]);
  `));
}

async function getUi(test) {
  let latest = '';
  for (let attempt = 0; attempt < 12; attempt++) {
    const dumped = adb(['shell', 'uiautomator', 'dump', '/sdcard/qa051-window.xml'], { allowFailure: true });
    if (dumped.includes('dumped to')) latest = adb(['exec-out', 'cat', '/sdcard/qa051-window.xml']);
    if (latest.includes('System UI') && latest.includes('text="Wait"')) {
      const waitButton = latest.match(/text="Wait"[^>]*bounds="\[(\d+),(\d+)\]\[(\d+),(\d+)\]"/);
      if (waitButton) {
        const [left, top, right, bottom] = waitButton.slice(1).map(Number);
        adb(['shell', 'input', 'tap', String((left + right) >> 1), String((top + bottom) >> 1)]);
      }
    }
    if (test(latest)) return latest;
    await sleep(1000);
  }
  return latest;
}

function menuItems(xml) {
  return [...xml.matchAll(/content-desc="آیکون نوار پایین"/g)].length;
}

function apacheRecords() {
  const log = docker(['logs', wordpress]);
  return [...log.matchAll(/"([A-Z]+) ([^ ?"]+)(?:\?[^ "]+)? HTTP\/[^"]+" (\d{3}) \d+ "[^"]*" "([^"]*)"/g)]
    .map(([, method, endpoint, status, agent]) => ({ method, endpoint, status: Number(status), agent }));
}

async function observeAndroid(mode, enabled) {
  const stage = enabled ? 'on' : 'off';
  const response = await fetch(origin + manifestPath);
  const manifest = await response.json();
  const product = await fetch(origin + productPath);
  const expectedApi = enabled ? 200 : 403;
  const observations = {
    client: 'android', mode, stage, manifestStatus: response.status, hostMode: manifest.hostMode,
    featureIds: Object.keys(manifest.features).sort(), commerce: manifest.features['commerce.core'],
    etag: response.headers.get('etag'), productStatus: product.status,
  };
  adb(['shell', 'am', 'force-stop', packageId]);
  adb(['shell', 'rm', '-f', '/sdcard/qa051-window.xml']);
  const before = apacheRecords().length;
  adb(['shell', 'am', 'start', '-W', '-n', `${packageId}/com.kazemieh.shop.MainActivity`]);
  const expectedMenuItems = enabled ? 4 : 3;
  const ui = await getUi(xml => xml.includes(fallback) || menuItems(xml) === expectedMenuItems);
  let ownTraffic = apacheRecords().slice(before);
  for (let attempt = 0; enabled && attempt < 6 &&
    !ownTraffic.some(row => row.endpoint.endsWith('/api/products') && row.status === 200); attempt++) {
    await sleep(1000);
    ownTraffic = apacheRecords().slice(before);
  }
  const manifestRequests = ownTraffic.filter(row => row.endpoint === manifestPath);
  const commerceRequests = ownTraffic.filter(row =>
    /\/api\/(products|cart|categories)(\/|$)/.test(row.endpoint));
  observations.native = {
    manifestRequests, commerceRequests,
    fallbackVisible: ui.includes(fallback), menuItems: menuItems(ui),
    productVisible: ui.includes(productName),
  };
  observations.passed = response.status === 200 && manifest.hostMode === mode &&
    manifest.features['commerce.core'] === enabled && product.status === expectedApi &&
    manifestRequests.some(row => row.status === 200) && !observations.native.fallbackVisible &&
    observations.native.menuItems === expectedMenuItems &&
    (enabled ? commerceRequests.some(row => row.endpoint.endsWith('/api/products') && row.status === 200) :
      commerceRequests.length === 0);
  await fs.writeFile(path.join(output, `${mode}-${stage}.png`), adb(['exec-out', 'screencap', '-p'], { encoding: null }));
  await fs.writeFile(path.join(output, `${mode}-${stage}.xml`), ui);
  cases.push(observations);
  console.log(`${mode} ${stage}: ${observations.passed ? 'PASS' : 'FAIL'}`);
}

async function openAdmin(browser) {
  const context = await browser.newContext();
  const page = await context.newPage();
  await page.goto(origin + '/wp-login.php');
  await page.locator('#user_login').fill('qa_admin');
  await page.locator('#user_pass').fill(adminPassword);
  await page.locator('#wp-submit').click();
  await page.waitForURL('**/wp-admin/**');
  return page;
}

async function toggleInAdmin(admin, enabled) {
  await admin.goto(origin + '/wp-admin/admin.php?page=carmilla-settings');
  const toggle = admin.locator('input[name="cb_manifest_features[commerce.core]"]');
  await expect(toggle).toBeEnabled();
  await toggle.setChecked(enabled);
  await admin.getByRole('button', { name: 'ذخیره تنظیمات قابلیت‌ها', exact: true }).click();
  await expect(admin.getByText(/تنظیمات قابلیت‌ها با موفقیت ذخیره شد/)).toBeVisible();
  assert.equal(await toggle.isChecked(), enabled);
}

async function observePwa(page, mode, enabled) {
  const stage = enabled ? 'on' : 'off';
  const record = { client: 'pwa', mode, stage, passed: false };
  const requests = [];
  const observeResponse = response => {
    const endpoint = new URL(response.url()).pathname;
    if (endpoint.startsWith('/wp-json/carmilla/v1/')) requests.push({ endpoint, status: response.status() });
  };
  page.on('response', observeResponse);
  const deepLink = origin + '/pwa/#/product/qa051-product';
  try {
    const manifestRequest = await fetch(origin + manifestPath);
    const manifest = await manifestRequest.json();
    const product = await fetch(origin + productPath);
    Object.assign(record, {
      manifestStatus: manifestRequest.status, hostMode: manifest.hostMode, schemaVersion: manifest.schemaVersion,
      featureIds: Object.keys(manifest.features).sort(), commerce: manifest.features['commerce.core'],
      etag: manifestRequest.headers.get('etag'), productStatus: product.status,
    });
    assert.equal(manifestRequest.status, 200);
    assert.equal(manifest.hostMode, mode);
    assert.equal(manifest.tenantId, 'local-default');
    assert.equal(manifest.features['commerce.core'], enabled);
    const catalogText = await fs.readFile(catalogSource, 'utf8');
    const catalogIds = [...catalogText.matchAll(/FeatureDefinition\("([^"]+)"/g)].map(match => match[1]).sort();
    assert.deepEqual(record.featureIds, catalogIds);
    assert.ok(Object.values(manifest.features).every(value => typeof value === 'boolean'));
    assert.equal(product.status, enabled ? 200 : 403);
    if (!enabled) assert.equal((await product.json()).code, 'FEATURE_DISABLED');
    else {
      const guestCart = await fetch(origin + '/wp-json/carmilla/v1/api/cart');
      record.guestCartStatus = guestCart.status;
      assert.equal(guestCart.status, 401);
    }
    await page.goto(deepLink, { waitUntil: 'domcontentloaded' });
    const expected = enabled ? productName : "قابلیت 'commerce.core' در حال حاضر غیرفعال است.";
    await expect(page.getByText(expected, { exact: true }).first()).toBeVisible({ timeout: 20_000 });
    await expect(page.getByText(fallback, { exact: true })).toHaveCount(0);
    if (enabled) assert.ok(requests.some(row => row.endpoint === productPath && row.status === 200));
    else assert.equal(requests.filter(row => row.endpoint.startsWith(productPath)).length, 0);
    await page.screenshot({ path: path.join(output, `pwa-${mode}-${stage}.png`), timeout: 10_000 });
    await page.goto('about:blank');
    await page.goto(origin + '/pwa/', { waitUntil: 'domcontentloaded' });
    const nav = page.getByRole('button', { name: 'آیکون نوار پایین', exact: true });
    await expect(nav).toHaveCount(enabled ? 4 : 3, { timeout: 15_000 });
    await expect(page.getByText(fallback, { exact: true })).toHaveCount(0);
    record.menuItems = await nav.count();
    record.passed = true;
  } catch (error) {
    record.error = error.message;
    console.error(`PWA ${mode} ${stage}: ${error.message}`);
  } finally {
    page.off('response', observeResponse);
    record.requests = requests;
    cases.push(record);
    console.log(`PWA ${mode} ${stage}: ${record.passed ? 'PASS' : 'FAIL'}`);
  }
}

async function run() {
  await fs.mkdir(output, { recursive: true });
  const bundleHash = createHash('sha256').update(await fs.readFile(path.join(bundle, 'composeApp.js'))).digest('hex');
  let browser;
  let android;
  try {
    const versions = await provision();
    if (!androidOnly) {
      const served = await fetch(origin + '/pwa/composeApp.js');
      assert.equal(served.status, 200);
      assert.equal(createHash('sha256').update(Buffer.from(await served.arrayBuffer())).digest('hex'), bundleHash);
    }
    browser = await chromium.launch({ channel: 'chrome', headless: true });
    const admin = await openAdmin(browser);
    if (!pwaOnly) {
      assert.match(serial, /^emulator-\d+$/, 'Use the dedicated Android emulator');
      assert.equal(adb(['get-state']).trim(), 'device');
      assert.match(adb(['shell', 'service', 'check', 'package']), /found/, 'Android package service is not ready');
      android = { apkHash: createHash('sha256').update(await fs.readFile(apk)).digest('hex'), serial, packageId,
        sdk: adb(['shell', 'getprop', 'ro.build.version.sdk']).trim() };
      assert.match(adb(['install', '-r', apk]), /Success/);
      adb(['shell', 'input', 'keyevent', '82']);
      adb(['shell', 'wm', 'dismiss-keyguard']);
    }
    for (const mode of ['theme', 'plugin', 'co-install']) {
      wp(`
        switch_theme(${mode === 'plugin' ? "'twentytwentyfour'" : "'carmilla-theme'"});
        if (${mode === 'theme' ? 'true' : 'false'}) {
          deactivate_plugins('carmilla-bridge/carmilla-bridge.php');
        } elseif (is_wp_error(activate_plugin('carmilla-bridge/carmilla-bridge.php'))) {
          exit(5);
        }
        update_option('cb_manifest_features', ['content.blog' => true, 'commerce.core' => false]);
      `);
      for (const enabled of [true, false]) {
        await toggleInAdmin(admin, enabled);
        if (!androidOnly) {
          const context = await browser.newContext({ viewport: { width: 1100, height: 820 }, serviceWorkers: 'block' });
          try {
            await observePwa(await context.newPage(), mode, enabled);
          } finally {
            await context.close();
          }
        }
        if (android) {
          try {
            await observeAndroid(mode, enabled);
          } catch (error) {
            cases.push({ client: 'android', mode, stage: enabled ? 'on' : 'off', passed: false, error: error.message });
            console.error(`Android ${mode}: ${error.message}`);
          }
        }
      }
      const [on, off] = cases.filter(item => item.client === 'pwa' && item.mode === mode);
      if (on?.etag && on.etag === off?.etag) {
        off.passed = false;
        off.error = 'A feature toggle must change the Manifest ETag.';
      }
    }
    const failed = cases.filter(test => !test.passed).length;
    const report = { date: new Date().toISOString(), versions,
      pwa: androidOnly ? undefined : { chrome: browser.version(), sha256: bundleHash }, android,
      passed: cases.length - failed, failed, cases };
    const reportName = pwaOnly ? 'pwa-matrix.json' : androidOnly ? 'android-matrix.json' : 'live-matrix.json';
    await fs.writeFile(path.join(output, reportName), JSON.stringify(report, null, 2) + '\n');
    console.log(JSON.stringify({ passed: report.passed, failed }, null, 2));
    if (failed) process.exitCode = 1;
  } finally {
    if (android) adb(['shell', 'am', 'force-stop', packageId], { allowFailure: true });
    await browser?.close();
    docker(['rm', '-f', '-v', wordpress, database], { allowFailure: true });
    docker(['network', 'rm', prefix], { allowFailure: true });
  }
}

run().catch(error => {
  console.error(error.message);
  process.exitCode = 1;
});
