const { chromium } = require('playwright');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const http = require('node:http');
const path = require('node:path');
const root = path.resolve(process.env.DIST || 'composeApp/build/dist/js/productionExecutable');

async function ready(page) {
  for (let i=0; i<200; i++) {
    if (await page.evaluate(() => navigator.serviceWorker.controller?.state === 'activated')) return;
    await page.waitForTimeout(100);
  }
  throw Error('Worker activation timed out');
}

async function exercise(browser, mode) {
  const script = '/sw-' + mode + '.js';
  const original = fs.readFileSync(root + script, 'utf8');
  const current = original.match(/CACHE_NAME = CACHE_PREFIX \+ '(v\d+)'/)[1];
  let revision = current;
  const server = http.createServer((req, res) => {
    const url = new URL(req.url, 'http://localhost');
    const file = path.resolve(root, '.' + (url.pathname === '/' ? '/index.html' : url.pathname));
    res.setHeader('Cache-Control', 'no-store');
    if (url.pathname.startsWith('/qa/') || url.pathname.startsWith('/catalog/')) {
      res.setHeader('Cache-Control', 'public, max-age=60');
      res.setHeader('Content-Type', 'application/json');
      return res.end('{"qa":true}');
    }
    if (!file.startsWith(root + path.sep) || !fs.existsSync(file) || !fs.statSync(file).isFile()) {
      res.writeHead(404);
      return res.end();
    }
    const mime = { '.js':'application/javascript', '.html':'text/html; charset=utf-8', '.css':'text/css',
      '.wasm':'application/wasm', '.png':'image/png', '.json':'application/json' };
    res.setHeader('Content-Type', mime[path.extname(file)] || 'application/octet-stream');
    if (url.pathname === script) return res.end(original.replace("'" + current + "'", "'" + revision + "'"));
    fs.createReadStream(file).on('error', () => res.destroy()).pipe(res);
  });
  await new Promise(resolve => server.listen(0, '127.0.0.1', resolve));
  const page = await browser.newPage();
  const origin = 'http://127.0.0.1:' + server.address().port;
  try {
    let prompts = 0, loads = 0;
    page.on('dialog', async dialog => {
      assert.match(dialog.message(), /نسخه/);
      prompts++;
      await dialog.accept();
    });
    page.on('load', () => loads++);
    await page.route('**/*', route => route.request().url().startsWith(origin + '/') ? route.continue() : route.abort());
    await page.goto(origin + '/' + (mode === 'spring' ? '?api=spring' : ''));
    await ready(page);
    const initial = loads;
    for (const [step, version] of [current, current + '-qa', current].entries()) {
      if (step) {
        revision = version;
        const reload = page.waitForEvent('load', {timeout: 30000});
        await page.evaluate(() => navigator.serviceWorker.ready.then(r => r.update()).then(() => true));
        await reload;
      }
      await ready(page);
      await page.locator('canvas').first().waitFor({state: 'visible'});
      const state = await page.evaluate(async () => {
        for (const kind of ['auth','order','payment','profile','address','favorite','support','clinic','psych']) {
          const r = await fetch('/catalog/' + kind);
          if (!(await r.json()).qa) throw Error(kind);
        }
        await fetch('/catalog/public');
        await fetch('/catalog/private', {headers: {Authorization:'Bearer synthetic'}});
        await fetch('/catalog/check?token=synthetic');
        await new Promise(resolve => setTimeout(resolve, 750));
        const all = await caches.keys();
        const keys = all.filter(k => k.startsWith('carmilla-cache-'));
        const entries = (await Promise.all(all.map(async k => (await caches.open(k)).keys()))).flat()
          .map(q => new URL(q.url).pathname);
        return {keys, entries, script:new URL(navigator.serviceWorker.controller.scriptURL).pathname};
      });
      assert.equal(state.script, script);
      assert.equal(state.keys.length, 1, JSON.stringify(state));
      assert.ok(state.keys[0].endsWith(':' + version), state.keys[0]);
      assert.deepEqual(state.entries.filter(x => x.startsWith('/catalog/')), ['/catalog/public']);
      assert.equal(prompts, step);
      assert.equal(loads - initial, step);
      console.log(mode, version, 'PASS prompts', prompts, 'reloads', loads - initial);
    }
  } finally {
    await page.close();
    server.closeAllConnections();
    server.close();
  }
}

(async () => {
  const browser = await chromium.launch({channel: process.env.CHROME_CHANNEL || 'chrome',
    args: ['--no-proxy-server','--enable-unsafe-swiftshader','--use-angle=swiftshader']});
  try {
    for (const mode of ['wp','spring']) await exercise(browser, mode);
  } finally {
    await browser.close();
  }
})();
