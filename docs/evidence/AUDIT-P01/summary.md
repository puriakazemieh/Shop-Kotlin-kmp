# ممیزی امنیت در ۳۰ دسامبر ۲۰۲۶

مبنا `1e55376b`. [نقشهٔ انتقال](../P01-PLATFORM-SCOPE-TRANSFER-20261028/summary.md) وضعیت ۳۸ کارت اصلی را به تحویل دامنه محدود می‌کند. آزمون فعلی تأیید عملیاتی تمام پلتفرم‌ها نیست.

- Docker، PHP 7.4 CLI، از wordpress/carmilla-bridge اجرای `php tests/smoke-security.php` و `php tests/smoke-web-request-policy.php` با کد صفر و ۹۷ بررسی سیاست درخواست بدون شکست.
- WordPress 6.4.3، PHP 8.1.27، MariaDB 10.6 در شبکهٔ جدا، نصب هسته در هر میزبان مطابق wordpress-integration.yml. اجرای `php wp-content/plugins/carmilla-bridge/packages/carmilla-core/tests/test-capability-roles-010.php` برابر ۷۰ از ۷۰. آزمون test-rest-boundary-009.php پس از اصلاح نشانی نصب آزمایشی و بدون WooCommerce در ۹ بررسی کاتالوگ از ۷۴ شکست خورد. تکرار با پیش‌نیاز فروشگاه در P04.
- با Bridge روی Twenty Twenty-Four و فیلتر carmilla_bridge_enable_health_lms برابر false در PHP_INT_MAX، درخواست GET /?rest_route=/carmilla/v1 هنوز ۱۶ مسیر مدیریت دوره، درمانگر، کلینیک و تست نشان داد. درخواست ناشناس خواندن سوابق موفق نشد. ثبت در دو نقطهٔ Bridge و هسته انجام می‌شود. اصلاح و آزمون HTTP در P01-WPPLUGIN-SEC-018A.
- smoke-integration-log-redaction.php با success و failure روی 8.1 پاس شد ولی روی 7.4 تابع str_contains موجود نیست. smoke-migration-export-no-plaintext.php هنگام پاک‌سازی تابع wp_delete_file را در محیط مستقل ندارد. دو کارت اصلاح جدا ثبت شدند.

آزمون مستقل سمت سرور جای کنترل لاگ مرورگر، دستگاه، دسترسی حساب خارجی و Gate انتشار را نمی‌گیرد.
