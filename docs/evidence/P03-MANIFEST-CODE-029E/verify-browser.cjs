const assert = require('node:assert/strict');
const { createHash, generateKeyPairSync, sign, verify } = require('node:crypto');
const fs = require('node:fs/promises');
const http = require('node:http');
const path = require('node:path');
const { chromium, expect } = require('@playwright/test');
const shared = require('../P03-MANIFEST-CODE-029A/manifest-signing-v1.json');

const origin = 'http://127.0.0.1:18741';
const manifestPath = '/wp-json/carmilla/v1/client-manifest';
const etag = '"browser-fixture-v1"';
const safe = 'پیکربندی راه‌دور در دسترس نیست؛ حالت امن فعال است.';
const cacheName = 'carmilla-cache-local-default-v12';
const bundleFiles = ['index.html', 'pwa-bootstrap.js', 'composeApp.js', 'sw-wp.js', 'sw-spring.js'];

function canonical(value) {
  if (Array.isArray(value)) return `[${value.map(canonical).join(',')}]`;
  if (value !== null && typeof value === 'object') {
    return `{${Object.keys(value).sort().map(key => `${JSON.stringify(key)}:${canonical(value[key])}`).join(',')}}`;
  }
  return JSON.stringify(value);
}

async function prepare(work) {
  await fs.mkdir(work, { recursive: true });
  const { publicKey, privateKey } = generateKeyPairSync('ed25519');
  const keyId = 'web-test-v1';
  const tenantId = 'local-default';
  const { integrity, ...template } = shared.cases.find(item => item.id === 'valid-wordpress').payload;
  const now = Date.now();
  const payload = { ...template, tenantId, minimumAppVersion: '1.0.0',
    issuedAt: new Date(now - 1000).toISOString(), expiresAt: new Date(now + 2 * 60 * 60 * 1000).toISOString() };
  const signature = sign(null, Buffer.from(canonical(payload)), privateKey);
  const changed = { ...payload, features: { ...payload.features, 'commerce.core': false } };
  const proof = { algorithm: 'Ed25519', keyId, signature: signature.toString('base64url') };
  assert(verify(null, Buffer.from(canonical(payload)), publicKey, signature));
  assert(!verify(null, Buffer.from(canonical(changed)), publicKey, signature));
  await fs.writeFile(path.join(work, 'trust.json'), JSON.stringify({
    backendProfile: 'WORDPRESS', tenantId, origin, keySetVersion: 'v1', keys: { [keyId]: publicKey.export({ format: 'jwk' }).x },
  }));
  await fs.writeFile(path.join(work, 'responses.json'), JSON.stringify({
    valid: { ...payload, integrity: proof }, unsigned: payload, tampered: { ...changed, integrity: proof },
  }));
}

const mime = { '.html': 'text/html', '.js': 'application/javascript', '.json': 'application/json',
  '.css': 'text/css', '.png': 'image/png', '.wasm': 'application/wasm', '.ttf': 'font/ttf' };

