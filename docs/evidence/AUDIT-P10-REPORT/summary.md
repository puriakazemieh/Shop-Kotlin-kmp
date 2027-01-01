# شمارش واقعی شکست‌های بسته‌ساز

۳۰ دسامبر ۲۰۲۶، مبنا `ef736823`. آزمایش در Docker محلی macOS، روی دادهٔ ساختگی، بدون دسترسی به شبکهٔ بیرونی. این رکورد دامنهٔ اجرای حاضر را مشخص می‌کند و گیت فروش یا مجوز انتشار نیست.

## محیط و بازتولید وردپرس

WordPress 6.4.3 روی Apache، PHP 8.1.27، MariaDB 10.6 و WooCommerce 8.5.2. در نصب موقت، مطابق wordpress-integration.yml هستهٔ wordpress/packages/carmilla-core را در packages/carmilla-core هر دو میزبان کپی کنید. آدرس سایت http://localhost و ساختار پیوند /%postname%/ است. از /var/www/html در کانتینر با `php PATH` هر فایل را اجرا کنید. در جدول، c/ معادل wp-content/plugins/carmilla-bridge/packages/carmilla-core/tests/ و b/ و t/ به ترتیب tests/ افزونه و پوستهٔ نصب‌شده‌اند. دستورهای وابسته به HTTP روی loopback همان کانتینر اجرا شدند.

روی نصب کامل، از ریشهٔ مخزن فایل wordpress/packages/carmilla-core/tests/test-sku-packager-043.php به stdin دستور docker exec -i CONTAINER php داده شد. نتیجه ۵ پاس و صفر شکست با exit 0. فقط در جریان ورودی، شرط true === $r_acad_ok در assert_043 به false تبدیل شد. نتیجه ۴ پاس و یک شکست با exit 1 بود. پیش از تغییر همین شکست در ZIP بدون Academy به‌صورت صفر گزارش می‌شد.
