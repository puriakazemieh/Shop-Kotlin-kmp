# کنترل پرداخت و گیت ارائه‌دهندگان

۳۰ دسامبر ۲۰۲۶، مبنا `b96793fa`. آزمایش در Docker محلی macOS، روی دادهٔ ساختگی، بدون دسترسی به شبکهٔ بیرونی. این رکورد دامنهٔ اجرای حاضر را مشخص می‌کند و گیت فروش یا مجوز انتشار نیست.

## محیط و بازتولید وردپرس

WordPress 6.4.3 روی Apache، PHP 8.1.27، MariaDB 10.6 و WooCommerce 8.5.2. در نصب موقت، مطابق wordpress-integration.yml هستهٔ wordpress/packages/carmilla-core را در packages/carmilla-core هر دو میزبان کپی کنید. آدرس سایت http://localhost و ساختار پیوند /%postname%/ است. از /var/www/html در کانتینر با `php PATH` هر فایل را اجرا کنید. در جدول، c/ معادل wp-content/plugins/carmilla-bridge/packages/carmilla-core/tests/ و b/ و t/ به ترتیب tests/ افزونه و پوستهٔ نصب‌شده‌اند. دستورهای وابسته به HTTP روی loopback همان کانتینر اجرا شدند.

گزینه‌های home و siteurl در نصب آزمون برابر http://localhost:8080 بودند. ۱۸ فایل آزمون با کد صفر تمام شدند. در ماتریس رگرسیون ۴۵ بررسی و در مجموعهٔ امنیت ۴۲ بررسی موفق بود. پرداخت، برگشت، قفل، تطبیق و تسویه در همین محیط مصنوعی بررسی شدند. هیچ پرداخت یا اتصال به پذیرندهٔ واقعی انجام نشد.

[گیت 024](../P05-PAYMENT-GATE-024/summary.md) همچنان محدود به هسته و زرین‌پال است. کارت 015 به دلیل نبود زمان‌بندی رسمی deliver هر SKU، مهلت تسویه و مهلت بازپرداخت دیجی‌پی مسدود است. برای 025 تا 027 باید قرارداد مستقل پذیرنده و آزمون sandbox همان ارائه‌دهنده، callback، تأیید پرداخت، بازپرداخت، تسویه و قطع اضطراری وجود داشته باشد. تست‌های ساختگی مجوز فعال‌سازی تجاری نیستند.


```text
c/test-payment-core-002.php exit=0 passed=55
c/test-payment-schema-003.php exit=0 passed=26
c/test-woo-gateway-base-004.php exit=0 passed=24
c/test-checkout-session-005.php exit=0 passed=47
c/test-hosted-redirect-006.php exit=0 passed=38
c/test-callback-verify-007.php exit=0 passed=38
c/test-idempotency-lock-008.php exit=0 passed=40
c/test-outbox-fulfillment-009.php exit=0 passed=43
c/test-zarinpal-provider-010.php exit=0 passed=37
c/test-zarinpal-refund-reverse-011.php exit=0 ALL TESTS PASSED
c/test-payment-reconciliation-012.php exit=0 ALL TESTS PASSED
c/test-settlement-ledger-013.php exit=0 ALL TESTS PASSED
c/test-digipay-provider-014.php exit=0 ALL TESTS PASSED
c/test-snapppay-provider-017.php exit=0 ALL TESTS PASSED
c/test-direct-psp-sep-019.php exit=0 ALL TESTS PASSED
c/test-payment-policy-router-020.php exit=0 ALL TESTS PASSED
c/test-payment-regression-matrix-021.php exit=0 passed=45
c/test-payment-security-sec-023.php exit=0 passed=42
```
