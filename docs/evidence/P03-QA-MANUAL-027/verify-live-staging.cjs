const assert = require('node:assert/strict');
const { spawnSync } = require('node:child_process');
const { createHash, randomUUID } = require('node:crypto');
const fs = require('node:fs/promises');
const http = require('node:http');
const path = require('node:path');
const { setTimeout: sleep } = require('node:timers/promises');
const { chromium, expect } = require('@playwright/test');

const root = path.resolve(__dirname, '../../..');
const bundle = path.resolve(root, process.argv[2] || '.artifacts/P03-MANIFEST-CODE-011/fresh-pwa');
const work = path.resolve(root, '.artifacts/P03-QA-MANUAL-027');
const woo = path.resolve(process.argv[3] || path.join(work, 'woocommerce.8.9.3.zip'));
const output = path.resolve(process.argv[4] || path.join(work, 'staging-evidence'));
const prefix = 'carmilla-p03-027-' + randomUUID().slice(0, 8);
const wordpress = prefix + '-wp';
const database = prefix + '-db';
const password = randomUUID();
const adminPassword = randomUUID();
const wpImage = 'wordpress:6.4.3-php8.1-apache';
const dbImage = 'mariadb:10.6';
const manifestPath = '/wp-json/carmilla/v1/client-manifest';
const productPath = '/wp-json/carmilla/v1/api/products/qa-manifest-product';
const guardText = "قابلیت 'commerce.core' در حال حاضر غیرفعال است.";
const fallbackText = 'پیکربندی راه‌دور در دسترس نیست؛ حالت امن فعال است.';
const browserOptions = {
  channel: 'chrome',
  headless: true,
  args: ['--host-resolver-rules=MAP * ~NOTFOUND, EXCLUDE 127.0.0.1'],
};
const viewport = { width: 1100, height: 820 };
const cases = [];
const manifestObservations = [];
const outageRequests = [];
const fullOutageRequests = [];
const proxyTraffic = [];
const screenshotFailures = [];
let wpPort;
let stage;
let mode;
let cutManifest = false;
let cutAll = false;

function docker(args, input, allowFailure = false) {
  const result = spawnSync('docker', args, { input, encoding: 'utf8', timeout: 120_000 });
  if (result.status !== 0 && !allowFailure) {
    throw new Error(`Docker ${args[0]} failed (exit ${result.status ?? 'timeout'}): ${result.stderr.trim()}`);
  }
  return result.stdout.trim();
}

function wp(code) {
  return docker(['exec', '-i', wordpress, 'php'], `<?php
require '/var/www/html/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/plugin.php';
${code}
`);
}

function forward(request, response) {
  const pathname = new URL(request.url, 'http://127.0.0.1').pathname;
  if (cutAll) {
    fullOutageRequests.push({ mode, stage, path: pathname });
    request.socket.destroy();
    return;
  }
  if (pathname === manifestPath && cutManifest) {
    outageRequests.push({ mode, stage });
    request.socket.destroy();
    return;
  }
  const tracked = pathname === manifestPath || pathname.startsWith(productPath) ||
    /^\/wp-json\/carmilla\/v1\/api\/(products|categories|cart)(?:\/|$)/.test(pathname);
  const requestStage = stage;
  const upstream = http.request({
    hostname: '127.0.0.1', port: wpPort, method: request.method, path: request.url, headers: request.headers,
  }, incoming => {
    if (tracked) proxyTraffic.push({
      mode, stage: requestStage, path: pathname, status: incoming.statusCode,
      conditional: Boolean(request.headers['if-none-match']),
    });
    response.writeHead(incoming.statusCode, incoming.headers);
    incoming.pipe(response);
  });
  upstream.on('error', () => {
    if (!response.headersSent) response.writeHead(502);
    response.end();
  });
  request.pipe(upstream);
}

