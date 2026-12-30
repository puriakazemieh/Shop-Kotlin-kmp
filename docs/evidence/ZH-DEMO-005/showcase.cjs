// The offline preview exposes screenshots only. No cookies or WordPress HTML.
const fs=require('node:fs');
const {chromium}=require('playwright');
const assert=require('node:assert/strict');
const pages={home:'خانه',product:'محصول',cart:'سبد خرید'};
const buttons=(map,key)=>Object.entries(map).map(([value,title])=>`<button data-${key}="${value}">${title}</button>`).join('');
let shots='';
for(const screen of [1366,390]) for(const [page,title] of Object.entries(pages)){
 const image=fs.readFileSync('zhnewtheme-'+screen+'-'+page+'.png').toString('base64');
 shots+=`<img hidden id="s${screen}-${page}" alt="${title} در عرض ${screen}" width="${screen}" src="data:image/png;base64,${image}">`;
}
const html=`<!doctype html><html dir="rtl" lang="fa"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>پیش‌نمایش پوسته کارمیلا</title>
<style>body{background:#e9e9ee;color:#18284a;margin:0;text-align:center;font:16px/1.7 Tahoma,Arial}header{background:white;padding:15px}h1{font-size:23px;margin:0}p{margin:6px 0 15px}nav{display:inline-block;margin:4px 10px}button{font:inherit;color:inherit;border:0;border-radius:10px;background:#eef0f6;padding:6px 15px;margin:2px;cursor:pointer}button[aria-pressed=true]{background:#18284a;color:white}img{max-width:96%;margin:20px auto;box-shadow:0 6px 28px #18284a15}</style>
<header><h1>پوسته فروشگاهی کارمیلا</h1><p>تصاویر واقعی فروشگاه آزمایشی با داده نمونه. امکان خرید در این پیش‌نمایش وجود ندارد.</p>
<nav aria-label="صفحه">${buttons(pages,'page')}</nav><nav aria-label="نمایشگر">${buttons({desktop:'رایانه',mobile:'موبایل'},'screen')}</nav></header>
<main>${shots}</main>
<script>
let page='home',screenMode=innerWidth<600?'mobile':'desktop';
function show(){
 for(const button of document.querySelectorAll('button'))button.setAttribute('aria-pressed',String(button.dataset.page===page||button.dataset.screen===screenMode));
 for(const picture of document.images)picture.hidden=picture.id!=='s'+(screenMode==='mobile'?390:1366)+'-'+page;
}
for(const button of document.querySelectorAll('button'))button.onclick=()=>{page=button.dataset.page||page;screenMode=button.dataset.screen||screenMode;show()};
show();
</script></html>`;
fs.writeFileSync('theme.html',html);
(async()=>{
 const browser=await chromium.launch({channel:'chrome'});
 try{
 for(const width of [390,1366]){
  const p=await browser.newPage({viewport:{width,height:844}});
  await p.setContent(html);
  for(const screen of ['mobile','desktop'])for(const page of Object.keys(pages)){
   await p.click('[data-screen='+screen+']');
   await p.click('[data-page='+page+']');
   const id='s'+(screen==='mobile'?390:1366)+'-'+page;
   assert.equal(await p.locator('img:visible').count(),1);
   assert.equal(await p.locator('img:visible').getAttribute('id'),id);
   assert(await p.evaluate(()=>document.documentElement.scrollWidth===innerWidth));
  }
  console.log(width,'all 6 views OK');
 }
 }finally{await browser.close()}
})().catch(e=>{console.error(e);process.exitCode=1});
