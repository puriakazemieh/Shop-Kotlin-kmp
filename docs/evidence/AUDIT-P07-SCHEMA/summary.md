# اصلاح ساختار دادهٔ اولیه و بازیابی ارتقا

۳۰ دسامبر ۲۰۲۶، مبنا `5a3616be`. آزمایش در Docker محلی macOS، روی دادهٔ ساختگی، بدون دسترسی به شبکهٔ بیرونی. این رکورد دامنهٔ اجرای حاضر را مشخص می‌کند و گیت فروش یا مجوز انتشار نیست.

## محیط و بازتولید وردپرس

WordPress 6.4.3 روی Apache، PHP 8.1.27، MariaDB 10.6 و WooCommerce 8.5.2. در نصب موقت، مطابق wordpress-integration.yml هستهٔ wordpress/packages/carmilla-core را در packages/carmilla-core هر دو میزبان کپی کنید. آدرس سایت http://localhost و ساختار پیوند /%postname%/ است. از /var/www/html در کانتینر با `php PATH` هر فایل را اجرا کنید. در جدول، c/ معادل wp-content/plugins/carmilla-bridge/packages/carmilla-core/tests/ و b/ و t/ به ترتیب tests/ افزونه و پوستهٔ نصب‌شده‌اند. دستورهای وابسته به HTTP روی loopback همان کانتینر اجرا شدند.

در [ممیزی](../AUDIT-P07/summary.md) نصب اولیهٔ 1.0.3 بدون ستون و ایندکس لازم بود. CREATE TABLE IF NOT EXISTS جدول موجود را تغییر نمی‌دهد. با حفظ نسخهٔ قراردادی، مرحلهٔ مستقل 1.0.2_verify_seed_registry زیر قفل مهاجرت اجرا می‌شود. در صورت شکست، مرحله کامل ثبت نمی‌شود. هدف پایین‌تر از 1.0.2 تغییر نکرده است.

برای ردیف‌های قدیمی فاقد تاریخ، مقدار 1970-01-01 انتخاب شد تا ویرایش مشتری با زمان ارتقا پنهان نشود. ممکن است محتوای اولیهٔ ویرایش‌نشدهٔ تاریخی هم در خروجی قرار گیرد. ردیف‌های دارای تاریخ دست‌نخورده می‌مانند. درج بعدی از زمان فعلی استفاده می‌کند. پیش از هر اجرای واقعی باید از داده پشتیبان گرفت و زمان قفل DDL و محتوای خروجی را در محیط نماینده بررسی کرد.

- فقط در محیط یکبارمصرف، پس از پشتیبان SQL، هر دو کپی SchemaRunner را تازه کنید. [آزمون](check.php) را به /tmp/check.php کپی و `docker exec -e CARMILLA_DISPOSABLE=yes "$wp" php /tmp/check.php` اجرا کنید. آزمون جدول‌های جدا با پیشوند تصادفی می‌سازد. پیش از اصلاح در مرحلهٔ شبیه‌سازی وقفه شکست خورد. اجرای نهایی با وقفه بین افزودن ستون و تنظیم مقدار پیش‌فرض کد صفر داد.
- گزینه‌های home و siteurl معادل http://localhost:8080 و دادهٔ seeds در /tmp/carmilla-seeds-015. جدول زیر آخرین نتایج آزمون‌های فاز ۰۷ و رگرسیون است. registry، 020، 022، 015، upsert، rollback، adoption و مجموعهٔ ۷۸ موردی پس از اصلاح تکرار شدند.
- در php:7.4-cli تست‌های test-schema-runner-003.php، test-kernel-bootstrap-004.php و test-theme-host-kernel-005.php کد صفر دادند. بررسی مجدد مصوبهٔ P02-T05-FOLLOWUP-MIGRATION-IMPORT شامل خواندن زندهٔ جدول و آزمون تکرار و rollback بود. اسکن کامل Plugin Check در CI هنوز اجرا نشده است. GitNexus برای run_migrations و migrate_up و migrate_to_1_0_2 ریسک HIGH و برای تست و ثابت UNKNOWN داشت. مسیرهای راه‌اندازی هسته، فعال‌سازی و انتقال میزبان بررسی شدند.


```text
PASS install 1.0.1
PASS interrupted DDL reported
PASS resumed previously marked 1.0.3
PASS legacy row retained conservatively
PASS entity index present
PASS new row timestamp
PASS repeat noop
PASS clean installation
PASS clean timestamp and index
```


```text
c/test-seed-importer-002.php exit=0 passed=10
c/test-seed-registry-003.php exit=0 passed=9
c/test-seed-dry-run-004.php exit=0 passed=7
c/test-seed-upsert-005.php exit=0 passed=9
c/test-seed-resume-006.php exit=0 passed=10
c/test-seed-rollback-007.php exit=0 passed=10
c/test-seed-deps-008.php exit=0 passed=9
c/test-seed-media-009.php exit=0 passed=9
c/test-seed-base-pack-010.php exit=0 passed=7
c/test-seed-shop-pack-011.php exit=0 passed=9
c/test-seed-academy-pack-012.php exit=0 passed=10
c/test-seed-clinic-pack-013.php exit=0 passed=10
c/test-seed-psych-pack-014.php exit=0 passed=8
c/test-seed-all-pack-015.php exit=0 passed=5
c/test-seed-media-ssrf-030.php exit=0 passed=5
b/test-migrator-two-pass-018.php exit=0 passed=8
b/test-migrator-delta-rewrite-019.php exit=0 passed=8
b/test-export-overlay-020.php exit=0 passed=6
b/test-migration-crypto-021.php exit=0 passed=8
b/test-migration-denylist-022.php exit=0 passed=8
b/test-migration-prepare-028.php exit=0 passed=5
c/test-host-adoption-042.php exit=0 passed=11
c/verify-all-phase04-real-wp.php exit=0 passed=78
```

GitNexus در بررسی تغییرات ۹ مسیر را از طریق نام متدهای mock گزارش کرد. پس از اصلاح، اجرای دوبارهٔ test-payment-reconciliation-012، test-outbox-fulfillment-009، test-payment-regression-matrix-021 و test-otp-provider-result-010 در وردپرس آزمایشی کد صفر داد.
