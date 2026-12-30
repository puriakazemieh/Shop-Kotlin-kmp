const assert = require('node:assert/strict');
const fs = require('node:fs');
const http = require('node:http');
const path = require('node:path');
const { chromium } = require('playwright');
const mime = {'.js':'text/javascript', '.json':'application/json', '.html':'text/html',
  '.wasm':'application/wasm', '.png':'image/png', '.css':'text/css', '.mjs':'text/javascript'};

async function check(target, base) {
  const root = path.resolve(process.argv[2], target);
  let upgrade = false;
  const server = http.createServer((req,res) => {
    const url = new URL(req.url, 'http://localhost');
    if (url.pathname === '/favicon.ico') return res.writeHead(204).end();
    if (!url.pathname.startsWith(base)) return res.writeHead(404).end();
    const file = path.resolve(root, url.pathname.slice(base.length) || 'index.html');
    if (!file.startsWith(root + path.sep) || !fs.existsSync(file) || !fs.statSync(file).isFile())
      return res.writeHead(404).end();
    res.setHeader('Content-Type',mime[path.extname(file)] || 'application/octet-stream');
    res.setHeader('Cache-Control','no-cache');
    if (upgrade && file.endsWith('/sw-wp.js'))
      return res.end(fs.readFileSync(file,'utf8').replace("CACHE_PREFIX + '", "CACHE_PREFIX + 'revision2-"));
    fs.createReadStream(file).pipe(res);
  });
  await new Promise(resolve => server.listen(0,'127.0.0.1',resolve));
  const context = await chromium.launchPersistentContext('', {channel:'chrome',
    args:['--use-angle=swiftshader','--enable-unsafe-swiftshader']});
  try {
    const page = await context.newPage();
    const errors = [];
    page.on('pageerror', error => errors.push(error.name));
    await context.route('https://store.example.org/**', route => route.abort());
    const origin = 'http://127.0.0.1:' + server.address().port;
    await page.goto(origin + base + '?api=spring&wpApi=https://invalid.example.org');
    await page.waitForFunction(() => window.appConfig);
    const config = await page.evaluate(() => window.appConfig);
    assert.equal(config.tenantId, 't');
    assert.equal(config.sku, 'blue');
    assert.deepEqual(config.features, ['content.blog']);
    assert.equal(config.backend.apiRoot, 'https://store.example.org/wp-json/carmilla/v1/');
    await Promise.race([
      page.locator('canvas').first().waitFor({state:'visible',timeout:90000}),
      page.waitForEvent('pageerror',{timeout:95000}).then(error => { throw new Error(error.name); }),
    ]);
    assert.deepEqual(errors, []);
    if (target === 'PWA') {
      await page.waitForFunction(() => navigator.serviceWorker.controller !== null);
      const manifest = await page.evaluate(async () =>
        (await fetch(document.querySelector('link[rel=manifest]').href)).json());
      assert.equal(manifest.name, 'فروشگاه آبی');
      assert.equal(manifest.scope, './');
      assert.equal(await page.evaluate(async () => (await navigator.serviceWorker.ready).scope), origin+base);
      const cdp = await context.newCDPSession(page);
      const install = await cdp.send('Page.getInstallabilityErrors');
      assert.deepEqual(install.installabilityErrors, []);
      const before = await page.evaluate(() => caches.keys());
      upgrade = true;
      page.once('dialog', dialog => dialog.accept());
      const reload = page.waitForEvent('load', {timeout:60000});
      await page.evaluate(async () => { await (await navigator.serviceWorker.ready).update(); });
      await reload;
      await page.waitForFunction(async previous => {
        const current = await caches.keys();
        return current.some(name => name.includes('revision2-')) &&
          !current.some(name => name.startsWith('carmilla-cache-wp:') && previous.includes(name));
      }, before, {timeout:15000});
      const after = await page.evaluate(() => caches.keys());
      assert(after.some(name => name.includes('revision2-')));
      assert(!after.some(name => name.startsWith('carmilla-cache-wp:') && before.includes(name)));
      // Chrome can still route worker fetches while the page is offline.
      server.close();
      server.closeAllConnections();
      await context.setOffline(true);
      const offline = await page.goto(origin+base);
      assert.equal(offline.status(), 200);
      assert.match(await page.locator('h1').innerText(), /آفلاین/);
    } else {
      assert.equal(await page.evaluate(async () => (await navigator.serviceWorker.getRegistrations()).length),0);
    }
    console.log(target, base, 'profile, canvas, scope OK');
  } finally {
    await context.close();
    if (server.listening) server.close();
  }
}

(async () => {
  await check('WEB','/');
  await check('PWA','/shop/');
})().catch(error => {console.error(error.name, error.stack?.match(/browser\.cjs:\d+/)?.[0]);process.exitCode=1;});
