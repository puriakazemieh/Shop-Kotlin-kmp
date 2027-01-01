# یافته‌های اولیهٔ بازآزمایی ورود و انتقال

۳۰ دسامبر ۲۰۲۶، مبنا `aa032654`. آزمایش در Docker محلی macOS، روی دادهٔ ساختگی، بدون دسترسی به شبکهٔ بیرونی. این رکورد دامنهٔ اجرای حاضر را مشخص می‌کند و گیت فروش یا مجوز انتشار نیست.

## محیط و بازتولید وردپرس

WordPress 6.4.3 روی Apache، PHP 8.1.27، MariaDB 10.6 و WooCommerce 8.5.2. در نصب موقت، مطابق wordpress-integration.yml هستهٔ wordpress/packages/carmilla-core را در packages/carmilla-core هر دو میزبان کپی کنید. آدرس سایت http://localhost و ساختار پیوند /%postname%/ است. از /var/www/html در کانتینر با `php PATH` هر فایل را اجرا کنید. در جدول، c/ معادل wp-content/plugins/carmilla-bridge/packages/carmilla-core/tests/ و b/ و t/ به ترتیب tests/ افزونه و پوستهٔ نصب‌شده‌اند. دستورهای وابسته به HTTP روی loopback همان کانتینر اجرا شدند.

در محیط جدا با نشانی http://localhost:8080، آزمون‌های c/test-seed- شماره‌های 002 تا 015 و 030 و b/test- انتقال 018 تا 022 و 028 اجرا شدند. برای 015 ابتدا محتوای wordpress/carmilla-bridge/seeds در /tmp/carmilla-seeds-015 کپی شد و پس از آن ۵ بررسی پاس شدند. نتایج اولیه ۱۹ فایل موفق از ۲۱ فایل بودند. در php:7.4-cli هر سه آزمون smoke-p07-seed-migration.php، smoke-migration-export-no-plaintext.php و smoke-legacy-migration.php کد صفر دادند.

- در نصب تازهٔ 1.0.3، DESCRIBE جدول carmilla_seed_objects فقط شش ستون داشت. created_at و ایندکس wp_entity_id وجود نداشتند. آزمون registry آن‌ها را کنترل نمی‌کرد. test-export-overlay-020.php و test-migration-denylist-022.php با خطای ستون ناشناخته شکست خوردند.
- در وردپرس نتیجهٔ get_results ممکن است با وجود last_error آرایهٔ خالی باشد. بررسی null برای رد خروجی معیوب کافی نبود. قبل از اصلاح با mariadb-dump --single-transaction --no-tablespaces از دیتابیس ساختگی داخل کانتینر پشتیبان تهیه شد.
- [پیگیری ساختار](../../tasks/AUDIT-P07-SCHEMA.md) و [پیگیری خروجی](../../tasks/AUDIT-P07-EXPORT.md). تا بازآزمایی، شواهد تاریخی 020 و 022 برای نصب جدید کافی نیستند. هیچ دادهٔ واقعی وارد یا منتقل نشد.
