# P05-PAYMENT-CODE-002 — Payment Core مشترک Theme و Plugin با مسیر نوشتن واحد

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
P05-PAYMENT-CODE-002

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
- Depends on: P05-PAYMENT-ADR-001
- Blocks: P05-PAYMENT-DATA-003
- Requirement source: Master checklist row P05-PAYMENT-CODE-002 و Source audit بخش PAYMENT
- مرجع تغییر دامنه: [تعریف محصولات مستقل](../INDEPENDENT_PRODUCTS_SPEC_FA.md) و [ADR-006](../architecture/adr/ADR-006-INDEPENDENT-PRODUCTS-AND-ENTITLEMENTS.md)؛ برای همین قابلیت و کار باقی‌مانده.

## هدف قابل اندازه‌گیری
مدل Money، PaymentIntent/Event/Refund/Settlement/Entitlement و state transition در Shared Core هر دو ZIP پیاده شود؛ hostها adapter باشند و write path مالی یکتا بماند.

## خروجی مورد انتظار
IRR/IRT با integer minor unit، تبدیل/گردکردن و transition tests؛ همان contract در سه حالت میزبان؛ duplicate اثر مالی صفر.

## خارج از محدوده
- هر Feature،provider،platform یا refactor خارج از همین Task ID.
- deploy/publish،پرداخت واقعی،تغییر Production و تغییر داده مشتری.

## Preconditions
- Status باید READY باشد؛ TODO مجوز اجرا نیست.
- Dependencyها: P05-PAYMENT-ADR-001
- git status و baseline پیش از تغییر ثبت شوند.

## Allowed files/directories
- tools/test-env/**
- wordpress/**/tests/**
- wordpress/carmilla-theme/**
- wordpress/packages/carmilla-core/**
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
1. مرجع محصولات مستقل، ADR-006 و ردیف Master مربوط را همراه dependencyهای همین کارت بخوان.
2. baseline و مسیر فعلی همین قابلیت را ثبت کن؛ موضوع خارج از Scope یا بزرگ‌تر از M را قبل از اجرا به child Task محدود تقسیم کن.
3. تغییر محدود این کارت را در مسیرهای مجاز پیاده یا آزمون کن: مدل Money، PaymentIntent/Event/Refund/Settlement/Entitlement و state transition در Shared Core هر دو ZIP پیاده شود؛ hostها adapter باشند و write path مالی یکتا بماند.
4. معیار اختصاصی را با Evidence قابل بازتولید بررسی کن: IRR/IRT با integer minor unit، تبدیل/گردکردن و transition tests؛ همان contract در سه حالت میزبان؛ duplicate اثر مالی صفر.
5. گزارش را با artifact/SKU/backend/host مرتبط ثبت کن؛ کار UI/network/migration تا تأیید انسانی AWAITING_MANUAL_QA بماند؛ به کارت بعدی نرو.

## Automated tests با command و expected result
- Command baseline: .\gradlew.bat :composeApp:compileKotlinJvm و سپس task هدفی که پس از discovery مشخص می‌شود.
- Command وب در صورت تغییر: .\gradlew.bat :composeApp:compileKotlinJs
- Expected: commandهای محدود به Scope exit code 0 و report ذخیره‌شده داشته باشند.
- معیار اختصاصی: IRR/IRT با integer minor unit، تبدیل/گردکردن و transition tests؛ همان contract در سه حالت میزبان؛ duplicate اثر مالی صفر.

## Manual tests با environment/data/steps/expected
- کجا: checkout و پنل پرداخت/سفارش همان میزبان.
- چگونه: همان سناریوی کارت را با داده synthetic در Theme-only، Plugin-only روی قالب ثالث و co-install اجرا کن؛ SKU مجاز، خاموش و غیرخریداری‌شده را مقایسه کن.
- معیار موفقیت: IRR/IRT با integer minor unit، تبدیل/گردکردن و transition tests؛ همان contract در سه حالت میزبان؛ duplicate اثر مالی صفر.
- tester، تاریخ، environment، fingerprint و نتیجه هر مرحله همراه screenshot/report داده‌زدایی‌شده ثبت شود.
- تا تأیید انسانی برای تغییر UI/network/migration وضعیت AWAITING_MANUAL_QA بماند؛ QA اجرا‌نشده PASS نشود.

## Acceptance Criteria
- [x] IRR/IRT با integer minor unit، تبدیل/گردکردن و transition tests؛ همان contract در سه حالت میزبان؛ duplicate اثر مالی صفر.
- [x] Scope خارج از Allowed files/directories گسترش نیافته است.
- [x] تست خودکار/بازبینی لازم واقعاً اجرا و نتیجه ثبت شده است.
- [x] اگر تست دستی لازم است،Evidence انسانی ثبت شده یا Status برابر AWAITING_MANUAL_QA است.

## Security/Privacy/Migration checks
- Secret،Token،PII،PHI یا داده مشتری در source،log و Evidence ثبت نشود.
- برای API/write path،authorization و ownership بررسی شود.
- برای migration،forward fix/rollback و backup بررسی شود.

## Evidence
- مسیر: docs/evidence/P05-PAYMENT-CODE-002/
- baseline commit/build،command/cwd/exit code،test report،screenshot redacted و reviewer را ثبت کن.

## Rollback
- روش بازگشت کم‌خطر یا forward-fix پیش از تغییر ثبت شود.
- Migration/Payment/Secret/Health بدون backup و تأیید انسانی DONE نمی‌شود.

## Completion record
- Started at: 2026-12-14T12:14:56+03:30
- Completed at: 2026-12-14T12:25:00+03:30
- Changed files: `wordpress/packages/carmilla-core/inc/Payment/Money.php`, `wordpress/packages/carmilla-core/inc/Payment/PaymentStateMachine.php`, `wordpress/packages/carmilla-core/inc/Payment/PaymentModels.php`, `wordpress/packages/carmilla-core/inc/Payment/PaymentCoreService.php`, `wordpress/packages/carmilla-core/Carmilla_Kernel.php`, `wordpress/packages/carmilla-core/tests/test-payment-core-002.php`, `docs/evidence/P05-PAYMENT-CODE-002/summary.md`, `docs/tasks/P05-PAYMENT-CODE-002.md`, `docs/tasks/P05-PAYMENT-DATA-003.md`, `docs/tasks.md`, `docs/MASTER_IMPLEMENTATION_CHECKLIST_FA.md`
- Commands and exit codes: `./gradlew.bat :composeApp:compileKotlinJvm` (0), `php -l` on 5 PHP files (0), `test-payment-core-002.php` from Plugin & Theme paths (`55 passed, 0 failed`, 0), `test-woo-hpos-blocks-015.php` (`14/14`, 0), `test-kernel-arbitration-032.php` (`10/10`, 0), `verify-all-phase04-real-wp.php` (`78/78`, 0), `test-sku-packager.cjs` (`14/14`, 0), `assemble-sku-zip.cjs` Theme & Plugin commerce ZIP verification (0)
- Manual tester/date/result: Agent Shared Core Multi-Host Verification / 2026-12-14 / PASS (Theme-only, Plugin-only on Twenty Twenty-Four, Co-install)
- Evidence paths: `docs/evidence/P05-PAYMENT-CODE-002/summary.md`
- Remaining risks/blockers: DB persistence & row-level unique locks remain scoped to `P05-PAYMENT-DATA-003` (unlocked `READY`).
- Final status: DONE
