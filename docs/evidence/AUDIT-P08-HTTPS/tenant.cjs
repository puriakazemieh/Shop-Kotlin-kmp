// Test-only loopback tenant. Never accepts an external endpoint or an existing account.
const { chromium } = require('playwright');
const webpush = require('web-push');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const crypto = require('node:crypto');
const https = require('node:https');
const root = path.resolve(process.env.DIST || 'composeApp/build/dist/js/productionExecutable');
const cert = fs.readFileSync(process.argv[2]);
const key = fs.readFileSync(process.argv[3]);
const pin = crypto.createHash('sha256').update(new crypto.X509Certificate(cert)
  .publicKey.export({type:'spki',format:'der'})).digest('base64');

async function run(host) {
  const pair = webpush.generateVAPIDKeys();
  const secret = crypto.randomUUID();
  let current, origin, writes = 0;
  const server = https.createServer({cert,key},async(req,res)=>{
    const end = (code,body='')=>{res.writeHead(code);res.end(body)};
    if(req.headers.host !== new URL(origin).host)return end(403);
    res.setHeader('Cache-Control','no-store');
    const name = new URL(req.url,origin).pathname;
    if(name==='/qa-enroll'){
      if(req.headers.origin!==origin || req.headers.cookie!=='qa='+secret)return end(403);
      if(req.method==='DELETE'){current=null;return end(204)}
      if(req.method!=='POST'||current)return end(409);
      try {
        let raw='';
        for await(const chunk of req){raw+=chunk;if(raw.length>4096)return end(413)}
        const sub=JSON.parse(raw);
        const url=new URL(sub.endpoint);
        if(url.origin!=='https://fcm.googleapis.com'||url.username||url.password||
           !/^\/(fcm\/send|wp)\//.test(url.pathname))return end(400);
        current=sub;writes++;
        return end(201);
      }catch{return end(400)}
    }
    const file=path.resolve(root,'.'+(name==='/'?'/index.html':name));
    if(!file.startsWith(root+path.sep)||!fs.existsSync(file)||!fs.statSync(file).isFile())return end(404);
    const types={'.html':'text/html; charset=utf-8','.js':'application/javascript','.json':'application/json',
      '.css':'text/css','.png':'image/png','.wasm':'application/wasm','.mjs':'application/javascript'};
    res.setHeader('Content-Type',types[path.extname(file)]||'application/octet-stream');
    if(name==='/app-config-'+host+'.json'){
      const config=JSON.parse(fs.readFileSync(file));
      config.push={vapidPublicKey:pair.publicKey};
      return end(200,JSON.stringify(config));
    }
    fs.createReadStream(file).on('error',()=>res.destroy()).pipe(res);
  });
  await new Promise(resolve=>server.listen(0,'127.0.0.1',resolve));
  origin='https://127.0.0.1:'+server.address().port;
  let ctx;
  try{
    ctx=await chromium.launchPersistentContext('',{channel:'chrome',ignoreDefaultArgs:['--disable-background-networking'],
      args:['--ignore-certificate-errors-spki-list='+pin,'--enable-unsafe-swiftshader','--use-angle=swiftshader']});
    await ctx.addCookies([{name:'qa',value:secret,url:origin,secure:true,httpOnly:true,sameSite:'Strict'}]);
    const page=await ctx.newPage();
    await page.route('**/*',r=>r.request().url().startsWith(origin+'/')?r.continue():r.abort());
    const cdp=await ctx.newCDPSession(page);
    const set=setting=>cdp.send('Browser.setPermission',{permission:{name:'notifications'},setting,origin});
    await page.goto(origin+(host==='wp'?'/':'/?api=spring'));
    await page.locator('canvas').first().waitFor({timeout:45000});
    // This is the host's QA control, not a built-in Compose setting.
    await page.evaluate(async()=>{
      await navigator.serviceWorker.ready;
      const button=document.createElement('button');
      button.id='qa-consent';
      button.style.cssText='position:fixed;top:0;left:0;z-index:2147483647';
      button.textContent='فعال کردن اعلان';
      button.onclick=async e=>{
        if(!e.isTrusted || !navigator.userActivation.isActive)return;
        try{
          if(button.dataset.active){
            if(!await window.revokePushPermission())throw Error();
            const r=await fetch('/qa-enroll',{method:'DELETE'});
            if(!r.ok)throw Error();
            button.textContent='لغو شد';
          }else{
            const sub=await window.requestPushPermission();
            const r=await fetch('/qa-enroll',{method:'POST',body:JSON.stringify(sub)});
            if(!r.ok)throw Error();
            button.dataset.active='yes';
            button.textContent='لغو اعلان';
          }
        }catch(e){button.textContent=e.message==='Permission denied'?'رد شد':'خطا'}
      };
      button.popover='manual';document.documentElement.append(button);button.showPopover();
    });
    const subscribed=()=>page.evaluate(async()=>!!(await (await navigator.serviceWorker.ready).pushManager.getSubscription()));
    assert.equal(await subscribed(),false);assert.equal(writes,0);
    await set('denied');
    await page.locator('#qa-consent').click({timeout:8000});
    await page.getByRole('button',{name:'رد شد',exact:true}).waitFor();
    assert.equal(await subscribed(),false);assert.equal(writes,0);
    console.log(host,'no enrollment on load or denial');
    await set('granted');
    await page.locator('#qa-consent').click({timeout:8000});
    await page.getByRole('button',{name:'لغو اعلان',exact:true}).waitFor({timeout:120000});
    assert.equal(await subscribed(),true);assert.equal(writes,1);assert.ok(current);
    const send=async sub=>{
      try{
        return (await webpush.sendNotification(sub,JSON.stringify({url:'#/contact'}),{
          vapidDetails:{subject:'mailto:qa@example.invalid',...pair},TTL:60,urgency:'high',timeout:75000,
        })).statusCode;
      }catch(e){return e.statusCode || (e.code==='ETIMEDOUT'?'timeout':'transport error')}
    };
    const result=await send(current);
    console.log(host,'registered once, HTTP',result);
    assert.ok([200,201,202].includes(result));
    const target=await page.evaluate(async()=>{
      const reg=await navigator.serviceWorker.ready;
      for(let i=0;i<200;i++){
        const [n]=await reg.getNotifications();
        if(n){
          const valid=n.title==='پیام جدید' && n.body==='شما یک پیام جدید دارید' &&
            n.data.url===location.origin+(window.appConfig.backend.kind==='SPRING'?'/?api=spring':'/')+'#/contact';
          n.close();
          return valid ? n.data.url : null;
        }
        await new Promise(r=>setTimeout(r,250));
      }
      return false;
    });
    assert.ok(target);
    const previous=current;
    await page.locator('#qa-consent').click({timeout:8000});
    await page.getByRole('button',{name:'لغو شد',exact:true}).waitFor();
    assert.equal(current,null);assert.equal(await subscribed(),false);
    await page.waitForTimeout(5000);
    const expired=await send(previous);
    console.log(host,'generic notification, browser and tenant removal, HTTP',expired);
    assert.ok([404,410].includes(expired));
    await page.goto(target);
    await page.reload();
    await page.locator('canvas').first().waitFor();
    assert.equal(page.url(),target);
    assert.equal(await page.evaluate(()=>window.appConfig.backend.kind),host==='spring'?'SPRING':'WORDPRESS');
    console.log(host,'contact route after reload PASS');
  }finally{
    if(ctx)await ctx.close();
    server.closeAllConnections();server.close();
  }
}
(async()=>{
  for(const host of ['wp','spring']){
    try{await run(host)}catch(e){console.error(host,e.name,e.stack?.match(/tenant\.cjs:\d+/)?.[0]);process.exitCode=1}
  }
})();
