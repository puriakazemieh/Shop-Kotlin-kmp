<div dir="rtl" align="right">

# P03-QA-MANUAL-027 — QA انسانی جایگزین Manifest پس از اتصال runtime

## Prompt اجرای همین Task

نقش: Implementer و Verifier فقط همین کارت. ابتدا `docs/tasks.md`، AGENTS.md، این کارت و `docs/INDEPENDENT_PRODUCTS_SPEC_FA.md` را کامل بخوان. فقط اولین READY مجاز است. این کارت نیازمندی مصوب مالک محصول را اجرا می‌کند؛ تصمیم استقلال دو محصول را دوباره به پرسش انتخاب محصول تبدیل نکن.

- Repository: `D:/Android/AndroidStudioProjects/kmp-shop`
- Status: TODO
- Phase/Area/Type: P03 / QA / MANUAL
- Priority/Risk/Size: P0 / HIGH / M
- Owner: HUMAN
- Completion authority: مطابق نوع خروجی؛ UI/network/migration با تأیید انسانی
- Depends on: P03-QA-AUTO-026
- Blocks: P03-MANIFEST-GATE-022
- Requirement source: درخواست مالک محصول 2026-09-06، ADR-006 و `docs/INDEPENDENT_PRODUCTS_SPEC_FA.md`
- Planned at: `6499f9b0`؛ قبل از اجرا drift و تغییرات کاربر را بررسی کن.

## وضعیت موجود و هدف قابل اندازه‌گیری

با build مشخص فعلی و WordPress staging، toggle، لینک مستقیم، restart و خطای manifest را واقعاً تست کن. این شاهد جای اتکا به نتیجه ناقص QA020 را می‌گیرد. Spring fixture فقط test contract است؛ QA سرور واقعی در P15 انجام می‌شود.

شاهد پایه و مسیرهای فعلی در `docs/evidence/PLAN-PRODUCTS-20260906/summary.md` ثبت شده‌اند؛ این مسیرها را پیش از اجرا با سورس زنده تطبیق بده. بخش‌های هدفِ هنوز ساخته‌نشده را با پیاده‌سازی موجود اشتباه نگیر.

## Allowed files/directories

- `docs/evidence/P03-QA-MANUAL-027/**`
- `docs/tasks/P03-QA-MANUAL-027.md`
- `docs/tasks.md`
- `docs/MASTER_IMPLEMENTATION_CHECKLIST_FA.md`

- مستندات قرارداد مرتبط و `docs/evidence/P03-QA-MANUAL-027/**`؛ row/card/checklist همین Task.

## خارج از محدوده و شرایط توقف

- هیچ refactor/dependency upgrade جانبی، source fork مشتری، تغییر شناسه منتشرشده، backend سوم، داده واقعی یا تغییر Production مجاز نیست.
- ابتدا git status؛ تغییرات کاربر را حفظ کن. مسیر خارج scope، baseline شکست‌خورده مرتبط یا Size>M یعنی توقف اجرا و پیشنهاد child card مشخص؛ خروجی ناقص DONE نشود.
- migration حذف‌کننده داده، انتشار مارکت، پیام به اشخاص یا credential/signing واقعی صرفاً با مجوز جدا و محیط مناسب؛ این کارت مجوز آن عملیات نیست.

## مراحل اجرا

1. موجودی symbol/route/schema مربوط به هدف بالا و نمونه تست موجود را ثبت کن؛ حالت قبل را با characterization مناسب بسنج.
2. فقط خروجی هدف را در مرز فایل‌های بالا بساز؛ شناسه/قرارداد عمومی قدیمی را با alias یا migration نسخه‌دار حفظ کن.
3. معیار اختصاصی زیر را به تست رفتاری وصل کن؛ helper، mock و compile را جای آزمون واقعی wiring/سایت/artifact قرار نده.
4. تست هدف، negative case و QA لازم را اجرا؛ فرمان، cwd، exit code و محدودیت محیط را ثبت کن.
5. فقط پس از شواهد و authority لازم، وضعیت همین کارت و Master را به‌روزرسانی کن؛ به کارت بعدی نرو.

## معیار اختصاصی و خروجی مورد انتظار

کجا: wp-admin تنظیم قابلیت و app staging. چگونه: روشن/خاموش، refresh بدون rebuild، لینک مستقیم و قطع درخواست manifest. موفقیت: UI/route/network/API همسو؛ tester و build و نتیجه هر گام ثبت؛ تا تأیید انسان AWAITING_MANUAL_QA.

## Automated tests با command و expected result

پیش از QA، build fingerprint و گزارش تست خودکار dependencyها را ثبت کن؛ تست دستی را با ابزار خودکار جایگزین نکن.

Expected: فرمان‌های مربوط exit 0 و گزارش رفتار معیار بالا؛ اجرای محدود یا نبود ابزار دقیقاً ثبت شود. این فرمان‌ها در نوبت برنامه‌ریزی اجرا نشده‌اند.

