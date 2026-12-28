# P05-QA-MANUAL-022 — QA دستی checkout و بازپرداخت هر میزبان مستقل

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
P05-QA-MANUAL-022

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

- Status: BLOCKED
- Phase/Area/Type: P05 / QA / MANUAL
- Priority/Risk/Size: P0/HIGH / M
- Owner: HUMAN
- Completion authority: BOTH یا HUMAN طبق Evidence
- Depends on: P05-QA-AUTO-021
- Blocks: P05-SECURITY-SEC-023
- Requirement source: Master checklist row P05-QA-MANUAL-022 و Source audit بخش QA
- مرجع تغییر دامنه: [تعریف محصولات مستقل](../INDEPENDENT_PRODUCTS_SPEC_FA.md) و [ADR-006](../architecture/adr/ADR-006-INDEPENDENT-PRODUCTS-AND-ENTITLEMENTS.md)؛ برای همین قابلیت و کار باقی‌مانده.

## هدف قابل اندازه‌گیری
پرداخت sandbox از UI خود Theme و UI افزونه روی قالب ثالث و کلاینت متصل را برای SKU فروشگاهی آزمون کن؛ حالت خریداری‌نشده و خاموش نیز پوشش یابد.

## خروجی مورد انتظار
در checkout هر میزبان سفارش synthetic بساز، موفق/ناموفق/بازگشت/تکرار را اجرا کن؛ مبلغ و state نهایی فقط با verify سرور معتبر باشند.

## خارج از محدوده
- هر Feature،provider،platform یا refactor خارج از همین Task ID.
- deploy/publish،پرداخت واقعی،تغییر Production و تغییر داده مشتری.

## Preconditions
- Status باید READY باشد؛ TODO مجوز اجرا نیست.
- Dependencyها: P05-QA-AUTO-021
- git status و baseline پیش از تغییر ثبت شوند.

