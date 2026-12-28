const assert = require('node:assert/strict');
const { execFile } = require('node:child_process');
const { createHash, createPublicKey, verify } = require('node:crypto');
const fs = require('node:fs/promises');
const http = require('node:http');
const path = require('node:path');
const { setTimeout: sleep } = require('node:timers/promises');
const { promisify } = require('node:util');
const { chromium, expect } = require('@playwright/test');
const { canonical, withWordPressFixture } = require('../P03-MANIFEST-CODE-029B/verify-live.cjs');

const work = path.resolve('.artifacts/P03-MANIFEST-CODE-029G');
const origin = 'http://127.0.0.1:18751';
const tenantId = 'local-default';
const route = '/wp-json/carmilla/v1/client-manifest';
const bundle = path.join(work, 'pwa');
const apk = path.join(work, 'carmilla.apk');
const serial = process.argv[3] ?? 'emulator-5568';
const app = 'com.kazemieh.shop.qa029g';
const safeText = 'پیکربندی راه‌دور در دسترس نیست؛ حالت امن فعال است.';
const exec = promisify(execFile);
const mime = { '.html': 'text/html', '.js': 'application/javascript', '.json': 'application/json',
  '.css': 'text/css', '.png': 'image/png', '.wasm': 'application/wasm', '.ttf': 'font/ttf' };
const report = { commands: { endpoint: origin }, versions: {}, artifacts: {}, cases: [], requests: [], pageErrors: [] };

const hash = bytes => createHash('sha256').update(bytes).digest('hex');
const save = () => fs.writeFile(path.join(work, 'matrix.json'), JSON.stringify(report, null, 2) + '\n');
const adb = async (...args) => (await exec('adb', ['-s', serial, ...args], { timeout: 25000 })).stdout.trim();

function checkSignature(payload, keys) {
  const { integrity, ...data } = payload;
  if (!integrity) return false;
  const key = createPublicKey({ key: { kty: 'OKP', crv: 'Ed25519', x: keys[integrity.keyId] }, format: 'jwk' });
  return verify(null, Buffer.from(canonical(data)), key, Buffer.from(integrity.signature, 'base64url'));
}

function serverFor(upstream, state, keys) {
  return http.createServer(async (request, response) => {
    try {
      const url = new URL(request.url, origin);
      if (url.pathname === route) {
        const row = { ...state, conditional: Boolean(request.headers['if-none-match']) };
        report.requests.push(row);
        if (row.fault === 'offline') {
          row.status = 'connection closed';
          response.destroy();
          return;
        }
        if (row.fault === 'unsolicited-304') {
          row.status = 304;
          response.writeHead(304, { ETag: '"untrusted"' }).end();
          return;
        }
        const remote = await fetch(upstream + url.pathname + url.search, {
          headers: row.conditional ? { 'If-None-Match': request.headers['if-none-match'] } : {},
          redirect: 'manual', signal: AbortSignal.timeout(15000),
        });
        const headers = { 'Content-Type': 'application/json' };
        for (const name of ['cache-control', 'etag']) {
          if (remote.headers.has(name)) headers[name] = remote.headers.get(name);
        }
        let body = Buffer.from(await remote.arrayBuffer());
        row.status = remote.status;
        row.etag = headers.etag ?? null;
        if (remote.status === 200) {
          const payload = JSON.parse(body);
          row.provider = payload.hostMode;
          row.keyId = payload.integrity?.keyId ?? null;
          row.wordpressSignatureValid = checkSignature(payload, keys);
          if (row.fault === 'tampered') {
            assert(row.wordpressSignatureValid);
            payload.features['commerce.core'] = !payload.features['commerce.core'];
            assert(!checkSignature(payload, keys));
            body = Buffer.from(JSON.stringify(payload));
            delete headers.etag;
          }
        }
        response.writeHead(remote.status, headers).end(body);
        return;
      }
      if (!url.pathname.startsWith('/pwa/')) { response.writeHead(404).end(); return; }
      const file = path.resolve(bundle, url.pathname.slice(5) || 'index.html');
      if (!file.startsWith(bundle + path.sep)) { response.writeHead(404).end(); return; }
      const bytes = await fs.readFile(file);
      response.writeHead(200, { 'Content-Type': mime[path.extname(file)] ?? 'application/octet-stream' }).end(bytes);
    } catch (error) {
      response.writeHead(error.code === 'ENOENT' ? 404 : 502).end();
      if (error.code !== 'ENOENT') console.error(error.message);
    }
  });
}

async function browserUi(page, accepted, commerce = accepted) {
  const nav = page.getByRole('button', { name: 'آیکون نوار پایین', exact: true });
  await expect(nav).toHaveCount(commerce ? 4 : 3, { timeout: 35000 });
  await expect(page.getByText(safeText, { exact: true })).toHaveCount(accepted ? 0 : 1, { timeout: 35000 });
}

