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

## ۵. تصمیم نهایی گیت فاز ۰۲
- **تصمیم:** **`PASS`** (۲۱ دسامبر ۲۰۲۶)
- **توضیح:** هر دو معیار بازِ بازبینی `fa64fe20` (`P02-QA-MANUAL-017` با مقایسهٔ واقعی `9ab5ff85` در برابر `ae512a38`، و `P02-CORE-GATE-018` با اجرای واقعی آرتیفکت‌های `f71a2aa2` و `fa64fe20` روی WordPress 6.4.3 / MariaDB 10.6.28 دورریختنی) با شواهد زنده و قابل بازتولید تکمیل شدند. کنترل‌های مستقل انتشار کاندید همچنان در `P09-QA-GATE-018` پیگیری می‌شوند.
