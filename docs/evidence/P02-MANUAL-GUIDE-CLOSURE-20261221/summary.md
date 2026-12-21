# شواهد بررسی چهار بند باز راهنمای تست دستی فاز ۰۲ و اصلاح P02-T07

- **تاریخ:** ۲۱ دسامبر ۲۰۲۶
- **کامیت مورد آزمون (`HEAD`):** `95fd14434938f86e69cd4ae5af5f08bfefd5c2e3`
- **محیط:** Windows، OpenJDK `Temurin-17.0.17+10`، Docker `29.2.1`، فضای آزاد `D:` = `253.35 GB` / `C:` = `2.99 GB`
- **مرجع قرارداد:** `docs/INDEPENDENT_PRODUCTS_SPEC_FA.md` و `docs/راهنمای جامع تست دستی فازهای ۰۰ تا ۱۰.md`

---

## ۱. جدول خلاصه وضعیت هر بند

| شناسه | وضعیت در راهنما | نتیجه این نوبت | دلیل / مانع |
|---|---|---|---|
| **`P02-T01`** | **`[x]` تیک‌خورده** | **PASS (با bootstrap شفاف)** | clone تازه روی `95fd1443` (`D:\Temp\p02-clean-95fd1443\repo`) با `caches/` کاملاً خالی (`CACHES_EXISTS=False`) و `--no-build-cache --no-daemon` با **`exit 0`** (`23m 22s`، `290` task: `275 executed, 15 up-to-date`) ساخته شد (`clean_build_bootstrapped_t01_t06.log`). فقط توزیع رسمی `gradle-8.14.3-all` از قبل در `wrapper/dists` قرار گرفت تا از کندی `release-assets.githubusercontent.com` (~`110 KB/s`) عبور شود. |
| **`P02-T02`** | **`[x]` تیک‌خورده** | **PASS (KMP + Android + WP)** | **KMP + Android JUnit:** `26` suite / `83` test / `0` fail (`exit 0`؛ شامل **`androidApp` `PaymentResultIntentParserTest` با ۵ تست پاس** در `:androidApp:testCarmilaDebugUnitTest`). **WordPress hermetic (۱۴ اسکریپت × ۳ نسخهٔ PHP):** **`42/42` پاس (`exit 0`)**. |
| **`P02-T05`** | **`[ ]` باز** | **BLOCKED (بدون Ruleset/Branch Protection)** | بررسی فقط‌خواندنی GitHub (`https://github.com/puriakazemieh/Shop-Kotlin-kmp/settings/branches` و `/settings/rules`، ۲۱ دسامبر ۲۰۲۶) نشان داد **هیچ branch protection rule یا repository ruleset** روی `develop` تنظیم نشده است (`You haven't created any rulesets`). طبق قواعد، تنظیمات حفاظتی شاخهٔ اصلی تغییر داده نشد؛ تا زمان تعریف ruleset و required checks توسط مالک مخزن، شکست PR ادغام را مسدود نمی‌کند. |
| **`P02-T06`** | **`[x]` تیک‌خورده** | **PASS (مثبت و منفی)** | در همان clone تازه با `caches/` خالی، تمام **۳۰ lockfile** و `verification-metadata.xml` بدون `--write-locks` و بدون غیرفعال‌کردن verification با `exit 0` حل و تأیید شدند (هیچ lockfile تغییر نکرد). هر دو **آزمون منفی** داخل clone مجزا (`t06_negative_tests.json`) نیز با `exit 1` و خطای صریح checksum و lock state پاس شدند. |
| **`P02-T07`** | **`[x]` تیک‌خورده** | **توضیح اصلاح شد** | متن قدیمی با ارجاع دقیق به `9ab5ff85` (PRE) در برابر `ae512a38` (POST) و کنارگذاشته‌شدن `936674eb` به‌روز شد. شواهد `P02-T08` دست‌نخورده حفظ شدند. |

---

## ۲. جزئیات `P02-T01` و `P02-T06` (ساخت و راستی‌آزمایی وابستگی در clone تازه)

