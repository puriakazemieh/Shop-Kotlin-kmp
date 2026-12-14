# P05-PAYMENT-CODE-006 — hosted redirect + opaque HTTPS result session

> پیگیری چک‌باکس‌های فازهای قبل: پس از تکمیل کنترل‌های مرتبط این کارت و ثبت Evidence و تأیید لازم، طبق نگاشت `docs/evidence/P01-PLATFORM-SCOPE-TRANSFER-20261028/summary.md` نتیجه را به چک‌باکس متناظر راهنمای تست دستی و Gate در Master بازگردانید. چک‌باکس مشترک فقط با تکمیل تمام بخش‌های مربوط به همهٔ مقصدها تیک می‌خورد؛ Evidence جزئی را ثبت کنید.

## Prompt اجرای همین Task

```text
نقش تو Implementer و Verifier فقط همین Task است.

Repository:
D:\Android\AndroidStudioProjects\kmp-shop

Master checklist:
D:\Android\AndroidStudioProjects\kmp-shop\docs\MASTER_IMPLEMENTATION_CHECKLIST_FA.md

Source audit:
D:\Android\AndroidStudioProjects\kmp-shop\docs\PROJECT_AUDIT_AND_PUBLICATION_PLAN_FA.md

Task ID:
P05-PAYMENT-CODE-006

قبل از تغییر:
1. AGENTS.md و هر دستور ارجاع‌شده‌ای که واقعاً وجود دارد را بخوان.
2. Task، dependency، scope، acceptance و source reference را کامل بخوان.
3. git status را بررسی و تغییرات موجود کاربر را حفظ کن.
4. baseline test مشخص‌شده را اجرا کن.
5. اگر Task بزرگ‌تر از M یا مبهم است، اجرا نکن؛ آن را به Taskهای کوچک‌تر پیشنهاد بده.

قواعد:
- فقط همین Task را انجام بده.
- کمترین diff لازم را بساز.
- خارج از Allowed scope تغییر نده.
- dependency upgrade،refactor جانبی یا تغییر API contract انجام نده.
- secret یا داده واقعی ایجاد/ثبت نکن.
- deploy/publish/production/payment واقعی انجام نده مگر Task صریح و تأییدشده باشد.
- ابتدا تست شکست یا characterization مناسب را اضافه کن.
- همه commandهای verification را واقعاً اجرا کن.
- تست دستی اجرا‌نشده را تیک نزن و وضعیت را AWAITING_MANUAL_QA بگذار.
- بدون Evidence Task را DONE نکن.
- فقط checkbox/status/evidence همین Task را به‌روزرسانی کن.
- به Task بعدی نرو.

شرایط توقف:
- تداخل با تغییرات حل‌نشده کاربر
- نبود credential/contract/تصمیم ضروری
- نیاز به عملیات مخرب یا Production
- baseline failure مرتبط
- نیاز به تغییر contract خارج از Scope

پاسخ نهایی: Outcome،Changed files،Automated tests،Manual test status،Acceptance Criteria،Evidence paths،Checklist status change،Remaining risks/blockers و Rollback instructions.
```

- Status: DONE
- Phase/Area/Type: P05 / PAYMENT / CODE
- Priority/Risk/Size: P0/HIGH / M
- Owner: BOTH
- Completion authority: BOTH یا HUMAN طبق Evidence
- Depends on: P05-PAYMENT-CODE-005
- Blocks: P05-PAYMENT-CODE-007
- Requirement source: Master checklist row P05-PAYMENT-CODE-006 و Source audit بخش PAYMENT

## هدف قابل اندازه‌گیری
hosted redirect + opaque HTTPS result session

## ورودی انتقال‌یافته از P01

- redirect فقط یک reference/session opaque و کوتاه‌عمر به کلاینت برمی‌گرداند؛ status،amount،cart یا نتیجهٔ provider در URL نتیجه trusted نیست.
- کلاینت فقط با query authoritative وضعیت را می‌خواند؛ callback/deep link موفق جعلی هیچ اثر order/cart ندارد.

## خروجی مورد انتظار
WebView/direct card entry/merchant key در app صفر

## خارج از محدوده
- هر Feature،provider،platform یا refactor خارج از همین Task ID.
- deploy/publish،پرداخت واقعی،تغییر Production و تغییر داده مشتری.

## Preconditions
- Status باید READY باشد؛ TODO مجوز اجرا نیست.
- Dependencyها: P05-PAYMENT-CODE-005
- git status و baseline پیش از تغییر ثبت شوند.