async function provision(origin) {
  docker(['network', 'create', prefix]);
  docker(['run', '-d', '--pull', 'never', '--name', database, '--network', prefix,
    '--tmpfs', '/var/lib/mysql', '-e', `MARIADB_ROOT_PASSWORD=${password}`, '-e', 'MARIADB_DATABASE=qa',
    '-e', 'MARIADB_USER=qa', '-e', `MARIADB_PASSWORD=${password}`, dbImage]);
  docker(['run', '-d', '--pull', 'never', '--name', wordpress, '--network', prefix,
    '--tmpfs', '/var/www/html', '-p', '127.0.0.1::80',
    '--mount', `type=bind,source=${root},target=/source,readonly`,
    '--mount', `type=bind,source=${bundle},target=/qa-pwa,readonly`,
    '-e', `WORDPRESS_DB_HOST=${database}`, '-e', 'WORDPRESS_DB_NAME=qa', '-e', 'WORDPRESS_DB_USER=qa',
    '-e', `WORDPRESS_DB_PASSWORD=${password}`,
    '-e', "WORDPRESS_CONFIG_EXTRA=define('WP_HTTP_BLOCK_EXTERNAL', true); define('DISABLE_WP_CRON', true);", wpImage]);
  const published = docker(['port', wordpress, '80/tcp']);
  assert.match(published, /^127\.0\.0\.1:\d+$/);
  wpPort = Number(published.split(':')[1]);
  let ready = false;
  for (let attempt = 0; attempt < 45 && !ready; attempt++) {
    const response = await fetch(origin + '/wp-admin/install.php', { redirect: 'manual' }).catch(() => null);
    ready = response?.ok && (await response.text()).includes('weblog_title');
    if (!ready) await sleep(1500);
  }
  assert.ok(ready, 'Disposable WordPress installation form was unavailable');
  const installation = await fetch(origin + '/wp-admin/install.php?step=2', {
    method: 'POST',
    body: new URLSearchParams({
      weblog_title: 'Carmilla Manifest QA', user_name: 'qa_admin', admin_password: adminPassword,
      admin_password2: adminPassword, admin_email: 'qa@example.test', pw_weak: '1',
    }),
  });
  assert.equal(installation.status, 200);
  docker(['exec', wordpress, 'sh', '-ec', `
    cp -a /source/wordpress/carmilla-theme wp-content/themes/
    cp -a /source/wordpress/carmilla-bridge wp-content/plugins/
    for product in wp-content/themes/carmilla-theme wp-content/plugins/carmilla-bridge; do
      mkdir -p "$product/packages"
      cp -a /source/wordpress/packages/carmilla-core "$product/packages/"
    done
    mkdir -p pwa
    cp -a /qa-pwa/. pwa/
    test -s pwa/composeApp.js && test -s pwa/index.html
    a2enmod rewrite >/dev/null
    apache2ctl graceful >/dev/null
  `]);
  docker(['cp', woo, wordpress + ':/tmp/qa-woocommerce.zip']);
  wp(`
    require_once ABSPATH . 'wp-admin/includes/file.php';
    if (!WP_Filesystem(false, WP_PLUGIN_DIR, true)) {
      fwrite(STDERR, 'Could not initialize the disposable WordPress filesystem.');
      exit(4);
    }
    $result = unzip_file('/tmp/qa-woocommerce.zip', WP_PLUGIN_DIR);
    if (is_wp_error($result)) {
      fwrite(STDERR, $result->get_error_message());
      exit(4);
    }
    if (!is_file(WP_PLUGIN_DIR . '/woocommerce/woocommerce.php')) {
      fwrite(STDERR, 'WooCommerce main file missing after extraction.');
      exit(5);
    }
  `);
  wp(`
    global $wp_rewrite;
    $wp_rewrite->set_permalink_structure('/%postname%/');
    flush_rewrite_rules(false);
    file_put_contents(ABSPATH . '.htaccess', $wp_rewrite->mod_rewrite_rules());
    $result = activate_plugin('woocommerce/woocommerce.php');
    if (is_wp_error($result)) { fwrite(STDERR, $result->get_error_message()); exit(3); }
    update_option('cb_manifest_tenant_id', 'local-default');
    update_option('cb_manifest_version', '2026.12.28.027');
    update_option('cb_manifest_min_client', '1.0.0');
    update_option('carmilla_license_claims', [
      'site_url' => home_url(), 'status' => 'active', 'expires_at' => gmdate('c', time() + 86400),
      'skus' => ['sku_theme_base', 'sku_plugin_base', 'sku_commerce'],
    ]);
    update_option('woocommerce_allow_tracking', 'no');
    update_option('woocommerce_currency', 'IRR');
  `);
  return wp(`
    $product = new WC_Product_Simple();
    $product->set_name('QA Manifest Product');
    $product->set_slug('qa-manifest-product');
    $product->set_regular_price('1000');
    $product->set_status('publish');
    $product->save();
    echo wp_json_encode(['wordpress' => get_bloginfo('version'), 'php' => PHP_VERSION, 'woo' => WC_VERSION]);
  `);
}

