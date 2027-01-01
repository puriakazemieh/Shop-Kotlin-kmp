# Evidence: P04-CI-CODE-043

- **Date:** 2026-11-29T16:14:55+03:30
- **Task:** `P04-CI-CODE-043` — سازنده ZIP بر اساس SKU و فهرست قابلیت‌ها
- **Scope:** SKU-based ZIP assembler (`tools/wordpress-packaging/assemble-sku-zip.cjs`), deterministic reproducible packaging (`wordpress/build-theme-zip.sh`, `wordpress/build-bridge-zip.sh`), CI workflow integration (`.github/workflows/wordpress-package.yml`), Node packager test (`test-sku-packager.cjs`), and real WordPress runtime verification (`test-sku-packager-043.php`).

## Changed Files
- `tools/wordpress-packaging/assemble-sku-zip.cjs`
- `tools/wordpress-packaging/test-sku-packager.cjs`
- `wordpress/build-theme-zip.sh`
- `wordpress/build-bridge-zip.sh`
- `.github/workflows/wordpress-package.yml`
- `wordpress/packages/carmilla-core/tests/test-sku-packager-043.php`
- `docs/tasks/P04-CI-CODE-043.md`
- `docs/tasks.md`
- `docs/MASTER_IMPLEMENTATION_CHECKLIST_FA.md`

## Automated & Behavioral Verification
1. `node tools/wordpress-packaging/assemble-sku-zip.cjs --verify-matrix` -> exit `0` (`Verified 16 builder combinations for theme (16) and plugin (16).`).
2. `node tools/wordpress-packaging/test-sku-packager.cjs` -> exit `0` (`P04-CI-CODE-043 (Node Packager): 12 passed, 0 failed.`):
   - Verified 16 builder combinations x 2 hosts, unknown SKU / host mismatch fail-closed, reproducible SHA-256 across identical builds, distinct ZIPs for Base vs Single-Feature (`sku_academy`) vs Combined (`sku_academy,sku_psych,sku_builder_android`), physical removal of `inc/Academy/` & `inc/Psych/` when excluded, and preservation of core `BuilderPairingService.php` when 0 builders are packaged.
3. `php .../test-sku-packager-043.php` inside `test-env-wordpress-test-1` -> exit `0` (`P04-CI-CODE-043 (WP Runtime): 5 passed, 0 failed.`):
   - Verified unpackaged paid modules cannot be loaded/enabled (`FEATURE_NOT_IN_ARTIFACT`), single-feature ceiling allows only packaged feature, and Builder pairing APIs stay functional with 0 builders.
4. `php .../verify-all-phase04-real-wp.php` inside `test-env-wordpress-test-1` -> exit `0` (`ALL 78 MASTER PHASE 04 REAL WORDPRESS CHECKS PASSED!`).
5. `docker compose -f tools/test-env/docker-compose.yml config -q` -> exit `0`.
6. `git diff --check` -> exit `0`.

## Scope Boundaries / Limitations
- Next queued task: `P04-ENTITLEMENT-CODE-044`.

## ۲۰۲۶-۱۲-۳۰ · بازگشایی، اصلاح و بازآزمایی

از مبنای 87c66653 در macOS با Docker، Python و Node اجرا شد. با دستور زیر برای هرکدام از دو میزبان و ۱۶ ترکیب انتخاب هدف، دو ZIP ساخته شد. هر ۳۲ جفت بایت یکسان و ۳۲ هش متمایز داشتند. CRC، SHA-256، نام محصول، SKU، features، builders، وجود Pairing، غیبت Jobs در پایه و حذف پنج پوشهٔ ماژول انتخاب‌نشده آزموده شد. [هش‌ها](verified-builds.txt)

    python3 docs/evidence/P04-CI-CODE-043/recheck.py
    node tools/wordpress-packaging/test-sku-packager.cjs
    docker compose -f tools/test-env/docker-compose.yml config --quiet
    git diff --check

همه با خروجی صفر. ۳۸ آزمون Node و lint تعداد ۴۴۳ فایل در PHP 7.4 موفق بود. هر دو اسکریپت build-*-zip.sh نیز بدون SKU برای کنترل بستهٔ توسعه exit 0 داشتند. در workflow، ورودی skus قبلاً نادیده گرفته می‌شد. اکنون بدون انتخاب، فقط پایه و فایل inventory ساخته می‌شود. در اجرای محلی بخش build استخراج‌شده از YAML با نسخه‌های هدر به جای grep -P در macOS، پایه، آموزش و فروشگاه همراه PWA برای هر دو میزبان با هش مطابق inventory تأیید و SKU ناشناخته رد شد. اجرای Hosted CI انجام نشده است.

نصب افزونهٔ پایه روی جداول تازه با Twenty Twenty-Four، Kernel=1 و مانیفست ۲۰۰ بود. نصب پوستهٔ پایه با Woo فعال طبق [آزمون پوسته](../AUDIT-P10-WOO/summary.md) موفق بود. [کنترلرهای Bridge](../AUDIT-P10-ZIP/summary.md)، [فایل‌های Theme](../AUDIT-P10-THEME/summary.md)، [فروش و پرداخت](../AUDIT-P10-COMMERCE/summary.md)، [ماتریس نصب هم‌زمان](../AUDIT-P10-BUILDER/summary.md) و [حقوق هدف](../AUDIT-P04-BUILDER-RIGHTS/summary.md) جدا ثبت شده‌اند. روی بستهٔ کامل آزمون 043 با پنج پاس و آزمایش منفی با یک شکست مورد انتظار اجرا شد.

این پذیرش محدود به بسته‌ساز و ماژول‌های تعریف‌شده است. کد عمومی آداپترها و هسته میان بسته‌ها مشترک است. تغییر ZIP نصب دارای سفارش به پایه، ساخت واقعی اپ، ارتقای داغ، تحویل مشتری و انتشار در دامنهٔ این تست نیستند.
