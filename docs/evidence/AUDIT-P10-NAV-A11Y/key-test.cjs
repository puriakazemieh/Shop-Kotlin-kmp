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
 async function activeDestination(){
   return page.evaluate(()=>{
     const root=document.body.shadowRoot;
     const active=root?.activeElement;
     const id=active?.getAttribute('aria-activedescendant');
     if(!id)return null;
     if(active.tagName!=='CANVAS'||active.getAttribute('aria-owns')!==id)throw Error('Unrelated focus');
     const item=root.getElementById(id);
     if(item?.getAttribute('role')!=='button')throw Error('Missing active button');
     return item.textContent.trim()||item.getAttribute('aria-label');
   });
 }
 for(let i=1;i<=4;i++){
   await page.keyboard.press('Tab');
   await page.waitForTimeout(440);
   await page.screenshot({path:out+'/'+width+'-tab'+i+'.png'});
   const label=await activeDestination();
   console.log(width,'Tab',i,label);
   if(i>=2)assert.equal(label,names[i-2]);
 }
 await page.keyboard.press('Shift+Tab');
 await page.waitForTimeout(440);
 assert.equal(await activeDestination(),'جستجو');
 await page.keyboard.press('Enter');
 await page.waitForTimeout(1200);
 await page.screenshot({path:out+'/'+width+'-enter.png'});
 assert.ok((await client.send('Accessibility.getFullAXTree')).nodes.some(n=>n.name?.value?.includes('جستجوهای پرطرفدار')));
 // Navigation may retain focus after opening search. Moving to a native input must clear it.
 const typing=await page.evaluate(()=>{
   const input=document.createElement('input');
   input.id='qa-text-field';
   document.body.shadowRoot.append(input);
   input.focus();
   return document.body.shadowRoot.activeElement===input;
 });
 assert.ok(typing);
 await page.keyboard.type('qa');
 assert.equal(await page.locator('#qa-text-field').inputValue(),'qa');
 assert.equal(await activeDestination(),null);
 assert.equal(await page.evaluate(()=>document.body.shadowRoot.querySelector('canvas').hasAttribute('aria-activedescendant')),false);
 console.log('focus',await page.evaluate(()=>[document.activeElement.tagName,document.activeElement.shadowRoot?.activeElement?.tagName]));
 await page.close();
}
}finally{await browser.close()}
})();
