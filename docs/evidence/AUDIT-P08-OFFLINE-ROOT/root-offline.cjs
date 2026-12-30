const {chromium}=require('playwright');
const http=require('node:http'),fs=require('node:fs'),path=require('node:path');
const assert=require('node:assert/strict');
const root=path.resolve(process.env.DIST || 'composeApp/build/dist/js/productionExecutable');
(async()=>{
 const browser=await chromium.launch({channel:process.env.CHROME_CHANNEL||'chrome',args:['--no-proxy-server','--enable-unsafe-swiftshader','--use-angle=swiftshader']});
 try{
 for(const mode of ['wp','spring']){
 let offline=false,writes=0;
 const server=http.createServer((req,res)=>{
 if(offline)return req.socket.destroy();
 if(req.method==='POST' && req.url==='/api/orders')writes++;
 const name=decodeURIComponent(new URL(req.url,'http://localhost').pathname);
 const file=path.resolve(root,'.'+(name==='/'?'/index.html':name));
 if(!file.startsWith(root+path.sep)||!fs.existsSync(file)||!fs.statSync(file).isFile()){res.writeHead(404);res.end();return}
 const type={'.html':'text/html; charset=utf-8','.css':'text/css','.js':'application/javascript','.json':'application/json','.wasm':'application/wasm','.png':'image/png'}[path.extname(file)];
 res.writeHead(200,{'Content-Type':type||'application/octet-stream','Cache-Control':'no-store'});
 fs.createReadStream(file).on('error',()=>res.destroy()).pipe(res);
 });
 await new Promise(r=>server.listen(0,'127.0.0.1',r));
 try{
 const base='http://127.0.0.1:'+server.address().port+'/';
 const page=await browser.newPage();
 await page.goto(base+(mode==='spring'?'?api=spring':''));
 await page.evaluate(()=>navigator.serviceWorker.controller ? true : new Promise(resolve=>navigator.serviceWorker.addEventListener("controllerchange",()=>resolve(true),{once:true})));
 await page.evaluate(()=>navigator.serviceWorker.ready.then(()=>true));
 const urls=await page.evaluate(async()=>Promise.all((await caches.keys()).map(async k=>(await (await caches.open(k)).keys()).map(q=>new URL(q.url).pathname))));
 console.log(mode,urls.flat().length,await page.evaluate(()=>navigator.serviceWorker.controller.state));
 offline=true;
 server.closeAllConnections();
 await page.context().setOffline(true);
 assert.equal(urls.filter(cache=>cache.length>0).length,1);
 assert.deepEqual(urls.flat().sort(),['/','/composeApp.js','/icon-192.png','/icon-512.png','/index.html','/offline.html','/styles.css']);
 for (const target of ['', 'index.html', 'other-public-page']) {
 const response=await page.goto(base+target+(mode==='spring'?'?api=spring':''),{waitUntil:'domcontentloaded'});
 assert.equal(response.status(),200);
 assert.equal(response.fromServiceWorker(),true);
 assert.equal(await page.locator('h1').innerText(),'شما آفلاین هستید');
 }
 const status=await page.evaluate(async()=> (await fetch('./api/orders',{method:'POST',body:'{}'})).status);
 assert.equal(status,503);
 offline=false;
 await page.context().setOffline(false);
 const recovered=await page.goto(base+(mode==='spring'?'?api=spring':''));
 assert.equal(recovered.status(),200);
 assert.equal(await page.locator('script[src*="pwa-bootstrap"]').count(),1);
 assert.equal(await page.locator('h1').count(),0);
 if(mode==='wp')await page.locator('canvas').first().waitFor({state:'visible'});
 await page.waitForTimeout(900);
 assert.equal(writes,0);
 console.log(mode,'root, index, public fallback, POST 503, online return PASS');
 await page.close();
 }finally{server.closeAllConnections();server.close()}
 }
 }finally{await browser.close()}
})();
