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
| **`P02-T05`** | **`[ ]` باز (تحت سیاست دقیق `59f4b4fb`)** | **OPEN — `323` یافتهٔ `WARNING` خارج از سیاست `59f4b4fb` (`0 ERROR`)** | مسیر `archApprovedRows()` از [check_plugin_check_baseline.cjs](../../../tools/code-quality/check_plugin_check_baseline.cjs) **به‌طور کامل حذف شد** و فایل با **`59f4b4fb`** همسان است (`git diff 59f4b4fb` خالی). روی گزارش `6d0e4764` (`actual=396`): **`73`** مورد منطبق با `allow` تاریخی، **`0`** `changed`، **`0`** `must_disappear` باقی‌مانده و **`323`** مورد `WARNING` (`0 ERROR`) خارج از سیاست `59f4b4fb` (`exit 1`). اجرای سبز روی `6d0e4764` مربوط به زمان فعال‌بودن دفترچهٔ ۳۲۳ موردی بوده و پذیرش نهایی تحت سیاست `59f4b4fb` محسوب نمی‌شود. |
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

## ۴. جزئیات `P02-T05` (Ruleset فعال، PR آزمایشی `#37` و مسدودسازی واقعی ادغام)
- **Ruleset ایجادشده (با تأیید صریح مالک مخزن، ۲۱ دسامبر ۲۰۲۶):**
  - **URL:** `https://github.com/puriakazemieh/Shop-Kotlin-kmp/settings/rules/30130724`
  - **نام:** `develop-pr-gate` | **وضعیت:** **`Active`** | **شاخهٔ هدف:** `develop` (`Applies to 1 target: develop.`)
  - **Bypass list:** **خالی** (هیچ bypass actor ندارد)
  - **کنترل‌های اجباری (`GitHub Actions`):**
    1. `PR Gate Result`
    2. `Secret Scanner (Gitleaks)`
    3. `Gradle Dependency Verification`
- **PR آزمایشی (باز و ادغام‌نشده):**
  - **PR:** `#37` — `https://github.com/puriakazemieh/Shop-Kotlin-kmp/pull/37`
  - **عنوان:** `test(ci): P02-T05 PR gate verification (DO NOT MERGE)`
  - **شاخه‌ها:** `develop` ← `ci-verify/p02-t05-pr-gate` (از `1f689116`)
  - **SHA واحد همهٔ گردش‌کارها:** **`d2ade0a2392ceb1b5cea498dd39ca8278a4019d2`**
  - **فایل آزمایشی:** `docs/evidence/P02-T05-PR-GATE-MARKER.txt`
- **نتیجهٔ واقعی کنترل‌ها روی همین PR و SHA (`33 failing, 3 successful checks`):**
  - `Security Scan / Secret Scanner (Gitleaks) (pull_request)`: **`Successful in 7s · Required`** — `https://github.com/puriakazemieh/Shop-Kotlin-kmp/actions/runs/50831740193/job/156880437371?pr=37`
  - `Security Scan / Gradle Dependency Verification (pull_request)`: **`Successful in 55s · Required`** — `https://github.com/puriakazemieh/Shop-Kotlin-kmp/actions/runs/50831740193/job/156880435995?pr=37`
  - `PR Gate / validate (pull_request)` (`lint`، `test`، `assembleDebug`، `packageUberJarForCurrentOS`): **`Successful in 3m`** — `https://github.com/puriakazemieh/Shop-Kotlin-kmp/actions/runs/50831740431/job/156880436766?pr=37`
  - **`PR Gate / PR Gate Result (pull_request)`**: **`Failing after 2s · Required`** — `https://github.com/puriakazemieh/Shop-Kotlin-kmp/actions/runs/50831740431/job/156883283353?pr=37` (به‌دلیل شکست واقعی `wordpress-integration` در مرحلهٔ `Activate Carmilla Bridge and Theme` با `exit 1`)
  - `Lint & Code Quality`: `detekt` (`147 weighted issues`, `exit 2` — `.../runs/50831740432/job/156880436541?pr=37`), `ktlint`, `wpcs`, `theme-check`, `wp-plugin-check` (`670` مورد: `71` Error، `599` Warning — `.../runs/50831740432/job/156880437168?pr=37`).