async function check(name, operation) {
  stage = name;
  try {
    const detail = await operation();
    cases.push({ mode, name, passed: true, ...(detail === undefined ? {} : { detail }) });
  } catch (error) {
    cases.push({ mode, name, passed: false, error: error.message });
    console.error(`${mode} ${name}: ${error.message}`);
  }
}

async function snapshot(page, name) {
  try {
    await page.screenshot({ path: path.join(output, `${mode}-${name}.png`), timeout: 5000 });
  } catch (error) {
    screenshotFailures.push({ mode, name, error: error.message });
  }
}

async function openApp(page, origin, deepLink = false) {
  await page.goto('about:blank');
  await page.goto(origin + '/pwa/' + (deepLink ? '#/product/qa-manifest-product' : ''),
    { waitUntil: 'domcontentloaded', timeout: 20_000 });
}

async function openAdmin(browser, origin) {
  const context = await browser.newContext({ viewport });
  const page = await context.newPage();
  await page.goto(origin + '/wp-login.php');
  await page.locator('#user_login').fill('qa_admin');
  await page.locator('#user_pass').fill(adminPassword);
  await page.locator('#wp-submit').click();
  await page.waitForURL('**/wp-admin/**');
  return page;
}

async function setFeature(admin, origin, enabled) {
  const settings = origin + '/wp-admin/admin.php?page=carmilla-settings';
  await admin.goto(settings);
  const field = admin.locator('input[name="cb_manifest_features[commerce.core]"]');
  await expect(field).toBeEnabled();
  await field.setChecked(enabled);
  const post = admin.waitForResponse(response => response.url().endsWith('/wp-admin/admin-post.php') &&
    response.request().method() === 'POST');
  await admin.getByRole('button', { name: 'ذخیره تنظیمات قابلیت‌ها', exact: true }).click();
  const response = await post;
  assert.equal(response.status(), 302, 'WordPress must redirect after a successful settings save');
  await expect(admin.getByText(/تنظیمات قابلیت‌ها با موفقیت ذخیره شد/)).toBeVisible();
  assert.equal(await field.isChecked(), enabled);
  return response.status();
}

async function manifest(origin) {
  const response = await fetch(origin + manifestPath);
  assert.equal(response.status, 200);
  return { payload: await response.json(), etag: response.headers.get('etag') };
}

function observeManifest({ payload, etag }) {
  manifestObservations.push({
    mode, stage, schema: payload.schemaVersion, tenant: payload.tenantId, hostMode: payload.hostMode,
    minimumAppVersion: payload.minimumAppVersion, issuedAt: payload.issuedAt, expiresAt: payload.expiresAt,
    commerceEnabled: payload.features['commerce.core'], featureIds: Object.keys(payload.features).sort(), etag,
  });
}

function navigation(page) {
  return page.getByRole('button', { name: 'آیکون نوار پایین', exact: true });
}

function stateText(page, text) {
  return page.getByText(text, { exact: true }).first();
}

async function waitForManifestDecision(page, expectedUi) {
  const fallback = stateText(page, fallbackText);
  await expect(expectedUi.or(fallback).first()).toBeVisible({ timeout: 15_000 });
  assert.equal(await fallback.count(), 0, 'The app rendered local fallback after the WordPress Manifest response');
}

