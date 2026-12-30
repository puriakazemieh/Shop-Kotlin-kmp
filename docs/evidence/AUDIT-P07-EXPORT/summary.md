# توقف امن هنگام خطای خروجی تغییرات مشتری

۳۰ دسامبر ۲۰۲۶، مبنا `9601bb3c`. آزمایش در Docker محلی macOS، روی دادهٔ ساختگی، بدون دسترسی به شبکهٔ بیرونی. این رکورد دامنهٔ اجرای حاضر را مشخص می‌کند و گیت فروش یا مجوز انتشار نیست.

## محیط و بازتولید وردپرس

WordPress 6.4.3 روی Apache، PHP 8.1.27، MariaDB 10.6 و WooCommerce 8.5.2. در نصب موقت، مطابق wordpress-integration.yml هستهٔ wordpress/packages/carmilla-core را در packages/carmilla-core هر دو میزبان کپی کنید. آدرس سایت http://localhost و ساختار پیوند /%postname%/ است. از /var/www/html در کانتینر با `php PATH` هر فایل را اجرا کنید. در جدول، c/ معادل wp-content/plugins/carmilla-bridge/packages/carmilla-core/tests/ و b/ و t/ به ترتیب tests/ افزونه و پوستهٔ نصب‌شده‌اند. دستورهای وابسته به HTTP روی loopback همان کانتینر اجرا شدند.

پیش از اصلاح، سناریوی posts در smoke-overlay-failures.php با کد ۲۵۵ شکست خورد. خطای خواندن به عنوان نتیجهٔ خالی تعبیر می‌شد. اکنون نتیجه و last_error در خواندن رکورد و متادیتا بررسی می‌شوند. داده فقط پس از رمزگذاری و نوشتن کامل در فایل موقت همان پوشه جایگزین می‌شود. هیچ جزئیات کوئری در پیام خطای فرمان بازگردانده نمی‌شود.

از ریشه با IMAGE برابر php:7.4-cli و wordpress:6.4.3-php8.1-apache اجرا شد.

```sh
docker run --rm --network none -v "$PWD/wordpress:/app:ro" "$IMAGE" php /app/carmilla-bridge/tests/smoke-overlay-failures.php
```

هر دو اجرا کد صفر دادند. شکست دریافت رکورد، متادیتا، نوشتن ناقص و تغییر نام، فایل قبلی را حفظ و فایل موقت را پاک کردند. خروجی موفق بازخوانی و شناسهٔ آزمایشی بررسی شد. در وردپرس واقعی و نصب موقت پس از پشتیبان فاز ۰۷، b/test-export-overlay-020.php شش، b/test-migration-denylist-022.php هشت و b/test-migration-prepare-028.php پنج بررسی موفق داشتند.

تصمیم سازگاری P02-T05-FOLLOWUP-WP-COMPAT-I18N مرور شد. کوئری یک‌باره و فیلتر meta بدون تغییرند. بررسی Plugin Check کامل در CI از جمله عملیات rename لازم است. GitNexus روی execute نتیجه UNKNOWN داشت و ثبت WP-CLI و سه فراخوان آزمون با متن تطبیق داده شد. exportable_meta یک مصرف‌کننده با ریسک کم داشت. اجرای واقعی روی دادهٔ مشتری و خرابی سخت‌افزار بررسی نشد.
