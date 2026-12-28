const assert = require('node:assert/strict');
const { spawn } = require('node:child_process');
const { createHash, generateKeyPairSync, sign } = require('node:crypto');
const { mkdir, readFile, writeFile } = require('node:fs/promises');
const { createServer } = require('node:http');
const { extname, resolve, sep } = require('node:path');
const { chromium, expect } = require('@playwright/test');
const { canonical, withWordPressFixture } = require('../P03-MANIFEST-CODE-029B/verify-live.cjs');

const output = resolve('.artifacts/P08-PWA-CODE-003C');
const mime = { '.html': 'text/html', '.js': 'text/javascript', '.mjs': 'text/javascript', '.json': 'application/json',
  '.wasm': 'application/wasm', '.css': 'text/css', '.png': 'image/png', '.ttf': 'font/ttf' };
const wpManifest = '/wp-json/carmilla/v1/client-manifest';
const springManifest = '/api/v1/manifest';
const report = { browser: null, artifacts: [], rows: [] };

async function buildPwa(directory) {
  const status = await new Promise((resolve, reject) => {
    const builder = spawn('pwsh', ['-NoProfile', '-File', 'docs/evidence/P08-PWA-CODE-003C/build-pwa.ps1', directory],
      { stdio: 'ignore', windowsHide: true, timeout: 900000 });
    builder.once('error', reject);
    builder.once('exit', (code, signal) => resolve(code ?? signal));
  });
  if (status !== 0) {
    const logTail = await readFile(resolve(directory, 'gradle.log'), 'utf8').then(log => log.split('\n').slice(-18).join('\n'), () => '');
    throw new Error(`PWA build failed (${status})\n${logTail}`);
  }
}

async function withSite(tenant, backend, respond, run) {
  const directory = resolve(output, tenant);
  const bundle = resolve(directory, 'pwa');
  await mkdir(directory, { recursive: true });
  const server = createServer(async (request, response) => {
    try {
      const url = new URL(request.url, 'http://localhost');
      if (!url.pathname.startsWith('/pwa/')) {
        if (request.method !== 'GET') { response.writeHead(401).end(); return; }
        await respond(url, request, response);
        return;
      }
      const file = resolve(bundle, url.pathname.slice('/pwa/'.length) || 'index.html');
      if (!file.startsWith(bundle + sep)) { response.writeHead(404).end(); return; }
      const body = await readFile(file);
      response.writeHead(200, { 'Content-Type': mime[extname(file)] || 'application/octet-stream', 'Cache-Control': 'no-store' }).end(body);
    } catch (error) {
      response.writeHead(error.code === 'ENOENT' ? 404 : 502).end();
    }
  });
  await new Promise(resolve => server.listen(0, '127.0.0.1', resolve));
  const origin = `http://127.0.0.1:${server.address().port}`;
  try {
    const build = async (publicKey, keyId) => {
      await writeFile(resolve(directory, 'spec.json'), JSON.stringify({ schemaVersion: 1, environment: 'fixture', platform: 'PWA',
        sku: 'carmila', tenantId: tenant, backend: { kind: backend, apiRoot: origin + (backend === 'WORDPRESS' ? '/wp-json/carmilla/v1/' : '/api/v1/'),
          assetRoot: origin, allowedAuthHosts: ['127.0.0.1'], manifestPath: backend === 'WORDPRESS' ? wpManifest : springManifest },
        features: ['content.blog', 'commerce.core', 'commerce.physical'] }));
      await writeFile(resolve(directory, 'trust.json'), JSON.stringify({ backendProfile: backend, tenantId: tenant,
        origin, keySetVersion: 'qa-003c', keys: { [keyId]: publicKey } }));
      console.error(`Building ${tenant}`);
      await buildPwa(directory);
      async function fingerprint(name) {
        return createHash('sha256').update(await readFile(resolve(bundle, name))).digest('hex');
      }
      report.artifacts.push({ tenant, backend, bundleSha256: await fingerprint('composeApp.js'), configSha256: await fingerprint('app-config.json') });
    };
    await run({ origin, build });
  } finally {
    server.closeAllConnections();
    server.close();
  }
}

