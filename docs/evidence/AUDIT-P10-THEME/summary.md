# جداسازی فایل‌های اختصاصی پوسته

۳۰ دسامبر ۲۰۲۶، مبنا `74ccafeb`. آزمایش در Docker محلی macOS، روی دادهٔ ساختگی، بدون دسترسی به شبکهٔ بیرونی. این رکورد دامنهٔ اجرای حاضر را مشخص می‌کند و گیت فروش یا مجوز انتشار نیست.

## محیط و بازتولید وردپرس

WordPress 6.4.3 روی Apache، PHP 8.1.27، MariaDB 10.6 و WooCommerce 8.5.2. در نصب موقت، مطابق wordpress-integration.yml هستهٔ wordpress/packages/carmilla-core را در packages/carmilla-core هر دو میزبان کپی کنید. آدرس سایت http://localhost و ساختار پیوند /%postname%/ است. از /var/www/html در کانتینر با `php PATH` هر فایل را اجرا کنید. در جدول، c/ معادل wp-content/plugins/carmilla-bridge/packages/carmilla-core/tests/ و b/ و t/ به ترتیب tests/ افزونه و پوستهٔ نصب‌شده‌اند. دستورهای وابسته به HTTP روی loopback همان کانتینر اجرا شدند.

آزمون جدید روی Base theme has no optional templates or scripts شکست خورد. پس از حذف فایل‌های اختصاصی سه ماژول انتخاب‌نشده در staging بسته، node tools/wordpress-packaging/test-sku-packager.cjs بیست پاس داد. کنترل فراخوانی JS در wp_enqueue_scripts با بررسی فایل انجام می‌شود.

با فرمان AUDIT-P10 میزبان theme، بستهٔ پایه با SHA-256 برابر b6dd49f9f7c838278e977f17466710ecccb440412e1309fd012d11668bc83cc2 ساخته شد. افزونه غیرفعال شد، ZIP جای پوستهٔ قبلی قرار گرفت، Apache تازه‌سازی شد و switch_theme در نصب مصنوعی اجرا شد. نسخهٔ 0.8.0، کلاس Carmilla_Kernel حاضر و GET / با Host برابر localhost:8080 پاسخ ۲۰۰ داد. این تست تمام کد درون فایل‌های مشترک یا ماژول‌های فروشگاهی را پوشش نمی‌دهد.