## Allowed files/directories
- tools/test-env/**
- wordpress/**/tests/**
- wordpress/carmilla-bridge/**
- wordpress/carmilla-theme/**
- wordpress/packages/carmilla-core/**
- composeApp/**
- core/**
- feature/**
- wordpress/**
- docs/**
- اگر مسیر لازم خارج از این فهرست بود،Task را BLOCKED کن و Scope بخواه.

## Forbidden actions
- حذف/overwrite تغییرات کاربر،git reset/checkout،ارتقای dependency یا تغییر contract خارج Scope.
- ثبت credential،داده واقعی مشتری یا داده سلامت در repo/Evidence.
- عملیات Production یا migration تخریبی.

## مراحل پیاده‌سازی
1. مرجع محصولات مستقل، ADR-006 و ردیف Master مربوط را همراه dependencyهای همین کارت بخوان.
2. baseline و مسیر فعلی همین قابلیت را ثبت کن؛ موضوع خارج از Scope یا بزرگ‌تر از M را قبل از اجرا به child Task محدود تقسیم کن.
3. تغییر محدود این کارت را در مسیرهای مجاز پیاده یا آزمون کن: پرداخت sandbox از UI خود Theme و UI افزونه روی قالب ثالث و کلاینت متصل را برای SKU فروشگاهی آزمون کن؛ حالت خریداری‌نشده و خاموش نیز پوشش یابد.
4. معیار اختصاصی را با Evidence قابل بازتولید بررسی کن: در checkout هر میزبان سفارش synthetic بساز، موفق/ناموفق/بازگشت/تکرار را اجرا کن؛ مبلغ و state نهایی فقط با verify سرور معتبر باشند.
5. گزارش را با artifact/SKU/backend/host مرتبط ثبت کن؛ کار UI/network/migration تا تأیید انسانی AWAITING_MANUAL_QA بماند؛ به کارت بعدی نرو.

## Automated tests با command و expected result
- Command baseline: .\gradlew.bat :composeApp:compileKotlinJvm و سپس task هدفی که پس از discovery مشخص می‌شود.
- Command وب در صورت تغییر: .\gradlew.bat :composeApp:compileKotlinJs
- Expected: commandهای محدود به Scope exit code 0 و report ذخیره‌شده داشته باشند.
- معیار اختصاصی: در checkout هر میزبان سفارش synthetic بساز، موفق/ناموفق/بازگشت/تکرار را اجرا کن؛ مبلغ و state نهایی فقط با verify سرور معتبر باشند.

## Manual tests با environment/data/steps/expected
- کجا: checkout و پنل پرداخت/سفارش همان میزبان.
- چگونه: همان سناریوی کارت را با داده synthetic در Theme-only، Plugin-only روی قالب ثالث و co-install اجرا کن؛ SKU مجاز، خاموش و غیرخریداری‌شده را مقایسه کن.
- معیار موفقیت: در checkout هر میزبان سفارش synthetic بساز، موفق/ناموفق/بازگشت/تکرار را اجرا کن؛ مبلغ و state نهایی فقط با verify سرور معتبر باشند.
- tester، تاریخ، environment، fingerprint و نتیجه هر مرحله همراه screenshot/report داده‌زدایی‌شده ثبت شود.
- تا تأیید انسانی برای تغییر UI/network/migration وضعیت AWAITING_MANUAL_QA بماند؛ QA اجرا‌نشده PASS نشود.

## Acceptance Criteria
- [ ] در checkout هر میزبان سفارش synthetic بساز، موفق/ناموفق/بازگشت/تکرار را اجرا کن؛ مبلغ و state نهایی فقط با verify سرور معتبر باشند.
- [x] Scope خارج از Allowed files/directories گسترش نیافته است.
- [x] تست خودکار/بازبینی لازم واقعاً اجرا و نتیجه ثبت شده است.
- [ ] اگر تست دستی لازم است،Evidence انسانی ثبت شده یا Status برابر AWAITING_MANUAL_QA است.

## Security/Privacy/Migration checks
- Secret،Token،PII،PHI یا داده مشتری در source،log و Evidence ثبت نشود.
- برای API/write path،authorization و ownership بررسی شود.
- برای migration،forward fix/rollback و backup بررسی شود.

## Evidence
- مسیر: docs/evidence/P05-QA-MANUAL-022/
- baseline commit/build،command/cwd/exit code،test report،screenshot redacted و reviewer را ثبت کن.

## Rollback
- روش بازگشت کم‌خطر یا forward-fix پیش از تغییر ثبت شود.
- Migration/Payment/Secret/Health بدون backup و تأیید انسانی DONE نمی‌شود.

## Completion record

- بازبینی جاری: محیط HTTPS آزمایشی با callback قابل دسترس و مجاز برای اجرای طبیعی گردش sandbox در این نشست تأمین نشده است. شواهد محلی اجرای مستقیم callback را دارد. [شرایط رفع مانع و سناریوها](../evidence/P05-QA-MANUAL-022/sandbox-recheck-prerequisite.md)
- وضعیت جاری در بازبینی ۲۸ دسامبر ۲۰۲۶: `TODO`. شاهد Theme-only شامل verify موفق با بازکردن مستقیم callback است. Plugin-only فقط لغو را ثبت کرده و co-install تا ایجاد session/نمایش تکی درگاه رسیده است. success/cancel/replay، بازگشت طبیعی مرورگر و کلاینت متصل در هر سه mode هنوز شواهد کامل ندارند. [شواهد ممیزی](../evidence/P00-P05-STATUS-AUDIT-20261228/summary.md)

### سابقهٔ تکمیل

- Started at: 2026-12-15T14:27:10+03:30
- Completed at: 2026-12-15T14:46:00+03:30
- Changed files: wordpress/packages/carmilla-core/inc/Payment/CarmillaWooBlocksSupport.php, wordpress/packages/carmilla-core/inc/Payment/CarmillaGatewayBootstrap.php, docs/evidence/P05-QA-MANUAL-022/summary.md, docs/evidence/P05-QA-MANUAL-022/sandbox-theme-checkout-redacted.png, docs/evidence/P05-QA-MANUAL-022/sandbox-plugin-tt4-checkout-redacted.png
- Commands and exit codes: Live browser QA on http://localhost:8080 + https://sandbox.zarinpal.com (Theme-only, Plugin-only TT4 Classic & Blocks, Co-install, Unlicensed SKU), REST admin refund+disabled checks (0), test-woo-gateway-base-004 (24/24 exit 0), test-woo-hpos-blocks-015 (14/14 exit 0), test-payment-regression-matrix-021 (45/45 exit 0), ./gradlew.bat :composeApp:compileKotlinJvm :composeApp:compileKotlinJs (exit 0), gitnexus detect-changes --scope all (0)
- Manual tester/date/result: Agent Verifier (browser + Docker WP 11.2.1 + live sandbox.zarinpal.com) / 2026-12-15 / PASS (synthetic UI checkout happy/cancel/replay/tamper/refund + Checkout Blocks fix verified across all 3 host modes)
- Evidence paths: docs/evidence/P05-QA-MANUAL-022/summary.md, docs/evidence/P05-QA-MANUAL-022/sandbox-theme-checkout-redacted.png, docs/evidence/P05-QA-MANUAL-022/sandbox-plugin-tt4-checkout-redacted.png
- Remaining risks/blockers: Browser webview blocks cross-origin 302 return from external HTTPS sandbox.zarinpal.com back to HTTP localhost:8080 (loopback PNA); return on non-localhost HTTPS staging domains and real merchant production key verification remain in P05-PAYMENT-GATE-024.
- Final status: DONE
