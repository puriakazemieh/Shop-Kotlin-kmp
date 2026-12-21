# شواهد بررسی چهار بند باز راهنمای تست دستی فاز ۰۲ و اصلاح P02-T07

- **تاریخ:** ۲۱ دسامبر ۲۰۲۶
- **کامیت مورد آزمون (`HEAD`):** `95fd14434938f86e69cd4ae5af5f08bfefd5c2e3`
- **محیط:** Windows، OpenJDK `Temurin-17.0.17+10`، Docker `29.2.1`، فضای آزاد `D:` = `253.35 GB` / `C:` = `2.99 GB`
- **مرجع قرارداد:** `docs/INDEPENDENT_PRODUCTS_SPEC_FA.md` و `docs/راهنمای جامع تست دستی فازهای ۰۰ تا ۱۰.md`

---

## ۱. جدول خلاصه وضعیت هر بند

| شناسه | وضعیت در راهنما | نتیجه این نوبت | دلیل / مانع |
|---|---|---|---|
| **`P02-T01`** | **`[ ]` باز** | **BLOCKED (محیط/شبکه)** | clone تازه و `GRADLE_USER_HOME` کاملاً خالی (`0` فایل) در `D:\Temp\p02-clean-95fd1443\` ساخته شد، اما دانلود `gradle-8.14.3-all.zip` (ریدایرکت `307` از `services.gradle.org` به GitHub releases) بعد از `600s` با `0 MB` متوقف شد. |
| **`P02-T02`** | **`[ ]` باز** | **PARTIAL / FAIL** | تست‌های KMP JVM همگی پاس شدند (`exit 0`، **`25` suite، `78` test، `0` fail/error/skip**)، اما `smoke-messaging.php` در ماتریس hermetic افزونهٔ WordPress روی هر سه نسخهٔ PHP (`7.4`، `8.1`، `8.2`) شکست خورد (`13/14` پاس، `exit 255`). تست واحد `androidApp` نیز `NO-SOURCE` بود. |
| **`P02-T05`** | **`[ ]` باز** | **BLOCKED (ابزار/مجوز)** | فایل‌های `pr-gate.yml`، `security.yml` و `code-quality.yml` بررسی شدند، اما `gh` CLI نصب نیست و مجوز صریح ایجاد/push شاخه، بازکردن PR و تغییر ruleset وجود ندارد؛ وضعیت واقعی مسدودسازی ادغام در GitHub قابل مشاهده نبود. |
| **`P02-T06`** | **`[ ]` باز** | **PARTIAL (منفی PASS / مثبت BLOCKED)** | هر دو **آزمون منفی** داخل clone مجزا (`D:\Temp\p02-clean-95fd1443\repo`، بدون دستکاری مخزن اصلی) پاس شدند (`exit 1` با خطای صریح checksum و lockfile). اجرای **مثبت** روی `GRADLE_USER_HOME` خالی به‌دلیل همان مانع دانلود `gradle-8.14.3-all.zip` مسدود شد. |
| **`P02-T07`** | **`[x]` تیک‌خورده** | **توضیح اصلاح شد** | متن قدیمی با ارجاع دقیق به `9ab5ff85` (PRE) در برابر `ae512a38` (POST) و کنارگذاشته‌شدن `936674eb` به‌روز شد. شواهد `P02-T08` دست‌نخورده حفظ شدند. |

---

## ۲. جزئیات `P02-T01` و `P02-T06` (ساخت و راستی‌آزمایی وابستگی در clone تازه)

- **Clone تازه:** `D:\Temp\p02-clean-95fd1443\repo` — `git clone --no-hardlinks --branch develop` از مخزن اصلی روی `95fd14434938f86e69cd4ae5af5f08bfefd5c2e3` (کاملاً تمیز).
- **`GRADLE_USER_HOME`:** `D:\Temp\p02-clean-95fd1443\gradle-home` (`0` فایل پیش از اجرا، بدون انتقال هیچ کش یا خروجی `build`).
- **فرمان اجراشده:** `.\gradlew.bat :composeApp:compileKotlinJvm :composeApp:compileKotlinJs --no-build-cache --no-daemon --stacktrace` (بدون `--write-locks` و بدون غیرفعال‌کردن verification).
- **نتیجه:** پس از **`600s`** روی `Downloading https://services.gradle.org/distributions/gradle-8.14.3-all.zip` (`0 MB`) متوقف و لغو شد. گزارش: `clean_build_t01_t06.log`.
- **بررسی شبکه:** `curl -I https://services.gradle.org/distributions/gradle-8.14.3-all.zip` پاسخ `307` به GitHub releases داد؛ `repo.maven.apache.org` پاسخ `200 OK` داد.
- **آزمون‌های منفی `P02-T06` (در clone مجزا — `run_t06_negative_isolated.cjs`، `exit 0`، گزارش: `t06_negative_tests.json`):**
  1. دست‌کاری SHA-256 در `gradle/verification-metadata.xml` → `exit 1` و خطای صریح `Dependency verification failed for configuration ':core:common:detachedConfiguration6'` (`kotlinx-coroutines-core-jvm-1.10.2.jar`) → **PASS**.
  2. دست‌کاری نسخه در `gradle/dependency-locks/core-common.lockfile` به `99.99.99` → `exit 1` و خطای صریح `Did not resolve 'androidx.compose.runtime:runtime-desktop:99.99.99' which is part of the dependency lock state` → **PASS**.
  - مخزن اصلی اصلاً دست‌کاری نشد.

