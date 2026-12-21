# P02-CORE-GATE-018 — خلاصه شواهد ارزیابی و عبور از گیت Foundation (فاز ۰۲)

**تاریخ بازتأیید نهایی:** ۲۱ دسامبر ۲۰۲۶  
**وضعیت گیت:** **`PASS`** (تمام پیش‌نیازها شامل مقایسهٔ دو build واقعی، قفل وابستگی، انتشار آزمایشی، و تمرین واقعی بازیابی روی WordPress 6.4.3 + MariaDB 10.6 با دو آرتیفکت واقعی قبلی و فعلی تأیید شدند)  
**مرجع قرارداد:** `docs/INDEPENDENT_PRODUCTS_SPEC_FA.md` و `docs/evidence/P02-STATUS-REVIEW-20261221/summary.md`

---

## ۱. جدول وضعیت همهٔ پیش‌نیازهای فاز ۰۲

| شناسه تسک | وضعیت | شواهد کلیدی |
|---|---|---|
| `P02-CI-CODE-011` | **`DONE`** | کامیت `b076f781`: قفل وابستگی `build-logic`، ۳۰ lockfile در `gradle/dependency-locks/`، `verification-metadata.xml` و ۵/۵ تست مثبت/منفی گیت امنیتی و Gitleaks (`docs/evidence/P02-CI-CODE-011/summary.md`). |
| `P02-CI-OPS-016` | **`DONE`** | اجرای زنده `Release Artifacts #5` (`https://github.com/puriakazemieh/Shop-Kotlin-kmp/actions/runs/50786211491`, کامیت `ae512a38`): ۵ آرتیفکت واقعی محصول، `sha256sum -c` ۵/۵ OK، SBOM CycloneDX 1.5 / SPDX 2.3، آرتیفکت `17431979484` با نگهداری ۹۰روزه و `Create GitHub Release` Skipped (`docs/evidence/P02-CI-OPS-016/summary.md`). |
| `P02-QA-MANUAL-017` | **`DONE`** | مقایسهٔ واقعی دو build بدون تغییر سورس روی شبیه‌ساز ایزوله `emulator-5558`: **PRE (`9ab5ff85`, SHA-256 `51956667...`)** در برابر **POST (`ae512a38`, SHA-256 `fafaa94d...`)** — مسیرهای ۱ تا ۴ معادل و بدون خطا؛ مسیر ۵ ثابت کرد باگ پاک‌سازی کورکورانهٔ سبد برای `token=901` (لغو) و `INVALID_BAD` در POST رفع شده است (`docs/evidence/P02-QA-MANUAL-017/summary.md`). |
| `P02-CORE-GATE-018` | **`DONE` / `PASS`** | تمرین واقعی بازیابی روی WordPress 6.4.3 + PHP 8.1.27 + MariaDB 10.6.28 دورریختنی با آرتیفکت واقعی قبلی (`f71a2aa2`, schema `1.0.2`) و فعلی (`fa64fe20`, schema `1.0.3`) **بدون دستکاری دستی نشانگر schema و بدون بازگردانی به snapshot پیش از ارتقا** (`exit 0`). |

---

## ۲. تمرین واقعی ارتقا و بازیابی آرتیفکت روی WordPress + MariaDB دورریختنی

- **اسکریپت:** `node docs/evidence/P02-CORE-GATE-018/run_real_wp_artifact_recovery_drill.cjs`
- **خروجی:** **`exit 0`** (`33s`) — گزارش خام: `docs/evidence/P02-CORE-GATE-018/real_wp_recovery_report.json`
- **محیط ایزوله (کانتینرهای موجود `carmilla-p00-*` و `postgres_db` لمس نشدند):**
  - WordPress: **`6.4.3`**
  - PHP: **`8.1.27`** (`wordpress:6.4.3-php8.1-apache --rm`)
  - MariaDB: **`10.6.28-MariaDB-ubu2204`** (`mariadb:10.6 --rm`)
- **آرتیفکت‌های واقعی استخراج‌شده با `git archive` (بدون هیچ تغییر سورس):**

