const assert = require('node:assert/strict');
const { createServer } = require('node:http');
const { readFile } = require('node:fs/promises');
const { join, resolve, extname, sep } = require('node:path');
const { setTimeout: delay } = require('node:timers/promises');
const { chromium } = require('playwright');

const bundle = resolve(process.argv[2] || '.artifacts/P03-MANIFEST-CODE-029G/pwa');
const mime = { '.html': 'text/html', '.js': 'text/javascript', '.mjs': 'text/javascript',
  '.json': 'application/json', '.wasm': 'application/wasm', '.css': 'text/css' };
const server = createServer(async (request, response) => {
  const url = new URL(request.url, 'http://localhost');
  if (url.pathname.startsWith('/wp-json/')) {
    response.writeHead(503, { 'Content-Type': 'application/json' }).end('{}');
    return;
  }
  const file = join(bundle, url.pathname.slice('/pwa/'.length) || 'index.html');
  if (!url.pathname.startsWith('/pwa/') || !file.startsWith(bundle + sep)) {
    response.writeHead(404).end();
    return;
  }
  try {
    const bytes = await readFile(file);
    response.writeHead(200, { 'Content-Type': mime[extname(file)] || 'application/octet-stream' });
    response.end(bytes);
  } catch {
    response.writeHead(404).end();
  }
});

async function main() {
  await new Promise(resolve => server.listen(0, '127.0.0.1', resolve));
  const browser = await chromium.launch({ channel: process.env.E2E_BROWSER_CHANNEL || undefined });
  try {
    const page = await browser.newPage();
    const origin = `http://127.0.0.1:${server.address().port}`;
    assert.equal((await page.goto(origin + '/pwa/')).status(), 200);
    let controlled = false;
    for (let attempt = 0; attempt < 100 && !controlled; attempt++) {
      controlled = await page.evaluate(() => navigator.serviceWorker.controller?.state === 'activated').catch(() => false);
      if (!controlled) await delay(100);
    }
    assert(controlled, 'No activated controller after startup');
    await page.reload({ waitUntil: 'networkidle' });
    await page.locator('canvas').first().waitFor({ state: 'attached', timeout: 45000 });
    const keys = await page.evaluate(async () => {
      const registration = await navigator.serviceWorker.ready;
      const actualCache = (await caches.keys()).find(key => key.startsWith('carmilla-cache'));
      if (!actualCache || !registration.active) throw new Error('Generated cache missing');
      await (await caches.open(actualCache)).put('/profile/synthetic-qa', new Response('synthetic private marker'));
      await caches.open('second-product-fixture-cache');
      return { actualCache, before: await caches.keys() };
    });
    const removed = await page.evaluate(async () => {
      const channel = new BroadcastChannel('carmilla-browser-session-v1');
      channel.postMessage('carmilla-browser-sign-out-v1');
      channel.close();
      const deadline = Date.now() + 5000;
      while (Date.now() < deadline) {
        if (!await caches.has('second-product-fixture-cache')) return true;
        await new Promise(resolve => setTimeout(resolve, 100));
      }
      return false;
    });
    const currentPrivateMarkerRetained = await page.evaluate(async cacheName =>
      Boolean(await caches.match('/profile/synthetic-qa', { cacheName })), keys.actualCache);
    console.log(JSON.stringify({ browser: browser.version(), build: 'compiled PWA', signal: 'existing browser sign-out event',
      before: keys.before, after: await page.evaluate(() => caches.keys()), neighboringCacheRemoved: removed,
      currentPrivateMarkerRetained }, null, 2));
    if (removed || currentPrivateMarkerRetained) process.exitCode = 1;
  } finally {
    await browser.close();
  }
}

main().catch(error => { console.error(error.stack); process.exitCode = 1; })
  .finally(() => { server.closeAllConnections(); server.close(); });