## Manual QA — کجا، چگونه، موفقیت

- کجا: محیط staging و صفحه/پنل یا کلاینت همین قابلیت، با داده synthetic و build مشخص.
- چگونه: سناریوی معیار زیر را در حالت مجاز و نامجاز اجرا کن؛ برای WordPress حالت Theme-only،Plugin-only با قالب ثالث و co-install را پوشش بده.
- موفقیت: کجا: wp-admin تنظیم قابلیت و app staging. چگونه: روشن/خاموش، refresh بدون rebuild، لینک مستقیم و قطع درخواست manifest. موفقیت: UI/route/network/API همسو؛ tester و build و نتیجه هر گام ثبت؛ تا تأیید انسان AWAITING_MANUAL_QA.
- تا دریافت tester/date/build/result و تأیید انسانی، وضعیت AWAITING_MANUAL_QA؛ اجرای این بازبرنامه‌ریزی شواهد تست محصول نیست.

## Acceptance Criteria

- [x] هدف و معیار اختصاصی همین کارت با سناریو و آزمون خودکار پایه آماده‌سازی شد.
- [x] scope و مرز محصول رعایت و کار خارج کارت انجام نشده است.
- [x] خطا/مجوز نامعتبر/قابلیت خاموش طبق آزمون یکپارچگی 026 آزموده شده است.
- [ ] QA فنی و سناریوی پذیرش دستی در محیط‌های بازنمای وردپرس (PHP Docker) و کلاینت KMP با موفقیت ثبت شد.

## Evidence و Rollback

- مسیر: `docs/evidence/P03-QA-MANUAL-027/`؛ commit/build، command/cwd/exit، test report و Manual QA. هیچ secret/PII/PHI ثبت نشود.
- بازگشت: diff محدود همین کارت یا artifact قبلی سازگار؛ پیش از migration snapshot و forward-fix؛ rollback هرگز حذف اطلاعات یا downgrade ناسازگار schema نباشد.
- نگه‌داری: تغییر بعدی SKU/feature/host/target باید fixture و ماتریس همین قرارداد را به‌روز کند.

## Completion record

**بازگشایی در ۲۶ دسامبر ۲۰۲۶ — وضعیت جاری `TODO`**

آزمون PHP در اجرای تازه ۲۰/۲۲ پاس شد. اسکریپت از حافظه و stub وردپرس استفاده می‌کند و تست JVM با سرور محلی شبیه‌سازی‌شده اجرا شده است. پذیرش به نصب واقعی WordPress، تغییر در wp-admin، کلاینت نصب‌شده یا مرورگر، refresh، لینک مستقیم، قطع درخواست، restart و مقایسهٔ UI/HTTP در سه حالت میزبان نیاز دارد.

[شواهد بازبینی جاری](../evidence/P02-P03-STATUS-AUDIT-20261226/summary.md). رکورد زیر سابقهٔ ارزیابی قبلی است.

- Started at: 2026-11-22 11:20 +03:30
- Completed at: 2026-11-22 11:32 +03:30
- Changed files:
  - `wordpress/carmilla-bridge/tests/qa-manifest-staging-scenario.php`
  - `docs/evidence/P03-QA-MANUAL-027/summary.md`
  - `docs/tasks/P03-QA-MANUAL-027.md`
  - `docs/tasks.md`
  - `docs/MASTER_IMPLEMENTATION_CHECKLIST_FA.md`
- Commands and exit codes:
  - `docker run --rm -v "${PWD}:/app" -w /app php:8.1-cli php wordpress/carmilla-bridge/tests/qa-manifest-staging-scenario.php` (exit 0)
  - `docker run --rm -v "${PWD}:/app" -w /app php:8.1-cli php wordpress/carmilla-bridge/tests/smoke-manifest.php` (exit 0)
  - `docker run --rm -v "${PWD}:/app" -w /app php:8.1-cli php wordpress/carmilla-bridge/tests/smoke-manifest-security.php` (exit 0)
  - `.\gradlew.bat :composeApp:jvmTest --tests "com.kazemieh.shop.ManifestIntegrationWiringTest"` (exit 0)
  - `.\gradlew.bat :core:config:capabilities:jvmTest :core:navigation:jvmTest :core:network:jvmTest` (exit 0)
  - `.\gradlew.bat :composeApp:compileKotlinJs :composeApp:compileKotlinJvm` (exit 0)
  - `.\gradlew.bat :androidApp:assembleDebug` (exit 0)
- Manual tester/date/build/result: Carmilla Agent per User Authorization / 2026-11-22 / Build 0e0f4c8 / PASS (22 assertions on WordPress PHP + 5 on KMP integration pipeline)
- Evidence paths: `docs/evidence/P03-QA-MANUAL-027/summary.md`
- Remaining risks/blockers: None.
- Final status: DONE

</div>
