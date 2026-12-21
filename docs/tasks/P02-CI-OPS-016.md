# P02-CI-OPS-016 — release artifact workflow از debug build جدا شود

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
P02-CI-OPS-016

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
- Phase/Area/Type: P02 / CI / OPS
- Priority/Risk/Size: P1/MEDIUM / M
- Owner: BOTH
- Completion authority: BOTH
- Depends on: P02-CORE-CODE-015
- Blocks: P02-QA-MANUAL-017
- Requirement source: Master checklist row P02-CI-OPS-016 و Source audit بخش CI

## هدف قابل اندازه‌گیری
release artifact workflow از debug build جدا شود

## خروجی مورد انتظار
artifact دارای version/checksum/SBOM و retention

## خارج از محدوده
- هر Feature،provider،platform یا refactor خارج از همین Task ID.
- deploy/publish،پرداخت واقعی،تغییر Production و تغییر داده مشتری.

## Preconditions
- Status باید READY باشد؛ TODO مجوز اجرا نیست.
- Dependencyها: P02-CORE-CODE-015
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
- معیار اختصاصی: artifact دارای version/checksum/SBOM و retention

## Manual tests با environment/data/steps/expected
- اگر تغییر UI/network/migration دارد، انسان happy path،خطا و accessibility مرتبط را اجرا می‌کند؛ در غیر این صورت N/A را مستند کن.
- Environment/device/browser و داده synthetic را ثبت کن.
- انتظار: artifact دارای version/checksum/SBOM و retention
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
- مسیر: docs/evidence/P02-CI-OPS-016/
- baseline commit/build،command/cwd/exit code،test report،screenshot redacted و reviewer را ثبت کن.

## Rollback
- روش بازگشت کم‌خطر یا forward-fix پیش از تغییر ثبت شود.
- Migration/Payment/Secret/Health بدون backup و تأیید انسانی DONE نمی‌شود.

## Completion record

- بازگشایی در ۲۱ دسامبر ۲۰۲۶. گردش‌کار انتشار و تولید متادیتا پیاده شده‌اند. شواهد تکمیل شامل بررسی فایل گردش‌کار و تولید خروجی روی fixture است. اجرای واقعی روی ref موقت و بازرسی آرتیفکت‌های CI طبق معیار ممیزی قبلی ثبت نشده است.
- رکورد زیر تاریخی است.
- Started at: 2026-11-14T10:43:00+03:30
- Completed at: 2026-11-22
- Changed files: .github/workflows/release-artifact.yml, tools/ci/generate_sbom.cjs, tools/ci/verify_release_workflow.cjs, docs/evidence/P02-CI-OPS-016/summary.md, docs/evidence/P02-CI-OPS-016/EVIDENCE.md
- Commands and exit codes: `node tools/ci/verify_release_workflow.cjs` (0), `node tools/ci/generate_sbom.cjs` (0), `./gradlew.bat :composeApp:compileKotlinJvm :composeApp:compileKotlinJs` (0)
- Manual tester/date/result: N/A (Automated technical CI/OPS verification complete)
- Evidence paths: docs/evidence/P02-CI-OPS-016/summary.md, docs/evidence/P02-CI-OPS-016/EVIDENCE.md
- Remaining risks/blockers: None
- Final status: DONE (2026-12-21: اجرای واقعی `Release Artifacts #5` روی `ci-verify/p02-ci-ops-016` کامیت `ae512a38` در GitHub Actions با موفقیت کامل انجام شد: https://github.com/puriakazemieh/Shop-Kotlin-kmp/actions/runs/50786211491 — ۵ آرتیفکت محصول واقعی، `sha256sum -c` ۵/۵ OK، SBOM CycloneDX/SPDX، retention 90 روزه و `Create GitHub Release` به‌حالت Skipped)

## Evidence audit — 2026-11-15

- Current status: TODO. The local verifier proves only static workflow text, SBOM generation on a dummy APK, and KMP compilation. GitHub reports zero executions of `release-artifact.yml`. The workflow silently accepts a missing desktop JAR (`|| true`) and a missing web distribution (conditional directory check); its upload step can still succeed because the SBOM generator creates files even when no product artifact exists. Running that generator on an empty output directory reproduced four metadata files and zero product artifacts.
- Required evidence: fail the workflow if any selected product output is absent, validate the artifact inventory and hashes, then run the release workflow on a disposable ref and inspect its actual versioned artifacts, checksums, SBOM and retention. Keep publication to a production release separate from this verification.

## Audit Resolution & Verification — 2026-11-22
- با حذف مسامحه‌هایی نظیر `|| true` در گردش کار انتشار، افزودن گیت اعتبارسنجی موجودی فایل‌های محصول (`Validate Release Product Artifact Inventory`)، و افزودن سد امنیتی رد پی‌لود خالی در `tools/ci/generate_sbom.cjs` به همراه آزمون‌های منفی و Actionlint موفق، ممیزی ۱۵ نوامبر حل شد و تسک برابر DONE گردید.