async function restartAndroid(accepted, dumpName) {
  await adb('shell', 'am', 'force-stop', app);
  await adb('shell', 'am', 'start', '-W', '-n', `${app}/com.kazemieh.shop.MainActivity`);
  const remote = '/sdcard/carmilla-029g-window.xml';
  let observed;
  for (let attempt = 0; attempt < 6; attempt++) {
    try {
      await adb('shell', 'uiautomator', 'dump', remote);
      const xml = await adb('shell', 'cat', remote);
      const nodes = [...xml.matchAll(/<node\b[^>]*>/g)].map(match => match[0]);
      const appNodes = nodes.filter(node => node.includes(`package="${app}"`));
      const hasSafeText = appNodes.some(node => node.includes(safeText));
      const nav = appNodes.filter(node => node.includes('آیکون نوار پایین'));
      observed = { nav: nav.length, hasSafeText };
      await fs.writeFile(path.join(work, dumpName), xml);
      if (nav.length === (accepted ? 4 : 3) && hasSafeText === !accepted) {
        return;
      }
    } catch (error) {
      if (attempt === 5) throw error;
    }
    await sleep(1000);
  }
  throw new Error(`Android did not converge to expected UI. Expected acceptance: ${accepted}; observed ${JSON.stringify(observed)}`);
}

async function runMatrix(fixture, keys, selection) {
  const state = { host: '', client: '', scenario: '', fault: 'none' };
  const server = serverFor(fixture.origin, state, keys);
  await new Promise((resolve, reject) => server.once('error', reject).listen(18751, '127.0.0.1', resolve));
  let browser;
  let adbConfigured = false;
  const client = { name: '', restart: null };

  async function check(scenario, expectedStatus, expectedProvider, run, assertResponse = () => {}) {
    Object.assign(state, { client: client.name, scenario });
    const before = report.requests.length;
    const result = { host: state.host, client: client.name, scenario, result: 'PASS' };
    try {
      await run();
      const last = report.requests.slice(before).at(-1);
      assert(last, 'No Manifest request');
      assert.equal(last.status, expectedStatus, 'HTTP status');
      if (expectedProvider) assert.equal(last.provider, state.host);
      assertResponse(last);
    } catch (error) {
      Object.assign(result, { result: 'FAIL', error: error.message.split('\n').filter(Boolean).slice(0, 5).join('\n') });
    } finally {
      report.cases.push(result);
      await save();
      console.log(`${result.result} ${state.host}/${client.name}/${scenario}`);
    }
  }

  async function commonCases() {
    async function waitForSigner(id) {
      for (let attempt = 0; attempt < 12; attempt++) {
        const response = await fetch(fixture.origin + route, { cache: 'no-store', signal: AbortSignal.timeout(15000) });
        if (response.ok && ((await response.json()).integrity?.keyId ?? null) === id) return;
        await sleep(500);
      }
      throw new Error(`WordPress did not switch to the expected signer: ${id}`);
    }
    async function selectKey(id) {
      fixture.configure(id, `${id}.key`, origin, tenantId);
      await waitForSigner(id);
    }
    await selectKey('fixture-v1');
    state.fault = 'none';
    let firstEtag;
    await check('signed-v1', 200, true, () => client.restart(true, 'signed-v1'), row => {
      assert(row.wordpressSignatureValid && row.keyId === 'fixture-v1');
      firstEtag = row.etag;
    });
    fixture.php("unlink('/run/manifest-fixture/config.php');");
    await waitForSigner(null);
    await check('unsigned', 200, true, () => client.restart(false, 'unsigned'), row => assert.equal(row.keyId, null));
    await selectKey('fixture-v1');
    state.fault = 'tampered';
    await check('tampered', 200, true, () => client.restart(false));
    state.fault = 'unsolicited-304';
    await check('304-without-trusted-record', 304, false, () => client.restart(false), row => assert.equal(row.conditional, false));
    state.fault = 'none';
    await selectKey('fixture-v2');
    await check('rotated-to-preinstalled-pin', 200, true, () => client.restart(true), row => {
      assert(row.wordpressSignatureValid && row.keyId === 'fixture-v2');
      assert(firstEtag);
      assert.notEqual(row.etag, firstEtag);
    });
    await selectKey('fixture-v3');
    await check('unpinned-signer', 200, true, () => client.restart(false), row =>
      assert(row.wordpressSignatureValid && row.keyId === 'fixture-v3'));
    state.fault = 'offline';
    await check('offline-after-restart', 'connection closed', false, () => client.restart(false));
    state.fault = 'none';
    await selectKey('fixture-v2');
    await check('restored-after-restart', 200, true, () => client.restart(true));
  }

  try {
    if (selection !== 'android') {
      browser = await chromium.launch({ channel: 'chrome', headless: true,
        args: ['--host-resolver-rules=MAP * ~NOTFOUND, EXCLUDE 127.0.0.1'] });
      report.versions.chrome = browser.version();
      report.artifacts.pwa = hash(await fs.readFile(path.join(bundle, 'composeApp.js')));
    }
    if (selection !== 'pwa') {
      assert.equal(await adb('shell', 'getprop', 'sys.boot_completed'), '1');
      report.versions.android = await adb('shell', 'getprop', 'ro.build.fingerprint');
      report.versions.androidApi = await adb('shell', 'getprop', 'ro.build.version.sdk');
      report.artifacts.apk = hash(await fs.readFile(apk));
      await adb('install', '-r', apk);
      await adb('reverse', 'tcp:18751', 'tcp:18751');
      adbConfigured = true;
      await adb('shell', 'input', 'keyevent', '82');
    }
    for (const [host, theme, bridge] of [['theme', 'carmilla-theme', false],
      ['plugin', 'twentytwentyfour', true], ['co-install', 'carmilla-theme', true]]) {
      state.host = host;
      fixture.php(`require_once ABSPATH . 'wp-admin/includes/plugin.php'; switch_theme('${theme}');
        ${bridge ? "if (is_wp_error(activate_plugin('carmilla-bridge/carmilla-bridge.php'))) exit(6);" :
          "deactivate_plugins('carmilla-bridge/carmilla-bridge.php');"}`);
      fixture.setFeatures(true);
      if (browser) {
        const context = await browser.newContext({ viewport: { width: 1100, height: 820 } });
        try {
          const page = await context.newPage();
          page.on('pageerror', error => report.pageErrors.push({ ...state, message: error.message }));
          client.name = 'pwa';
          client.restart = async (accepted, screenshot) => {
            await page.goto(origin + '/pwa/', { waitUntil: 'domcontentloaded' });
            try {
              await browserUi(page, accepted);
            } catch (error) {
              await page.screenshot({ path: path.join(work, `${host}-${state.scenario}-failure.png`) }).catch(() => {});
              throw error;
            }
            await expect.poll(() => page.evaluate(() => navigator.serviceWorker.controller?.scriptURL).catch(() => null),
              { timeout: 30000 }).toContain('/pwa/sw-wp.js');
            if (screenshot) await page.screenshot({ path: path.join(work, `${host}-${screenshot}.png`) });
          };
          await commonCases();
          const revalidate = () => page.evaluate(() => globalThis.composeApp.revalidateManifestForQa());
          await check('signed-record-304', 304, false, async () => {
            assert.equal(await revalidate(), 'READY:LAST_KNOWN_GOOD');
            await browserUi(page, true);
          });
          state.fault = 'offline';
          await check('offline-with-trusted-record', 'connection closed', false, async () => {
            assert.equal(await revalidate(), 'ERROR:LAST_KNOWN_GOOD');
          });
          assert.equal(await page.evaluate(async () => (await Promise.all((await caches.keys()).map(async name =>
            (await (await caches.open(name)).keys()).some(request => new URL(request.url).pathname.endsWith('/client-manifest'))))).includes(true)), false);
        } finally {
          await context.close();
        }
      }
      if (adbConfigured) {
        client.name = 'android';
        client.restart = (accepted, name) => restartAndroid(accepted, `${host}-${name ?? state.scenario}.xml`);
        await commonCases();
      }
    }
  } finally {
    if (adbConfigured) {
      await adb('shell', 'am', 'force-stop', app).catch(() => {});
      await adb('reverse', '--remove', 'tcp:18751').catch(() => {});
    }
    await browser?.close();
    server.closeAllConnections();
    await new Promise(resolve => server.close(resolve));
  }
}