| آرتیفکت | کامیت | نسخه Schema | حجم | SHA-256 بسته ZIP |
|---|---|---|---|---|
| **OLD** (`carmilla-bridge-old-f71a2aa2.zip`) | `f71a2aa2` | `1.0.2` | `183,576` بایت | `42aa165eb5a4b8bcf2531786eef0b35a2c64581d0fc046de5144987f5cc259fe` |
| **CURRENT** (`carmilla-bridge-cur-fa64fe20.zip`) | `fa64fe20` | `1.0.3` | `957,285` بایت | `c260dd888dfd8ff6509572159dc644dcc7d16d982c3467d9b759d75b35d9d11d` |

> یادداشت شفافیت: هش بستهٔ ZIP در هر اجرا به دلیل timestamp ابزار `Compress-Archive` تغییر می‌کند؛ هویت تغییرناپذیر محتوا کامیت‌های Git (`f71a2aa2` در برابر `fa64fe20`) هستند.

### نتایج مراحل ۴گانه روی دیتابیس واقعی

1. **Stage 1 — نصب و اجرای آرتیفکت واقعی قبلی (`f71a2aa2`, `1.0.2`):**
   - `carmilla_schema_version = 1.0.2`، ایجاد `wp_carmilla_seed_runs` و `wp_carmilla_seed_objects`
   - درج دادهٔ ساختگی (`pack_id=drill-pack-v1`, `seed_entity_id=seed-prod-101`): `seed_runs=1, seed_objects=1`
   - ذخیرهٔ snapshot #1: `docs/evidence/P02-CORE-GATE-018/snapshots/snapshot_pre_upgrade_1.0.2.sql` → **PASS**
2. **Stage 2 — ارتقای همان دیتابیس با آرتیفکت واقعی فعلی (`fa64fe20`, `1.0.3`):**
   - خروجی `SchemaRunner::run_migrations()`: `success=true, status=migrated, from=1.0.2, to=1.0.3`
   - ایجاد `wp_carmilla_synthetic_test` با ۲ رکورد (`synthetic_alpha`, `synthetic_beta`) و ۳ checkpoint
   - حفظ کامل رکوردهای قبلی (`seed_runs=1, seed_objects=1`)
   - ذخیرهٔ snapshot #2: `docs/evidence/P02-CORE-GATE-018/snapshots/snapshot_post_upgrade_1.0.3.sql` → **PASS**
3. **Stage 3 — اجرای آرتیفکت واقعی قبلی (`f71a2aa2`) روی کپیِ تازه‌ای از دیتابیس ارتقایافته (`carmilla_drill_copy`, نسخه `1.0.3` — بدون بازگردانی به snapshot قبل و بدون ویرایش دستی نشانگر):**
   - `version_before: "1.0.3"` → `version_after: "1.0.3"` (بدون downgrade خاموش)
   - خواندن سالم نوشتهٔ اصلی وردپرس (`wp_post_1_title: "Hello world!"`) و رکورد پیش از ارتقا (`seed-prod-101`)
   - حفظ کامل رکوردهای جدول جدید (`synthetic_test_count: 2`) → **PASS**
4. **Stage 4 — بررسی Forward-check با آرتیفکت فعلی (`fa64fe20`) روی کپی تازه (`carmilla_drill_fwd`, `1.0.3`):**
   - `noop_result`: `success=true, status=noop, reason=already_up_to_date, version=1.0.3`
   - `downgrade_guard` با `force_run=true, target_version=1.0.2`: `success=false, status=rejected, error=incompatible_downgrade_rejected`
   - تمام داده‌ها دست‌نخورده (`seed_objects=1, synthetic_test_count=2`) → **PASS**
5. **Teardown:** کانتینر `carmilla-p02-real-wp-db-*` و شبکهٔ `carmilla-p02-real-wp-net-*` به‌طور کامل حذف شدند؛ کانتینرهای قبلی دست‌نخورده باقی ماندند.

---

## ۳. تمرین مکمل قبلی (`CB_Web_Session_Migration` + هش APKها)
- اسکریپت قبلی `docs/evidence/P02-CORE-GATE-018/run_disposable_db_recovery_drill.cjs` (`exit 0`, `13s`) همچنان به‌عنوان شواهد مکمل رفتار fail-closed در `CB_Web_Session_Migration` و هش APKها حفظ شده است (این تمرین به‌تنهایی معیار پذیرش بازیابی نبود و در نوبت فعلی با تمرین واقعی آرتیفکت‌های `f71a2aa2` و `fa64fe20` تکمیل شد).

