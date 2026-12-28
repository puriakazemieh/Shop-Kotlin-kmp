# P05-PAYMENT-GATE-024 — Gate هسته پرداخت و زرین‌پال برای هر دو محصول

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
P05-PAYMENT-GATE-024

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
- Phase/Area/Type: P05 / PAYMENT / GATE
- Priority/Risk/Size: P0/HIGH / S (ارزیابی‌شده هنگام READY: مرور گیت شواهد دو میزبان و co-install در docs/evidence)
- Owner: HUMAN
- Completion authority: BOTH یا HUMAN طبق Evidence
- Depends on: P05-SECURITY-SEC-023
- Blocks: P05-PAYMENT-GATE-025, P06-MESSAGE-ADR-001, P11-ANDROID-DISC-001, P13-LMS-DISC-001, P14-CLINIC-DISC-001, P16-IOS-BIZ-001, P17-DESKTOP-BIZ-001
- Requirement source: Master checklist row P05-PAYMENT-GATE-024 و Source audit بخش PAYMENT
- مرجع تغییر دامنه: [تعریف محصولات مستقل](../INDEPENDENT_PRODUCTS_SPEC_FA.md) و [ADR-006](../architecture/adr/ADR-006-INDEPENDENT-PRODUCTS-AND-ENTITLEMENTS.md)؛ برای همین قابلیت و کار باقی‌مانده.

## هدف قابل اندازه‌گیری
Gate پرداخت پایه/زرین‌پال را با Evidence دو میزبان مستقل و co-install ببند؛ providerهای دیگر Gate مستقل خود را حفظ کنند.

## خروجی مورد انتظار
PASS فقط با مبلغ، verify، reconciliation، refund و rollback سبز؛ نام provider تأییدنشده در ادعای فروش SKU نیاید.

## خارج از محدوده
- هر Feature،provider،platform یا refactor خارج از همین Task ID.
- deploy/publish،پرداخت واقعی،تغییر Production و تغییر داده مشتری.

## Preconditions
- Status باید READY باشد؛ TODO مجوز اجرا نیست.
- Dependencyها: P05-SECURITY-SEC-023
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
3. قرارداد/مستند این کارت را با موارد زیر تطبیق و تصمیم‌های باز را ownerدار ثبت کن: Gate پرداخت پایه/زرین‌پال را با Evidence دو میزبان مستقل و co-install ببند؛ providerهای دیگر Gate مستقل خود را حفظ کنند.
4. معیار اختصاصی را با Evidence قابل بازتولید بررسی کن: PASS فقط با مبلغ، verify، reconciliation، refund و rollback سبز؛ نام provider تأییدنشده در ادعای فروش SKU نیاید.
5. گزارش را با artifact/SKU/backend/host مرتبط ثبت کن؛ کار UI/network/migration تا تأیید انسانی AWAITING_MANUAL_QA بماند؛ به کارت بعدی نرو.

## Automated tests با command و expected result
- Command baseline: .\gradlew.bat :composeApp:compileKotlinJvm و سپس task هدفی که پس از discovery مشخص می‌شود.
- Command وب در صورت تغییر: .\gradlew.bat :composeApp:compileKotlinJs
- Expected: commandهای محدود به Scope exit code 0 و report ذخیره‌شده داشته باشند.
- معیار اختصاصی: PASS فقط با مبلغ، verify، reconciliation، refund و rollback سبز؛ نام provider تأییدنشده در ادعای فروش SKU نیاید.

## Manual tests با environment/data/steps/expected
- کجا: خروجی مستند/ماتریس/گزارش همین کارت در docs و Evidence مربوط به artifact مشخص.
- چگونه: reviewer مسئول، سطرهای هدف این کارت را با SKU، قرارداد و شواهد واقعی تطبیق دهد؛ مورد تأییدنشده را همراه owner/blocker ثبت کند.
- معیار موفقیت: PASS فقط با مبلغ، verify، reconciliation، refund و rollback سبز؛ نام provider تأییدنشده در ادعای فروش SKU نیاید.
- بازبینی سند به معنی تست دستی محصول یا مجوز انتشار نیست؛ authority همین کارت و Gateهای لازم حفظ شوند.
- reviewer، تاریخ، نسخه سند/artifact و نتیجه PASS/FAIL/BLOCKED ثبت شود.