async function verifyBundle(work, bundle, channels) {
  const responses = JSON.parse(await fs.readFile(path.join(work, 'responses.json'), 'utf8'));
  const report = { bundle: {}, browsers: {}, requests: [], cases: [] };
  for (const name of bundleFiles) {
    const bytes = await fs.readFile(path.join(bundle, name));
    report.bundle[name] = { bytes: bytes.length, sha256: createHash('sha256').update(bytes).digest('hex') };
  }
  let mode = 'valid';
  let scenario;
  let channel;
  const server = http.createServer(async (request, response) => {
    const { pathname } = new URL(request.url, origin);
    if (pathname === manifestPath) {
      const matching = request.headers['if-none-match'] === etag;
      const code = mode === 'unavailable' ? 503 : (mode === 'unsolicited' || mode === 'wrong-etag' || (mode === 'valid' && matching)) ? 304 : 200;
      report.requests.push({ channel, scenario, mode, status: code, conditional: Boolean(request.headers['if-none-match']), matching });
      response.writeHead(code, { 'Content-Type': 'application/json; charset=utf-8',
        'Cache-Control': 'no-cache, max-age=0, must-revalidate', ETag: mode === 'wrong-etag' ? '"wrong"' : etag });
      response.end(code === 200 ? JSON.stringify(responses[mode]) : undefined);
      return;
    }
    if (!pathname.startsWith('/pwa/')) { response.writeHead(404).end(); return; }
    const relative = pathname.slice(5) || 'index.html';
    const file = path.resolve(bundle, relative);
    if (!file.startsWith(bundle + path.sep)) { response.writeHead(404).end(); return; }
    try {
      const bytes = await fs.readFile(file);
      response.writeHead(200, { 'Content-Type': mime[path.extname(file)] || 'application/octet-stream', 'Cache-Control': 'no-store' }).end(bytes);
    } catch {
      response.writeHead(404).end();
    }
  });

  function ui(page, active) {
    const nav = page.getByRole('button', { name: 'آیکون نوار پایین', exact: true });
    return Promise.all([
      expect(nav).toHaveCount(active ? 4 : 3, { timeout: 45000 }),
      expect(page.getByText(safe, { exact: true })).toHaveCount(active ? 0 : 1, { timeout: 45000 }),
    ]);
  }

  async function check(name, run) {
    scenario = name;
    const before = report.requests.length;
    await run();
    const observed = report.requests.slice(before);
    assert(observed.length, `${name} must reach HTTP`);
    report.cases.push({ channel, scenario, result: 'PASS', httpRequests: observed.length });
  }

  async function context(browser, serviceWorkers) {
    const result = await browser.newContext({ serviceWorkers, viewport: { width: 1100, height: 820 } });
    await result.addInitScript(({ manifestPath }) => {
      const http = window.fetch;
      window.manifestQaCacheModes = [];
      window.fetch = function (input, init) {
        if (new URL(input instanceof Request ? input.url : input, location.href).pathname === manifestPath) {
          window.manifestQaCacheModes.push(init?.cache ?? (input instanceof Request ? input.cache : null));
        }
        return http.apply(this, arguments);
      };
    }, { manifestPath });
    return result;
  }

  const assertCacheMode = async page => {
    const modes = await page.evaluate(() => window.manifestQaCacheModes);
    assert(modes.length && modes.every(value => value === 'no-store'), JSON.stringify(modes));
  };
  const go = page => page.goto(origin + '/pwa/', { waitUntil: 'domcontentloaded' });
  const last = () => report.requests.at(-1);

  try {
    await new Promise((resolve, reject) => { server.once('error', reject); server.listen(18741, '127.0.0.1', resolve); });
    for (channel of channels) {
      const browser = await chromium.launch({ channel, headless: true,
        args: ['--host-resolver-rules=MAP * ~NOTFOUND, EXCLUDE 127.0.0.1'] });
      try {
        report.browsers[channel] = browser.version();
        const web = await context(browser, 'block');
        const page = await web.newPage();
        await check('Web accepts a valid signed response', async () => {
          mode = 'valid'; await go(page); await ui(page, true);
          assert.equal(await page.evaluate(() => isSecureContext), true);
          assert.equal(last().status, 200); await assertCacheMode(page);
          await page.screenshot({ path: path.join(work, `${channel}-web-valid.png`) });
        });
        for (const invalid of ['unsigned', 'tampered']) {
          await check(`Web rejects ${invalid}`, async () => {
            mode = invalid; await page.reload({ waitUntil: 'domcontentloaded' }); await ui(page, false);
            assert.equal(last().status, 200); assert.equal(last().conditional, false); await assertCacheMode(page);
          });
        }
        await web.close();

        const unsupported = await context(browser, 'block');
        await unsupported.addInitScript(() => Object.defineProperty(window.crypto, 'subtle', { value: undefined }));
        const unsupportedPage = await unsupported.newPage();
        await check('Web fails closed if SubtleCrypto is unavailable', async () => {
          mode = 'valid'; await go(unsupportedPage); await ui(unsupportedPage, false);
          assert.equal(last().status, 200); await assertCacheMode(unsupportedPage);
        });
        await unsupported.close();

        const pwa = await context(browser, 'allow');
        const installed = await pwa.newPage();
        await check('PWA validates the response while controlled by its Service Worker', async () => {
          mode = 'valid'; await go(installed);
          await expect.poll(() => installed.evaluate(() => navigator.serviceWorker.controller?.scriptURL).catch(() => null),
            { timeout: 45000 }).toBe(`${origin}/pwa/sw-wp.js?v=15`);
          await ui(installed, true); await assertCacheMode(installed);
          assert.equal(await installed.evaluate(async url => Boolean(await caches.match(url)), origin + manifestPath), false);
        });
        await check('PWA accepts a matching 304 only from its live verified cache', async () => {
          await installed.waitForFunction(() => typeof window.composeApp?.revalidateManifestForQa === 'function');
          assert.equal(await installed.evaluate(() => window.composeApp.revalidateManifestForQa()), 'READY:LAST_KNOWN_GOOD');
          assert.equal(last().status, 304); assert.equal(last().matching, true); await assertCacheMode(installed);
          await ui(installed, true);
          await installed.screenshot({ path: path.join(work, `${channel}-pwa-304.png`) });
        });
        await check('PWA keeps a verified manifest during a transient 503 in the same document', async () => {
          mode = 'unavailable';
          assert.equal(await installed.evaluate(() => window.composeApp.revalidateManifestForQa()), 'ERROR:LAST_KNOWN_GOOD');
          assert.equal(last().status, 503); assert.equal(last().matching, true);
        });
        await check('PWA rejects a 304 with the wrong ETag', async () => {
          mode = 'wrong-etag';
          assert.equal(await installed.evaluate(() => window.composeApp.revalidateManifestForQa()), 'ERROR:LOCAL');
          assert.equal(last().status, 304); assert.equal(last().matching, true);
          mode = 'valid';
          assert.equal(await installed.evaluate(() => window.composeApp.revalidateManifestForQa()), 'READY:REMOTE');
          assert.equal(last().status, 200); assert.equal(last().conditional, false);
        });
        await check('PWA does not reuse an expired record or send its ETag', async () => {
          await installed.clock.setFixedTime(new Date(responses.valid.expiresAt));
          try {
            mode = 'unsolicited';
            assert.equal(await installed.evaluate(() => window.composeApp.revalidateManifestForQa()), 'ERROR:LOCAL');
            assert.equal(last().status, 304); assert.equal(last().conditional, false);
          } finally {
            await installed.clock.setFixedTime(new Date());
          }
        });
        await check('PWA reload rejects an unsolicited 304', async () => {
          mode = 'unsolicited'; await installed.reload({ waitUntil: 'domcontentloaded' }); await ui(installed, false);
          assert.equal(last().status, 304); assert.equal(last().conditional, false); await assertCacheMode(installed);
        });
        await check('PWA reload bypasses a stale Service Worker entry and rejects unsigned HTTP 200', async () => {
          await installed.evaluate(async ({ url, valid, cacheName }) => {
            const cache = await caches.open(cacheName);
            await cache.put(url, new Response(JSON.stringify(valid), { headers: { 'Content-Type': 'application/json' } }));
          }, { url: origin + manifestPath, valid: responses.valid, cacheName });
          mode = 'unsigned';
          assert.equal(await installed.evaluate(() => window.composeApp.revalidateManifestForQa()), 'ERROR:LOCAL');
          assert.equal(last().status, 200);
          assert.equal(await installed.evaluate(async url => Boolean(await caches.match(url)), origin + manifestPath), true);
          await installed.reload({ waitUntil: 'domcontentloaded' }); await ui(installed, false);
          assert.equal(last().status, 200); assert.equal(last().conditional, false); await assertCacheMode(installed);
          await installed.screenshot({ path: path.join(work, `${channel}-pwa-unsigned.png`) });
        });
        await check('PWA reload uses safe mode on 503 with no verified record in the new document', async () => {
          mode = 'unavailable'; await installed.reload({ waitUntil: 'domcontentloaded' }); await ui(installed, false);
          assert.equal(last().status, 503); assert.equal(last().conditional, false);
        });
        await check('PWA recovers by verifying a fresh 200 after reload', async () => {
          mode = 'valid'; await installed.reload({ waitUntil: 'domcontentloaded' }); await ui(installed, true);
          assert.equal(last().status, 200); assert.equal(last().conditional, false); await assertCacheMode(installed);
        });
        await pwa.close();
      } finally {
        await browser.close();
      }
    }
  } finally {
    await fs.writeFile(path.join(work, 'browser-results.json'), JSON.stringify(report, null, 2));
    server.close();
  }
  console.log(`${report.cases.length} browser scenarios passed`);
}

const [operation, output, build, ...channels] = process.argv.slice(2);
if (!output || (operation === '--verify' && !build) || !['--prepare', '--verify'].includes(operation)) {
  throw new Error('Use --prepare <work> or --verify <work> <bundle> [chrome msedge].');
}
const work = path.resolve(output);
(operation === '--prepare' ? prepare(work) : verifyBundle(work, path.resolve(build), channels.length ? channels : ['chrome', 'msedge']))
  .catch(error => { console.error(error); process.exitCode = 1; });
