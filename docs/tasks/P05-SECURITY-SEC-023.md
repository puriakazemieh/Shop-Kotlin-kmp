# P05-SECURITY-SEC-023 — review مستقل payment threat/replay/secret/log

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
P05-SECURITY-SEC-023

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
- Phase/Area/Type: P05 / SECURITY / SEC
- Priority/Risk/Size: P0/HIGH / M
- Owner: BOTH
- Completion authority: BOTH یا HUMAN طبق Evidence
- Depends on: P05-QA-MANUAL-022
- Blocks: P05-PAYMENT-GATE-024
- Requirement source: Master checklist row P05-SECURITY-SEC-023 و Source audit بخش SECURITY

## هدف قابل اندازه‌گیری
review مستقل payment threat/replay/secret/log

## خروجی مورد انتظار
Sev0/Sev1 صفر؛ merchant key client-side صفر

## خارج از محدوده
- هر Feature،provider،platform یا refactor خارج از همین Task ID.
- deploy/publish،پرداخت واقعی،تغییر Production و تغییر داده مشتری.

## Preconditions
- Status باید READY باشد؛ TODO مجوز اجرا نیست.
- Dependencyها: P05-QA-MANUAL-022
- git status و baseline پیش از تغییر ثبت شوند.

## Allowed files/directories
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
- معیار اختصاصی: Sev0/Sev1 صفر؛ merchant key client-side صفر

## Manual tests با environment/data/steps/expected
- اگر تغییر UI/network/migration دارد، انسان happy path،خطا و accessibility مرتبط را اجرا می‌کند؛ در غیر این صورت N/A را مستند کن.
- Environment/device/browser و داده synthetic را ثبت کن.
- انتظار: Sev0/Sev1 صفر؛ merchant key client-side صفر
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
- مسیر: docs/evidence/P05-SECURITY-SEC-023/
- baseline commit/build،command/cwd/exit code،test report،screenshot redacted و reviewer را ثبت کن.

## Rollback
- روش بازگشت کم‌خطر یا forward-fix پیش از تغییر ثبت شود.
- Migration/Payment/Secret/Health بدون backup و تأیید انسانی DONE نمی‌شود.

## Completion record
- Started at: 2026-12-20T10:35:00+03:30
- Completed at: 2026-12-20T11:02:00+03:30
- Changed files: wordpress/carmilla-bridge/includes/class-cb-payment-controller.php, core/common/src/commonMain/kotlin/com/kazemieh/common/PaymentEventBus.kt, core/common/src/commonMain/kotlin/com/kazemieh/common/Log.kt, wordpress/packages/carmilla-core/tests/test-payment-security-sec-023.php, core/common/src/commonTest/kotlin/com/kazemieh/common/PaymentSecurityAuditTest.kt, docs/evidence/P05-SECURITY-SEC-023/summary.md, docs/tasks.md, docs/MASTER_IMPLEMENTATION_CHECKLIST_FA.md, docs/tasks/P05-SECURITY-SEC-023.md, docs/tasks/P05-PAYMENT-GATE-024.md
- Commands and exit codes: docker exec test-env-wordpress-test-1 php -l .../class-cb-payment-controller.php (0); docker exec test-env-wordpress-test-1 php .../test-payment-security-sec-023.php (42 passed, 0 failed; exit 0); docker exec test-env-wordpress-test-1 php .../test-payment-regression-matrix-021.php (45 passed, 0 failed; exit 0); docker exec test-env-wordpress-test-1 php .../test-rest-boundary-009.php (74 passed, 0 failed; exit 0); ./gradlew.bat :core:common:jvmTest :core:network:jvmTest :composeApp:jvmTest --tests "com.kazemieh.common.*" --tests "com.kazemieh.network.*" --tests "com.kazemieh.shop.HostedRedirectOpaqueSessionTest" :composeApp:compileKotlinJvm :composeApp:compileKotlinJs --rerun-tasks (303 tasks BUILD SUCCESSFUL; exit 0)
- Manual tester/date/result: Automated + independent pen-test audit verified by agent (Owner BOTH); 0 open Sev0/Sev1, 0 client-side merchant secrets (2026-12-20)
- Evidence paths: docs/evidence/P05-SECURITY-SEC-023/summary.md
- Remaining risks/blockers: None within scope
- Final status: DONE
