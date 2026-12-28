const assert = require('node:assert/strict');
const { createServer } = require('node:http');
const { readFileSync } = require('node:fs');
const { chromium } = require('playwright');

const dir = process.argv[2] || 'composeApp/build/generated/pwa';
const workers = { wp: readFileSync(`${dir}/sw-wp.js`, 'utf8'), spring: readFileSync(`${dir}/sw-spring.js`, 'utf8') };
const server = createServer((request, response) => {
  const url = new URL(request.url, 'http://localhost');
  const worker = /\/sw-(wp|spring)\.js$/.exec(url.pathname);
  if (worker) {
    let body = workers[worker[1]];
    if (url.searchParams.has('revision')) {
      body = body.replace(/\bv(\d+)'/, (_, revision) => `v${Number(revision) + 1}'`);
    }
    response.writeHead(200, { 'Content-Type': 'text/javascript', 'Cache-Control': 'no-store' });
    response.end(body);
  } else if (url.pathname === '/catalog/products') {
    response.writeHead(200, { 'Content-Type': 'application/json', 'Cache-Control': 'no-store' });
    response.end('{"source":"network"}');
  } else {
    response.writeHead(200, { 'Content-Type': 'text/html', 'Cache-Control': 'no-store' });
    response.end('<!doctype html><title>Cache fixture</title>');
  }
});

async function register(page, script) {
  await page.evaluate(async script => {
    await navigator.serviceWorker.register(script);
    await navigator.serviceWorker.ready;
  }, script);
  await page.waitForFunction(script => {
    const controller = navigator.serviceWorker.controller;
    return controller?.scriptURL === new URL(script, location.href).href && controller.state === 'activated';
  }, script);
}

const cacheNames = page => page.evaluate(() => caches.keys());
const newNames = (after, before) => after.filter(name => !before.includes(name));

async function main() {
  await new Promise(resolve => server.listen(0, '127.0.0.1', resolve));
  const browser = await chromium.launch({ channel: process.env.E2E_BROWSER_CHANNEL || undefined });
  const url = `http://127.0.0.1:${server.address().port}`;
  try {
    const context = await browser.newContext();
    const a = await context.newPage();
    const b = await context.newPage();
    const c = await context.newPage();
    for (const [page, scope] of [[a, 'tenant-a'], [b, 'tenant-b'], [c, 'spring-site']]) {
      assert.equal((await page.goto(`${url}/${scope}/`)).status(), 200);
    }
    const canary = 'carmilla-cache-neighbor-fixture-v1';
    await a.evaluate(async canary => {
      await caches.open(canary);
      const shared = await caches.open('other-software');
      await shared.put('/catalog/products', new Response('{"source":"other-software"}'));
    }, canary);
    const initial = await cacheNames(a);
    await register(a, './sw-wp.js');
    const afterA = await cacheNames(a);
    const [ownA] = newNames(afterA, initial);
    const catalogSource = await a.evaluate(async () => (await (await fetch('/catalog/products')).json()).source);

    await register(b, './sw-wp.js');
    const afterB = await cacheNames(b);
    const [ownB] = newNames(afterB, afterA);
    await register(c, './sw-spring.js');
    const afterC = await cacheNames(c);
    const [ownC] = newNames(afterC, afterB);

    await register(a, './sw-wp.js?revision=2');
    const afterUpdate = await cacheNames(a);
    const result = {
      neighborPreserved: afterUpdate.includes(canary),
      independentAppPreserved: afterUpdate.includes('other-software'),
      catalogReadFromNetwork: catalogSource === 'network',
      wordpressScopesIsolated: Boolean(ownA && ownB && ownA !== ownB && afterB.includes(ownA)),
      springActivationPreservedWordPress: Boolean(ownB && ownC && ownC !== ownB && afterC.includes(ownA) && afterC.includes(ownB)),
      updateRemovedOnlyOldA: Boolean(ownA && !afterUpdate.includes(ownA) && afterUpdate.includes(ownB)
        && afterUpdate.includes(ownC) && newNames(afterUpdate, afterC).length === 1),
    };
    console.log(JSON.stringify({ browser: browser.version(), catalogSource, result,
      snapshots: { initial, afterA, afterB, afterC, afterUpdate } }, null, 2));
    if (!Object.values(result).every(Boolean)) process.exitCode = 1;
  } finally {
    await browser.close();
  }
}

main().catch(error => { console.error(error.stack); process.exitCode = 1; }).finally(() => server.close());
