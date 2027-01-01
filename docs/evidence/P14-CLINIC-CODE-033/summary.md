# ۰۳۳، تطبیق نوبت و مجوز خصوصی

Codex در ۲۰۲۶/۱۲/۳۱، macOS، Docker، WordPress 7.2 و PHP 8.3، MariaDB 10.11. فقط دادهٔ ساختگی. پایهٔ نهایی faac5a80 با تغییرات همین کارت. شواهد مکمل [وردپرس](../P14-CLINIC-CODE-033A/summary.md)، [کلاینت](../P14-CLINIC-CODE-033B/summary.md) و [ابزار بسته‌بندی](../P14-CLINIC-CODE-033C/summary.md).

- قبل از اصلاح، آزمون clinicProductsDoNotRequireAnEnabledBlog شکست خورد و صفحهٔ معرفی با وجود پاسخ درست REST خطای ۴۰۴ داشت. ثبت CPT معرفی از رزرو جدا شد. ثبت نوبت خصوصی ماند. دو قابلیت مستقل از وبلاگ شدند.
- اجرای مجدد فرمان Gradle کارت 033B با کد صفر، ۶۷ قابلیت، ۲۳ ناوبری، ۱۹ شبکه و ۵ مخزن موفق، JS و JVM کامپایل شدند. نبود نیاز وبلاگ با manifest ساختگی معادل بررسی شد.
- برای هر دو میزبان با assembleZip ابزار 043، SKU پایهٔ همان میزبان و به ترتیب تنها therapists، تنها booking، booking و consultation، سپس هر دو به همراه records از خانواده sku_clinic را ساختیم. هر بار هر دو پوشه محصول را کامل جایگزین کردیم و Apache را با apachectl -k graceful بازخوانی کردیم. روی سایت یک‌بارمصرف localhost با CARMILLA_009B_DISPOSABLE=yes، مجوز آزمایشی و جدول 005، ابتدا قالب تنها، بعد افزونه با Twenty Twenty-Four و در آخر هر دو فعال شد. برای هر ترکیب php /tmp/probe.php LEVEL MODE با LEVEL از ۱ تا ۴ و MODE برابر theme یا plugin یا both اجرا شد. اسکریپت روی محیط واقعی اجرا نشود. حساب مشترک ساختگی تا حذف محیط می‌ماند.
- ۴۸ درخواست HTTP موفق از نظر انتظار. پنج پرچم مانیفست و زمان‌های REST و صفحهٔ واقعی با DOM بررسی شد. سه منع ثبت ۴۰۳ و ۹ رزرو ۲۰۱ با بررسی شناسه در پایگاه داده. فقط در سه ترکیب دارای پرونده یادداشت در دیتابیس و پاسخ بود. شناسهٔ فرم در CSS هم دیده می‌شد و آزمون را به بررسی عنصر واقعی تغییر دادیم.
- برای تکمیل پذیرش کلاینت در staging، نسخهٔ ساخته‌شده برای همان tenant را به هر سه میزبان وصل کنید، معرفی، رزرو و جلسه را به‌ترتیب امتحان کنید. فقط با پرونده یادداشت و فقط با جلسه لینک مجاز باشد. روان‌سنجی بدون خرید دیده نشود. این دور HTML وردپرس و JVM مستقل بررسی شدند. تعامل کامل کلاینت نصب‌شده با همان سرور تأیید نشده است. پذیرش نهایی در گیت 032 باقی ماند. برای بازگشت ابتدا قابلیت خصوصی را ببندید و جفت بسته و کلاینت سازگار پیشین را برگردانید.

```text
theme 1 manifest, detail, HTML and POST OK
plugin 1 manifest, detail, HTML and POST OK
both 1 manifest, detail, HTML and POST OK
theme 2 manifest, detail, HTML and POST OK
plugin 2 manifest, detail, HTML and POST OK
both 2 manifest, detail, HTML and POST OK
theme 3 manifest, detail, HTML and POST OK
plugin 3 manifest, detail, HTML and POST OK
both 3 manifest, detail, HTML and POST OK
theme 4 manifest, detail, HTML and POST OK
plugin 4 manifest, detail, HTML and POST OK
both 4 manifest, detail, HTML and POST OK
```

[بازآزمون فاز ۱۴ در ۱ ژانویهٔ ۲۰۲۷](../P14-CLINIC-DATA-005/recheck-20270101/summary.md).
