# مانیفست و کنترل قابلیت‌ها

۳۰ دسامبر ۲۰۲۶، مبنا `4383f902`. آزمایش در Docker محلی macOS، روی دادهٔ ساختگی، بدون دسترسی به شبکهٔ بیرونی. این رکورد دامنهٔ اجرای حاضر را مشخص می‌کند و گیت فروش یا مجوز انتشار نیست.

## محیط و بازتولید وردپرس

WordPress 6.4.3 روی Apache، PHP 8.1.27، MariaDB 10.6 و WooCommerce 8.5.2. در نصب موقت، مطابق wordpress-integration.yml هستهٔ wordpress/packages/carmilla-core را در packages/carmilla-core هر دو میزبان کپی کنید. آدرس سایت http://localhost و ساختار پیوند /%postname%/ است. از /var/www/html در کانتینر با `php PATH` هر فایل را اجرا کنید. در جدول، c/ معادل wp-content/plugins/carmilla-bridge/packages/carmilla-core/tests/ و b/ و t/ به ترتیب tests/ افزونه و پوستهٔ نصب‌شده‌اند. دستورهای وابسته به HTTP روی loopback همان کانتینر اجرا شدند.

- در KMP با Gradle 8.14.3 و مخزن محلی توصیف‌شده در AUDIT-P02، پس از بازیابی metadata وابستگی‌های قفل‌شده از Maven Central فرمان `./gradlew --offline -I "$d/local.gradle" :core:config:capabilities:jvmTest --rerun --max-workers=2 --no-daemon` کد صفر داد. گزارش XML تازهٔ ۱۷ مجموعه شامل ۶۰ آزمون، بدون شکست، خطا یا صرف‌نظر بود.
- در php:7.4-cli با اتصال wordpress و docs/contracts به مسیرهای هم‌نام زیر /app، اجرای php روی smoke-manifest.php و smoke-manifest-security.php در Bridge، smoke-manifest-theme.php در Theme و test-capability-resolver-006.php، test-entitlement-data-039.php و test-entitlement-resolver-040.php در tests هسته کد صفر داد. آزمون داده بدون اتصال قراردادها شکست می‌خورد.
- در وردپرس واقعی c/test-rest-boundary-009.php با ۷۴ از ۷۴، شامل HTTP 200 مانیفست و hostMode متناظر در سه حالت، و c/test-entitlement-panel-041.php با ۲۴ از ۲۴ پاس شدند.
- در نصب هم‌زمان، تکرار GET /wp-json/carmilla/v1/client-manifest با If-None-Match پس از دو ثانیه بدون تغییر تنظیمات ۲۰۰ داد. پیگیری در AUDIT-P03-ETAG. امضای اجباری سرور، Spring عملیاتی و آزمون دستگاه در دامنهٔ این نتایج نیست.