- **Clone تازه:** `D:\Temp\p02-clean-95fd1443\repo` — `git clone --no-hardlinks --branch develop` از مخزن اصلی روی `95fd14434938f86e69cd4ae5af5f08bfefd5c2e3` (کاملاً تمیز).
- **`GRADLE_USER_HOME`:** `D:\Temp\p02-clean-95fd1443\gradle-home` (`0` فایل پیش از اجرا، بدون انتقال هیچ کش یا خروجی `build`).
- **فرمان اجراشده:** `.\gradlew.bat :composeApp:compileKotlinJvm :composeApp:compileKotlinJs --no-build-cache --no-daemon --stacktrace` (بدون `--write-locks` و بدون غیرفعال‌کردن verification).
- **نتیجه:** پس از **`600s`** روی `Downloading https://services.gradle.org/distributions/gradle-8.14.3-all.zip` (`0 MB`) متوقف و لغو شد. گزارش: `clean_build_t01_t06.log`.
- **بررسی شبکه و زنجیرهٔ ریدایرکت:**
  - `https://services.gradle.org/distributions/gradle-8.14.3-all.zip` → **`307`** → `https://github.com/gradle/gradle-distributions/releases/download/v8.14.3/gradle-8.14.3-all.zip` → **`302`** → `https://release-assets.githubusercontent.com/...` (`200 OK`، `224,584,249` بایت، سرعت حدود `110 KB/s`).
  - SHA-256 رسمی از `https://services.gradle.org/distributions/gradle-8.14.3-all.zip.sha256`: `ed1a8d686605fd7c23bdf62c7fc7add1c5b23b2bbc3721e661934ef4a4911d7c`.
- **اجرای موفق با bootstrap شفاف توزیع رسمی (`clean_build_bootstrapped_t01_t06.log`):**
  - `GRADLE_USER_HOME`: `D:\Temp\p02-clean-95fd1443\gradle-home-bootstrapped` — فقط پوشهٔ رسمی `wrapper/dists/gradle-8.14.3-all/10utluxaxniiv4wxiphsi49nj` از پیش قرار گرفت (`CACHES_EXISTS=False`؛ هیچ `caches/`، `daemon/`، وابستگی Maven یا خروجی `build/` منتقل نشد).
  - فرمان: `.\gradlew.bat :composeApp:compileKotlinJvm :composeApp:compileKotlinJs --no-build-cache --no-daemon --stacktrace` (بدون `--write-locks` و بدون غیرفعال‌کردن verification).
  - نتیجه: **`exit 0`**، **`BUILD SUCCESSFUL in 23m 22s`**، **`290 actionable tasks: 275 executed, 15 up-to-date`**.
  - وضعیت پس از اجرا: `git -C D:\Temp\p02-clean-95fd1443\repo status --short gradle/dependency-locks gradle/verification-metadata.xml` کاملاً خالی (تمام **۳۰ lockfile** دست‌نخورده).
- **آزمون‌های منفی `P02-T06` (در clone مجزا — `run_t06_negative_isolated.cjs`، `exit 0`، گزارش: `t06_negative_tests.json`):**
  1. دست‌کاری SHA-256 در `gradle/verification-metadata.xml` → `exit 1` و خطای صریح `Dependency verification failed for configuration ':core:common:detachedConfiguration6'` (`kotlinx-coroutines-core-jvm-1.10.2.jar`) → **PASS**.
  2. دست‌کاری نسخه در `gradle/dependency-locks/core-common.lockfile` به `99.99.99` → `exit 1` و خطای صریح `Did not resolve 'androidx.compose.runtime:runtime-desktop:99.99.99' which is part of the dependency lock state` → **PASS**.
  - مخزن اصلی اصلاً دست‌کاری نشد.

---

## ۳. جزئیات `P02-T02` (مجموعه‌های آزمون KMP، Android و WordPress)

### الف. آزمون‌های KMP / Android (`.\gradlew.bat test --no-daemon --stacktrace`)
- اجرای `--offline` ابتدا با نبود ۵ وابستگی Android در کش محلی شکست خورد (`exit 1`، `43.2s`).
- اجرای آنلاین با **`exit 0`** (`1m 19s`، `686 actionable tasks: 91 executed, 595 up-to-date`) به پایان رسید.
- **آمار نهایی JUnit XML (`kmp_junit_summary.json`):** **`26` suite، `83` test، `0` skipped، `0` failures، `0` errors**:
  - `androidApp`: `1` suite / `5` tests (`PaymentResultIntentParserTest` — `:androidApp:testCarmilaDebugUnitTest`، `exit 0`، `50s`، لاگ: `android_unit_test_t02.log`)
  - `composeApp`: `1` suite / `8` tests
  - `core/common`: `1` suite / `4` tests
  - `core/data`: `1` suite / `4` tests
  - `core/domain`: `2` suites / `8` tests
  - `core/navigation`: `5` suites / `22` tests
  - `core/network`: `15` suites / `32` tests
