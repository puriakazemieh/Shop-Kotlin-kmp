# خرید صریح برای هر هدف

۳۰ دسامبر ۲۰۲۶، مبنا `666ab62a`. آزمایش در Docker محلی macOS، روی دادهٔ ساختگی، بدون دسترسی به شبکهٔ بیرونی. این رکورد دامنهٔ اجرای حاضر را مشخص می‌کند و گیت فروش یا مجوز انتشار نیست.

## محیط و بازتولید وردپرس

WordPress 6.4.3 روی Apache، PHP 8.1.27، MariaDB 10.6 و WooCommerce 8.5.2. در نصب موقت، مطابق wordpress-integration.yml هستهٔ wordpress/packages/carmilla-core را در packages/carmilla-core هر دو میزبان کپی کنید. آدرس سایت http://localhost و ساختار پیوند /%postname%/ است. از /var/www/html در کانتینر با `php PATH` هر فایل را اجرا کنید. در جدول، c/ معادل wp-content/plugins/carmilla-bridge/packages/carmilla-core/tests/ و b/ و t/ به ترتیب tests/ افزونه و پوستهٔ نصب‌شده‌اند. دستورهای وابسته به HTTP روی loopback همان کانتینر اجرا شدند.

در محیط نصب کامل، get_builders_state با entitlements خالی پیش از تغییر برای pwa مقدار entitled=true داشت. در c/test-builder-pairing-033.php پیش از اصلاح ۱۷ قبولی و سه شکست برای نبود claims، مقدار رشته‌ای false و مجوز فعال فاقد حق ساخت ثبت شد. بعد از اصلاح ۲۰ قبولی داشت. پرچم بسته و خرید هر هدف باید boolean واقعی باشند. Web و PWA موجود در بسته بدون خرید فعال نمی‌شوند.

اثر گراف CRITICAL روی ۹ مسیر جفت‌سازی و اجرای job بود. آزمون‌های c/ با PHP اجرا شدند. test-builder-jobs-033a.php تعداد ۱۷، test-entitlement-panel-041.php تعداد ۲۴، test-entitlement-resolver-040.php تعداد ۶۴، test-sku-packager-043.php تعداد ۵، test-sku-upgrade-044.php تعداد ۱۲ و test-sku-regression-020.php تعداد ۱۰ قبولی داشتند. هیچ سرویس ساخت واقعی فراخوانی نشد.
