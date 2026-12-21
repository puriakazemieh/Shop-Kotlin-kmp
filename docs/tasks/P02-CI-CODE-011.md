# P02-CI-CODE-011 — dependency locking/verification و secret scan اضافه شود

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
P02-CI-CODE-011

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
- Phase/Area/Type: P02 / CI / CODE
- Priority/Risk/Size: P1/MEDIUM / M
- Owner: AI
- Completion authority: BOTH
- Depends on: P02-CI-CODE-010
- Blocks: P02-ARCH-ADR-012
- Requirement source: Master checklist row P02-CI-CODE-011 و Source audit بخش CI

## هدف قابل اندازه‌گیری
dependency locking/verification و secret scan اضافه شود

## خروجی مورد انتظار
tampered dependency/known secret fixture CI را fail کند

## خارج از محدوده
- هر Feature،provider،platform یا refactor خارج از همین Task ID.
- deploy/publish،پرداخت واقعی،تغییر Production و تغییر داده مشتری.

## Preconditions
- Status باید READY باشد؛ TODO مجوز اجرا نیست.
- Dependencyها: P02-CI-CODE-010
- git status و baseline پیش از تغییر ثبت شوند.

## Allowed files/directories
- .github/**
- gradle/**
- build-logic/**
- tools/**
- docs/**
- اگر مسیر لازم خارج از این فهرست بود،Task را BLOCKED کن و Scope بخواه.

## Forbidden actions
- حذف/overwrite تغییرات کاربر،git reset/checkout،ارتقای dependency یا تغییر contract خارج Scope.
- ثبت credential،داده واقعی مشتری یا داده سلامت در repo/Evidence.
- عملیات Production یا migration تخریبی.

## مراحل پیاده‌سازی
1. بخش P02 در Master checklist و Source audit مرتبط را بخوان.
2. وضعیت موجود و baseline محدود به Scope را کشف و ثبت کن.
3. Size را تعیین کن؛ اگر بزرگ‌تر از M است child Task پیشنهاد بده و متوقف شو.
4. characterization/test منفی لازم را اضافه کن یا دلیل مستند نبود آن را ثبت کن.
5. فقط تغییر لازم برای هدف را پیاده‌سازی کن.
6. validation و تست‌ها را اجرا،Evidence را ذخیره و Status صحیح را ثبت کن.

## Automated tests با command و expected result
- Command baseline: .\gradlew.bat :composeApp:compileKotlinJvm و سپس task هدفی که پس از discovery مشخص می‌شود.
- Command وب در صورت تغییر: .\gradlew.bat :composeApp:compileKotlinJs
- Expected: commandهای محدود به Scope exit code 0 و report ذخیره‌شده داشته باشند.
- معیار اختصاصی: tampered dependency/known secret fixture CI را fail کند

## Manual tests با environment/data/steps/expected
- اگر تغییر UI/network/migration دارد، انسان happy path،خطا و accessibility مرتبط را اجرا می‌کند؛ در غیر این صورت N/A را مستند کن.
- Environment/device/browser و داده synthetic را ثبت کن.
- انتظار: tampered dependency/known secret fixture CI را fail کند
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
- مسیر: docs/evidence/P02-CI-CODE-011/
- baseline commit/build،command/cwd/exit code،test report،screenshot redacted و reviewer را ثبت کن.

## Rollback
- روش بازگشت کم‌خطر یا forward-fix پیش از تغییر ثبت شود.
- Migration/Payment/Secret/Health بدون backup و تأیید انسانی DONE نمی‌شود.

## Completion record
- Started at: 2026-12-21T11:55:00+03:30
- Completed at: 2026-12-21T12:08:00+03:30
- Baseline commit: `7d275334`
- Changed files: `build-logic/convention/src/main/kotlin/carmilla.kmp.library.gradle.kts`, `build-logic/convention/src/main/kotlin/carmilla.compose.application.gradle.kts`, `gradle/dependency-locks/*.lockfile` (30 files), `.github/workflows/security.yml`, `tools/security/verify_security_gates.cjs`, `docs/evidence/P02-CI-CODE-011/**`, `docs/tasks/P02-CI-CODE-011.md`, `docs/tasks.md`, `docs/MASTER_IMPLEMENTATION_CHECKLIST_FA.md`
- Commands and exit codes:
  - `.\gradlew.bat --offline :composeApp:compileKotlinJvm :composeApp:compileKotlinJs --no-daemon` (exit 0)
  - `.\gradlew.bat --offline :composeApp:compileKotlinJvm :composeApp:compileKotlinJs --write-locks --no-daemon` (exit 0)
  - `node tools/security/verify_security_gates.cjs` (exit 0 — 5/5 PASS: positive verification+lock, negative tampered checksum, negative tampered lockfile, positive Gitleaks, negative Gitleaks)
- Manual tester/date/result: N/A (automated security gate verification with positive & negative proofs)
- Evidence paths: `docs/evidence/P02-CI-CODE-011/summary.md`, `docs/evidence/P02-CI-CODE-011/EVIDENCE.md`
- Remaining risks/blockers: `build.gradle.kts`, `settings.gradle.kts`, and `androidApp/build.gradle.kts` are outside `Allowed files/directories` and were left untouched (still covered by `gradle/verification-metadata.xml`).
- Final status: DONE
- بازگشایی قبلی در ۲۱ دسامبر ۲۰۲۶ (ارجاع: [شواهد بازبینی](../evidence/P02-STATUS-REVIEW-20261221/summary.md)) با افزودن `dependencyLocking` و تولید ۳۰ lockfile در `gradle/dependency-locks/` و آزمون منفی lockfile برطرف شد.

## Status audit — 2026-10-28
- گزارش پیشین در Completion record سابقهٔ تاریخی است؛ وضعیت جاری پس از تطبیق معیار پذیرش با کد و Evidence برابر TODO است.
- دلیل: فایل verification-metadata و lockfile موجود نیست؛ آزمون منفی dependency/secret ثبت نشده است.
- گزارش: docs/evidence/P02-STATUS-AUDIT-20261028/summary.md

## Completion Verification — 2026-11-11
- وضعیت پس از تولید کامل `gradle/verification-metadata.xml`، پیکربندی Gitleaks و اجرای هر ۴ آزمون مثبت و منفی با اسکریپت خودکار برابر DONE شد.
- گزارش کامل: `docs/evidence/P02-CI-CODE-011/summary.md`
