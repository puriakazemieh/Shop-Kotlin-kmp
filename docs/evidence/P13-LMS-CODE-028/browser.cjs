const { chromium } = require('playwright');
const { execFileSync } = require('node:child_process');
const fs = require('node:fs');
const path = require('node:path');
const assert = require('node:assert/strict');
const call = (name,input) => JSON.parse(execFileSync('docker',
  ['exec','-i',process.argv[2],'php','/tmp/'+name+'.php'],
  {input:JSON.stringify(input||{}), maxBuffer:4*1024*1024, stdio:['pipe','pipe','ignore']}));
const root = path.resolve(process.argv[3]);
let stage = 'setup'; console.log(stage);
(async () => {
  const seed = call('grant');
  const html='<!doctype html><html><meta charset="utf-8"><style>html,body{margin:0;width:100%;height:100%}</style><body><script src="/composeApp.js"></script></body></html>';
  const requests = [];
  let offline = false;
  const server = require('node:http').createServer((req,res)=>{
    if (req.url==='/' || req.url==='/index.html') return res.writeHead(200,{'content-type':'text/html'}).end(html);
    if (req.url==='/boot') return res.writeHead(200,{'content-type':'text/html'}).end('<!doctype html>');
    if (/^\/[a-z0-9]+\.wasm$/.test(req.url) && fs.existsSync(path.join(root,req.url))) {
      res.writeHead(200,{'content-type':'application/wasm'});
      return fs.createReadStream(path.join(root,req.url)).pipe(res);
    }
    if (req.url.startsWith('/wp-admin/admin-post.php?')) {
      if (offline) return req.socket.destroy();
      const response = call('relay',{path:req.url,headers:req.headers});
      requests.push(response.status); console.log('media',response.status);
      assert.match(response.headers['cache-control'],/no-store/);
      const bytes = Buffer.from(response.body,'base64');
      return res.writeHead(response.status,{...response.headers,'content-length':bytes.length}).end(bytes);
    }
    if ((!process.argv[4] && req.url!='/composeApp.js') || !['/sw-wp.js','/composeApp.js','/styles.css','/offline.html','/icon-192.png','/icon-512.png'].includes(req.url))
      return res.writeHead(404).end();
    res.writeHead(200,{'content-type':req.url.endsWith('.js')?'application/javascript':'application/octet-stream'});
    fs.createReadStream(path.join(req.url==='/composeApp.js'?root:process.argv[4],req.url)).pipe(res);
  });
  await new Promise(resolve=>server.listen(0,'127.0.0.1',resolve));
  const origin = 'http://127.0.0.1:'+server.address().port;
  const browser = await chromium.launch({channel:'chrome',args:['--use-angle=swiftshader','--enable-unsafe-swiftshader']});
  const context = await browser.newContext();
  try {
    const page = await context.newPage();

    page.on('pageerror', err => console.error(err.name));
    await page.addInitScript(url => {
      window.qaUrl = location.origin+'/wp-admin/admin-post.php?action=carmilla_lesson&until=1';
      window.nextUrl = url;
    }, seed.url.replace('http://localhost',origin));
    if (process.argv[4]) {
      stage='PWA';
      await page.goto(origin+'/boot');
      await page.evaluate(async()=>{
        await navigator.serviceWorker.register('/sw-wp.js');
        await Promise.race([navigator.serviceWorker.ready,new Promise((_,reject)=>setTimeout(()=>reject(new Error('install')),12000))]);
      });
    }
    stage = 'expired'; console.log(stage);
    await page.goto(origin+'/',{timeout:90000});
    if (process.argv[4]) assert(await page.evaluate(async()=>!!navigator.serviceWorker.controller && !!await caches.match('/composeApp.js')));
    const retry = page.getByRole('button',{name:/بررسی دسترسی/});
    await retry.waitFor({timeout:45000});
    assert.equal(requests.length,0);
    stage = 'unauthorized'; console.log(stage);
    await retry.click();
    await page.waitForTimeout(1400);
    assert(requests.includes(403));
    await context.addCookies([{name:seed.name,value:seed.cookie,url:origin+'/'}]);
    stage = 'offline'; console.log(stage);
    offline = true;
    await page.reload();
    const blocked = page.waitForEvent('requestfailed',r=>r.url().includes('carmilla_lesson'));
    await retry.click();
    await blocked;
    await retry.waitFor();
    offline = false;
    // A fresh authorization can rotate the signed URL.
    await page.evaluate(() => { window.nextUrl += '&refresh=1'; });
    stage = 'play'; console.log(stage);
    await retry.click();
    const video = page.locator('video').first();
    for (let attempt=0;attempt<40;attempt++) {
      await page.waitForTimeout(200);
      if (await video.evaluate(v=>v.currentTime>=1.9)) break;
    }
    assert(await video.evaluate(v=>v.currentTime >= 1.9 && v.paused));
    await video.evaluate(v => v.play());
    await page.waitForTimeout(800);
    assert(await video.evaluate(v=>v.currentTime > 2.4));
    stage = 'seek'; console.log(stage);
    await video.evaluate(v => { v.currentTime = 4; v.pause(); });
    await page.waitForFunction(() => window.saved >= 4);
    stage = 'complete'; console.log(stage);
    await video.evaluate(v => { v.playbackRate=4; return v.play(); });
    await page.waitForFunction(() => window.ended === true,null,{timeout:8000});
    assert(requests.includes(206));
    assert.deepEqual(await page.evaluate(async () => {
      const found=[];
      for(const key of await caches.keys()) for(const r of await (await caches.open(key)).keys())
        if (r.url.includes('carmilla_lesson')) found.push(key);
      return found;
    }),[]);
    console.log('Chrome Compose playback, pause, seek, resume, expiry, denied, offline retry, ended OK');
  } finally { await browser.close();server.close(); }
})().catch(error=>{console.error(stage,error.name,error.stack?.match(/browser.cjs:\d+/)?.[0]);process.exit(1);});