---

## ۴. حاکمیت ۴ استثنای معماری (`architecture-check.gradle.kts`)
- `:feature:academy -> :feature:details` (`P13` / `P09-QA-GATE-018`)
- `:feature:clinic -> :feature:details` (`P14` / `P09-QA-GATE-018`)
- `:feature:main -> :feature:cart` (`P04` / `P09-QA-GATE-018`)
- `:feature:main -> :feature:catalog` (`P04` / `P09-QA-GATE-018`)

---

## ۵. نصب، فعال‌سازی و اجرای مسیرهای واقعی محصول افزونهٔ قدیمی (`f71a2aa2`) روی کپی تازهٔ snapshot `1.0.3` (`P02-T08`)

- **اسکریپت بازتولیدپذیر:** `node docs/evidence/P02-CORE-GATE-018/run_old_plugin_activation_drill.cjs` (`exit 0`, `37s`)
- **گزارش خام پاک‌سازی‌شده:** `docs/evidence/P02-CORE-GATE-018/old_plugin_activation_report.json`
- **مبنای اجرا:** کامیت `b7a89141` — بدون بازگردانی به snapshot پیش از ارتقا و بدون ویرایش دستی `carmilla_schema_version`.
- **محیط دورریختنی:** WordPress **`6.4.3`** (`wordpress:6.4.3-php8.1-apache`)، PHP **`8.1.27`**، MariaDB **`10.6.28-MariaDB-ubu2204`** (`mariadb:10.6`)، شبکه و ۲ volume مستقل (`carmilla-p02-act-dbvol-*`, `carmilla-p02-act-wpvol-*`). کانتینرهای قبلی (`carmilla-p00-*`, `postgres_db`) دست‌نخورده باقی ماندند.
- **منشأ و هش آرتیفکت‌ها:**
  - Snapshot بازیابی‌شده: `docs/evidence/P02-CORE-GATE-018/snapshots/snapshot_post_upgrade_1.0.3.sql` (`57,172` بایت، SHA-256: `74a97ad10e3f3b43b5f6d3583d3c7876edb8910f1f052dd6e0dde03af1c5b3c6` — تطابق دقیق با مرجع)
  - بستهٔ واقعی افزونهٔ قبلی: `carmilla-bridge-f71a2aa2.zip` (استخراج بدون تغییر از `git archive f71a2aa2` و بسته‌بندی POSIX `ZipArchive`؛ `182,872` بایت، SHA-256: `01102442dab75c5d33a9cae508ffda51407bc9b9feacef181386846d35f609a7`)

### الف. نصب و فعال‌سازی استاندارد WordPress
| فرمان | کد خروج | نتیجه |
|---|---|---|
| `wp plugin install /tmp/carmilla-bridge-old.zip` | `0` | `Plugin installed successfully. Success: Installed 1 of 1 plugins.` |
| `wp plugin activate carmilla-bridge` | `0` | `Plugin 'carmilla-bridge' activated. Success: Activated 1 of 1 plugins.` |
| `wp plugin list --format=json` | `0` | `{"name":"carmilla-bridge","status":"active","update":"none","version":"1.0.0"}` |
| بررسی runtime بارگذاری‌شده | `0` | `{"loaded_kernel":true,"loaded_boot":true,"schema_runner_ver":"1.0.2"}` |

