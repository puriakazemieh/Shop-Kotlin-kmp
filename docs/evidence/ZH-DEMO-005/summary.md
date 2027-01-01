# نمونه دیداری و آزمون نسخه 0e1f0948

۳۰ دسامبر ۲۰۲۶ · Codex · Chrome، Docker Linux arm64، فارسی، HTTPS محلی. فایل‌های نصب گزارش [خرید](../ZH-CART-005A/summary.md) و [افزونه](../ZH-QA-003/summary.md) بدون دستکاری استفاده شدند. نخست روی دو نصب تک‌محصولی با PHP 8.1.27 و MariaDB 10.6.28 و سپس با هر دو ZIP از صفر روی دو نصب کاملاً جدا با MariaDB 10.11.20 و PHP 8.1.27 اجرا شد. وردپرس 7.2، ووکامرس 11.4.2. در نصب مجدد تمیز با پیشوند zhclean پیش از داده‌گذاری، ۱۶ پاسخ موفق و دو رد ۴۰۱، دو manifest پایه و دو manifest فروشگاهی، مبلغ دلار و قیمت دو عدد مطابق [روش آزمون](../ZH-QA-003/summary.md) بود. پس از داده‌گذاری، آزمون فرم live.cjs در هر دو عرض موفق بود.

## بازتولید عکس و داده

پس از اجرای آزمون اولیه با پیشوند zhnew، اسکریپت‌های همین پوشه و [کارت سبد](../ZH-CART-005A/) را به دایرکتوری موقت آزمون کنار api.sh ببرید. NODE_PATH را به node_modules ریشه پروژه تنظیم کنید. فقط روی دو نصب موقت ساخته‌شده در آن دستور اجرا کنید. داده‌ها از صفر ساخته می‌شوند. استفاده در سایت موجود مجاز نیست.

```bash
set -eu
node art.cjs
for h in zhnewtheme zhnewplugin; do
  COPYFILE_DISABLE=1 tar -cf - paper-*.png demo.php | docker exec -i "$h" tar -xf - -C /tmp
  docker exec -e CARMILLA_QA=isolated "$h" php /tmp/wp-cli.phar --allow-root --url=https://127.0.0.1 eval-file /tmp/demo.php
  docker exec "$h" bash /tmp/http.sh 127.0.0.1
  for page in home cart product; do docker cp "$h:/tmp/$page" "$h-$page"; done
done
bash api.sh zhnew
docker exec -i zhnewtheme bash <cart.sh
node live.cjs zhnewtheme
node gallery.cjs zhnewtheme
node preview.cjs
node showcase.cjs
zip -Xq press-theme.zip theme-400.png zhnewtheme-{390,1366}-{home,product,cart}.png theme.html
zip -Xq press-bridge.zip bridge-{400,390,1200}.png bridge.html
unzip -tq press-theme.zip
unzip -tq press-bridge.zip
```

## مشاهده

- دو تصویر شاخص ۴۰۰ در ۴۰۰ با گوشه بالای چپ آزاد. تصاویر دفترها از طراحی محلی HTML و CSS ساخته شدند. نام و قیمت کالاها ساختگی‌اند.
- داده هر دو میزبان برای هر چهار عنوان و قیمت عادی، تخفیف و موجودی تطبیق داشت. API مدیریت برای مهمان در هر دو نصب کد ۴۰۱ داد. پیش‌نمایش افزونه فقط فیلدهای منتخب از پاسخ واقعی نصب مستقل و تصویر محلی کالا را نشان می‌دهد. صفحه مدیریت یا قابلیت همراه افزونه نیست.
- هر شش نمای پوسته راست‌به‌چپ با عرض صحیح و قیمت مورد انتظار بود. آزمون POST سبد ۲۰۰ داد و جمع از ۲٬۹۶۰٬۰۰۰ به ۱٬۴۸۰٬۰۰۰ ریال رسید. خانه، محصول و سبد از HTML مهمان و فایل‌های محلی بازپخش شدند. فایل آفلاین پوسته فقط تصویر دارد و هر شش انتخاب در هر دو عرض بدون سرریز کار کرد. تصویر محصول و سبد و پیش‌نمایش داده به‌صورت دیداری بازبینی شدند. آرشیوهای معرفی هر دو بدون خطای فشرده‌سازی بودند.
- خروجی‌های press برای معرفی هستند و نباید در بسته خریدار قرار گیرند. فایل‌های draft راهنما و ZIP نصب را دارند. نصب‌کننده دمو در آنها نیست. داده خام وردپرس، پایگاه داده و کوکی در آرشیوها قرار نگرفتند. استقرار عمومی، تطبیق بعد از بارگذاری در پنل و آزمون Duplicator روی دامنه نهایی انجام نشدند. [مراحل فروشنده](../../business/zhaket/launch.md) و [مانع انتشار](../ZH-README-003A/summary.md) همچنان برقرارند.

## اجرای نهایی با نسخه پیشنهادی میزبان

پیشوند zhfinal و تصاویر wordpress:php8.3-apache و mariadb:10.11 را با همان setup.sh و فایل‌های فارسی اجرا کردیم. PHP 8.3.38 و MariaDB 10.11.20 و WordPress 7.2 و WooCommerce 11.4.2 ثبت شدند. SHA-256 داخل دو کانتینر به‌ترتیب dcfb6d202e31789880a5d43211293cff0b5542c2c5759f938a97b20d2635edf4 و c78b7c375c2e96c00ce1de3cb0b1729c14b2826c8ad39e8570164e5495b067d4 بود. در دو نصب خالی قبل از داده دمو، verify.py و بررسی قیمت دلاری هر سه صفحه موفق شد. ۱۶ پاسخ ۲۰۰ و دو پاسخ ۴۰۱ انتظاررفته ثبت شد. سپس demo.php در هر دو و live.cjs روی zhfinaltheme اجرا شدند. در ۳۹۰ و ۱۳۶۶ افزودن دو عدد، کاهش به یک و انتقال دو عدد به خرید فوری موفق بود. پاسخ مدیریت مهمان برای هر دو پس از داده‌گذاری نیز ۴۰۱ ماند. در لاگ دو وب‌سرور تعداد پیام‌های PHP Fatal، Warning، Parse error و Deprecated صفر بود.
