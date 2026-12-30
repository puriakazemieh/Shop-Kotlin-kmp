const fs=require('node:fs'),assert=require('node:assert/strict');
const {chromium}=require('playwright');
const read=name=>fs.readFileSync(name,'utf8');
const products=JSON.parse(read('zhnewplugin-products')).content;
const theme=JSON.parse(read('zhnewtheme-products')).content;
assert.equal(products.length,4);
const cards=products.map(({id,title,minPrice,minDiscountedPrice,inStock,slug})=>{
  assert.match(slug,/^paper-[1-4]$/);
  assert.match(title,/^[\u0600-\u06ff\u200c ]+$/);
  const item=theme.find(v=>v.slug===slug);
  const row={title,minPrice,minDiscountedPrice,inStock};
  for (const k of Object.keys(row)) assert.equal(item[k],row[k]);
  const png=fs.readFileSync('paper-'+(Number(slug.slice(-1))-1)+'.png').toString('base64');
  return `<article><img alt="" src="data:image/png;base64,${png}"><div><h2>${title}</h2><p>${inStock?'موجود':'ناموجود'} ‌ / ‌ ${(minDiscountedPrice??minPrice).toLocaleString('fa-IR')} ریال</p></div><pre dir="ltr">${JSON.stringify({id,...row},null,2)}</pre></article>`;
});
const html=`<!doctype html><html lang="fa" dir="rtl"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>نمونه اتصال کارمیلا بریج</title>
<style>*{box-sizing:border-box}body{background:#f4f4ee;color:#103933;margin:5% auto;font:17px/1.8 Tahoma,Arial;width:92%;max-width:1040px}h1{font-size:32px}h2{font-size:20px}article{padding:16px;border-radius:16px;background:white;display:grid;grid-template-columns:1fr 1.4fr 2fr;gap:20px;align-items:center;margin:16px 0}img{width:100%;border-radius:10px}pre{background:#103933;color:#d5f5e0;font:16px/1.7 monospace;border-radius:10px;padding:16px;margin:0;white-space:pre-wrap;overflow-wrap:anywhere}code{font-size:16px;overflow-wrap:anywhere}@media(max-width:850px){article{display:block}img{max-width:160px}pre{font-size:14px}}</style>
<h1>کارمیلا بریج ‌ / ‌ نمونه پاسخ محصولات</h1>
<p>چهار کالای آزمایشی ووکامرس و چند فیلد از پاسخ واقعی افزونه در نصب مستقل. این صفحه نمونهٔ آفلاین است.</p>
<code dir="ltr">GET /?rest_route=/carmilla/v1/api/products</code>
${cards.reverse().join('')}</html>`;
fs.writeFileSync('bridge.html',html);
(async()=>{
 const b=await chromium.launch({channel:'chrome'});
 try{
 for (const width of [390,1200]){
  const p=await b.newPage({viewport:{width,height:840}});
  await p.setContent(html);
  assert.equal(await p.evaluate(()=>document.documentElement.scrollWidth),width);
  await p.screenshot({path:'bridge-'+width+'.png',fullPage:true});
 }
 }finally{await b.close()}
})().catch(e=>{console.error(e);process.exitCode=1});
