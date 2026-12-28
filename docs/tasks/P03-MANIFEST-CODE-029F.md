# P03-MANIFEST-CODE-029F — verifier در iOS

- Status: BLOCKED
- Phase/Area/Type: P03 / MANIFEST / CODE
- Priority/Risk/Size: P0 / HIGH / M
- Owner: AI
- Parent: [P03-MANIFEST-CODE-029](P03-MANIFEST-CODE-029.md)
- Depends on: P03-MANIFEST-CODE-029C
- Blocks: P03-MANIFEST-CODE-029G

## محدوده و پذیرش

verifier مصوب 029A را با کتابخانهٔ تثبیت‌شده در bootstrap مربوط به iOS وصل کن. این کارت به runner macOS/Xcode با شبیه‌ساز نیاز دارد. تست در Windows یا آزمون مشترک JVM جای نتیجهٔ iOS را نمی‌گیرد.

- [ ] بیلد واقعی iOS روی شبیه‌ساز، پاسخ fixture معتبر را بپذیرد و پاسخ فاقد امضا یا نامعتبر را رد کند.
- [ ] نسخهٔ runner و شبیه‌ساز، فرمان‌ها، اثر انگشت بیلد و شواهد اجرا در `docs/evidence/P03-MANIFEST-CODE-029F/` ثبت شوند.

## Completion record

در ۲۸ دسامبر ۲۰۲۶، تکمیل پیش‌نیاز `029C` تأیید شد و کارت برای اجرا انتخاب شد. بررسی آمادگی محیط نشان داد runner در دسترس برای ساخت و اجرای iOS روی شبیه‌ساز وجود ندارد. کارت پیش از تغییر کد به `BLOCKED` رسید. [شواهد بررسی و شرایط رفع مانع](../evidence/P03-MANIFEST-CODE-029F/summary.md)
