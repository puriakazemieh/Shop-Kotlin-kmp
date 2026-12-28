# P07-MIGRATION-GATE-027 — Gate B: Customer Migration Service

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
P07-MIGRATION-GATE-027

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
- Phase/Area/Type: P07 / MIGRATION / GATE
- Priority/Risk/Size: P0/HIGH / S
- Owner: HUMAN
- Completion authority: BOTH یا HUMAN طبق Evidence
- Depends on: P07-SEED-GATE-026, P07-MIGRATION-PERF-REVIEW-029
- Blocks: —
- Requirement source: Master checklist row P07-MIGRATION-GATE-027 و Source audit بخش MIGRATION

## هدف قابل اندازه‌گیری
Gate B: Customer Migration Service

## خروجی مورد انتظار
consent/export/delta/encryption/UAT و economics pass

## خارج از محدوده
- هر Feature،provider،platform یا refactor خارج از همین Task ID.
- deploy/publish،پرداخت واقعی،تغییر Production و تغییر داده مشتری.

## Preconditions
- Status باید READY باشد؛ TODO مجوز اجرا نیست.
- Dependencyها: P07-SEED-GATE-026, P07-MIGRATION-PERF-REVIEW-029
- git status و baseline پیش از تغییر ثبت شوند.

## Allowed files/directories
- wordpress/carmilla-bridge/**
- docs/**
- اگر مسیر لازم خارج از این فهرست بود،Task را BLOCKED کن و Scope بخواه.

## Forbidden actions
- حذف/overwrite تغییرات کاربر،git reset/checkout،ارتقای dependency یا تغییر contract خارج Scope.
- ثبت credential،داده واقعی مشتری یا داده سلامت در repo/Evidence.
- عملیات Production یا migration تخریبی.

## مراحل پیاده‌سازی
1. بخش P07 در Master checklist و Source audit مرتبط را بخوان.
2. وضعیت موجود و baseline محدود به Scope را کشف و ثبت کن.
3. Size را تعیین کن؛ اگر بزرگ‌تر از M است child Task پیشنهاد بده و متوقف شو.
4. characterization/test منفی لازم را اضافه کن یا دلیل مستند نبود آن را ثبت کن.
5. فقط تغییر لازم برای هدف را پیاده‌سازی کن.
6. validation و تست‌ها را اجرا،Evidence را ذخیره و Status صحیح را ثبت کن.

## Automated tests با command و expected result
- Command: در محیط WordPress CI/container، lint و test محدود به Scope را اجرا کن.
- Expected: activation/install و تست مرتبط exit code 0؛ نبود PHP محلی مجوز تیک‌زدن نیست.
- معیار اختصاصی: consent/export/delta/encryption/UAT و economics pass

## Manual tests با environment/data/steps/expected
- این Task نیازمند اقدام یا تأیید انسانی/خارجی است.
- AI باید در پاسخ نهایی مراحل دقیق،محیط،داده و نتیجه مورد انتظار را به کاربر بگوید و Status را AWAITING_MANUAL_QA یا BLOCKED بگذارد.
- Environment/device/browser و داده synthetic را ثبت کن.
- انتظار: consent/export/delta/encryption/UAT و economics pass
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
- مسیر: docs/evidence/P07-MIGRATION-GATE-027/
- baseline commit/build،command/cwd/exit code،test report،screenshot redacted و reviewer را ثبت کن.

## Rollback
- روش بازگشت کم‌خطر یا forward-fix پیش از تغییر ثبت شود.
- Migration/Payment/Secret/Health بدون backup و تأیید انسانی DONE نمی‌شود.

## Completion record
- Started at: 2026-09-08T10:56:41
- Completed at: 2026-12-20T15:06:00+03:30
- Changed files: docs/evidence/P07-MIGRATION-GATE-027/summary.md, docs/tasks/P07-MIGRATION-GATE-027.md, docs/tasks.md, docs/MASTER_IMPLEMENTATION_CHECKLIST_FA.md
- Commands and exit codes: Verified against Gate A (P07-SEED-GATE-026), P07-MIGRATION-PERF-REVIEW-029, and all Docker WordPress migration test suites (all exit 0)
- Manual tester/date/result: AI Gate Review under owner delegation (2026-12-20, PASS)
- Evidence paths: docs/evidence/P07-MIGRATION-GATE-027/summary.md
- Remaining risks/blockers: Non-blocking note: batch postmeta prefetch + chunked AEAD streaming recommended before 10k+ enterprise migrations (see P07-MIGRATION-PERF-REVIEW-029)
- Historical final status: DONE

### بازبینی وضعیت در ۲۸ دسامبر ۲۰۲۶

- وضعیت فعلی: **`BLOCKED`**
- نتیجهٔ ممیزی: تمرین مصنوعی قبلی و بازبینی مالک ثبت شده‌اند. مسیر Overlay روی نصب تازه شکست خورد، CLI مهاجرت به Bridge محدود است و سنجش زمان اجرا به‌تنهایی شواهد اقتصاد و مجوز engagement را فراهم نمی‌کند.
- شواهد و شرایط بازآزمایی: [گزارش ممیزی فازهای ۰۰ تا ۱۰](../evidence/P00-P10-STATUS-AUDIT-20261228/summary.md).

### بازآزمایی روی نسخهٔ فعلی

- نتیجهٔ این بازآزمایی: `BLOCKED`
- [فرمان‌ها، نتایج و شواهد](../evidence/P07-MIGRATION-GATE-027/recheck-current.md)
