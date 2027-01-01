# ارتقای رجیستری، ۳۰ دسامبر ۲۰۲۶

ریسک HIGH در شش مصرف‌کننده از جمله run_migrations و handle_activation. قبل از تغییر از دیتابیس موقت mariadb-dump گرفته شد. WP 6.4.3، PHP 8.1، MariaDB 10.6 در Docker با افزونه مستقل فعال و داده ساختگی. در نسخه اول، prepare مستقیم هنوز روی charset_collate هشدار داد. اکنون maybe_create_table هسته فقط در صورت نیاز DDL را اجرا می‌کند. شناسه با %i و تنظیمات charset از خود wpdb می‌آیند. بررسی ستون‌ها، تغییر جدول و تأیید نهایی مستقیماً با prepare انجام می‌شوند.

از ریشه WP آزمایشی، با CARMILLA_DISPOSABLE=yes و php، فایل ../AUDIT-P07-SCHEMA/check.php و سپس missing.php را اجرا کنید. در پیشوندهای مجزا ۹ مورد نصب، وقفه، ادامه، حفظ داده، زمان، ایندکس و تکرار و یک مورد بازسازی جدول مفقود پس از 1.0.1 گذشتند. بازگشت از snapshot همان محیط است.

در packages/carmilla-core/tests آزمون PHP به نام test-schema-runner-003.php گذشت. روی WP واقعی، test-seed-registry-003 (۹)، seed-upsert-005 (۹)، seed-resume-006 (۱۰)، seed-rollback-007 (۱۰)، admin-ownership-index-052 (۱۲) و host-adoption-042 (۱۱) بدون شکست اجرا شدند. در بررسی مصوبه مهاجرت ۲۹ مورد مصوب تطبیق داشتند. هیچ کشی به بررسی مالکیت و مهاجرت اضافه نشده است.

Plugin Check 2.1.0 روی ZIP مستقل در SchemaRunner هیچ NotPrepared، InterpolatedNotPrepared و UnescapedDBParameter جدیدی گزارش نکرد. از ۳۷ مورد خارج از سیاست ۲۹ مورد باقی ماند. [بازآزمایی بسته‌ها](../P10-CI-OPS-009/results.txt) با reproduce.sh برای هر چهار ZIP و موجودی و SBOM متناظر در دو ساخت یکسان بود.
