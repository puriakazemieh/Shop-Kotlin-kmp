# P09-TELEMETRY-CODE-020 Evidence

- Runtime: `POST /wp-json/carmilla/v1/telemetry/events` در WordPress QA با event synthetic `pwa_installed` پاسخ `202 {"accepted":true}` داد.
- Manual QA: 2026-10-13،qa_admin،PASS. Dashboard `Carmilla → Telemetry` bucket `2026-10-13|local-default|pwa|pwa_installed` با count `1` را نمایش داد.
- Privacy: تنها aggregate ذخیره شد؛ payload هویتی،پرداخت یا سلامت وارد Evidence نشده است.

## ۲۰۲۶-۱۲-۳۰ · 7ebb54f8 · بازآزمایی backend

در نصب دورریختنی AUDIT-P09 با WordPress 6.4.3 و PHP 8.1، فایل اصلاح‌شده را در includes افزونه جایگزین کنید. فقط در نصب محلی مجزا با home_url برابر http://localhost:8080 و دادهٔ مصنوعی، loopback.php را از ریشه وردپرس با CARMILLA_DISPOSABLE=yes به PHP CLI بدهید. این تست روی aggregate موقت می‌نویسد و مقدار قبلی را بازمی‌گرداند. php -l موفق بود. با wp_set_current_user و فراخوانی مستقیم render_admin_page برای مهمان خروجی خالی و برای مدیر ستون Bucket مشاهده شد. این قسمت تست مرورگر نیست.

فقط رضایت boolean واقعی پذیرفته می‌شود. tenant مطابق cb_manifest_tenant_id یا پیش‌فرض local-default بسته‌های محلی است. مبدأ جداگانه باید در CB_ALLOWED_ORIGINS یا فیلتر carmilla_bridge_allowed_origins باشد. Android بدون Origin مجاز است. این کنترل احراز هویت دستگاه نیست. سقف اولیه ۱۲۰ رویداد در دقیقه برای هر نوع کلاینت روی سایت مشترک است و transient در رقابت هم‌زمان تضمین اتمی ندارد. سیاست باید پیش از بار واقعی ارزیابی شود.

```text
positive 202 expected=202
opt-out 400 expected=400
string-false 400 expected=400
number 400 expected=400
unknown 400 expected=400
extra 202 expected=202
invalid-tenant 400 expected=400
wrong-tenant 400 expected=400
foreign-origin 403 expected=403
no-origin 403 expected=403
android 202 expected=202
limited 429 expected=429
aggregate-and-retention PASS
```