async function verifyMode(origin, admin) {
  wp(`
    switch_theme(${mode === 'plugin' ? "'twentytwentyfour'" : "'carmilla-theme'"});
    if (${mode === 'theme' ? 'true' : 'false'}) {
      deactivate_plugins('carmilla-bridge/carmilla-bridge.php');
    } else {
      $result = activate_plugin('carmilla-bridge/carmilla-bridge.php');
      if (is_wp_error($result)) { exit(2); }
    }
    update_option('cb_manifest_features', ['content.blog' => true, 'commerce.core' => false]);
  `);
  const profile = path.join(work, prefix + '-' + mode + '-profile');
  const launch = () => chromium.launchPersistentContext(profile, { ...browserOptions, viewport });
  let app = await launch();
  let page = app.pages()[0];
  let enabledManifest;
  const pageErrors = [];
  const observe = () => page.on('pageerror', error => pageErrors.push(error.message));
  observe();
  try {
    await check('turn on in wp-admin; real Manifest and Woo product available', async () => {
      const saved = await setFeature(admin, origin, true);
      enabledManifest = await manifest(origin);
      observeManifest(enabledManifest);
      const { payload, etag } = enabledManifest;
      assert.equal(payload.hostMode, mode);
      assert.equal(payload.tenantId, 'local-default');
      assert.equal(payload.features['commerce.core'], true, JSON.stringify(payload.features));
      assert.ok(Date.parse(payload.expiresAt) > Date.now());
      assert.ok(etag);
      const api = await fetch(origin + productPath);
      assert.equal(api.status, 200);
      if (mode === 'co-install') await snapshot(admin, 'admin-on');
      return { adminPost: saved, hostMode: payload.hostMode, manifest: 200, product: api.status };
    });
    await check('enabled menu', async () => {
      await page.bringToFront();
      await openApp(page, origin);
      try {
        await expect.poll(
          () => page.evaluate(() => Boolean(navigator.serviceWorker.controller)).catch(() => false),
          { timeout: 35_000 },
        ).toBe(true);
        await expect(navigation(page)).toHaveCount(4, { timeout: 45_000 });
        await expect(stateText(page, fallbackText)).toHaveCount(0);
      } catch (error) {
        await snapshot(page, 'enabled-home-failure');
        throw error;
      }
      await snapshot(page, 'enabled-home');
      return { menuItems: 4, serviceWorkerControlled: true };
    });
    await check('enabled direct product link', async () => {
      await openApp(page, origin, true);
      await expect(stateText(page, 'QA Manifest Product')).toBeVisible({ timeout: 15_000 });
      assert.ok(proxyTraffic.some(item => item.mode === mode && item.stage === stage &&
        item.path === productPath && item.status === 200));
      await snapshot(page, 'enabled-deep-link');
      await expect(stateText(page, fallbackText)).toHaveCount(0);
      return { deepLink: '#/product/qa-manifest-product', productStatus: 200 };
    });
    await check('turn off in wp-admin; Manifest changes and API returns 403', async () => {
      const saved = await setFeature(admin, origin, false);
      const disabledManifest = await manifest(origin);
      observeManifest(disabledManifest);
      const { payload, etag } = disabledManifest;
      assert.equal(payload.hostMode, mode);
      assert.equal(payload.features['commerce.core'], false);
      assert.notEqual(etag, enabledManifest?.etag);
      const api = await fetch(origin + productPath);
      const body = await api.json();
      assert.equal(api.status, 403);
      assert.equal(body.code, 'FEATURE_DISABLED');
      if (mode === 'co-install') await snapshot(admin, 'admin-off');
      return { adminPost: saved, etagChanged: true, product: api.status, code: body.code };
    });
    await check('refresh the open product URL on the same build', async () => {
      assert.match(new URL(page.url()).hash, /^#\/product\/qa-manifest-product$/);
      await page.reload({ waitUntil: 'domcontentloaded' });
      await expect(navigation(page).first().or(stateText(page, guardText)).or(stateText(page, fallbackText)).first())
        .toBeVisible({ timeout: 15_000 });
      await snapshot(page, 'disabled-deep-link');
      await waitForManifestDecision(page, stateText(page, guardText));
      await expect(stateText(page, guardText)).toBeVisible({ timeout: 15_000 });
      await expect(stateText(page, fallbackText)).toHaveCount(0);
      assert.equal(proxyTraffic.filter(item => item.mode === mode && item.stage === stage &&
        item.path.startsWith(productPath)).length, 0);
      return { blockedWithoutManifestError: true, productRequests: 0 };
    });
    await check('disabled menu on home', async () => {
      await openApp(page, origin);
      await waitForManifestDecision(page, navigation(page).first());
      await expect(navigation(page)).toHaveCount(3);
      return { menuItems: 3 };
    });
    await check('close Chrome and restart to the disabled deep link', async () => {
      await app.close();
      app = await launch();
      page = app.pages()[0];
      observe();
      await openApp(page, origin, true);
      await expect(stateText(page, guardText).or(stateText(page, fallbackText)).first()).toBeVisible({ timeout: 15_000 });
      await snapshot(page, 'restart-disabled');
      await waitForManifestDecision(page, stateText(page, guardText));
      await expect(stateText(page, guardText)).toBeVisible({ timeout: 15_000 });
      await expect(stateText(page, fallbackText)).toHaveCount(0);
      assert.equal(proxyTraffic.filter(item => item.mode === mode && item.stage === stage &&
        item.path.startsWith(productPath)).length, 0);
      return { sameBrowserProfile: true, newChromeProcess: true, productRequests: 0 };
    });
    await check('interrupt only Manifest HTTP and recover via Retry', async () => {
      cutManifest = true;
      await openApp(page, origin);
      await expect(stateText(page, fallbackText)).toBeVisible({ timeout: 15_000 });
      assert.ok(outageRequests.some(item => item.mode === mode && item.stage === stage));
      await snapshot(page, 'manifest-disconnected');
      cutManifest = false;
      const retry = await page.getByRole('button', { name: 'تلاش دوباره', exact: true }).boundingBox();
      assert.ok(retry);
      await page.mouse.click(retry.x + retry.width / 2, retry.y + retry.height / 2);
      await expect(stateText(page, fallbackText)).toHaveCount(0);
      await expect(navigation(page)).toHaveCount(3);
      return { transportInterrupted: true, fallbackVisible: true, menuItemsAfterRetry: 3 };
    });
    cutManifest = false;
    await check('full browser network offline', async () => {
      await expect.poll(
        () => page.evaluate(() => Boolean(navigator.serviceWorker.controller)).catch(() => false),
        { timeout: 15_000 },
      ).toBe(true);
      cutAll = true;
      await app.setOffline(true);
      try {
        assert.equal(await page.evaluate(() => navigator.onLine), false);
        await page.reload({ waitUntil: 'domcontentloaded', timeout: 15_000 });
        await expect(stateText(page, fallbackText)).toBeVisible({ timeout: 12_000 });
        assert.equal(proxyTraffic.filter(item => item.mode === mode && item.stage === stage).length, 0);
        return { offline: true, fallbackVisible: true, requestsReachedWordPress: 0 };
      } finally {
        await snapshot(page, 'offline');
        cutAll = false;
        await app.setOffline(false);
      }
    });
    await check('online recovery to the disabled deep link', async () => {
      await openApp(page, origin, true);
      await waitForManifestDecision(page, stateText(page, guardText));
      await expect(stateText(page, guardText)).toBeVisible({ timeout: 15_000 });
      await expect(stateText(page, fallbackText)).toHaveCount(0);
      assert.equal(proxyTraffic.filter(item => item.mode === mode && item.stage === stage &&
        item.path.startsWith(productPath)).length, 0);
      return { recoveredToBlockedDeepLink: true, productRequests: 0 };
    });
    await check('no JavaScript page errors', () => {
      assert.deepEqual(pageErrors, []);
    });
  } finally {
    cutManifest = false;
    cutAll = false;
    await app.close();
  }
}

async function run() {
  await fs.mkdir(output, { recursive: true });
  const build = await fs.readFile(path.join(bundle, 'composeApp.js'));
  await fs.access(woo);
  const sha256 = createHash('sha256').update(build).digest('hex');
  const server = http.createServer(forward);
  let adminBrowser;
  try {
    await new Promise((resolve, reject) => server.listen(0, '127.0.0.1', resolve).once('error', reject));
    const origin = 'http://127.0.0.1:' + server.address().port;
    const versions = JSON.parse(await provision(origin));
    const served = await fetch(origin + '/pwa/composeApp.js');
    assert.equal(served.status, 200, 'Apache must serve the original PWA bundle at /pwa/composeApp.js');
    assert.equal(createHash('sha256').update(Buffer.from(await served.arrayBuffer())).digest('hex'), sha256);
    adminBrowser = await chromium.launch(browserOptions);
    const admin = await openAdmin(adminBrowser, origin);
    for (mode of ['theme', 'plugin', 'co-install']) await verifyMode(origin, admin);
    const failed = cases.filter(result => !result.passed).length;
    const result = {
      date: new Date().toISOString(), versions, chrome: adminBrowser.version(), bundle: { sha256, bytes: build.length },
      passed: cases.length - failed, failed, cases, manifestObservations, outageRequests, fullOutageRequests,
      proxyTraffic, screenshotFailures,
    };
    await fs.writeFile(path.join(output, 'live-client-matrix.json'), JSON.stringify(result, null, 2) + '\n');
    console.log(JSON.stringify({ versions, passed: result.passed, failed, bundle: result.bundle }, null, 2));
    if (failed) process.exitCode = 1;
  } finally {
    await adminBrowser?.close();
    await new Promise(resolve => server.close(resolve));
    docker(['rm', '-f', '-v', wordpress, database], undefined, true);
    docker(['network', 'rm', prefix], undefined, true);
  }
}

run().catch(error => {
  console.error(error.message);
  process.exitCode = 1;
});
