// Render actual page navigations from an isolated HTTPS fixture with no host port.
const {chromium}=require('playwright');
const {execFileSync}=require('node:child_process');
const assert=require('node:assert/strict');
const host=process.argv[2];
assert(/^zh[a-z0-9]+theme$/.test(host));
const run=(...cmd)=>execFileSync('docker',['exec',host,...cmd],{maxBuffer:5000000,stdio:['ignore','pipe','ignore']});
const [product,cart]=run('cat','/tmp/ids').toString().trim().split(' ');
assert(/^\d+$/.test(product)&&/^\d+$/.test(cart));
(async()=>{
 const checkout=run('php','/tmp/wp-cli.phar','--allow-root','option','get','woocommerce_checkout_page_id').toString().trim();
 assert(/^\d+$/.test(checkout));
 const browser=await chromium.launch({channel:'chrome'});
 const cache=new Map();
 try{
 for(const width of [390,1366]){
  const page=await browser.newPage({viewport:{width,height:844},locale:'fa-IR',serviceWorkers:'block'});
  const jar='/tmp/live-'+width;
  run('rm','-f',jar);
  await page.route('**/*',async route=>{
   const r=route.request(),u=new URL(r.url());
   if(u.origin!=='https://127.0.0.1')return route.abort();
   if(r.resourceType()==='document'&&u.pathname==='/'&&['GET','POST'].includes(r.method())){
    if(r.method()==='POST')assert([cart,checkout].includes(u.searchParams.get('page_id')));
    const args=r.method()==='POST'?['--data-raw',r.postData()]:[];
    const body=run('curl','--cacert','/tmp/qa.crt','--max-time','30','-fsSL','--proto-redir','=https','-b',jar,'-c',jar,...args,u.href);
    return route.fulfill({contentType:'text/html; charset=UTF-8',body});
   }
   if(!/^\/(wp-content|wp-includes)\/[\w.\/-]+\.(css|js|png|jpg|jpeg|webp|svg|woff2?|ttf)$/.test(u.pathname))return route.abort();
   if(!cache.has(u.pathname)){
    try{cache.set(u.pathname,run('cat','/var/www/html'+u.pathname))}catch{return route.abort()}
   }
   const ext=u.pathname.split('.').pop();
   return route.fulfill({body:cache.get(u.pathname),contentType:({css:'text/css',js:'application/javascript',svg:'image/svg+xml',woff2:'font/woff2',woff:'font/woff',ttf:'font/ttf'})[ext]||'image/'+ext});
  });
  await page.goto('https://127.0.0.1/?post_type=product&p='+product);
  await page.locator('[name=quantity]').fill('2');
  await page.locator('form:has([name=quantity]) button[type=submit]:not([formaction])').click();
  await page.getByText('2,960,000',{exact:false}).first().waitFor({timeout:20000});
  await page.locator('input[name^="cart["]').fill('1');
  await page.locator('button[name=update_cart]').click();
  await page.getByText('1,480,000',{exact:false}).first().waitFor({timeout:20000});
  const text=await page.locator('body').innerText();
  assert(text.includes('دفتر نقطه‌ای دریا')&&!text.includes('2,960,000'));
  console.log(width,'guest form add 2, update 1 OK');
  run('rm','-f',jar);
  await page.goto('https://127.0.0.1/?post_type=product&p='+product);
  await page.locator('[name=quantity]').fill('2');
  await page.locator('button[formaction]').click();
  assert.equal(new URL(page.url()).searchParams.get('page_id'),checkout);
  await page.goto('https://127.0.0.1/?page_id='+cart);
  assert.equal(await page.locator('input[name^="cart["]').inputValue(),'2');
  assert((await page.locator('body').innerText()).includes('2,960,000'));
  console.log(width,'buy now destination and quantity OK');
  await page.close();
 }
 } finally {await browser.close()}
})().catch(e=>{console.error(e.message.slice(0,250));process.exitCode=1});
