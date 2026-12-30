# رگرسیون ۰۹ و کنترل رضایت

۳۰ دسامبر ۲۰۲۶، مبنا `46110157`. آزمایش در Docker محلی macOS، روی دادهٔ ساختگی، بدون دسترسی به شبکهٔ بیرونی. این رکورد دامنهٔ اجرای حاضر را مشخص می‌کند و گیت فروش یا مجوز انتشار نیست.

## محیط و بازتولید وردپرس

WordPress 6.4.3 روی Apache، PHP 8.1.27، MariaDB 10.6 و WooCommerce 8.5.2. در نصب موقت، مطابق wordpress-integration.yml هستهٔ wordpress/packages/carmilla-core را در packages/carmilla-core هر دو میزبان کپی کنید. آدرس سایت http://localhost و ساختار پیوند /%postname%/ است. از /var/www/html در کانتینر با `php PATH` هر فایل را اجرا کنید. در جدول، c/ معادل wp-content/plugins/carmilla-bridge/packages/carmilla-core/tests/ و b/ و t/ به ترتیب tests/ افزونه و پوستهٔ نصب‌شده‌اند. دستورهای وابسته به HTTP روی loopback همان کانتینر اجرا شدند.

آدرس نصب برای این اجرا http://localhost:8080 است. test-sku-regression-020.php و test-payment-regression-matrix-021.php در c/ با خروجی صفر اجرا شدند. در مرورگر طبق 015F تعداد ۳۲ پاس محلی و ۴ سناریوی وابسته به staging ثبت شد.

کارت 002 فقط کامپایل را گزارش می‌کرد. در گردش‌های کاری موجود، گزارش روند Playwright و پیگیری آزمون‌های ناپایدار این مجموعه پیدا نشد. برای اجرای گزارش در CI بازگشایی شد. شواهد قبلی گیت مالک دامنهٔ تاریخی دارند.

در POST واقعی روی /wp-json/carmilla/v1/telemetry/events با دادهٔ مصنوعی، مقدار رشته‌ای false و عدد به‌عنوان رضایت پذیرفته شدند. مبدأ خارج از فهرست و tenant آرایه‌ای نیز شمارنده را تغییر دادند. آزمون بازتولید در شواهد کارت 020 نگهداری می‌شود. فقط aggregate موقت در نصب دورریختنی استفاده و مقدار اولیه بازگردانده شد.


```text
positive 202 expected=202
opt-out 400 expected=400
string-false 202 expected=400
number 202 expected=400
unknown 400 expected=400
extra 202 expected=202
invalid-tenant 202 expected=400
foreign-origin 202 expected=403
aggregate-and-retention FAIL
```