---

## ۳. جزئیات `P02-T02` (مجموعه‌های آزمون KMP، Android و WordPress)

### الف. آزمون‌های KMP / Android (`.\gradlew.bat test --no-daemon --stacktrace`)
- اجرای `--offline` ابتدا با نبود ۵ وابستگی Android در کش محلی شکست خورد (`exit 1`، `43.2s`).
- اجرای آنلاین با **`exit 0`** (`1m 19s`، `686 actionable tasks: 91 executed, 595 up-to-date`) به پایان رسید.
- **آمار دقیق JUnit XML (`kmp_junit_summary.json`):** **`25` suite، `78` test، `0` skipped، `0` failures، `0` errors**:
  - `composeApp`: `1` suite / `8` tests
  - `core/common`: `1` suite / `4` tests
  - `core/data`: `1` suite / `4` tests
  - `core/domain`: `2` suites / `8` tests
  - `core/navigation`: `5` suites / `22` tests
  - `core/network`: `15` suites / `32` tests
- **محدودیت پوشش Android:** تسک‌های `:androidApp:testPsychReleaseUnitTest` و `:androidApp:testWpReleaseUnitTest` وضعیت **`NO-SOURCE`** داشتند (به‌عنوان پوشش تست واحد Android شمرده نمی‌شوند).

### ب. ماتریس تست‌های hermetic افزونهٔ WordPress (`run_wp_hermetic_matrix.cjs` — `wp_hermetic_report.json`)
- **۱۴ اسکریپت** مندرج در `.github/workflows/wordpress-integration.yml` (خط ۲۶۵) در Docker روی سه نسخهٔ PHP اجرا شدند:
  - `php:7.4-cli`: **`13/14` پاس، `1` شکست (`smoke-messaging.php`, `exit 255`)**
  - `php:8.1-cli`: **`13/14` پاس، `1` شکست (`smoke-messaging.php`, `exit 255`)**
  - `php:8.2-cli`: **`13/14` پاس، `1` شکست (`smoke-messaging.php`, `exit 255`)**
- **علت شکست مشترک:**
  `Fatal error: Uncaught Error: Cannot use object of type WP_Error as array in /wp/carmilla-bridge/tests/smoke-messaging.php:83`
- کد محصول/تست برای سبزکردن اجباری تغییر داده نشد؛ رفع این خطا نیازمند تسک مستقل در صف است.

---

## ۴. جزئیات `P02-T05` (اثبات کنترل ادغام روی PR آزمایشی)
- **گردش‌کارهای بررسی‌شده:**
  - `.github/workflows/pr-gate.yml`: `lint`، `test`، `assembleDebug`، `:composeApp:packageUberJarForCurrentOS` و `wordpress-integration` (شغل تجمیعی `PR Gate Result`).
  - `.github/workflows/security.yml`: `Secret Scanner (Gitleaks)` و `Gradle Dependency Verification`.
  - `.github/workflows/code-quality.yml`: `ktlint`، `detekt`، `wpcs`، `theme-check`، `wp-plugin-check`.
- **مانع واقعی:** ابزار `gh` CLI روی این سیستم نصب نیست و مجوز صریح برای ایجاد/push شاخه، بازکردن PR آزمایشی یا بررسی/تغییر ruleset/required checks وجود ندارد. بنابراین هیچ ادعایی دربارهٔ مسدودشدن واقعی ادغام در GitHub ثبت نشده است.
