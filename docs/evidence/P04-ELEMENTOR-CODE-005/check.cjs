const {chromium}=require('playwright'),assert=require('node:assert/strict');
(async()=>{
const b=await chromium.launch({channel:'chrome'});
try{
for(const width of [390,1280]){
const p=await b.newPage({viewport:{width,height:800},hasTouch:width===390});
await p.goto('http://127.0.0.1:18840/?page_id=5',{waitUntil:'domcontentloaded'});
const summary=p.locator('.dc-primary summary');
await summary.focus();
if(width===390)await summary.tap();else await p.keyboard.press('Enter');
for(const name of ['QA-root','QA-child','QA-leaf']){
 await p.keyboard.press('Tab');
 assert.equal(await p.locator(':focus').innerText(),name);
}
const leaf=p.locator(':focus');
assert(await leaf.isVisible());
assert(await p.locator('.dc-primary').evaluate(el=>el.scrollWidth<=el.clientWidth));
await p.keyboard.press('Enter');
await p.waitForURL(/#leaf$/);
console.log('PASS',width,await p.locator('.dc-primary').evaluate(el=>getComputedStyle(el).direction));
await p.close();
}
}finally{await b.close()}
})().catch(e=>{console.error(e.message);process.exitCode=1});
