# بازبینی پذیرش فاز ۰۲

مبنای بررسی کامیت `7d275334` و شواهد مخزن در ۲۱ دسامبر ۲۰۲۶ است.

 - P02-CI-CODE-011 — TODO. تنظیم قفل وابستگی و lockfile گریدل یافت نشد. متادیتای راستی‌آزمایی و اسکن اسرار موجودند.
 - P02-QA-MANUAL-017 — TODO. هر دو خروجی UI پرداخت، خطای شناسه سفارش نامعتبر و حالت امن دارند. پنج مسیر قبل و بعد در UI اثبات نشده‌اند.
 - P02-CORE-GATE-018 — TODO. آزمون اسموک و قفل وابستگی بازند. اسکریپت عقب‌گرد برای دیتابیس و آرتیفکت فقط متن فایل‌ها را بررسی می‌کند.

- [خروجی پرداخت موفق](../P02-QA-MANUAL-017/smoke_payment_success_dump.xml) و [خروجی پرداخت لغوشده](../P02-QA-MANUAL-017/smoke_payment_cancelled_dump.xml) پیام یکسان دارند.
- [اسکریپت شبیه‌ساز](../P02-QA-MANUAL-017/run_smoke_emulator_scenario.cjs) گرفتن تصویر را موفقیت ثبت می‌کند و متن پرداخت را نمی‌سنجد.
- [اسکریپت گیت](../P02-CORE-GATE-018/run_foundation_rollback_drill.cjs) فقط یک فایل آزمایشی را در Git برمی‌گرداند و برای دو بخش دیگر رشته‌های ثابت را بررسی می‌کند.

- P02-CI-OPS-016 — TODO. گردش‌کار انتشار و تولید متادیتا پیاده شده‌اند. شواهد تکمیل شامل بررسی فایل گردش‌کار و تولید خروجی روی fixture است. اجرای واقعی روی ref موقت و بازرسی آرتیفکت‌های CI طبق معیار ممیزی قبلی ثبت نشده است. [گزارش آزمون محلی](../P02-CI-OPS-016/summary.md)

## اجرای تازه

فرمان `./gradlew.bat --offline architectureCheck :composeApp:compileKotlinJvm :composeApp:compileKotlinJs :composeApp:jvmTest --tests "*FoundationSmokeRealAdapterTest" :core:navigation:jvmTest --tests "*FoundationSmokeFixtureTest"` با کد خروج صفر موفق شد. این اجرا از کش محلی استفاده کرد.

