const assert = require('node:assert/strict');
const http = require('node:http');
const fs = require('node:fs');
const { chromium } = require('playwright');

async function check(browser, profile) {
  const worker = fs.readFileSync('composeApp/build/generated/pwa/sw-' + profile + '.js');
  const server = http.createServer((req, res) => {
    const script = req.url === '/worker.js';
    res.setHeader('Content-Type', script ? 'application/javascript' : 'text/html');
    res.end(script ? worker : '<!doctype html><title>QA</title>');
  });
  await new Promise(resolve => server.listen(0, '127.0.0.1', resolve));
  const origin = 'http://127.0.0.1:' + server.address().port;
  const ctx = await browser.newContext();
  try {
    await ctx.grantPermissions(['notifications'], {origin});
    const page = await ctx.newPage();
    const devtools = await ctx.newCDPSession(page);
    let registrationId;
    devtools.on('ServiceWorker.workerRegistrationUpdated', ({registrations}) => {
      for (const r of registrations) if (r.scopeURL === origin + '/') registrationId = r.registrationId;
    });
    await devtools.send('ServiceWorker.enable');
    await page.goto(origin);
    await page.evaluate(async () => {
      await navigator.serviceWorker.register('/worker.js');
      await navigator.serviceWorker.ready;
    });
    assert.ok(registrationId);
    for (const url of ['#/clinic/journal', '#/psych-tests/123/result', '#/contact?note=private']) {
      await devtools.send('ServiceWorker.deliverPushMessage', {
        origin, registrationId, data: JSON.stringify({title:'PRIVATE', body:'PRIVATE', url})
      });
      await page.waitForFunction(async () =>
        (await (await navigator.serviceWorker.ready).getNotifications()).length > 0,
        null, {timeout:5000});
      const notices = await page.evaluate(async () => {
        const list = await (await navigator.serviceWorker.ready).getNotifications();
        return list.map(n => {
          n.close();
          return [n.title, n.body, n.data];
        });
      });
      const home = origin + '/' + (profile === 'spring' ? '?api=spring' : '');
      assert.deepEqual(notices, [['پیام جدید', 'شما یک پیام جدید دارید', {url: home}]]);
    }
    console.log(profile, '3 generic notifications OK', browser.version());
  } finally {
    await ctx.close();
    server.close();
  }
}
(async () => {
  const browser = await chromium.launch({channel:'chrome'});
  try {
    for (const profile of ['wp','spring']) await check(browser, profile);
  } finally {
    await browser.close();
  }
})().catch(err => { console.error(err); process.exitCode = 1; });
