# P02-CORE-GATE-018 — خلاصه شواهد ارزیابی و عبور از گیت Foundation (فاز ۰۲)

**تاریخ بازتأیید نهایی:** ۲۱ دسامبر ۲۰۲۶  
**وضعیت گیت:** **`PASS`** (تمام پیش‌نیازها، مقایسهٔ دو build، تعامل لمسی ۵ مسیر و تمرین واقعی بازیابی روی MariaDB دورریختنی با شواهد زنده تأیید شدند)  
**مرجع قرارداد:** `docs/INDEPENDENT_PRODUCTS_SPEC_FA.md` و `docs/evidence/P02-STATUS-REVIEW-20261221/summary.md`

---

## ۱. جدول وضعیت همهٔ پیش‌نیازهای فاز ۰۲

| شناسه تسک | وضعیت | شواهد کلیدی |
|---|---|---|
| `P02-CI-CODE-011` | **`DONE`** | کامیت `b076f781`: قفل وابستگی `build-logic`، ۳۰ lockfile در `gradle/dependency-locks/`، `verification-metadata.xml` و ۵/۵ تست مثبت/منفی گیت امنیتی و Gitleaks (`docs/evidence/P02-CI-CODE-011/summary.md`). |
| `P02-CI-OPS-016` | **`DONE`** | اجرای زنده `Release Artifacts #5` (`https://github.com/puriakazemieh/Shop-Kotlin-kmp/actions/runs/50786211491`, کامیت `ae512a38`): ۵ آرتیفکت واقعی محصول، `sha256sum -c` ۵/۵ OK، SBOM CycloneDX 1.5 / SPDX 2.3، آرتیفکت `17431979484` با نگهداری ۹۰روزه و `Create GitHub Release` Skipped (`docs/evidence/P02-CI-OPS-016/summary.md`). |
| `P02-QA-MANUAL-017` | **`DONE`** | مقایسه روی شبیه‌ساز ایزوله `emulator-5558`: **PRE (`936674eb`)** هنگام cold boot با `createSettings() needs Context` کرش کرد؛ **POST (`ae512a38`)** هر ۵ مسیر تعاملی لمسی (Home، Product Detail، Login form، Add to Cart + Qty `+`، و Payment Return `900`/`901`/`INVALID_BAD`) را با بک‌اند HTTP stateful پاس کرد (`docs/evidence/P02-QA-MANUAL-017/summary.md`). |
| `P02-CORE-GATE-018` | **`DONE` / `PASS`** | تمرین واقعی بازیابی روی MariaDB 10.6 + PHP 8.1 (`mysqli`) دورریختنی و تأیید هش SHA-256 هر ۴ آرتیفکت واقعی (گزارش حاضر). |

---

## ۲. تمرین واقعی بازیابی دیتابیس و آرتیفکت (`node docs/evidence/P02-CORE-GATE-018/run_disposable_db_recovery_drill.cjs`)

- **محیط:** شبکه و کانتینر **کاملاً دورریختنی** (`mariadb:10.6 --rm` + `wordpress:6.4-php8.1-apache` PHP CLI با `mysqli`) — هیچ دیتابیس نگهداری‌شده‌ای لمس نشد و کانتینر/شبکه در پایان حذف شدند.
- **Exit Code:** **`0`** (`13s`)

### الف. تطابق هش SHA-256 آرتیفکت‌های واقعی با مرجع ثبت‌شده
| آرتیفکت | حجم | SHA-256 | نتیجه |
|---|---|---|---|
| `PRE-Foundation (936674eb)` (`composeApp-carmila-debug.apk`) | `31,589,063` بایت | `7fe9d34dd8c69fed48b5944c096125f1ac6d5c394313885cbc3f423d5e3948e3` | **PASS** |
| `POST-Foundation (ae512a38)` (`androidApp-carmila-debug.apk`) | `32,351,258` بایت | `fafaa94d9becbca968d7cc8b33f398ca5292dcbf3f5902a828ff3d0e813d11a2` | **PASS** |
| `androidApp-carmila-v1.apk` (N-1) | `31,732,172` بایت | `bc6a7eacd1d67308eaa8b31151545bc3b7ef6248afee695f8a5e80774f3d5155` | **PASS** |
| `androidApp-carmila-v2.apk` (N) | `31,732,168` بایت | `8c9ad543874c9c33b269a17d3351df4a9028d1fd5bf71ea574ff03e04d2abac1` | **PASS** |

### ب. مراحل اجرای واقعی روی `CB_Web_Session_Migration` و `CB_Web_Session_Store`
1. **مهاجرت اولیه روی DB خالی:** `0` جدول ← `3` جدول (`status=INSTALLED`, `marker: id=1, version=1`) → **PASS**
2. **ثبت دادهٔ ساختگی با خود کلاس تولیدی (`CB_Web_Session_Store::create(77)`):** `family_id=2d3fb490ddc5aa5e49f5efd91df8a9d8`، `families=1`، `tokens=1` → **PASS**
3. **اجرای مجدد idempotent روی DB دارای داده:** `status=CURRENT`، بدون افت داده (`families=1, tokens=1`) → **PASS**
4. **شبیه‌سازی نسخهٔ ناسازگار ارتقایافته (`version=2`) و تلاش اجرای `v1`:** خطای کنترل‌شده `CB_Web_Session_Migration_Exception` (`Session migration unavailable; preserve data and inspect recovery procedure.`)؛ `versionAfter=2` (بدون downgrade کور)؛ تمام سطرها دست‌نخورده (`families=1, tokens=1`) → **PASS**
5. **بازیابی Forward-fix در همان DB دورریختنی:** `status=CURRENT`، خواندن کامل سطر ساختگی (`user_id=77, revoked=0, tokens=1`) → **PASS**
6. **پاک‌سازی:** حذف کانتینر `carmilla-p02-drill-db-*` و شبکهٔ `carmilla-p02-drill-net-*` → **PASS**

---

## ۳. حاکمیت ۴ استثنای معماری (`architecture-check.gradle.kts`) و آزمون‌های مرزی
- `node tools/architecture/verify_feature_inversion.cjs`: **`exit 0`** (`4/4 PASSED` شامل `architectureCheck` و `FeatureDependencyInversionTest`).
- هر ۴ استثنا دارای مالک فنی، فاز هدف و موعد قطعی `P09-QA-GATE-018` هستند:
  - `:feature:academy -> :feature:details` (`P13` / `P09-QA-GATE-018`)
  - `:feature:clinic -> :feature:details` (`P14` / `P09-QA-GATE-018`)
  - `:feature:main -> :feature:cart` (`P04` / `P09-QA-GATE-018`)
  - `:feature:main -> :feature:catalog` (`P04` / `P09-QA-GATE-018`)

---

## ۴. تصمیم نهایی گیت فاز ۰۲
- **تصمیم:** **`PASS`** (۲۱ دسامبر ۲۰۲۶)
- **توضیح:** تمام پیش‌نیازهای بازبینی ۲۱ دسامبر ۲۰۲۶ (`P02-CI-CODE-011`، `P02-CI-OPS-016`، `P02-QA-MANUAL-017`، `P02-CORE-GATE-018` و بندهای `P02-T07` و `P02-T08`) با شواهد زنده، واقعی و قابل بازتولید تکمیل شدند. کنترل‌های مستقل انتشار کاندید طبق برنامه در `P09-QA-GATE-018` پیگیری می‌شوند.
