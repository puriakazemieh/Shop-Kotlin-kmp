# تفکیک پنل ساخت و جفت‌سازی

۳۰ دسامبر ۲۰۲۶، مبنا `55e579fc`. آزمایش در Docker محلی macOS، روی دادهٔ ساختگی، بدون دسترسی به شبکهٔ بیرونی. این رکورد دامنهٔ اجرای حاضر را مشخص می‌کند و گیت فروش یا مجوز انتشار نیست.

## محیط و بازتولید وردپرس

WordPress 6.4.3 روی Apache، PHP 8.1.27، MariaDB 10.6 و WooCommerce 8.5.2. در نصب موقت، مطابق wordpress-integration.yml هستهٔ wordpress/packages/carmilla-core را در packages/carmilla-core هر دو میزبان کپی کنید. آدرس سایت http://localhost و ساختار پیوند /%postname%/ است. از /var/www/html در کانتینر با `php PATH` هر فایل را اجرا کنید. در جدول، c/ معادل wp-content/plugins/carmilla-bridge/packages/carmilla-core/tests/ و b/ و t/ به ترتیب tests/ افزونه و پوستهٔ نصب‌شده‌اند. دستورهای وابسته به HTTP روی loopback همان کانتینر اجرا شدند.

node tools/wordpress-packaging/test-sku-packager.cjs قبل از تغییر برای حضور BuilderJob در پایه شکست خورد و بعد از آن ۳۴ پاس داشت. برای هر میزبان هر چهار هدف جداگانه با محتوا و پرچم مانیفست کنترل شدند. docker compose -f tools/test-env/docker-compose.yml config --quiet نیز exit 0 داشت.

در اجرای مشابه AUDIT-P10-COMMERCE به جای sku_commerce از sku_builder_pwa استفاده شد. وضعیت کلاس‌ها در چهار ترکیب، فعال ماندن اتصال و HTTP ۲۰۰ مانیفست ثبت شده است. این آزمون، ساخت واقعی یا فروش هدف را تأیید نمی‌کند. تست مستقل با entitlements خالی به اشتباه pwa را مجاز تشخیص داد و در AUDIT-P04-BUILDER-RIGHTS پیگیری می‌شود.


```text
theme=0 plugin=0
Carmilla\Core\Builder\BuilderJobService=0 Carmilla\Core\Builder\BuilderPairingService=1 CB_Builder_Panel=0 gateway-hook=0
200
theme=0 plugin=1
Carmilla\Core\Builder\BuilderJobService=1 Carmilla\Core\Builder\BuilderPairingService=1 CB_Builder_Panel=1 gateway-hook=0
200
theme=1 plugin=0
Carmilla\Core\Builder\BuilderJobService=1 Carmilla\Core\Builder\BuilderPairingService=1 CB_Builder_Panel=0 gateway-hook=0
200
theme=1 plugin=1
Carmilla\Core\Builder\BuilderJobService=1 Carmilla\Core\Builder\BuilderPairingService=1 CB_Builder_Panel=1 gateway-hook=0
200
```