async function verifyBrowser(browser, origin, tenant, backend, host, keyId) {
  const context = await browser.newContext({ viewport: { width: 1100, height: 820 } });
  const errors = [];
  try {
    const page = await context.newPage();
    page.on('pageerror', error => errors.push(error.message));
    const route = backend === 'WORDPRESS' ? wpManifest : springManifest;
    const query = backend === 'WORDPRESS' ? 'api=spring' : 'wpApi=https://outside.invalid/';
    const [, response] = await Promise.all([
      page.goto(`${origin}/pwa/?${query}`, { waitUntil: 'domcontentloaded' }),
      page.waitForResponse(result => new URL(result.url()).pathname === route, { timeout: 45000 }),
    ]);
    assert.equal(response.status(), 200, `${route} HTTP status`);
    const manifest = await response.json();
    assert.equal(manifest.backendProfile, backend);
    assert.equal(manifest.tenantId, tenant);
    assert.equal(manifest.hostMode ?? null, host);
    assert.equal(manifest.integrity?.keyId, keyId);
    assert.equal(manifest.features['commerce.core'], true);
    await expect(page.getByRole('button', { name: 'آیکون نوار پایین', exact: true })).toHaveCount(4, { timeout: 45000 });
    await expect(page.getByText('پیکربندی راه‌دور در دسترس نیست؛ حالت امن فعال است.', { exact: true })).toHaveCount(0);
    await expect.poll(() => page.evaluate(() => navigator.serviceWorker.controller?.scriptURL ?? '').catch(() => ''),
      { timeout: 30000 }).toContain(backend === 'WORDPRESS' ? '/pwa/sw-wp.js' : '/pwa/sw-spring.js');
    report.rows.push({ tenant, backend, host, route, status: response.status(), signed: true, commerceVisible: true, workerActive: true });
    console.error(`${tenant} / ${host ?? 'Spring fixture'}: PASS`);
  } catch (error) {
    const message = error.message.split('\n')[0];
    report.rows.push({ tenant, backend, host, result: 'FAIL', error: message, pageErrors: errors });
    console.error(`${tenant} / ${host ?? 'Spring fixture'}: FAIL ${message}`);
    process.exitCode = 1;
  } finally {
    await context.close();
  }
}

async function verifyWordPress(browser, tenant) {
  await withWordPressFixture(async fixture => {
    report.wordpress = fixture.versions;
    const keyId = 'qa-003c';
    const publicKey = fixture.createKey(keyId);
    await withSite(tenant, 'WORDPRESS', async (url, request, response) => {
      const remote = await fetch(fixture.origin + url.pathname + url.search, { signal: AbortSignal.timeout(10000) });
      response.writeHead(remote.status, { 'Content-Type': remote.headers.get('content-type') || 'application/json', 'Cache-Control': 'no-store' });
      response.end(Buffer.from(await remote.arrayBuffer()));
    }, async ({ origin, build }) => {
      fixture.php(`update_option('home', '${origin}'); update_option('siteurl', '${origin}');
        update_option('cb_manifest_tenant_id', '${tenant}');
        $claims = get_option('carmilla_license_claims'); $claims['site_url'] = '${origin}';
        update_option('carmilla_license_claims', $claims);`);
      fixture.configure(keyId, `${keyId}.key`, origin, tenant);
      await build(publicKey, keyId);
      for (const [host, theme, bridge] of [['theme', 'carmilla-theme', false], ['plugin', 'twentytwentyfour', true],
        ['co-install', 'carmilla-theme', true]]) {
        fixture.php(`require_once ABSPATH . 'wp-admin/includes/plugin.php'; switch_theme('${theme}');
          ${bridge ? "if (is_wp_error(activate_plugin('carmilla-bridge/carmilla-bridge.php'))) exit(6);" :
            "deactivate_plugins('carmilla-bridge/carmilla-bridge.php');"}`);
        fixture.setFeatures(true);
        await verifyBrowser(browser, origin, tenant, 'WORDPRESS', host, keyId);
      }
    });
  });
}

async function verifySpring(browser) {
  const tenant = 'spring-fixture-003c';
  const keyId = 'qa-003c';
  const { privateKey, publicKey } = generateKeyPairSync('ed25519');
  const payload = { schemaVersion: 1, manifestVersion: '2026.12.28', tenantId: tenant, backendProfile: 'SPRING',
    issuedAt: new Date(Date.now() - 60000).toISOString(), expiresAt: new Date(Date.now() + 3600000).toISOString(),
    minimumAppVersion: '1.0.0', features: { 'academy.certificate': false, 'academy.core': false, 'academy.quiz': false,
      'admin.mobile': false, 'clinic.booking': false, 'clinic.messaging': false, 'commerce.core': true,
      'commerce.digital': false, 'commerce.physical': true, 'content.blog': true, 'psych.tests': false, 'wallet': false } };
  const responseBody = JSON.stringify({ ...payload, integrity: { algorithm: 'Ed25519', keyId,
    signature: sign(null, Buffer.from(canonical(payload)), privateKey).toString('base64url') } });
  await withSite(tenant, 'SPRING', async (url, request, response) => {
    if (url.pathname === springManifest) response.writeHead(200, { 'Content-Type': 'application/json', 'Cache-Control': 'no-store' }).end(responseBody);
    else response.writeHead(404).end();
  }, async ({ origin, build }) => {
    await build(publicKey.export({ format: 'jwk' }).x, keyId);
    await verifyBrowser(browser, origin, tenant, 'SPRING', null, keyId);
  });
}

async function main() {
  const browser = await chromium.launch({ channel: process.env.E2E_BROWSER_CHANNEL || 'chrome',
    args: ['--host-resolver-rules=MAP * ~NOTFOUND, EXCLUDE 127.0.0.1'] });
  report.browser = browser.version();
  try {
    await verifyWordPress(browser, 'wordpress-a-003c');
    await verifyWordPress(browser, 'wordpress-b-003c');
    await verifySpring(browser);
  } finally {
    await writeFile(resolve(output, 'network-matrix.json'), JSON.stringify(report, null, 2) + '\n');
    await browser.close();
  }
}

main().catch(error => { console.error(error.stack); process.exitCode = 1; });
