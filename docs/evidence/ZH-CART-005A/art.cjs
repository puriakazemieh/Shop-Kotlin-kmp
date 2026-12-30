const { chromium } = require('playwright');
(async()=>{
 const b=await chromium.launch({channel:'chrome'});
 try {
 const p=await b.newPage({viewport:{width:800,height:800}});
 const colors=['#125678','#ac432c','#15594d','#262644'];
 for (let i=0;i<4;i++){
  const c=colors[i];
  await p.setContent(`<style>body{display:grid;place-items:center;height:100vh;margin:0;background:#f4f1ea}article{width:422px;height:575px;position:relative;overflow:hidden;transform:rotate(-10deg);border-radius:6px 24px 24px 6px;background:linear-gradient(90deg,#0003,#0000 3%,#0002 5%,#fff1 6%,transparent 25%),${c};box-shadow:0 3px #ddd2be,0 8px #fffbf1,0 11px ${c},0 30px 50px #2c1d1944}i{position:absolute;top:0;bottom:0;width:13px;background:#091128b3;right:30px;box-shadow:0 0 5px #1114}h1{margin:64px;color:#fff2cf;font:24px Georgia;letter-spacing:6px}em{position:absolute;width:130px;height:130px;border-radius:100%;background:#ffdc99;top:174px;left:${93+i*45}px}div{position:absolute;border:3px solid #ffedcaaa;border-radius:45%;height:530px;width:720px;transform:rotate(${i%2?25:-25}deg)}</style><article><h1>PAPER &nbsp;0${i+1}</h1><em></em>${Array.from({length:17},(_,k)=>'<div style="left:-100px;top:'+(287+k*15)+'px"></div>').join('')}<i></i></article>`);
  await p.screenshot({path:'paper-'+i+'.png'});
 }
 await p.setViewportSize({width:400,height:400});
 for(const theme of [true,false]){
  await p.setContent(`<!doctype html><html dir="rtl" lang="fa"><style>body{box-sizing:border-box;height:400px;margin:0;background:${theme?'#20294f':'#07443f'};color:white;padding:35px;font:17px Tahoma;text-align:right}b{color:#f9ca86;font: bold 14px Arial;letter-spacing:4px}h1{font-size:42px;margin:91px 0 6px}p{margin:0 0 53px;color:#e5ebef;font-size:20px}footer{border-top:1px solid #ffffff44;padding-top:19px;display:flex;justify-content:space-between;font:16px Arial}strong{color:#f9ca86}</style><div style="color:#f9ca86;font:bold 14px Arial;letter-spacing:4px">CARMILLA</div><h1>${theme?'کارمیلا':'کارمیلا بریج'}</h1><p>${theme?'پوسته فروشگاهی ووکامرس':'افزونه اتصال به وردپرس'}</p><footer><span>${theme?'فارسی و راست‌به‌چپ':'رابط محصولات و نوشته‌ها'}</span><strong>${theme?'WooCommerce':'REST API'}</strong></footer></html>`);
  await p.screenshot({path:(theme?'theme':'bridge')+'-400.png'});
 }
 } finally {await b.close()}
})().catch(e=>{console.error(e);process.exitCode=1});
