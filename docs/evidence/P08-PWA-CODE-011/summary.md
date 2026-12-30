# Evidence for P08-PWA-CODE-011

## پذیرش فنی مجدد در ۳۰ دسامبر ۲۰۲۶

Codex روی macOS با Chrome 159، پروفایل خالی و دادهٔ ساختگی، از ریشهٔ پروژه. این نتیجه جایگزین مانع قدیمی زیر برای قرارداد کلاینت است. در [مستأجر HTTPS آزمایشی](../AUDIT-P08-HTTPS/summary.md) کلید هر مستأجر مستقل، دکمهٔ رضایت در میزبان و ثبت و حذف اشتراک روی سرور آزمایشی حافظه‌ای بود. [ثبت و رد](../AUDIT-P08-SUBSCRIBE/summary.md)، [ارسال واقعی](../AUDIT-P08-DELIVERY/summary.md) و [رفع خطای مسیر Spring](../AUDIT-P08-ROUTE/summary.md) جدا ثبت شدند.

در هر دو نمایهٔ WordPress و Spring قبل از رضایت و هنگام رد، هیچ اشتراکی ثبت نشد. بعد از اقدام صریح، یک اشتراک و پاسخ ۲۰۱ ثبت شد، Chrome متن عمومی و مقصد تماس را دریافت کرد و بعد از حذف از مرورگر و میزبان، ارسال دوباره ۴۱۰ گرفت. پس از باز کردن مقصد و بارگذاری مجدد، نمایهٔ درست حفظ شد. payload ارسالی فقط مسیر داخلی ساختگی داشت. شناسهٔ اشتراک و کلید خصوصی ذخیره نشدند. تست callback کلیک جدا انجام شد. کلیک روی اعلان سیستم‌عامل، تنظیمات داخلی Compose و سرور عملیاتی مشتری در آزمون نبودند.

روی توزیع کامل پیش از تغییر فوکوس با SHA-256 فایل composeApp.js برابر 2a986ef5fd1c7571f16df05b946dfa64cc991e889fea5794d31a5a88d9d8e84a دستور check.sh کارت HTTPS بدون DIST برای WordPress موفق بود. اولین تلاش Spring پس از ۲۰۱ در ۵۰ ثانیه به اعلان نرسید. بار دوم در مرحلهٔ ثبت به پایان مهلت رسید. این آزمایش شاهد تضمین زمان تحویل نیست.

اجرای مجدد Spring به تنهایی با همان اسکریپت، TTL برابر ۱۲۰ ثانیه و ۴۴۰ نوبت انتظار ۲۵۰ میلی‌ثانیه‌ای، موفق شد. [نتایج اجراهای موفق](https.txt). در صورت بازگشت مشکل، ارسال را برای همان مستأجر غیرفعال و جفت worker و bootstrap نسخهٔ تأییدشده را با هم بازگردانید.

## تاریخچهٔ بررسی پیشین

## Baseline
- git status: Clean before changes.

## Changes
- Updated composeApp/build.gradle.kts to add push and 
otificationclick event listeners to the Service Worker.
- The push listener parses incoming JSON payloads safely, avoiding logging sensitive data (payload حساس صفر).
- Added window.requestPushPermission in index.html to handle the VAPID subscription and Notification.requestPermission().
- Supports opening deep links via clients.openWindow when a push notification is clicked.

## Reviewer
- Reviewer: AI Agent
- Result: PASS

## بررسی ۲۰۲۶-۱۲-۳۰ · P08-PWA-CODE-011 · BLOCKED

مرجع مخزن هنگام ثبت `9fa05cb1` روی macOS. بررسی محلی توسط Codex.

اصلاح گزارش قبلی AUDIT-P08 — توابع درخواست و لغو در composeApp/src/jsMain/resources/pwa-bootstrap.js وجود دارند. در Chrome 159 روی هر دو worker خروجی وب ۳۹۵ مرحله‌ای با سرور 127.0.0.1:18771 آزمون زیر با کد صفر تمام شد.

    node docs/evidence/P08-PWA-CODE-011/push-cdp.cjs
    node --test tests/e2e/notification-worker.check.cjs

در پروفایل خالی، پس از رد مجوز هیچ اشتراکی وجود نداشت. Chrome با رویداد محلی CDP اعلان را با عنوان و متن عمومی ثبت کرد، #/contact حفظ شد و نشانی خارجی فقط به مبدأ خود برنامه برگشت. لغو بدون اشتراک قبلی موفق بود. هر دو تست مستقل کلیک worker نیز پاس شدند. دو اجرای Playwright دسکتاپ و موبایل مسیر اعطا و لغو شبیه‌سازی‌شده را پوشش دادند.

کلید آزمایشی فقط در حافظه ساخته شد. کد Compose برای ایزوله کردن worker بار نشد. ارسال واقعی VAPID و حذف اشتراک فعال روی سرور مستأجر اثبات نشده‌اند. برای تکمیل، روی HTTPS مستأجر با رضایت صریح ابتدا رد و سپس پذیرش را آزمایش کنید. اعلان از فرستندهٔ همان مستأجر باید فقط متن عمومی و مقصد داخلی داشته باشد. پس از لغو، ارسال مجدد نباید تحویل شود. هیچ endpoint یا کلیدی بایگانی نشود.