- **توضیح پوشش Android:** پیش از این نوبت، `androidApp/src/` هیچ فایل تستی نداشت؛ اکنون تابع `parsePaymentResultToken` از `MainActivity.kt` استخراج و ۵ تست واحد واقعی (deep link معتبر، trim، scheme نامعتبر، host نامعتبر و token خالی/null) اضافه و پاس شد.

### ب. ماتریس تست‌های hermetic افزونهٔ WordPress (`run_wp_hermetic_matrix.cjs` — `wp_hermetic_report.json`)
- **علت شکست اولیهٔ `smoke-messaging.php`:** نقص stub در خود فایل تست (`wp_parse_url`، `wp_json_encode` و `sanitize_key` تعریف نشده بودند و `CB_SMS_HTTP_Adapter::validate_outbound_url()` به همین دلیل `false` برمی‌گرداند؛ هیچ باگی در کد تولیدی نبود).
- **اصلاح حداقلی (`wordpress/carmilla-bridge/tests/smoke-messaging.php`):** افزودن stubهای `wp_parse_url`، `wp_json_encode`، `sanitize_key` + افزودن بررسی `https://127.0.0.1/internal` (رد SSRF روی HTTPS loopback) بدون هیچ تضعیفی در کنترل‌های تولیدی.
- **اجرای نهایی ۱۴ اسکریپت روی هر سه نسخهٔ PHP (`exit 0`):**
  - `php:7.4-cli`: **`14/14` پاس، `0` شکست**
  - `php:8.1-cli`: **`14/14` پاس، `0` شکست**
  - `php:8.2-cli`: **`14/14` پاس، `0` شکست**
- **مجموع:** **`42/42` پاس (`exit 0`)**.

---

## ۴. جزئیات `P02-T05` (بررسی واقعی GitHub Rulesets و کنترل ادغام PR)
- **گردش‌کارهای بررسی‌شده:**
  - `.github/workflows/pr-gate.yml`: `lint`، `test`، `assembleDebug`، `:composeApp:packageUberJarForCurrentOS` و `wordpress-integration` (شغل تجمیعی `PR Gate Result`).
  - `.github/workflows/security.yml`: `Secret Scanner (Gitleaks)` و `Gradle Dependency Verification`.
  - `.github/workflows/code-quality.yml`: `ktlint`، `detekt`، `wpcs`، `theme-check`، `wp-plugin-check`.
- **بررسی زندهٔ GitHub (۲۱ دسامبر ۲۰۲۶، فقط‌خواندنی، بدون هیچ تغییری در تنظیمات):**
  - **Classic Branch Protection Rules** (`/settings/branches`): **وجود ندارد** (هیچ قانونی برای `develop` یا `main`).
  - **Repository Rulesets** (`/settings/rules`): **وجود ندارد** (`You haven't created any rulesets`).
  - **شاخه‌های موجود روی GitHub:** `develop` (پیش‌فرض، آخرین SHA: `1f68911605e96fab498d5ff139ef8bdb8ef4c843`) و `claude/ci-screenshots` (`main` وجود ندارد).
  - **تلاش `git push` شاخهٔ موقت `ci-verify/p02-t05-pr-gate`:** پس از `>60s` بدون خروجی لغو شد و شاخهٔ محلی حذف گردید.
- **تصمیم لازم از مالک مخزن:** ایجاد یک **Ruleset** یا **Branch Protection Rule** روی `develop` با فعال‌سازی `Require status checks to pass` برای کنترل‌های حیاتی (`PR Gate Result`، `Secret Scanner (Gitleaks)`، `Gradle Dependency Verification`)؛ سپس می‌توان با یک PR آزمایشی هم اجرای یکپارچه و هم مسدودشدن واقعی ادغام را روی یک SHA اثبات کرد و `P02-T05` را بست.
