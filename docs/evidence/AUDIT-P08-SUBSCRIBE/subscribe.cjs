const { chromium } = require('playwright');
const assert = require('node:assert/strict');

async function run(host) {
  const origin = 'http://127.0.0.1:18771';
  const context = await chromium.launchPersistentContext('', {
    channel: 'chrome', ignoreDefaultArgs: ['--disable-background-networking'],
  });
  try {
    const page = await context.newPage();
    await page.route('**/composeApp.js*', req => req.abort());
    await page.goto(origin + (host === 'wp' ? '/' : '/?api=spring'));
    await page.locator('script[src*="composeApp.js"]').waitFor({state:'attached'});
    await page.evaluate(async () => {
      const pair = await crypto.subtle.generateKey({name:'ECDSA',namedCurve:'P-256'},false,['sign','verify']);
      const raw = await crypto.subtle.exportKey('raw',pair.publicKey);
      window.appConfig.push = {vapidPublicKey:btoa(String.fromCharCode(...new Uint8Array(raw)))};
      await navigator.serviceWorker.ready;
    });
    const cdp = await context.newCDPSession(page);
    const permission = setting => cdp.send('Browser.setPermission',{permission:{name:'notifications'},setting,origin});
    const subscribed = () => page.evaluate(async () =>
      !!(await (await navigator.serviceWorker.ready).pushManager.getSubscription()));
    assert.equal(await subscribed(),false);
    await permission('denied');
    assert.equal(await page.evaluate(() => window.requestPushPermission().then(()=>false,e=>e.message==='Permission denied')),true);
    assert.equal(await subscribed(),false);
    console.log(host,'denial PASS');
    await permission('granted');
    const result = await page.evaluate(async () => {
      try {
        const s = await window.requestPushPermission();
        const key = btoa(String.fromCharCode(...new Uint8Array(s.options.applicationServerKey)));
        return s.endpoint.startsWith('https://') && key === window.appConfig.push.vapidPublicKey ? 'active' : 'mismatch';
      } catch (e) {
        return ['AbortError','NotAllowedError','InvalidStateError','NetworkError'].includes(e.name) ? e.name : 'subscription error';
      }
    });
    console.log(host,result);
    assert.equal(result,'active');
    assert.equal(await subscribed(),true);
    assert.equal(await page.evaluate(()=>window.revokePushPermission()),true);
    assert.equal(await subscribed(),false);
    assert.equal(await page.evaluate(()=>window.revokePushPermission()),true);
    console.log(host,'active subscription, matching key, revocation and repeat PASS');
  } finally {
    await context.close();
  }
}

(async()=>{
  for (const host of ['wp','spring']) {
    try { await run(host); }
    catch (e) { console.error(host,e.name); process.exitCode=1; }
  }
})();
