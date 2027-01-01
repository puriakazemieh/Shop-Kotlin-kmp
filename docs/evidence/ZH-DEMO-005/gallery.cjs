const {chromium}=require('playwright');
const fs=require('fs'), path=require('path');
const {execFileSync}=require('child_process');
(async()=>{
 const browser=await chromium.launch({channel:'chrome',headless:true});
 try{
 const host=process.argv[2];
 const cache=new Map();
 for(const width of [390,1366]){
  const tab=await browser.newPage({viewport:{width,height:width===390?844:860},locale:'fa-IR',serviceWorkers:'block'});
  await tab.route('**/*',async route=>{
   let u=new URL(route.request().url());
   if(u.origin!=='https://127.0.0.1')return route.abort();
   if(route.request().resourceType()==='document')return route.fulfill({contentType:'text/html; charset=UTF-8',body:fs.readFileSync(host+'-'+u.pathname.slice(1))});
   if(!/^\/(wp-content|wp-includes)\/[\w.\/-]+\.(css|js|png|jpg|jpeg|webp|svg|woff2?|ttf)$/.test(u.pathname))return route.abort();
   if(!cache.has(u.pathname)){
     try{cache.set(u.pathname,execFileSync('docker',['exec',host,'cat','/var/www/html'+u.pathname],{maxBuffer:5e6,stdio:['ignore','pipe','ignore']}))}catch{return route.abort()}
   }
   let ext=path.extname(u.pathname).slice(1)
   return route.fulfill({body:cache.get(u.pathname),contentType:({css:'text/css',js:'application/javascript',svg:'image/svg+xml',woff2:'font/woff2',woff:'font/woff',ttf:'font/ttf'})[ext]||'image/'+ext})
  })
  for(let page of ['product','cart','home']){
   await tab.goto('https://127.0.0.1/'+page,{timeout:120000});
   await tab.evaluate(()=>document.fonts.ready)
   let result=await tab.evaluate(()=>[document.documentElement.dir,document.documentElement.scrollWidth,document.body.innerText.includes('دفتر نقطه‌ای دریا'),document.body.innerText.includes(location.pathname==='/cart'?'2,960,000':'1,480,000')])
   console.log(host,width,page,result)
   await tab.waitForTimeout(800);await tab.screenshot({fullPage:page==='home',path:host+'-'+width+'-'+page+'.png'})
  }
  await tab.close()
 }
 }finally{await browser.close()}
})().catch(e=>{console.error(e.message);process.exitCode=1})
