const {chromium}=require('playwright');
const assert=require('node:assert/strict');
(async()=>{
const origin='http://127.0.0.1:18771';
for(const host of ['wp','spring']){
 const home=origin+(host==='spring'?'/?api=spring':'/');
 const ctx=await chromium.launchPersistentContext('',{channel:'chrome',args:['--no-proxy-server']});
 try{
 const page=await ctx.newPage(),cdp=await ctx.newCDPSession(page);
 let registrationId;
 cdp.on('ServiceWorker.workerRegistrationUpdated',e=>{
 for(const r of e.registrations)if(r.scopeURL===origin+'/')registrationId=r.registrationId;
 });
 await cdp.send('ServiceWorker.enable');
 await page.route('**/composeApp.js*',route=>route.abort());
 await page.goto(home);
 // Bootstrap appends the bundle only after it has loaded the host configuration.
 await page.locator('script[src*="composeApp.js"]').waitFor({state:'attached',timeout:15000});
 assert.equal(await page.evaluate(()=>window.appConfig?.sku),host==='spring'?'academy':'carmila');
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
 // ready can resolve while a worker is still activating.
 await page.evaluate(async()=>{
   for(let i=0;i<200;i++){
     if(navigator.serviceWorker.controller?.state==='activated' && Notification.permission==='granted')return;
     await new Promise(resolve=>setTimeout(resolve,50));
   }
   throw Error('Worker or notification permission is not ready');
 });
 assert.ok(registrationId);
 const worker=ctx.serviceWorkers().find(w=>new URL(w.url()).pathname==='/sw-'+host+'.js');
 assert.ok(worker);
 await worker.evaluate(()=>{
   // Wait for each real browser acknowledgement before reading both notices.
   const show=self.registration.showNotification.bind(self.registration);
   self.qaPushResults=[];
   self.registration.showNotification=async(title,options)=>{
     await show(title,options);
     self.qaPushResults.push([title,options.body,options.data]);
   };
 });
 let sent=0;
 for(const url of ['#/contact','https://outside.invalid/?private=redacted']){
 await cdp.send('ServiceWorker.deliverPushMessage',{origin,registrationId,data:JSON.stringify({url,body:'redacted',title:'redacted'})});
 const actual=await worker.evaluate(async index=>{
   for(let i=0;i<200;i++){
     if(self.qaPushResults[index])return self.qaPushResults[index];
     await new Promise(resolve=>setTimeout(resolve,50));
   }
   throw Error('Browser did not acknowledge showNotification');
 },sent++);
 assert.deepEqual(actual,['پیام جدید','شما یک پیام جدید دارید',{url:home+(url==='#/contact'?url:'')}]);
 }
 assert.equal(await worker.evaluate(()=>self.qaPushResults.length),2);
 const visible=await page.evaluate(async()=>{
   const reg=await navigator.serviceWorker.ready;
   const active=await reg.getNotifications();
   const notices=active.map(n=>[n.title,n.body,n.data]);
   for(const notice of active)notice.close();
   return notices;
 });
 assert.deepEqual(visible.sort((a,b)=>a[2].url.length-b[2].url.length),['','#/contact'].map(
   suffix=>['پیام جدید','شما یک پیام جدید دارید',{url:home+suffix}]));
 console.log(host,'both browser notifications verified');
 assert.equal(await page.evaluate(()=>window.revokePushPermission()),true);
 console.log(host,'denied, local push, safe targets, empty unsubscribe PASS');
 }finally{await ctx.close()}
}
})();
