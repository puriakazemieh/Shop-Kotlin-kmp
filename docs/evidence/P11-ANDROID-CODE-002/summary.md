# بررسی نهایی استقلال پروفایل Android

۳۱ دسامبر ۲۰۲۶، Codex، macOS arm64، d96d28e3. [انتخاب از قرارداد تولیدشده](../P11-ANDROID-CODE-002A/summary.md)، [حذف نشست قبلی](../P11-ANDROID-CODE-002B/summary.md) و [اجرای APK روی دستگاه مجازی](../P11-ANDROID-CODE-002C/summary.md) در کنار هم بررسی شدند. با init script آینهٔ محلی از ریشه اجرا شد.

    ./gradlew --offline --max-workers=2 --console=plain -I "$INIT" :composeApp:compileKotlinJvm :composeApp:jvmTest --tests '*AndroidProfileSelectionTest' --tests '*AndroidIdentityTest' :core:config:capabilities:jvmTest :core:data:jvmTest :core:network:jvmTest
    python3 docs/evidence/P11-ANDROID-CODE-002C/check.py

هر دو فرمان موفق بودند. XML چهار مجموعه به ترتیب ۳، ۶۳، ۲۴ و ۱۹ تست بدون خطا یا پرش دارد، شامل جداسازی کش، تغییر fingerprint با تغییر مبدأ، مستأجر، میزبان و بک‌اند و پاک شدن توکن و کش خصوصی هنگام تغییر مستأجر. [بررسی نگهداری نشست روی دستگاه](../P11-ANDROID-SEC-007/summary.md) مکمل این آزمون‌هاست.

چهار نصب با شناسه‌های جدا، یک کد مشترک و جابه‌جایی پروفایل در ارتقا، سه حالت وردپرس و Spring آزمایشی مستقل را پوشش دادند. دو بار عدم تطبیق هویت رد شد. این نتیجه شامل Spring عملیاتی، پرداخت یا مجوز انتشار نیست. بازگشت این ارزیابی با revert کامیت سند و بازگشایی کارت انجام می‌شود.
