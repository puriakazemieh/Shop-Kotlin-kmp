const {chromium}=require('playwright');
const assert=require('node:assert/strict');
const fs=require('node:fs');
const out='.artifacts/a11y';
const origin='http://127.0.0.1:'+(process.env.QA_PORT||18771);
fs.mkdirSync(out,{recursive:true});
(async()=>{
const browser=await chromium.launch({channel:process.env.CHROME_CHANNEL||undefined,args:['--no-proxy-server','--enable-unsafe-swiftshader','--use-angle=swiftshader']});
try{
for(const width of [1200,390]){
 const page=await browser.newPage({serviceWorkers:'block',viewport:{width,height:720}});
 await page.route('**/*',r=>{
   const url=new URL(r.request().url());
   if(url.origin===origin)return r.continue();
   const headers={'Access-Control-Allow-Origin':origin,'Access-Control-Allow-Credentials':'true'};
   if(url.pathname.endsWith('/client-manifest'))return r.fulfill({headers,json:{schemaVersion:1,manifestVersion:'1.0.1',tenantId:'local-default',backendProfile:'WORDPRESS',features:{'commerce.core':false,'commerce.physical':false,'content.blog':true}}});
   return r.fulfill({status:401,headers});
 });
 const client=await page.context().newCDPSession(page);
 await client.send('Accessibility.enable');
 await page.goto(origin+'/');
 await page.locator('canvas').first().waitFor();
 await page.waitForTimeout(3800);
 const ax=await client.send('Accessibility.getFullAXTree');
 const names=ax.nodes.filter(n=>!n.ignored && n.role.value==='button').map(n=>n.name.value);
 console.log(width,names);
 assert.deepEqual(names,['خانه','جستجو','پروفایل']);
 for(let i=1;i<=3;i++){
   await page.keyboard.press('Tab');
   await page.waitForTimeout(440);
   await page.screenshot({path:out+'/'+width+'-tab'+i+'.png'});
 }
 await page.keyboard.press('Enter');
 await page.waitForTimeout(1200);
 await page.screenshot({path:out+'/'+width+'-enter.png'});
 assert.ok((await client.send('Accessibility.getFullAXTree')).nodes.some(n=>n.name?.value?.includes('جستجوهای پرطرفدار')));
 console.log('focus',await page.evaluate(()=>[document.activeElement.tagName,document.activeElement.shadowRoot?.activeElement?.tagName]));
 await page.close();
}
}finally{await browser.close()}
})();
