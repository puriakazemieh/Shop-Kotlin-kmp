# Evidence for P08-PWA-CODE-011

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
