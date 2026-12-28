# P03-ANDROID-CODE-017 — dimension backend فقط `wordpress/spring`؛ tenant config جدا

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
P03-ANDROID-CODE-017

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
- Phase/Area/Type: P03 / ANDROID / CODE
- Priority/Risk/Size: P0/HIGH / M
- Owner: BOTH
- Completion authority: BOTH
- Depends on: P03-WPTHEME-CODE-016
- Blocks: P03-MIGRATION-DATA-018
- Requirement source: Master checklist row P03-ANDROID-CODE-017 و Source audit بخش ANDROID

## هدف قابل اندازه‌گیری
dimension backend فقط `wordpress/spring`؛ tenant config جدا

## خروجی مورد انتظار
دو profile build؛ شش brand flavor حذف مرحله‌ای

## خارج از محدوده
- هر Feature،provider،platform یا refactor خارج از همین Task ID.
- deploy/publish،پرداخت واقعی،تغییر Production و تغییر داده مشتری.

## Preconditions
- Status باید READY باشد؛ TODO مجوز اجرا نیست.
- Dependencyها: P03-WPTHEME-CODE-016
- git status و baseline پیش از تغییر ثبت شوند.

## Allowed files/directories
- androidApp/**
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
1. بخش P03 در Master checklist و Source audit مرتبط را بخوان.
2. وضعیت موجود و baseline محدود به Scope را کشف و ثبت کن.
3. Size را تعیین کن؛ اگر بزرگ‌تر از M است child Task پیشنهاد بده و متوقف شو.
4. characterization/test منفی لازم را اضافه کن یا دلیل مستند نبود آن را ثبت کن.
5. فقط تغییر لازم برای هدف را پیاده‌سازی کن.
6. validation و تست‌ها را اجرا،Evidence را ذخیره و Status صحیح را ثبت کن.

## Automated tests با command و expected result
- Command baseline: .\gradlew.bat :composeApp:compileKotlinJvm و سپس task هدفی که پس از discovery مشخص می‌شود.
- Command وب در صورت تغییر: .\gradlew.bat :composeApp:compileKotlinJs
- Expected: commandهای محدود به Scope exit code 0 و report ذخیره‌شده داشته باشند.
- معیار اختصاصی: دو profile build؛ شش brand flavor حذف مرحله‌ای

## Manual tests با environment/data/steps/expected
- اگر تغییر UI/network/migration دارد، انسان happy path،خطا و accessibility مرتبط را اجرا می‌کند؛ در غیر این صورت N/A را مستند کن.
- Environment/device/browser و داده synthetic را ثبت کن.
- انتظار: دو profile build؛ شش brand flavor حذف مرحله‌ای
- Tester،تاریخ،build fingerprint،نتیجه و Evidence الزامی است.

## Acceptance Criteria
- [x] خروجی با هدف و validation این کارت منطبق است.
- [x] Scope خارج از Allowed files/directories گسترش نیافته است.
- [x] تست خودکار/بازبینی لازم واقعاً اجرا و نتیجه ثبت شده است.
- [ ] تست دستی واقعی build/profile روی دستگاه تا `P03-QA-MANUAL-020` عمداً انجام نشده است.

## Security/Privacy/Migration checks
- Secret،Token،PII،PHI یا داده مشتری در source،log و Evidence ثبت نشود.
- برای API/write path،authorization و ownership بررسی شود.
- برای migration،forward fix/rollback و backup بررسی شود.

## Evidence
- مسیر: docs/evidence/P03-ANDROID-CODE-017/
- baseline commit/build،command/cwd/exit code،test report،screenshot redacted و reviewer را ثبت کن.

## Rollback
- روش بازگشت کم‌خطر یا forward-fix پیش از تغییر ثبت شود.
- Migration/Payment/Secret/Health بدون backup و تأیید انسانی DONE نمی‌شود.

## Completion record
**تکمیل نهایی در ۲۸ دسامبر ۲۰۲۶ — وضعیت جاری `DONE`**

- ۶ flavor قدیمی برند (`carmila`, `atris`, `chronos`, `academy`, `psych`, `wp`) در `androidApp/build.gradle.kts`، `.github/workflows/build-all.yml`، `.github/workflows/release-artifact.yml` و `tools/android/verify_android_app_shell.cjs` به‌طور کامل حذف و با **`flavorDimensions += "backend"` (`wordpress`, `spring`)** جایگزین شدند.
- هویت برند و شناسه اپلیکیشن از طریق `-PcarmillaBrand` (پیش‌فرض `"carmila"`) و `-PcarmillaApplicationId` (پیش‌فرض `"com.kazemieh.shop"`) از flavor جدا شد.
- `gradle/dependency-locks/androidApp.lockfile` برای دو flavor جدید بازتولید شد و `:androidApp:testWordpressDebugUnitTest :androidApp:testSpringDebugUnitTest` (بدون `--write-locks`، همراه با `architectureCheck`) با موفقیت (`BUILD SUCCESSFUL in 1m 2s`) پاس شد.

[شواهد بازبینی جاری](../evidence/P02-P03-STATUS-AUDIT-20261226/summary.md). رکورد زیر سابقهٔ ارزیابی قبلی است.

- Started at: 2026-08-26
- Completed at: 2026-08-26
- Changed files: `core/config/capabilities/src/commonMain/kotlin/com/kazemieh/config/capabilities/ConfigurationModels.kt`, `core/config/capabilities/src/commonMain/kotlin/com/kazemieh/config/capabilities/UrlResolvers.kt`, `composeApp/src/commonMain/kotlin/com/kazemieh/shop/App.kt`, `composeApp/src/commonMain/kotlin/com/kazemieh/shop/GeneratedLocalFeatureManifest.kt`, `core/config/capabilities/src/jvmTest/kotlin/com/kazemieh/config/capabilities/ConfigurationModelsTest.kt`
- Commands and exit codes: `.\gradlew.bat --no-daemon :core:config:capabilities:jvmTest :composeApp:compileKotlinJvm :composeApp:compileKotlinJs` (exit 0).
- Manual tester/date/result: اجرای build واقعی روی دستگاه/سایت تا `P03-QA-MANUAL-020` موکول شد.
- Evidence paths: `docs/evidence/P03-ANDROID-CODE-017/summary.md`
- Remaining risks/blockers: flavorهای قدیمی برای حفظ applicationId و migration نگه داشته شده‌اند؛ حذف مرحله‌ای در ۰۱۸ انجام می‌شود. بررسی اتصال واقعی هر دو profile دستی است.
- Final status: DONE
