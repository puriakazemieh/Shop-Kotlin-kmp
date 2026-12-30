# منابع فروشگاهی اختصاصی پوسته

۳۰ دسامبر ۲۰۲۶، مبنا `dd0e99a9`. آزمایش در Docker محلی macOS، روی دادهٔ ساختگی، بدون دسترسی به شبکهٔ بیرونی. این رکورد دامنهٔ اجرای حاضر را مشخص می‌کند و گیت فروش یا مجوز انتشار نیست.

## محیط و بازتولید وردپرس

WordPress 6.4.3 روی Apache، PHP 8.1.27، MariaDB 10.6 و WooCommerce 8.5.2. در نصب موقت، مطابق wordpress-integration.yml هستهٔ wordpress/packages/carmilla-core را در packages/carmilla-core هر دو میزبان کپی کنید. آدرس سایت http://localhost و ساختار پیوند /%postname%/ است. از /var/www/html در کانتینر با `php PATH` هر فایل را اجرا کنید. در جدول، c/ معادل wp-content/plugins/carmilla-bridge/packages/carmilla-core/tests/ و b/ و t/ به ترتیب tests/ افزونه و پوستهٔ نصب‌شده‌اند. دستورهای وابسته به HTTP روی loopback همان کانتینر اجرا شدند.

node tools/wordpress-packaging/test-sku-packager.cjs پیش از اصلاح روی حضور archive-product.php در پایه شکست خورد و بعد از اصلاح ۳۸ قبولی داشت. بستهٔ ساخته‌شده با sku_theme_base طبق AUDIT-P10-THEME با WooCommerce فعال و Bridge غیرفعال نسخهٔ 0.8.0، حضور هسته و HTTP ۲۰۰ داد. صفحهٔ دریافتی به فایل‌های compare، wishlist و woocommerce.css حذف‌شدهٔ پوسته اشاره نمی‌کرد. CSS خود WooCommerce همچنان از مسیر افزونه بارگذاری شد. SHA-256 پوستهٔ پایه 3c30ec84d96a0e496be7c8a0e6fdc937474ae05d472b8f12d9d559ae006031b1 بود.
