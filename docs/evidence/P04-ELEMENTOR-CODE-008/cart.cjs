const {chromium}=require('playwright'), assert=require('assert');
(async()=>{
const b=await chromium.launch({channel:'chrome'});
try{
const page=await b.newPage();
await page.goto('http://127.0.0.1:18840/?page_id=5',{waitUntil:'domcontentloaded'});
const btn=page.locator('.elementor-widget-carmilla_shop_cart button');
await Promise.all([page.waitForNavigation({waitUntil:'domcontentloaded'}),btn.click()]);
const cart=await page.request.get('http://127.0.0.1:18840/?rest_route=/wc/store/v1/cart');
const data=await cart.json();
console.log(cart.status(),data.items_count,data.items?.[0]?.id);
assert.equal(data.items_count,1);assert.equal(data.items[0].id,18);
}finally{await b.close()}
})().catch(e=>{console.error(e.message);process.exitCode=1});