async function main() {
  await fs.mkdir(work, { recursive: true });
  await withWordPressFixture(async fixture => {
    Object.assign(report.versions, fixture.versions);
    fixture.php(`update_option('home', '${origin}'); update_option('siteurl', '${origin}');
      update_option('cb_manifest_tenant_id', '${tenantId}');
      $claims = get_option('carmilla_license_claims'); $claims['site_url'] = '${origin}';
      update_option('carmilla_license_claims', $claims);`);
    const keys = Object.fromEntries(['fixture-v1', 'fixture-v2', 'fixture-v3'].map(id => [id, fixture.createKey(id)]));
    const trust = { backendProfile: 'WORDPRESS', tenantId, origin, keySetVersion: 'qa-overlap',
      keys: { 'fixture-v1': keys['fixture-v1'], 'fixture-v2': keys['fixture-v2'] } };
    await fs.writeFile(path.join(work, 'trust.json'), JSON.stringify(trust));
    console.log('Public trust record ready; waiting for client artifacts');
    for (let i = 0; i < 900; i++) {
      if (await fs.access(path.join(work, 'build-ready')).then(() => true, () => false)) break;
      if (i === 899) throw new Error('Timed out waiting for client artifacts');
      await sleep(2000);
    }
    await runMatrix(fixture, keys, process.argv[4]);
    if (report.cases.some(result => result.result === 'FAIL')) process.exitCode = 1;
  });
}

main().catch(async error => {
  report.error = error.message;
  await save();
  console.error(error.stack);
  process.exitCode = 1;
});
