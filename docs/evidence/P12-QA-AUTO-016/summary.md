# بررسی خروجی واقعی در کنار آزمون‌های سرویس

Codex، macOS، ۳۱ دسامبر ۲۰۲۶، مبنای بررسی b545be5b. در ریشهٔ پروژه با Python 3 و build-tools 36.0.0 در PATH، DIR پوشهٔ خروجی مراحل 020 و 021 است. همهٔ فرمان‌های زیر با کد صفر پایان یافتند.

    python3 -B -m unittest discover -s tools/builder
    python3 -B -m unittest discover -s tools/app-builder
    python3 -B docs/evidence/P12-QA-AUTO-016/release.py "$DIR" android
    python3 -B docs/evidence/P12-QA-AUTO-016/release.py "$DIR" web

۳۹ تست سرویس و یک تست کاتالوگ شامل بررسی‌های آزمایشی هستند. آزمون مستقل APK و AAB هر دو نسخهٔ demo-sku از demo-store را با امضا، رسید و [گزارش نصب و ارتقا](../P12-BUILDER-CODE-021/results.txt) سنجید. نصب مربوط به APK است. برای وب [مراحل ساخت](../P12-BUILDER-CODE-020/summary.md) با content.blog در jsBrowserDistribution طی ۱۶ دقیقه و ۵۳ ثانیه موفق شد. هشدار حجم ورودی ۱۰٫۶ MiB و source map باقی است. هر فایل استخراج‌شده با ZIP تطبیق داده شد. Chrome با پروفایل موقت برای WEB در ریشه و PWA در /shop/ پیکربندی t و blue و canvas را با وجود پارامتر جعلی بررسی کرد. manifest، scope، نبود خطای نصب‌پذیری، پذیرش به‌روزرسانی آزمایشی worker، حذف کش قبلی پس از فعال شدن و صفحهٔ فارسی آفلاین با سرور خاموش تأیید شدند. این آزمون شامل نصب سیستم‌عاملی PWA یا دریافت دادهٔ زنده نیست. مقصد example.org مسدود بود.

SHA-256 نمونه‌ها در .artifacts/builder/P12-QA-AUTO-016
    d36e1f55c05393f8ec7579ff5bf93ab1fade00cd834f5ad9419e31d7ad3a49d8  PWA.zip
    0d9865b177915879791b5c740473248abb3c88f92ca6b99e607f3aebcb18a977  WEB.zip
    7a01d8149e8365e656849771408f33bd967afef052ba91c7db07f35f7dc08a95  signed2.aab
    c79b5a560c5c69e0a08e4ccf1e07d3b1b924198b82bae3ec0973fa48976112b4  signed2.apk

کلید موقت و دو پروژهٔ متفاوت به کار رفت. نمونه‌ها قابل فروش نیستند. پذیرش باز در 022 شامل ثبت درخواست مجاز از پنل Theme تنها و Bridge روی قالب ثالث، رد قابلیت غیرمجاز، پیگیری job و تطبیق هش دانلود با رسید است. [تست پنل](../P12-BUILDER-CODE-004/summary.md) و آزمون runner جدا اجرا شده‌اند. بازگشت با revert ابزار آزمون انجام می‌شود.

## بازآزمایی ۲۰۲۷/۰۱/۰۱ · محیط محلی

[نتیجه و گام‌های باز هر ۱۲ کارت فاز ۱۲](recheck-20270101/summary.md) شامل آزمون UI، HTTP، بسته‌های Web/PWA و APK امضاشده است. وضعیت پذیرش ۰۱۶ تا اجرای واقعی پنل تا فایل باز است.
