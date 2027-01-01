# آزمون مستقل نامزدهای ژاکت

۳۰ دسامبر ۲۰۲۶ · Codex · مبدأ ea918305، نصب مستقیم از ZIP روی دو شبکه داخلی مستقل Docker لینوکس arm64 با HTTPS محلی و بررسی گواهی. هر نصب با پایگاه خالی، وردپرس فارسی 7.2 و پوسته پیش‌فرض Ipsum شروع شد. PHP 8.1.27 و MariaDB 10.6.28. مرحله دوم با WooCommerce 11.4.2 و ترجمه فارسی آن بود. شناسه‌ها SHA-256 هستند.

- carmilla-theme.zip · 0.8.0 · 0346762f8e1c856e23f886d9fa071b1fc7b6189b2e3ad4c16c5008324d9faea7
- carmilla-bridge.zip · 1.0.0 · c78b7c375c2e96c00ce1de3cb0b1729c14b2826c8ad39e8570164e5495b067d4

## بازتولید

فایل‌های این پوشه، دو ZIP و wp-cli.phar نسخه 2.12.0 را به پوشه موقت جدا ببرید. چهار فایل زیر را با نام‌های سمت چپ بدون بازکردن ذخیره کنید.

- [core.zip](https://downloads.wordpress.org/release/wordpress-7.2.zip)
- [fa.zip](https://downloads.wordpress.org/translation/core/7.2/fa_IR.zip)
- [wc.zip](https://downloads.wordpress.org/plugin/woocommerce.11.4.2.zip)
- [wcfa.zip](https://downloads.wordpress.org/translation/plugin/woocommerce/11.4.2/fa_IR.zip)

نام‌های زیر باید آزاد باشند. setup محتوای پیش‌فرض تصویر را در volume تازه با فایل‌های نسخه آزمون جایگزین می‌کند. برای اجرای تصویری Chrome و NODE_PATH به node_modules پروژه با Playwright لازم است.

```sh
bash setup.sh zhnewtheme theme wordpress:6.4.3-php8.1-apache mariadb:10.6
bash setup.sh zhnewplugin plugin wordpress:6.4.3-php8.1-apache mariadb:10.6
bash api.sh zhnew
python3 verify.py zhnew
node visual.cjs zhnewtheme
docker rm -fv zhnewtheme zhnewtheme-db zhnewplugin zhnewplugin-db
docker network rm zhnewtheme zhnewplugin
```

## نتیجه

در هر نصب، خانه و manifest پیش از ووکامرس، محصول و افزودن دو عدد به سبد با کوکی، خانه و manifest پس از ووکامرس، محصولات و نوشته‌ها HTTP 200 دادند. مدیریت محصولات برای مهمان در هر دو HTTP 401 داد. مجموع ۱۸ بررسی. فقط میزبان مورد انتظار فعال بود و ویژگی فروشگاه با فعال‌سازی ووکامرس روشن شد. قیمت 32.75 و 22.35 در هر دو API درست بود. در پوسته [محصول](product.png) و [سبد](cart.png) مبلغ 44.70 دلار برای دو عدد را تأیید کردند. در لاگ هر دو وب‌سرور صفر PHP Fatal، Warning و Parse error دیده شد.

در Chrome با بازپخش HTML همان پاسخ‌ها و دارایی محلی پوسته، عرض محتوا در صفحه اصلی، محصول و سبد برای ۳۹۰ و ۱۳۶۶ دقیقاً برابر عرض پنجره بود. راست‌به‌چپ و قیمت در شش حالت بررسی شد. این مرحله کلیک زنده یا پرداخت نبود. داده مصنوعی است. [متن پوسته](../../business/zhaket/theme.md)، [افزونه](../../business/zhaket/plugin.md) و [برنامه فروش](../../business/zhaket/launch.md) پیش‌نویس هستند. آزمون جای بررسی بسته نصب آسان، دموی عمومی، ویرایشگر تجاری، گیت Plugin Check یا پذیرش ژاکت را نمی‌گیرد.
