// Sends only to a new disposable Chrome profile on this machine.
const { chromium } = require('playwright');
const webpush = require('web-push');
const assert = require('node:assert/strict');
const origin = 'http://127.0.0.1:18771';
async function test(host) {
  const keys = webpush.generateVAPIDKeys();
  const context = await chromium.launchPersistentContext('', {
    channel:'chrome', ignoreDefaultArgs:['--disable-background-networking'],
  });
  const page = await context.newPage();
  let active = false;
  try {
    await page.route('**/app-config-'+host+'.json', async route=>{
      const response=await route.fetch();
      const config=await response.json();
      await route.fulfill({response,json:{...config,push:{vapidPublicKey:keys.publicKey}}});
    });
    await page.route('**/composeApp.js*',r=>r.abort());
    await context.grantPermissions(['notifications'],{origin});
    await page.goto(origin+(host==='wp'?'/':'/?api=spring'));
    await page.locator('script[src*="composeApp.js"]').waitFor({state:'attached'});
    const sub=await page.evaluate(async()=>{
      const reg=await navigator.serviceWorker.ready;
      if(await reg.pushManager.getSubscription())throw Error('Expected fresh profile');
      return (await window.requestPushPermission()).toJSON();
    });
    active=true;
    const url=new URL(sub.endpoint);
    assert.equal(url.origin,'https://fcm.googleapis.com');
    assert.ok(url.pathname.startsWith('/fcm/send/')||url.pathname.startsWith('/wp/'));
    const send=async()=>{
      try {
        const response=await webpush.sendNotification(sub,JSON.stringify({url:'#/contact'}),{
          TTL:45,urgency:'high',timeout:20000,
          vapidDetails:{subject:'mailto:qa@example.invalid',...keys},
        });
        return response.statusCode;
      } catch(e) { return e.statusCode || 'network error'; }
    };
    const status=await send();
    console.log(host,'initial HTTP',status);
    assert.ok([200,201,202].includes(status));
    const received=await page.evaluate(async()=>{
      const reg=await navigator.serviceWorker.ready;
      for(let i=0;i<240;i++){
        const [n]=await reg.getNotifications();
        if(n){
          const payload=[n.title,n.body,n.data];
          n.close();
          return payload;
        }
        await new Promise(resolve=>setTimeout(resolve,250));
      }
      return null;
    });
    assert.deepEqual(received,['پیام جدید','شما یک پیام جدید دارید',{url:origin+(host==='spring'?'/?api=spring':'/')+'#/contact'}]);
    console.log(host,'browser receipt and internal destination PASS');
    assert.equal(await page.evaluate(()=>window.revokePushPermission()),true);
    active=false;
    assert.equal(await page.evaluate(async()=>!(await (await navigator.serviceWorker.ready).pushManager.getSubscription())),true);
    await page.waitForTimeout(5000);
    const revoked=await send();
    console.log(host,'revoked HTTP',revoked);
    assert.ok([404,410].includes(revoked));
  } finally {
    if(active)await page.evaluate(()=>window.revokePushPermission()).catch(()=>{});
    await context.close();
  }
}
(async()=>{
  for(const host of ['wp','spring']){
    try { await test(host); }
    catch(e){ console.error(host,e.name); process.exitCode=1; }
  }
})();