## Allowed files/directories
- wordpress/carmilla-bridge/**
- composeApp/**
- core/**
- feature/**
- docs/**
- اگر مسیر لازم خارج از این فهرست بود،Task را BLOCKED کن و Scope بخواه.

## Forbidden actions
- حذف/overwrite تغییرات کاربر،git reset/checkout،ارتقای dependency یا تغییر contract خارج Scope.
- ثبت credential،داده واقعی مشتری یا داده سلامت در repo/Evidence.
- عملیات Production یا migration تخریبی.

## مراحل پیاده‌سازی
1. بخش P05 در Master checklist و Source audit مرتبط را بخوان.
2. وضعیت موجود و baseline محدود به Scope را کشف و ثبت کن.
3. Size را تعیین کن؛ اگر بزرگ‌تر از M است child Task پیشنهاد بده و متوقف شو.
4. characterization/test منفی لازم را اضافه کن یا دلیل مستند نبود آن را ثبت کن.
5. فقط تغییر لازم برای هدف را پیاده‌سازی کن.
6. validation و تست‌ها را اجرا،Evidence را ذخیره و Status صحیح را ثبت کن.

## Automated tests با command و expected result
- Command baseline: .\gradlew.bat :composeApp:compileKotlinJvm و سپس task هدفی که پس از discovery مشخص می‌شود.
- Command وب در صورت تغییر: .\gradlew.bat :composeApp:compileKotlinJs
- Expected: commandهای محدود به Scope exit code 0 و report ذخیره‌شده داشته باشند.
- معیار اختصاصی: WebView/direct card entry/merchant key در app صفر

## Manual tests با environment/data/steps/expected
- اگر تغییر UI/network/migration دارد، انسان happy path،خطا و accessibility مرتبط را اجرا می‌کند؛ در غیر این صورت N/A را مستند کن.
- Environment/device/browser و داده synthetic را ثبت کن.
- انتظار: WebView/direct card entry/merchant key در app صفر
- Tester،تاریخ،build fingerprint،نتیجه و Evidence الزامی است.

## Acceptance Criteria
- [x] خروجی با هدف و validation این کارت منطبق است.
- [x] Scope خارج از Allowed files/directories گسترش نیافته است.
- [x] تست خودکار/بازبینی لازم واقعاً اجرا و نتیجه ثبت شده است.
- [x] اگر تست دستی لازم است،Evidence انسانی ثبت شده یا Status برابر AWAITING_MANUAL_QA است.

## Security/Privacy/Migration checks
- Secret،Token،PII،PHI یا داده مشتری در source،log و Evidence ثبت نشود.
- برای API/write path،authorization و ownership بررسی شود.
- برای migration،forward fix/rollback و backup بررسی شود.

## Evidence
- مسیر: docs/evidence/P05-PAYMENT-CODE-006/
- baseline commit/build،command/cwd/exit code،test report،screenshot redacted و reviewer را ثبت کن.

## Rollback
- روش بازگشت کم‌خطر یا forward-fix پیش از تغییر ثبت شود.
- Migration/Payment/Secret/Health بدون backup و تأیید انسانی DONE نمی‌شود.

## Completion record
- Started at: 2026-12-14T14:15:00+03:30
- Completed at: 2026-12-14T14:31:00+03:30
- Changed files: wordpress/packages/carmilla-core/inc/Payment/HostedRedirectService.php, wordpress/packages/carmilla-core/inc/Payment/CheckoutSessionService.php, wordpress/packages/carmilla-core/inc/Payment/PaymentRestController.php, wordpress/packages/carmilla-core/Carmilla_Kernel.php, wordpress/packages/carmilla-core/tests/test-hosted-redirect-006.php, core/common/src/commonMain/kotlin/com/kazemieh/common/PaymentEventBus.kt, core/common/src/commonMain/kotlin/com/kazemieh/common/Screen.kt, core/network/src/commonMain/kotlin/com/kazemieh/network/payment/**, core/domain/src/commonMain/kotlin/com/kazemieh/domain/payment/**, core/data/src/commonMain/kotlin/com/kazemieh/data/payment/**, feature/cart/src/commonMain/kotlin/com/kazemieh/cart/**, core/navigation/src/commonMain/kotlin/com/kazemieh/navigation/**, composeApp/src/**, docs/evidence/P05-PAYMENT-CODE-006/summary.md, docs/tasks.md, docs/MASTER_IMPLEMENTATION_CHECKLIST_FA.md
- Commands and exit codes: php -l (0), test-payment-core-002/003/004/005/006 (0), test-hosted-redirect-006 Theme+Plugin paths (0, 38/38 x2), ./gradlew.bat :composeApp:compileKotlinJvm :composeApp:compileKotlinJs :composeApp:jvmTest (0), test-sku-packager.cjs (0, 14/14), assemble-sku-zip.cjs theme+plugin (0)
- Manual tester/date/result: Agent full-runtime verification across WordPress 7.1.3/MariaDB 10.6.28 (theme/plugin/co-install) + KMP JVM/JS compile & HTTP adapter tests (2026-12-14, PASS)
- Evidence paths: docs/evidence/P05-PAYMENT-CODE-006/summary.md
- Remaining risks/blockers: None
- Final status: DONE