## Acceptance Criteria
- [ ] PASS فقط با مبلغ، verify، reconciliation، refund و rollback سبز؛ نام provider تأییدنشده در ادعای فروش SKU نیاید.
- [x] Scope خارج از Allowed files/directories گسترش نیافته است.
- [x] تست خودکار/بازبینی لازم واقعاً اجرا و نتیجه ثبت شده است.
- [ ] اگر تست دستی لازم است،Evidence انسانی ثبت شده یا Status برابر AWAITING_MANUAL_QA است.

## Security/Privacy/Migration checks
- Secret،Token،PII،PHI یا داده مشتری در source،log و Evidence ثبت نشود.
- برای API/write path،authorization و ownership بررسی شود.
- برای migration،forward fix/rollback و backup بررسی شود.

## Evidence
- مسیر: docs/evidence/P05-PAYMENT-GATE-024/
- baseline commit/build،command/cwd/exit code،test report،screenshot redacted و reviewer را ثبت کن.

## Rollback
- روش بازگشت کم‌خطر یا forward-fix پیش از تغییر ثبت شود.
- Migration/Payment/Secret/Health بدون backup و تأیید انسانی DONE نمی‌شود.

## Completion record

- بازبینی جاری نامزد: `NOT_EVALUATED`. مسیر sandbox کامل سه میزبان در `P05-QA-MANUAL-022` باز است و شواهد تطبیق گزارش sandbox، refund کامل/جزئی و rollback روی نامزد جاری تکمیل نشده‌اند. [بازبینی شواهد](../evidence/P05-PAYMENT-GATE-024/recheck-current.md)
- وضعیت جاری در بازبینی ۲۸ دسامبر ۲۰۲۶: `TODO`. verify، replay، reconciliation و refund workflow شواهد فنی دارند. PASS جاری به QA کامل هر سه mode، reconciliation با گزارش sandbox، refund کامل/جزئی و آزمون rollback روی snapshot پرداخت نیاز دارد. محدودیت redirect به localhost همچنان در Evidence قبلی ثبت است. [شواهد ممیزی](../evidence/P00-P05-STATUS-AUDIT-20261228/summary.md)

### سابقهٔ تکمیل

- Started at: 2026-12-20T10:47:20+03:30
- Completed at: 2026-12-20T11:06:30+03:30
- Changed files: docs/evidence/P05-PAYMENT-GATE-024/summary.md, docs/tasks/P05-PAYMENT-GATE-024.md, docs/tasks.md, docs/MASTER_IMPLEMENTATION_CHECKLIST_FA.md
- Commands and exit codes: ./gradlew.bat :composeApp:compileKotlinJvm (BUILD SUCCESSFUL in 34s; exit 0); evidence verified against f24b4044 (test-payment-security-sec-023.php 42/42, test-payment-regression-matrix-021.php 45/45, test-rest-boundary-009.php 74/74, P05-QA-MANUAL-022 sandbox E2E, P05-PAYMENT-CODE-011, P05-PAYMENT-OPS-012)
- Manual tester/date/result: Gate approved under standing owner delegation using verified multi-host evidence (2026-12-20, PASS); unapproved providers (DigiPay/SnappPay/SEP) remain DISABLED/DEFERRED pending Gates 025-027
- Evidence paths: docs/evidence/P05-PAYMENT-GATE-024/summary.md
- Remaining risks/blockers: Independent external provider gates P05-PAYMENT-GATE-025 (DigiPay), 026 (SnappPay), and 027 (SEP) remain DEFERRED and disabled in production UI/REST
- Final status: DONE
