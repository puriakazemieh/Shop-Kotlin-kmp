const {chromium}=require('playwright');
const assert=require('node:assert/strict');
const fs=require('node:fs');
(async()=>{
 const browser=await chromium.launch({channel:process.env.CHROME_CHANNEL||'chrome',args:['--use-angle=swiftshader','--enable-unsafe-swiftshader','--no-proxy-server']});
 const base='http://127.0.0.1:18840/pwa/';
 try {
 const page=await browser.newPage({viewport:{width:1080,height:720}});
 const client=await page.context().newCDPSession(page);
 await client.send("Accessibility.enable");
 const hits=[],errors=[];
 page.on('response',r=>{const u=new URL(r.url());if(u.pathname.endsWith('client-manifest'))hits.push(r.status())});
 page.on('pageerror',e=>errors.push(e.name));
 await page.goto(base+'#/admin/orders');
 for(let i=0;i<2;i++){
  if(i)await page.reload();
  await page.waitForURL(base+'#/login',{timeout:30000});
  await page.locator('canvas').first().waitFor({state:'visible'});
  await page.waitForTimeout(2900);
  const ax=await client.send('Accessibility.getFullAXTree');
  const text=ax.nodes.map(n=>n.name?.value||'').join(' ');
  assert.ok(text.includes('ورود به کارمیلا'));
  assert.ok(!text.includes('حالت امن') && !text.includes('تلاش دوباره'));
  assert.equal(await page.evaluate(()=>window.appConfig.backend.apiRoot),new URL('/wp-json/carmilla/v1/',base).href);
  assert.equal(await page.evaluate(async()=> (await navigator.serviceWorker.ready).scope),base);
  assert.equal(await page.locator('canvas').count()>0,true);
  fs.mkdirSync('.artifacts/wp-pwa',{recursive:true});
  await page.screenshot({path:'.artifacts/wp-pwa/'+(process.env.HOST_MODE||'local')+'-login'+i+'.png'});
 }
 console.log('manifest',hits,'page errors',errors);
 assert.ok(hits.length>=2&&hits.every(v=>v===200||v===304));
 assert.deepEqual(errors,[]);
 console.log('WordPress subdirectory and guest reload PASS');
 }finally{await browser.close()}
})();
