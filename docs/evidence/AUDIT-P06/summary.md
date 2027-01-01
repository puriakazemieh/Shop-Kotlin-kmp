# ارسال پیام با آداپتور ساختگی و کنترل محرمانگی

۳۰ دسامبر ۲۰۲۶، مبنا `88eba6f5`. آزمایش در Docker محلی macOS، روی دادهٔ ساختگی، بدون دسترسی به شبکهٔ بیرونی. این رکورد دامنهٔ اجرای حاضر را مشخص می‌کند و گیت فروش یا مجوز انتشار نیست.

## محیط و بازتولید وردپرس

WordPress 6.4.3 روی Apache، PHP 8.1.27، MariaDB 10.6 و WooCommerce 8.5.2. در نصب موقت، مطابق wordpress-integration.yml هستهٔ wordpress/packages/carmilla-core را در packages/carmilla-core هر دو میزبان کپی کنید. آدرس سایت http://localhost و ساختار پیوند /%postname%/ است. از /var/www/html در کانتینر با `php PATH` هر فایل را اجرا کنید. در جدول، c/ معادل wp-content/plugins/carmilla-bridge/packages/carmilla-core/tests/ و b/ و t/ به ترتیب tests/ افزونه و پوستهٔ نصب‌شده‌اند. دستورهای وابسته به HTTP روی loopback همان کانتینر اجرا شدند.

گزینه‌های home و siteurl در نصب آزمون برابر http://localhost:8080 بودند. هفت تست وردپرس جدول زیر کد صفر دادند. در php:7.4-cli با اتصال wordpress به /app، اجرای php برای test-message-settings-encryption.php و smoke-message-sender.php از tests هسته و smoke-messaging.php و smoke-message-queue-redaction.php از tests افزونه نیز موفق بود.

در smoke-message-secret-key.php هر دو حالت keyed و keyless در PHP 8.1 پاس شدند. همان آزمون در PHP 7.4 به دلیل نحو سازندهٔ کلاس آزمایشی خطا داد. تنها خطای نحوی در بررسی سه مسیر اصلی خارج vendor همین فایل بود. اصلاح در AUDIT-P06-PHP74 ثبت شد. ارسال بیرونی واقعی و هزینهٔ سرویس ارزیابی نشدند. [گیت مرجع](../P06-MESSAGE-GATE-016/summary.md)


```text
c/test-message-settings-data-002.php exit=0 passed=8
b/test-integrations-panel-003.php exit=0 passed=15
b/test-mail-adapter-004.php exit=0 passed=4
b/test-sms-http-adapter-005.php exit=0 passed=5
b/test-ssrf-defense-008.php exit=0 passed=14
b/test-otp-provider-result-010.php exit=0 passed=4
b/test-message-queue-011.php exit=0 passed=5
```
