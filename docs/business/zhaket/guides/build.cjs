// Run from repository root after checking the two release candidates.
const fs = require('node:fs');
const path = require('node:path');
const crypto = require('node:crypto');
const {execFileSync} = require('node:child_process');
const {chromium} = require('playwright');
const assert = require('node:assert/strict');
const source = path.resolve(process.argv[2]);
const template = fs.readFileSync(path.join(__dirname, 'help.html'), 'utf8');
const configs = [
  {slug:'theme', title:'پوسته فروشگاهی', version:'0.8.0', folder:'2- Themes', docs:'5- Documentation',
   sha:'0346762f8e1c856e23f886d9fa071b1fc7b6189b2e3ad4c16c5008324d9faea7',
   type:'پوسته', menu:'نمایش ← پوسته‌ها', path:'wp-content/themes/carmilla-theme/style.css',
   independent:'نیازی به افزونه کارمیلا بریج ندارید.', rollback:'پوسته پیشین را فعال و نسخه سالم را برگردانید.',
   usage:`<h1>آزمایش خرید بدون پرداخت</h1>
<h2>۱ ‌ · ‌ ساخت فروشگاه آزمایشی</h2>
<p>راه‌اندازی ووکامرس را تمام کنید. واحد پول، تعداد اعشار، منطقه زمانی و مالیات را بررسی کنید. از «محصولات ← افزودن»، یک محصول ساده موجود با قیمت عادی ۱۰۰ و ویژه ۸۰ بسازید. یک دسته و تصویر مجاز انتخاب و محصول را منتشر کنید.</p>
<h2>۲ ‌ · ‌ تنظیم سبد خرید</h2>
<p>برگه‌ای با بلوک کد کوتاه و متن زیر بسازید. در ووکامرس، پیکربندی، پیشرفته، آن را به‌عنوان برگه سبد خرید انتخاب کنید. بلوک جدید سبد را در همان برگه قرار ندهید.</p>
<code>[woocommerce_cart]</code>
<h2>۳ ‌ · ‌ کنترل نتیجه</h2>
<p>در پنجره خصوصی محصول را باز و دو عدد اضافه کنید. بدون هزینه ارسال، مالیات یا کوپن، جمع کالا باید ۱۶۰ واحد باشد. تعداد را به یک تغییر دهید و سبد را به‌روز کنید. جمع باید به ۸۰ برسد. اگر پیام‌ها فارسی نیستند، زبان سایت و ترجمه ووکامرس را بررسی کنید.</p>`},
  {slug:'bridge',title:'افزونه بریج',version:'1.0.0',folder:'1- Plugin',docs:'3- Documentation',
   sha:'c78b7c375c2e96c00ce1de3cb0b1729c14b2826c8ad39e8570164e5495b067d4',
   type:'افزونه',menu:'افزونه‌ها',path:'wp-content/plugins/carmilla-bridge/carmilla-bridge.php',
   independent:'پوسته فعلی را نگه دارید. برای بررسی اولیه پوسته پیش‌فرض کافی است.',rollback:'افزونه را غیرفعال و نسخه قبلی را نصب کنید. ارتباط کلاینت هنگام غیرفعال بودن قطع می‌شود.',
   usage:`<h1>بررسی اتصال کلاینت</h1>
<h2>۱ ‌ · ‌ تشخیص میزبان</h2>
<p>در نصب مستقل با پوسته پیش‌فرض، مسیر زیر را بعد از نشانی وردپرس باز کنید. پاسخ باید از نوع JSON باشد و مقدار <code>hostMode</code> برابر <code>plugin</code> باشد.</p>
<code>/?rest_route=/carmilla/v1/client-manifest</code>
<h2>۲ ‌ · ‌ بررسی نوشته و محصول</h2>
<p>یک نوشته عمومی منتشر کنید. برای آزمون محصول، ووکامرس را فعال و یک محصول ساده با قیمت عادی و ویژه منتشر کنید. در مسیرهای زیر، عنوان نوشته و عنوان و قیمت محصول را با پیشخوان بسنجید.</p>
<code>/?rest_route=/carmilla/v1/api/blogs</code><br>
<code>/?rest_route=/carmilla/v1/api/products</code>
<h2>۳ ‌ · ‌ رفع خطای اتصال</h2>
<p>اگر به‌جای داده، صفحه ورود یا خطا می‌بینید، نشانی نصب و دسترسی مسیر عمومی را با میزبان بررسی کنید. برای ورود توکنی، مدیر سرور باید مقدار محرمانه و یکتای <code>CB_JWT_SECRET</code> را در <bdi>wp-config.php</bdi> تعریف کند. آن را در کلاینت نگذارید.</p>`}
];
(async () => {
  const browser = await chromium.launch({channel:'chrome'});
  try {
    for (const item of configs) {
      const zip = 'carmilla-' + item.slug + '.zip';
      const bytes = fs.readFileSync(path.join(source,zip));
      assert.equal(crypto.createHash('sha256').update(bytes).digest('hex'),item.sha);
      const html = template.replace(/{{(\w+)}}/g, (_,key) => ({...item,zip})[key]);
      assert(!/undefined|{{/.test(html));
      const dir = fs.mkdtempSync(path.join(source, '.stage-'));
      const manual = item.docs+'/index.html', install = item.folder+'/'+zip;
      try {
        for (const folder of [item.folder,item.docs]) fs.mkdirSync(path.join(dir,folder));
        fs.writeFileSync(path.join(dir,manual),html);
        fs.writeFileSync(path.join(dir,install),bytes);
        const page = await browser.newPage();
        await page.setContent(html);
        await page.emulateMedia({media:'print'});
        const pdf = await page.pdf({preferCSSPageSize:true,printBackground:true});
        await page.close();
        fs.writeFileSync(path.join(dir,'Help.pdf'),pdf);
        const file = 'draft-'+item.slug+'.zip';
        const run = (cmd,...args) => execFileSync(cmd,args,{cwd:dir});
        run('zip','-Xq',file,install,manual,'Help.pdf');
        run('unzip','-tq',file);
        assert(run('unzip','-p',file,install).equals(bytes));
        assert(run('unzip','-p',file,'Help.pdf').equals(pdf));
        assert.equal(run('unzip','-p',file,manual).toString(),html);
        fs.renameSync(path.join(dir,file),path.join(source,file));
        fs.writeFileSync(path.join(source,item.slug+'-Help.pdf'),pdf);
        console.log(file,'verified');
      } finally { fs.rmSync(dir,{recursive:true,force:true}); }
    }
  } finally { await browser.close(); }
})().catch(error=>{console.error(error);process.exitCode=1});
