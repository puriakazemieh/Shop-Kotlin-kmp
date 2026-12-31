# رضایت اشتراک یادداشت در KMP

Codex، ۲۰۲۶/۱۲/۳۱، مبنا 24893694. JournalScreen به طور پیش‌فرض اشتراک را خاموش نگه می‌دارد و فقط پس از انتخاب کاربر شناسه می‌فرستد. سازندهٔ JournalEntryRequestDto تنها در ClinicRepositoryImpl به کار رفته است. فیلد shareConsent برای شناسهٔ مثبت true می‌شود و در حالت حذف مقادیر پیش‌فرض نیز ارسال می‌شود. کلاینت‌های قدیمی بدون فیلد رضایت امکان اشتراک با سرور جدید را ندارند.

در macOS و JBR 21، کش پیش‌فرض Gradle ناقص بود. در مخزن موقت اولیه سه فایل در اعتبارسنجی رد شدند. برای اجرای نهایی از مخزن محلی کامل با init script افزودن Maven به pluginManagement و dependencyResolutionManagement و buildscript استفاده شد. فایل‌های قفل و سیاست بررسی هش دست نخورده‌اند.

- پیش از اصلاح، اجرای `./gradlew --offline -I "$INIT" --max-workers=2 :core:network:jvmTest --tests '*JournalConsentTest*'` روی explicitRecipientIncludesConsentEvenWhenDefaultsAreOmitted شکست خورد.
- پس از اصلاح `./gradlew --offline -I "$INIT" --max-workers=2 :core:network:jvmTest :composeApp:compileKotlinJvm :composeApp:compileKotlinJs` از ریشه با کد صفر و ۲۹۳ وظیفه، ۲۲ تست شبکه و صفر رد یا خطا یا صرف‌نظر. INIT مسیر اسکریپت محلی مخزن است. در محیط با دسترسی مخازن رسمی گزینه‌های offline و I لازم نیست.

این آزمون سریال‌سازی است. رابط کاربر تغییر نکرد. درخواست‌های HTTP وردپرس در [017B](../P14-CLINIC-CODE-017B/summary.md) مستند شده‌اند. برای بازگشت اشتراک را خاموش کنید. سازگاری Spring در این کارت آزمایش نشده است.