> یادداشت شفافیت: در اجرای اول، `Compress-Archive` ویندوز جداکنندهٔ `\` در ZIP ایجاد کرد که در لینوکس باعث خطای `Warning: The 'carmilla-bridge' plugin could not be found.` شد؛ با بسته‌بندی استاندارد POSIX (`/`) توسط `ZipArchive` داخل کانتینر، نصب و فعال‌سازی بدون هیچ تغییر سورس موفق شد.

### ب. مسیرهای واقعی محصول اجراشده
| مسیر | نقش آزمایشی | انتظار | پاسخ واقعی | نتیجه |
|---|---|---|---|---|
| `GET /index.php?rest_route=/carmilla/v1/client-manifest` | ناشناس (REST HTTP) | HTTP `200`، `schemaVersion=1`، `backendProfile=WORDPRESS` و نقشهٔ `features` | HTTP `200`، `schemaVersion=1`، `backendProfile="WORDPRESS"`، `manifestVersion="2026.08.1"` و نقشهٔ کامل قابلیت‌ها | **`PASS`** |
| `GET /wp-admin/options-general.php?page=cb-feature-manifest` | `administrator` (`drilladmin`) | HTTP `200` با عنوان `Carmilla Feature Manifest` و فرم ذخیره | لاگین HTTP `302`، صفحه HTTP `200`، `hasHeading=true`، `hasFormAction=true` | **`PASS`** |
| `GET /wp-admin/admin.php?page=carmilla-settings` | `administrator` (`drilladmin`) | HTTP `200` با عنوان `تنظیمات و قابلیت‌های Carmilla` | HTTP `200`، `hasHeading=true` | **`PASS`** |
| `wp carmilla export-overlay --customer_uuid=drill-uuid-001 --encryption_key=[REDACTED]` | اپراتور WP-CLI | `exit 0`؛ اجرای `LEFT JOIN wp_carmilla_seed_objects` (`wp_entity_id`, `created_at`) و رمزنگاری فایل خروجی بدون خطای SQL | `exit 0`؛ `Success: Encrypted 3 overlay records to: /tmp/carmilla-overlay-test/customer-overlay.enc` | **`PASS`** |

### ج. جدول مقایسهٔ اسکیما و مقادیر دقیق رکوردها (قبل و بعد)
| قلم | قبل از نصب بستهٔ قدیمی | بعد از فعال‌سازی و اجرای ۳ مسیر واقعی | نتیجه |
|---|---|---|---|
| `carmilla_schema_version` | `1.0.3` | `1.0.3` | **`PASS`** (بدون downgrade) |
| `wp_carmilla_seed_runs` | `id=1`, `pack_id=drill-pack-v1`, `checksum=bd5142f9a1f9c3918ae40798ed6da4f2`, `run_date=2026-12-21 13:42:00` | عیناً یکسان | **`PASS`** |
| `wp_carmilla_seed_objects` | `id=1`, `pack_id=drill-pack-v1`, `feature=commerce.core`, `wp_entity_type=post`, `wp_entity_id=1`, `seed_entity_id=seed-prod-101`, `created_at=2026-12-21 13:42:00` | عیناً یکسان | **`PASS`** |
| `wp_carmilla_synthetic_test` | `id=1` (`synthetic_alpha` / `Alpha initial entry`)، `id=2` (`synthetic_beta` / `Beta completed entry`) | عیناً یکسان | **`PASS`** |

### د. محدودیت‌ها
- فقط محیط دورریختنی همین آزمون ایجاد و پس از اتمام به‌طور کامل حذف شد (هیچ دیتابیس نگهداری‌شده، دستگاه فیزیکی یا محیط انتشاری لمس نشد).
- کلید رمزنگاری `export-overlay` و رمزهای موقت DB/ادمین کاملاً ephemeral بوده و در شواهد `[REDACTED]` شده‌اند.
- این آزمون نشان می‌دهد بستهٔ واقعی `f71a2aa2` روی دیتابیس ارتقایافتهٔ `1.0.3` بدون ناسازگاری فعال می‌شود و مسیرهای محصول را سالم اجرا می‌کند؛ بنابراین نیازی به ساخت نسخهٔ اصلاحی (hotfix) در این نوبت نبود.

---

## ۶. تصمیم نهایی گیت فاز ۰۲
- **تصمیم:** **`PASS`** (۲۱ دسامبر ۲۰۲۶)
- **توضیح:** تمام پیش‌نیازهای بازبینی `fa64fe20` و `b7a89141` (`P02-CI-CODE-011`، `P02-CI-OPS-016`، مقایسهٔ واقعی `9ab5ff85` در برابر `ae512a38` در `P02-QA-MANUAL-017`، تمرین واقعی ارتقا/بازیابی `f71a2aa2` و `fa64fe20`، و اکنون **نصب و فعال‌سازی کامل بستهٔ واقعی `f71a2aa2` و اجرای مسیرهای واقعی محصول روی کپی تازهٔ snapshot `1.0.3`** در `P02-CORE-GATE-018 / P02-T08`) با شواهد زنده و قابل بازتولید تکمیل شدند. کنترل‌های مستقل انتشار کاندید همچنان در `P09-QA-GATE-018` پیگیری می‌شوند.
