const {chromium}=require('playwright');
const assert=require('node:assert/strict');
(async()=>{
const origin='http://127.0.0.1:18771';
for(const host of ['wp','spring']){
 const ctx=await chromium.launchPersistentContext('',{channel:'chrome',args:['--no-proxy-server']});
 try{
 const page=await ctx.newPage(),cdp=await ctx.newCDPSession(page);
 let registrationId;
 cdp.on('ServiceWorker.workerRegistrationUpdated',e=>{
 for(const r of e.registrations)if(r.scopeURL===origin+'/')registrationId=r.registrationId;
 });
 await cdp.send('ServiceWorker.enable');
 await page.route('**/composeApp.js*',route=>route.abort());
 await page.goto(origin+(host==='spring'?'/?api=spring':'/'));
 await page.waitForFunction(()=>window.appConfig?.sku);
 await page.evaluate(async()=>{
 await navigator.serviceWorker.ready;
 const keys=await crypto.subtle.generateKey({name:'ECDSA',namedCurve:'P-256'},false,['sign','verify']);
 const raw=await crypto.subtle.exportKey('raw',keys.publicKey);
 window.appConfig.push={vapidPublicKey:btoa(String.fromCharCode(...new Uint8Array(raw)))};
 });
 const set=setting=>cdp.send('Browser.setPermission',{permission:{name:'notifications'},setting,origin});
 await set('denied');
 assert.equal(await page.evaluate(()=>window.requestPushPermission().then(()=>false,e=>e.message)),'Permission denied');
 assert.equal(await page.evaluate(async()=>!(await (await navigator.serviceWorker.ready).pushManager.getSubscription())),true);
 await set('granted');
 assert.ok(registrationId);
 for(const url of ['#/contact','https://outside.invalid/?private=redacted']){
 await cdp.send('ServiceWorker.deliverPushMessage',{origin,registrationId,data:JSON.stringify({url,body:'redacted',title:'redacted'})});
 const actual=await page.evaluate(async()=>{
 const reg=await navigator.serviceWorker.ready;
 for(let i=0;i<100;i++){
 const [n]=await reg.getNotifications();
 if(n){n.close();return [n.title,n.body,n.data];}
 await new Promise(resolve=>setTimeout(resolve,45));
 }
 });
 assert.deepEqual(actual,['پیام جدید','شما یک پیام جدید دارید',{url:origin+'/'+(url==='#/contact'?url:'')}]);
 }
 assert.equal(await page.evaluate(()=>window.revokePushPermission()),true);
 console.log(host,'denied, local push, safe targets, empty unsubscribe PASS');
 }finally{await ctx.close()}
}
})();
