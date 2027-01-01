# بسته‌بندی، استقلال میزبان و چرخهٔ داده

۳۰ دسامبر ۲۰۲۶، مبنا `b8fd15a1`. آزمایش در Docker محلی macOS، روی دادهٔ ساختگی، بدون دسترسی به شبکهٔ بیرونی. این رکورد دامنهٔ اجرای حاضر را مشخص می‌کند و گیت فروش یا مجوز انتشار نیست.

## محیط و بازتولید وردپرس

WordPress 6.4.3 روی Apache، PHP 8.1.27، MariaDB 10.6 و WooCommerce 8.5.2. در نصب موقت، مطابق wordpress-integration.yml هستهٔ wordpress/packages/carmilla-core را در packages/carmilla-core هر دو میزبان کپی کنید. آدرس سایت http://localhost و ساختار پیوند /%postname%/ است. از /var/www/html در کانتینر با `php PATH` هر فایل را اجرا کنید. در جدول، c/ معادل wp-content/plugins/carmilla-bridge/packages/carmilla-core/tests/ و b/ و t/ به ترتیب tests/ افزونه و پوستهٔ نصب‌شده‌اند. دستورهای وابسته به HTTP روی loopback همان کانتینر اجرا شدند.

- در KMP، `node tools/wordpress-packaging/test-sku-packager.cjs` با ۱۴ بررسی موفق، از جمله ماتریس ۱۶ ترکیب هر میزبان، رد SKU نامعتبر، تفاوت محتوای نسخه‌ها و برابری SHA-256 دو ساخت یکسان.
- برای آزمون‌های HTTP این فاز گزینه‌های home و siteurl نصب جدا را روی http://localhost:8080 بگذارید تا با هدر Host داخل تست یکسان باشند. در اجرای اولیه با نشانی فاقد پورت، تغییر مسیر ۳۰۱ تکرار شد. پس از تطبیق نشانی، 020 و 031 موفق شدند.
- در جدول ۳۳ اجرای نهایی ثبت شده‌اند. بررسی جامع ۷۸ مورد را پوشش داد. شمارش‌های تست‌ها هم‌پوشانی دارند. خطاهای PHP در خروجی‌های بررسی‌شده مشاهده نشد. Sku و نصب روی سورس جاری آزموده شدند. این اجرا آزمون مرورگری تمام ZIPهای تجاری یا تأیید انتشار نیست.
- ۱۲ کارت Elementor در صف به گیت تجاری، انتشار پایدار و کنترل امنیتی P10 وابسته‌اند. [شواهد تاریخی ZIP](../P04-WORDPRESS-GATE-037/summary.md) جایگزین این پیش‌نیازها نیستند.


```text
c/test-kernel-arbitration-032.php exit=0 passed=10
c/test-host-adoption-042.php exit=0 passed=11
c/test-sku-packager-043.php exit=0 passed=5
c/test-sku-upgrade-044.php exit=0 passed=12
c/test-negative-license-zip-048.php exit=0 passed=23
c/test-feature-lifecycle-050.php exit=0 passed=12
c/test-admin-ownership-index-052.php exit=0 passed=12
c/test-theme-integration-030.php exit=0 passed=27
c/test-content-core-026.php exit=0 passed=25
c/test-cart-order-026b.php exit=0 passed=12
c/test-catalog-adapter-026a.php exit=0 passed=12
c/test-wp-kotlin-contract-051.php exit=0 passed=20
c/test-sku-regression-020.php exit=0 passed=10
b/test-plugin-integration-031.php exit=0 passed=17
b/test-admin-direct-resolve-053.php exit=0 passed=12
b/test-admin-pagination-054.php exit=0 passed=6
c/test-privacy-retention-013.php exit=0 passed=21
c/test-woo-hpos-blocks-015.php exit=0 passed=14
c/test-appointment-booking-028a.php exit=0 passed=20
c/test-course-catalog-027.php exit=0 passed=16
c/test-course-enrollment-027a.php exit=0 passed=10
c/test-course-quiz-027b.php exit=0 passed=11
c/test-psych-test-029.php exit=0 passed=20
c/test-therapist-catalog-028.php exit=0 passed=11
c/test-interactions-029b.php exit=0 passed=17
c/test-support-029a.php exit=0 passed=19
c/test-builder-pairing-033.php exit=0 passed=17
c/test-builder-jobs-033a.php exit=0 passed=17
c/verify-all-phase04-real-wp.php exit=0 passed=78
t/test-theme-accessibility-017.php exit=0 passed=22
t/test-theme-hierarchy-responsive-016.php exit=0 passed=42
t/test-storefront-contract-049.php exit=0 passed=18
t/test-theme-builder-panel-046.php exit=0 passed=11
```
