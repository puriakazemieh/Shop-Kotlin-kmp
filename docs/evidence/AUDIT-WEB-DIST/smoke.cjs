// Serve composeApp/build/dist/js/productionExecutable directly on loopback.
const assert = require('node:assert/strict');
const { chromium } = require('playwright');

(async () => {
  const browser = await chromium.launch({
    channel: process.env.CHROME_CHANNEL || undefined,
    args: ['--use-angle=swiftshader', '--enable-unsafe-swiftshader'],
  });
  try {
    const page = await browser.newPage();
    const base = 'http://127.0.0.1:18771';
    const errors = [];
    page.on('pageerror', error => errors.push(error.message));
    const [home, app] = await Promise.all([
      page.goto(base + '/?status=success&paid=true&utm_source=smoke'),
      page.waitForResponse(response => new URL(response.url()).pathname === '/composeApp.js')
    ]);
    assert.equal(home.status(), 200);
    assert.equal(app.status(), 200);
    await page.waitForURL(base + '/?utm_source=smoke');
    await page.locator('canvas').first().waitFor({ state: 'visible' });
    for (const path of ['/offline.html', '/icon-192.png', '/app-config-wp.json', '/sw-wp.js']) {
      const response = await page.request.get(base + path);
      assert.equal(response.status(), 200, path);
      if (path.endsWith('.png')) assert.match(response.headers()['content-type'], /image\/png/);
      if (path.endsWith('.html')) assert.match(await response.text(), /<main\b/);
      if (path.endsWith('.json')) assert.match(JSON.stringify(await response.json()), /localhost:8080/);
      if (path.endsWith('.js')) assert.match(await response.text(), /addEventListener/);
      console.log(path, response.status());
    }
    assert.deepEqual(errors, []);
    console.log('PASS', browser.version(), page.url());
  } finally {
    await browser.close();
  }
})().catch(error => { console.error(error); process.exitCode = 1; });