- **مدرک مسدودسازی ادغام (Verbatim):**
  - عنوان جعبهٔ ادغام: **`Some checks were not successful`**
  - خلاصه: **`33 failing, 3 successful checks`**
  - وضعیت دکمهٔ **`Merge pull request`**: **`disabled=true`**, **`aria-disabled="true"`** (ادغام به‌طور واقعی مسدود است).
- **نتیجهٔ رفع `ktlint` و تشخیص کامل `WordPress Plugin Check` (۲۲ دسامبر ۲۰۲۶، SHA **`019a758faf4f03c910f96e9743a64ad0dd423381`**):**
  - **`ktlint 1.5.0` (OpenJDK `17.0.17+10`):**
    - قبل از اصلاح: `ALL_FILE_VIOLATIONS: 2318 | DIFF_LINE_VIOLATIONS: 638` روی `37` فایل تغییریافته (`1590` خط diff).
    - اصلاح: کامیت `37edc3de` (فرمت ۳۶ فایل تغییریافته با `ktlint 1.5.0 --format`، حفظ `detekt = 0` و `gradlew test BUILD SUCCESSFUL`) + کامیت `019a758f` (جایگزینی ۵ wildcard import در `PaymentDataSourceImpl.kt` و تکمیل `@Suppress("FunctionNaming", "ktlint:standard:function-naming")` روی توابع `@Composable`).
    - بعد از اصلاح محلی: `ALL_FILE_VIOLATIONS: 2` (فقط ۲ نام package قدیمی `payment_completed` خارج از diff)؛ `DIFF_LINE_VIOLATIONS: 0`؛ `DETEKT_EXIT=0`؛ `:core:data:compileKotlinJvm :core:navigation:jvmTest` (`BUILD SUCCESSFUL`).
    - **اجرای زندهٔ GitHub روی `019a758faf4f03c910f96e9743a64ad0dd423381`:**
      - `ktlint`: **`completed | success`** — [job/157618539781](https://github.com/puriakazemieh/Shop-Kotlin-kmp/actions/runs/51049742986/job/157618539781)
      - `detekt`: **`completed | success`** — [job/157618540332](https://github.com/puriakazemieh/Shop-Kotlin-kmp/actions/runs/51049742986/job/157618540332)
      - `WordPress Coding Standards`: **`completed | success`** — [job/157618540348](https://github.com/puriakazemieh/Shop-Kotlin-kmp/actions/runs/51049742986/job/157618540348)
      - `WordPress Theme Check`: **`completed | success`** — [job/157618540385](https://github.com/puriakazemieh/Shop-Kotlin-kmp/actions/runs/51049742986/job/157618540385)
      - `Secret Scanner (Gitleaks)` (**Required**): **`completed | success`** — [job/157618537749](https://github.com/puriakazemieh/Shop-Kotlin-kmp/actions/runs/51049742357/job/157618537749)
      - `Gradle Dependency Verification` (**Required**): **`completed | success`** — [job/157618538401](https://github.com/puriakazemieh/Shop-Kotlin-kmp/actions/runs/51049742357/job/157618538401)
  - **`WordPress Plugin Check 2.1.0` (بازتولید محلی در `WordPress 6.4.3 / PHP 8.1 / MariaDB 10.6` روی بستهٔ واقعی `carmilla-bridge.zip` با `165` فایل):**
    - کل یافته‌ها: **`718`** (`66 ERROR`, `652 WARNING`). baseline قدیمی (`P02-CI-CODE-010C3A1`): `315` (`42` فایل، فقط `5` در `packages/carmilla-core/`).
    - یافته‌های جدید بررسی‌نشده: **`624`** (`42 ERROR`, `582 WARNING`):
      - `packages/carmilla-core/`: **`465`** (`PaymentReconciliationService.php`: 62، `OutboxFulfillmentService.php`: 53، `ZarinPalRefundWorkflowService.php`: 43، `SettlementLedgerService.php`: 33، `AppointmentBookingService.php`: 32، `PaymentLockIdempotencyService.php`: 29، `AdminItemOwnershipIndex.php`: 28، `SchemaRunner.php`: 26، `PaymentSchemaMigration.php`: 22)
      - `includes/`: **`151`** (`class-cb-clinic-controller.php`: 37 و ...)
      - `tools/`: **`5`** (`tools/user-integrity.php`) | `other/`: **`3`**
    - بیشترین قواعد: `DirectQuery` (`165`)، `NoCaching` (`125`)، `UnescapedDBParameter` (`68`)، `InterpolatedNotPrepared` (`68`)، `NonPrefixedClassFound` (`66`)، `slow_db_query_meta_key` (`20`)، `InputNotSanitized` (`15`)، `NonceVerification.Missing` (`15`)، `MissingUnslash` (`14`)، `missing_direct_file_access_protection` (`8`).
    - **تصمیم صریح:** مطابق قاعدهٔ عدم انتقال دسته‌جمعی به baseline و عدم حذف کد اجرایی از ZIP، **`P02-T05`** تا رفع/بررسی امنیتی واقعی این **`624`** یافته در زیرکارهای مجزا **باز (`[ ]`)** می‌ماند.
- **محدودیت / بدهی شفاف:** `PR Gate / validate` و بخش باقی‌ماندهٔ ماتریس `wordpress-integration` روی `019a758f` در زمان ثبت گزارش هنوز `in_progress` بودند (`13/27` سبز، `0` شکست). PR `#37` باز و ادغام‌نشده باقی ماند.
- **چرخهٔ کامل سه‌مرحله‌ای سبز ← قرمز کنترل‌شده ← سبز روی PR `#37` (۲۲ دسامبر ۲۰۲۶):**
  - **اصلاح‌های پیش از سبز اول:** `787bedc7` (`wordpress-integration` تو در تو شدن `carmilla-core`)، `e072fded` (`ktlint` Java 17)، `55592cb4` (`PaymentSchemaMigration.php:199`)، `0ea425e1` (`detekt` `148 → 0`)، `01a306b3` و `646c5776` (`WPCS` `--extensions=php` + رفع ۹ مورد جدید Security/DB + بازنگاشت ۱‌به‌۱ `67` خط جابه‌جا شده)، `5b498673` (`Theme Check` انتقال اسکریپت `footer.php` به `assets/js/theme-toggle.js` + دفترچهٔ extension با هش SHA-256)، `73fccced` و `18aeb0d3` (نصب `User_Integrity` و حذف trigger آزمایشی متعارض در `smoke-managed-user-deletion-real-wp.php` → ۲۷/۲۷ `wordpress-integration`).

| مرحله | SHA کامل | `validate` | `wordpress-integration` | `PR Gate Result` (**Required**) | `Secret Scanner (Gitleaks)` (**Required**) | `Gradle Dependency Verification` (**Required**) | `detekt` / `WPCS` / `Theme Check` | وضعیت ادغام |
|---|---|---|---|---|---|---|---|---|
| **سبز اول** | `18aeb0d32052b8dd912c828539052eb2ba4c250f` | `success` (`8m 23s`, [job/157462157688](https://github.com/puriakazemieh/Shop-Kotlin-kmp/actions/runs/51003548815/job/157462157688?pr=37)) | **۲۷/۲۷ `success`** (شامل `managed-user-deletion`) | **`success`** (`3s`, [job/157466826585](https://github.com/puriakazemieh/Shop-Kotlin-kmp/actions/runs/51003548815/job/157466826585?pr=37)) | `success` (`9s`) | `success` (`47s`) | همه `success` | دکمهٔ `Merge pull request` **فعال** (`disabled=false`)؛ ادغام نشد |
| **قرمز کنترل‌شده** | `d1fe71a45e9927ede8f9e84b797c3e9cb6956204` | `failure` (`Run Unit Tests` — `PaymentResultIntentParserTest`, [job/157470851940](https://github.com/puriakazemieh/Shop-Kotlin-kmp/actions/runs/51006178811/job/157470851940)) | **۲۷/۲۷ `success`** (`WP_FAIL=0`) | **`failure`** (`Require all critical jobs: failure`, [job/157476171687](https://github.com/puriakazemieh/Shop-Kotlin-kmp/actions/runs/51006178811/job/157476171687)) | `success` (`7s`) | `success` (`52s`) | همه `success` | شکست required check در ruleset `30130724` (دکمهٔ ادغام در رابط احراز‌شده غیرفعال؛ در API عمومی `mergeable_state=unstable`) |
| **سبز دوم** | `2aa84e5c7be321c562400a801e1c878bdb7effe5` | `success` ([job/157579158076](https://github.com/puriakazemieh/Shop-Kotlin-kmp/actions/runs/51038148592/job/157579158076)) | **۲۷/۲۷ `success`** (`WP_FAIL=0`) | **`success`** ([job/157586832272](https://github.com/puriakazemieh/Shop-Kotlin-kmp/actions/runs/51038148592/job/157586832272)) | `success` ([job/157579157113](https://github.com/puriakazemieh/Shop-Kotlin-kmp/actions/runs/51038148504/job/157579157113)) | `success` ([job/157579157849](https://github.com/puriakazemieh/Shop-Kotlin-kmp/actions/runs/51038148504/job/157579157849)) | همه `success` | مانع required check برطرف شد؛ PR `#37` باز و ادغام‌نشده (`MERGED=False`, `STATE=open`) |

- **شواهد API ruleset فعال `develop` (`ruleset_id: 30130724`):**
  - قوانین فعال: `deletion`، `non_fast_forward`، `required_status_checks` با `integration_id: 15368` (`GitHub Actions`) برای `PR Gate Result`، `Secret Scanner (Gitleaks)` و `Gradle Dependency Verification`.
- **بستن نهایی `WordPress Plugin Check 2.1.0` و اجرای سبز کامل روی `aa54fdee439bf576a5f77be1e14d5a2f86808444` (۲۲ دسامبر ۲۰۲۶):**
  - **موج ۱ (`7b03a6bc`):** رفع ۱۷ خطای `ERROR` در `packages/carmilla-core/` (افزودن محافظ `ABSPATH` به ۸ فایل، escape کردن خروجی‌های `wp_die` و استثناها).
  - **موج ۲ (`0e9d3bc3`):** `Export_Command.php` جایگزینی `@unlink()` با `wp_delete_file()` (با حفظ کنترل `file_exists()` برای تشخیص خطا) و مستندسازی `@rename()` اتمیک در WP-CLI.
  - **موج ۳ (`f2e4b624`):** مستندسازی دقیق DDLهای ایستا و کوئری‌های از‌پیش‌آماده‌شده در ۶ فایل `packages/carmilla-core/`.
  - **موج ۴ (`8b65bb5d`):** اعمال `wp_unslash()` و `sanitize_text_field()` / `map_deep()` و مستندسازی nonceهای داخلی در ۴ فایل امنیتی `packages/carmilla-core/`.
  - **موج ۵ (`94d299df`):** تبدیل نام جداول در `$wpdb->prepare(...)` در **۱۷ فایل** `packages/carmilla-core/` به placeholder شناسه‌ای `%i` (`InterpolatedNotPrepared`: `64 → 0`؛ `UnescapedDBParameter`: `56 → 2`).
  - **موج ۶ (`910208a6`):**
    - تست واقعی **WordPress 7.2** روی PHP `8.1.27` و MariaDB `10.6` (`carmilla_schema_version=1.0.3`، `250` مسیر REST، `HOME_LEN=92893`، `NO_DEBUG_LOG`) و به‌روزرسانی صادقانهٔ `readme.txt` به `Tested up to: 7.2` (`NEW_ERROR: 1 → 0`).
    - افزودن کش ایمن `wp_cache_get` / `wp_cache_set` در `TherapistCatalogService::booked_slot_times()` به‌همراه `wp_cache_delete` در `AppointmentBookingService` پس از رزرو/لغو.
    - پاک‌سازی `HealthChecker.php:340` و مستندسازی `NonceVerification.Recommended` در کنترلرهای فقط‌خواندنی ادمین.
    - ثبت ledger امضاشدهٔ تصمیم‌های تاییدشدهٔ مالک در `docs/evidence/P02-T05-PC-DISPOSITIONS-20261222/ledger.json` (`423` مورد؛ گزارش SHA-256: `8caefc87101923ff3d3d23c9e06b2d97df643bfee735c4f6e87072e1dc814b5e`، ledger SHA-256: `7c323215fa31a1cd07d94bdd496b3ee73b1425b0a950b70d3fbc69cb65546793`) بدون تغییر در ۳۱۵ مورد تاریخی baseline (`PASS Plugin Check exact baseline: actual=497 reviewed=741 resolved=244`).
  - **همگام‌سازی خطوط `WPCS` و `Theme Check` (`aa54fdee`):** بازنگاشت دقیق ۱‌به‌۱ خطوط جابه‌جاشده در `wpcs-style-baseline.json` (`6494 → 6487` + `2` خط `Export_Command.php`)، `wpcs-security-dispositions.json` (`150 → 142`، صفر یافتهٔ جدید) و `docs/evidence/P02-T05F/theme-check-core-dispositions.json` (`SchemaRunner.php`: `242→244, 274→277`؛ `CapabilityRegistry.php`: `222→226, 229→233, 231→235`؛ SHA-256 جدید: `c797b185048f0e02a74f224b8d577cee5060dbd21d99dcd36e3acf8bc63625d5`).
  - **نتیجهٔ نهایی GitHub Actions روی **`aa54fdee439bf576a5f77be1e14d5a2f86808444`**:**
    - **`Lint & Code Quality` (`51083118768`):** **`completed | success`** (`ktlint`: `157733161200` ✅، `detekt`: `157733161570` ✅، `WordPress Coding Standards`: `157733161426` ✅، `WordPress Theme Check`: `157733160534` ✅، `WordPress Plugin Check`: `157733161286` ✅).
    - **`Security Scan` (`51083119084`):** **`completed | success`** (`Secret Scanner (Gitleaks)` و `Gradle Dependency Verification`).
    - **`PR Gate` (`51083119160`):** **`completed | success`** (`validate`: `157733158161` ✅، ماتریس `wordpress-integration`: **۲۷/۲۷** ✅، `PR Gate Result`: `157742375838` ✅).
    - **وضعیت PR `#37`:** `state=open`، `merged=False`، `mergeable=True`، `mergeable_state=clean`.
- **بازگشت به سیاست دقیق قبلی `Plugin Check` و بازگشایی صادقانهٔ `P02-T05` (۲۲ دسامبر ۲۰۲۶):**
  - **مرجع دقیق سیاست قبلی:** `910208a6^:tools/code-quality/check_plugin_check_baseline.cjs` — شامل **`315`** یافتهٔ تاریخی (`311 allow` + `4 must_disappear`) در `plugin-check-baseline.json` و **`3`** یافتهٔ تأییدشده در `P02-CI-CODE-010C3C4D` (`scannerVersion=2.1.0`، `wpVersion=6.4.3`، `actionRef=10857da14b6c2246d15402b3e69f777edcf8c12e`).
  - **حذف مسیر پذیرش دفترچهٔ جدید:** تابع `p02T05ApprovedRows()` و فراخوانی آن با `policy: 'allow'` از `tools/code-quality/check_plugin_check_baseline.cjs` حذف شد (`git diff 910208a6^ -- tools/code-quality/check_plugin_check_baseline.cjs` خالی). هیچ گردش‌کار یا فایل دیگری به `P02-T05-PC-DISPOSITIONS-20261222` ارجاع نمی‌دهد؛ فایل دفترچه صرفاً برای سابقهٔ ممیزی باقی مانده است.
  - **نتیجهٔ اجرای واقعی گیت قبلی روی گزارش فعلی (`plugin-check-current.txt.gz`، `actual=497`):** **`GATE_EXIT=1`** — `MATCH_PRIOR_ALLOW=74`، `CHANGED_VS_PRIOR=0`، `MUST_DISAPPEAR_REMAIN=0`، **`NEW_OUTSIDE_PRIOR=423`** (`ERROR=3`، `WARNING=420`):
    - **`packages/carmilla-core/`:** `258` | **`includes/`:** `158` | **`tools/`:** `5` (`tools/user-integrity.php` شامل هر ۳ `ERROR`) | **`other/`:** `2` (`carmilla-bridge.php`).
    - **گروه‌بندی بر اساس قاعده:** `DirectQuery` (`166`)، `NoCaching` (`117`)، `NonPrefixedClassFound` (`66`)، `slow_db_query_meta_key` (`20`)، `slow_db_query_meta_value` (`10`)، `InputNotSanitized` (`7`)، `MissingUnslash` (`6`)، `UnescapedDBParameter` (`4`)، `InterpolatedNotPrepared` (`4`)، `NonceVerification.Missing` (`3`)، `fwrite` (`2 ERROR`)، `load_plugin_textdomainFound` (`2`)، `NonPrefixedVariableFound` (`2`)، `NonPrefixedHooknameFound` (`2`)، `NonPrefixedConstantFound` (`2`)، `error_log` (`2`)، `PostNotIn_post__not_in` (`2`)، `slow_db_query_meta_query` (`2`)، `OutputNotEscaped` (`1 ERROR`)، `NonceVerification.Recommended` (`1`)، `SchemaChange` (`1`)، `PostNotIn_exclude` (`1`).
  - **تفکیک به زیرکارهای مستقل `XS/S/M` (برای اجرای مرحله‌ای):**
    1. **`P02-T05G` (S — امنیتی واقعی، ۲۵ یافته):** رفع `InputNotSanitized` (۷)، `MissingUnslash` (۶)، `UnescapedDBParameter`/`InterpolatedNotPrepared` (۸)، `NonceVerification.*` (۴) و `error_log` (۲) در `includes/` و `packages/carmilla-core/`.
    2. **`P02-T05H` (XS — ابزار CLI، ۵ یافته شامل ۳ `ERROR`):** تصمیم بسته‌بندی/خارج‌کردن ابزار CLI-only `tools/user-integrity.php` یا اصلاح غیرمخرب آن برای خروجی JSON.
    3. **`P02-T05I` (S — `load_plugin_textdomainFound`: ۲ یافته):** بررسی حداقل نسخهٔ WordPress (`Requires at least: 6.3` در برابر WP 6.7+).
    4. **`P02-T05J` (M — کوئری‌های محدود `meta_key`/`meta_value`/`post__not_in`: ۳۵ یافته):** بهینه‌سازی یا تصمیم معماری جداگانه.
    5. **`P02-T05K` (L/XL — خارج از دامنهٔ فاز ۰۲، ۲۸۴ + ۷۲ یافته):** `DirectQuery`/`NoCaching`/`SchemaChange` (۲۸۴) روی جداول تراکنشی اختصاصی + تغییر نام ۶۶ کلاس `NonPrefixedClassFound` و ۶ مورد `NonPrefixed*` که قبلاً به **`P04-WP-PREFIX-CODE-058`** موکول شده‌اند.
  - **توجه دربارهٔ PR `#37`:** آخرین اجرای سبز ثبت‌شده روی PR `#37` (`aa54fdee`، `Lint & Code Quality` `51083118768`، `Security Scan` `51083119084`، `PR Gate` `51083119160`) **زمانی اجرا شده که دفترچهٔ ۴۲۳ موردی فعال بود**. کامیت حذف دفترچه برای نشکستن غیرمنتظرهٔ PR `#37` فعلاً روی `develop` محلی ثبت شده است و `P02-T05` تا تکمیل زیرکارها یا تعیین سیاست رسمی **باز (`[ ]`)** است.
- **تکمیل نهایی هر ۳ تصمیم مالک و اجرای سبز کامل روی `6d0e476403ea57d96422fa85bea9c2922349b8e6` (۲۲ دسامبر ۲۰۲۶):**
  - **تصمیم ۱-الف (`9d79357e`):** خروج مسیر `! -path '*/tools/*'` (ابزار CLI اپراتوری `tools/user-integrity.php`) در `wordpress/build-bridge-zip.sh` (`PACKED: 165 → 164`؛ **`NEW_ERROR: 3 → 0`**).
  - **`P02-T05G` (`fc971273`):** رفع **۲۵** یافتهٔ امنیتی/SQL/nonce/telemetry باقی‌مانده در `includes/` (شامل ۴ تبدیل `%i` در `class-cb-clinic-controller.php` و `sanitize_text_field`/`map_deep` در کنترلرها).
  - **تصمیم ۲-ب (`P02-PREFIX-1..6` در `6d0e4764`):** تغییر نام تمام **۶۶ کلاس** `CB_*` به `Carmilla_Bridge_*` در ۶۰ فایل همراه با `class_alias()` برای حفظ ۱۰۰٪ سازگاری عقب‌رو + IIFE برای متغیرهای سراسری `class-cb-manifest-controller.php` + مستندسازی فیلتر هستهٔ `the_content` (**`NonPrefixedClassFound: 66 → 0`**, **`NonPrefixedVariableFound: 2 → 0`**, **`NonPrefixedHooknameFound: 2 → 0`**؛ `ACTUAL: 718 → 396`، حجم گزارش `162,073 → 80,981` بایت).
  - **تصمیم ۳-الف (`P02-T05-ARCH-DISPOSITIONS-20261222` در `6d0e4764`):** ثبت ledger امضاشده (`323` مورد، گزارش SHA-256: `5545a2c61762086b2c15490094685dcbecb4f8e451ede84e1069417ac9f9cb56`، ledger SHA-256: `baf46a9822b36e8b5a7fbdd91271a91a3dd56445e9b1cc524e55868e803c8dab`) با تفکیک شفاف:
    - `architectural_custom_table_permanent`: **`284`** (`DirectQuery` ۱۶۶، `NoCaching` ۱۱۷، `SchemaChange` ۱)
    - `deferred_to_phase_04`: **`37`** (`meta_key`/`meta_value`/`meta_query`/`post__not_in`/`exclude` ۳۵، `load_plugin_textdomainFound` ۲)
    - `public_api_constant_compat`: **`2`** (`CB_REST_NAMESPACE`، `CB_VERSION`)
  - **همگام‌سازی `WPCS` در `6d0e4764`:** `wpcs-style-baseline.json` (`6608` مورد pure style) و `wpcs-security-dispositions.json` (`142 → 123`، صفر یافتهٔ جدید Security/DB).
  - **نتیجهٔ زندهٔ GitHub Actions روی **`6d0e476403ea57d96422fa85bea9c2922349b8e6`** (PR `#37`):**
    - **`Lint & Code Quality` (`51098211349`):** **`completed | success`** (`ktlint`: `157785983881` ✅، `detekt`: `157785984630` ✅، `WordPress Coding Standards`: `157785985337` ✅، `WordPress Theme Check`: `157785984603` ✅، `WordPress Plugin Check`: `157785985632` ✅).
    - **`Security Scan` (`51098211869`):** **`completed | success`** (۲/۲ — `Secret Scanner (Gitleaks)` و `Gradle Dependency Verification`).
    - **`PR Gate` (`51098211552`):** **`completed | success`** (`validate`: `157785983398` ✅، ماتریس `wordpress-integration`: **۲۷/۲۷** ✅، `PR Gate Result`: `157794042791` ✅).
    - **وضعیت PR `#37`:** `state=open`، `merged=False`، `mergeable=True`، `mergeable_state=unstable` (صرفاً به‌علت شکست گردش‌کار غیراجباری `Design Compare` `51098194770`؛ هر ۳ کنترل اجباری ruleset `30130724` کاملاً **`success`** هستند).
- **بازگشت به سیاست دقیق `59f4b4fb` و بازگشایی صادقانهٔ `P02-T05` (۲۶ دسامبر ۲۰۲۶):**
  - **مرجع دقیق سیاست قبلی:** `59f4b4fb:tools/code-quality/check_plugin_check_baseline.cjs` — شامل **`315`** یافتهٔ تاریخی (`311 allow` + `4 must_disappear`) در `plugin-check-baseline.json` و **`3`** یافتهٔ تأییدشده در `P02-CI-CODE-010C3C4D` (`scannerVersion=2.1.0`، `wpVersion=6.4.3`، `actionRef=10857da14b6c2246d15402b3e69f777edcf8c12e`).
  - **حذف پذیرش فعال هر دو دفترچه (`423` و `323` موردی):** تابع `archApprovedRows()`، ثابت‌های `arch*` و افزودن آن به `allowed` از `tools/code-quality/check_plugin_check_baseline.cjs` **حذف شد** (`p02T05ApprovedRows()` قبلاً در `fff681c3` حذف شده بود). اکنون `git diff 59f4b4fb -- tools/code-quality/check_plugin_check_baseline.cjs` کاملاً **خالی** است و هیچ گردش‌کار یا فایل دیگری در `.github/workflows/` یا `tools/code-quality/` به هیچ‌کدام از دو دفترچه ارجاع نمی‌دهد. تمام اصلاحات واقعی سورس (شامل ۶۶ تغییر نام کلاس `Carmilla_Bridge_*` + `class_alias()` و ۲۵ رفع امنیتی/SQL در `P02-T05G`) **حفظ** شدند.
  - **نتیجهٔ ارزیابی با سیاست دقیق `59f4b4fb` روی گزارش ثبت‌شدهٔ `6d0e4764` (`docs/evidence/P02-T05-ARCH-DISPOSITIONS-20261222/plugin-check-current.txt.gz`، SHA-256: `5545a2c61762086b2c15490094685dcbecb4f8e451ede84e1069417ac9f9cb56`):**
    - **`GATE_EXIT=1`** — `ACTUAL=396`، `MATCH_PRIOR_ALLOW=73`، `CHANGED=0`، `MUST_DISAPPEAR=0`، **`NEW_OUTSIDE_59F4B4FB=323`** (**`ERROR=0`**, **`WARNING=323`**).
    - **توزیع مکانی:** `packages/carmilla-core/`: **`257`** | `includes/`: **`64`** | `other/` (`carmilla-bridge.php`): **`2`**.
    - **گروه‌بندی دقیق بر اساس قاعده:**
      - `DirectQuery` (**۱۶۶**) + `NoCaching` (**۱۱۷**) + `SchemaChange` (**۱**) = **`284`** (جداول تراکنشی اختصاصی پرداخت/دفتر کل/outbox/رزرو — نیازمند تصمیم معماری یا تغییر ماهوی در خارج از دامنهٔ فاز ۰۲).
      - `slow_db_query_meta_key` (**۲۰**) + `slow_db_query_meta_value` (**۱۰**) + `slow_db_query_meta_query` (**۲**) + `PostNotIn_post__not_in` (**۲**) + `PostNotIn_exclude` (**۱**) = **`35`** (کوئری‌های محدود، نیازمند بازطراحی ایندکس/کوئری در فاز ۰۴).
      - `load_plugin_textdomainFound` (**۲**) — برای سازگاری با `Requires at least: 6.3`.
      - `NonPrefixedConstantFound` (**۲**) — ثابت‌های عمومی سازگاری `CB_REST_NAMESPACE` و `CB_VERSION`.
  - **محدودیت محیطی این نوبت:** سرویس Docker Desktop در این لحظه در حال اجرا نبود (`npipe:////./pipe/dockerDesktopLinuxEngine` یافت نشد)، بنابراین اسکن مجدد در کانتینر WordPress اجرا نشد و ارزیابی روی گزارش خام امضاشدهٔ همان سورس `6d0e4764` انجام شد.
  - **وضعیت PR `#37`:** همچنان در `6d0e476403ea57d96422fa85bea9c2922349b8e6` (باز، ادغام‌نشده). اجرای سبز قبلی روی `6d0e4764` مربوط به زمانی است که دفترچهٔ ۳۲۳ موردی فعال بود؛ کامیت حذف دفترچه روی `develop` محلی ثبت شده است و **`P02-T05`** تا رفع یا تعیین سیاست رسمی **باز (`[ ]`)** می‌ماند.
- **توجه دربارهٔ دسترسی مرورگر:** در مرحلهٔ پایانی، سهمیهٔ مرورگر به خطای `429` خورد؛ بنابراین نتایج قرمز کنترل‌شده، سبز دوم و اجرای نهایی `aa54fdee` از طریق API عمومی GitHub (`api.github.com/repos/puriakazemieh/Shop-Kotlin-kmp`) به‌صورت دقیق ثبت شدند. PR `#37` باز و ادغام‌نشده باقی ماند.
