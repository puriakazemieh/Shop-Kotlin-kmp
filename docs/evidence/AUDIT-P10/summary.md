# ممیزی عرضه و بسته‌ها

۳۰ دسامبر ۲۰۲۶، مبنا `3d109dfe`. آزمایش در Docker محلی macOS، روی دادهٔ ساختگی، بدون دسترسی به شبکهٔ بیرونی. این رکورد دامنهٔ اجرای حاضر را مشخص می‌کند و گیت فروش یا مجوز انتشار نیست.

## محیط و بازتولید وردپرس

WordPress 6.4.3 روی Apache، PHP 8.1.27، MariaDB 10.6 و WooCommerce 8.5.2. در نصب موقت، مطابق wordpress-integration.yml هستهٔ wordpress/packages/carmilla-core را در packages/carmilla-core هر دو میزبان کپی کنید. آدرس سایت http://localhost و ساختار پیوند /%postname%/ است. از /var/www/html در کانتینر با `php PATH` هر فایل را اجرا کنید. در جدول، c/ معادل wp-content/plugins/carmilla-bridge/packages/carmilla-core/tests/ و b/ و t/ به ترتیب tests/ افزونه و پوستهٔ نصب‌شده‌اند. دستورهای وابسته به HTTP روی loopback همان کانتینر اجرا شدند.

روی Apache محلی ماژول headers فعال شد. چهار دستور Apache در docs/operations/PWA_DEPLOYMENT_RUNBOOK.md در .htaccess پوشهٔ qa-pwa کنار index.html واقعی قرار گرفت و curl -sSI http://127.0.0.1/qa-pwa/index.html نتیجهٔ زیر را داد. این پاسخ جای پروکسی واقعی یا صفحه‌خوان را نمی‌گیرد. گیت 018 و انتشارهای 012 و 019 بازند. 023 تاریخچهٔ ساخت نسخهٔ قدیمی است.

با node tools/wordpress-packaging/assemble-sku-zip.cjs --host HOST --out ZIP برای theme و plugin، هر دو ZIP پایه باز و در وردپرس آزمایشی فعال شدند. در Theme-only صفحهٔ اصلی و در Plugin-only با Twenty Twenty-Four مانیفست HTTP 200 بودند. با وجود ۱۴ تست سبز بسته‌ساز، class_exists برای CB_Academy_Controller و CB_Clinic_Controller و CB_Psychtest_Controller در plugin پایه true بود. اسکریپت فقط پوشهٔ core را حذف می‌کرد. در پوسته نیز فایل‌های JS و قالب‌های اختصاصی باقی بودند. 043 و 009 بازند تا حذف فیزیکی همهٔ ماژول‌های خارج از SKU و اعتبارسنجی مستقل RC تکمیل شود.

در 004 و 005 راهنمای کپی پوشهٔ سورس هسته را جا می‌اندازد. در 006 ادعای آمادگی تولید بدون گیت وجود داشت. 008 فقط ادعای cron و آدرس داشت، بدون گزارش reset و مسئول uptime. دسترسی مدیریت دمو و مجوز بازنشانی سرویس واقعی موجود نیست. بازبینی‌های فنی مستقل از تأیید قیمت و ویدئو انجام می‌شوند.


```text
HTTP/1.1 200 OK
Content-Security-Policy: frame-ancestors 'none';
X-Frame-Options: DENY
X-Content-Type-Options: nosniff
Referrer-Policy: strict-origin-when-cross-origin
```


```text
P04-CI-CODE-043 (Node Packager): 14 passed, 0 failed.
```
