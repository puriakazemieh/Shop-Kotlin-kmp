<div dir="rtl" align="right">

# نگاشت مشترک SMS در Theme و Bridge

خط مبنا ZIPهای `6cbb213d` با WordPress `6.4.3`، PHP `8.1.27`، WooCommerce `8.9.3` و MariaDB `10.6.28` بود. هر سه حالت در خط مبنا نگاشت جدید request و فیلد پاسخ را اعمال نکردند. [نتیجهٔ قبل](mapping-before.json)

روش HTTP، نام و scheme هدر credential، دو کلید JSON برای گیرنده و متن، و فیلد شناسهٔ پاسخ در هر دو فرم تنظیمات به‌صورت مشترک در دسترس‌اند. تنظیمات موجود با پیش‌فرض‌های `Authorization: Bearer`، `recipient` و `text` کار می‌کنند. فیلدهای بدنهٔ تکراری یا نامعتبر به پیش‌فرض بازمی‌گردند و هدر کنترل انتقال مانند `Host` به‌عنوان هدر credential پذیرفته نمی‌شود. راز آشکار در فرم، دادهٔ redacted یا نتیجهٔ ارسال قرار نمی‌گیرد.

در سه نصب واقعی، نگاشت PUT و کلیدهای سفارشی، شناسهٔ پاسخ، فرم و رد پیکربندی نامعتبر پاس شدند. سپس سرویس HTTPS یک‌بارمصرف با گواهی مورد اعتماد فقط در fixture، درخواست را از مسیر عادی HTTP وردپرس دریافت کرد. سه حالت پاسخ `201` و شناسهٔ صحیح را اعمال کردند و پاسخ `400` را خطا اعلام کردند. [ماتریس تنظیمات و دو میزبان](mapping-after.json) · [اجرای HTTPS](https-provider.json)

آزمون سازگاری secret keyed/keyless و smoke پیام‌رسانی موفق بودند. Plugin Check `2.1.0` روی ZIP اصلاح‌شده با ۳۷۵ یافتهٔ منطبق با خط مبنا و صفر مورد خارج از سیاست پاس شد. گزارش GitNexus برای `MessageSender` و `MessageSettings` ریسک `CRITICAL` داشت. تغییر محدود به نگاشت SMS و واگذاری Bridge به همان فرستنده است. [نتیجهٔ سازگاری](php-compat.txt) · [Plugin Check](plugin-check-baseline.txt)

```powershell
node docs/evidence/P06-MESSAGE-CODE-005/verify-shared-mapping.cjs .artifacts/P04-WPPLUGIN-CODE-003
node docs/evidence/P06-MESSAGE-CODE-005/verify-shared-mapping.cjs .artifacts/P06-MESSAGE-CODE-005
node docs/evidence/P06-MESSAGE-CODE-005/verify-https-provider.cjs .artifacts/P06-MESSAGE-CODE-005
```

فرمان اول exit `1` و دو اجرای نهایی exit `0` داشتند. ZIPها با اسکریپت عادی بسته‌بندی آماده شدند. کلید، گواهی و پیام نمونه در کانتینرهای یک‌بارمصرف تولید شدند. این کارت نگاشت HTTP را می‌پذیرد و تحویل توسط ارائه‌دهندهٔ واقعی در گیت مربوط به خودش بررسی می‌شود.

</div>
