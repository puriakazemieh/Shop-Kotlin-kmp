const {chromium}=require(process.cwd()+'/node_modules/playwright');
const {execFileSync}=require('node:child_process');
const fs=require('node:fs');
const path=require('node:path');
const assert=require('node:assert/strict');
const read=n=>fs.readFileSync(path.join(__dirname,n),'utf8').trim();
const origin=read('origin');
(async()=>{
 const browser=await chromium.launch({channel:'chrome',args:['--use-angle=swiftshader','--enable-unsafe-swiftshader']});
 try {
  for(const host of ['theme','plugin','both']){
   execFileSync('docker',['exec',read('name')+'-wp','php','/tmp/p12-switch.php',host]);
   const context=await browser.newContext({viewport:{width:1100,height:760}});
   try {
    const page=await context.newPage();
    const seen=new Set();
    const valid=new Set();
    page.on('response',async r=>{
     const url=new URL(r.url());
     if(url.origin!==origin||!url.pathname.startsWith('/wp-json/')) return;
     seen.add(url.pathname+' '+r.status());
     if(!r.ok()) return;
     try{
      const data=await r.json();
      if(url.pathname.endsWith('/client-manifest')&&data.hostMode===(host==='both'?'co-install':host)&&data.tenantId==='local-default')valid.add('manifest');
      if(JSON.stringify(data).includes('Phase 12 Synthetic Product'))valid.add('woo-product');
     }catch{}
    });
    await page.goto(origin+'/pwa/',{waitUntil:'domcontentloaded'});
    await page.locator('canvas').first().waitFor({state:'visible',timeout:45000});
    await page.waitForTimeout(2500);
    console.log(host,'browser requests', [...seen].sort().join(', '),'validated', [...valid].join(', '));
    assert(valid.has('manifest'));
    await page.screenshot({path:path.join(__dirname,'pwa-'+host+'.png')});
   } catch(e) {console.log(host,String(e).split('\n')[0]);process.exitCode=1;}
   finally {await context.close();}
  }
 }finally{await browser.close();}
})().catch(e=>{console.log(String(e));process.exitCode=1;});
