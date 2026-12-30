# جداسازی بارگذاری فروش و پرداخت

۳۰ دسامبر ۲۰۲۶، مبنا `2ae2dee9`. آزمایش در Docker محلی macOS، روی دادهٔ ساختگی، بدون دسترسی به شبکهٔ بیرونی. این رکورد دامنهٔ اجرای حاضر را مشخص می‌کند و گیت فروش یا مجوز انتشار نیست.

## محیط و بازتولید وردپرس

WordPress 6.4.3 روی Apache، PHP 8.1.27، MariaDB 10.6 و WooCommerce 8.5.2. در نصب موقت، مطابق wordpress-integration.yml هستهٔ wordpress/packages/carmilla-core را در packages/carmilla-core هر دو میزبان کپی کنید. آدرس سایت http://localhost و ساختار پیوند /%postname%/ است. از /var/www/html در کانتینر با `php PATH` هر فایل را اجرا کنید. در جدول، c/ معادل wp-content/plugins/carmilla-bridge/packages/carmilla-core/tests/ و b/ و t/ به ترتیب tests/ افزونه و پوستهٔ نصب‌شده‌اند. دستورهای وابسته به HTTP روی loopback همان کانتینر اجرا شدند.

baseline آزمون جدید بسته روی theme excludes commerce and payment implementations from base شکست خورد. node tools/wordpress-packaging/test-sku-packager.cjs پس از تغییر ۲۴ پاس داشت. php -l روی PHP 7.4 برای Kernel و load.php و class-cb-plugin موفق بود. نصب تازهٔ افزونهٔ پایه با پوستهٔ پیش‌فرض طبق 005 به ۲۰۰ و پوستهٔ مستقل طبق 004 نیز به ۲۰۰ رسید.

در وردپرس آزمایشی 8080 هر دو ZIP را با همان روش AUDIT-P10-ZIP جایگزین و فعال کنید. در جدول صفر به معنی فقط SKU پایهٔ همان میزبان و یک به معنی افزودن sku_commerce است. خروجی class_exists و اولویت has_filter برای woocommerce_payment_gateways و وضعیت HTTP مانیفست ثبت شده است. در حالت ترکیبی هر میزبان می‌تواند فراهم‌کنندهٔ ماژول مشترک باشد.

روی ترکیب فروشگاهی، در c/، test-payment-regression-matrix-021.php با ۴۵ پاس، test-payment-core-002.php با ۵۵ پاس، test-payment-policy-router-020.php و test-sku-upgrade-044.php موفق بودند. test-sku-packager-043.php به علت فرض حضور Academy در ZIP فاقد Academy با یک شکست از پنج مورد خارج شد اما متن گزارش به اشتباه صفر شکست نوشت. روی نصب کامل با روال CI، 043 پنج پاس، test-sku-regression-020.php موفق و ماتریس پرداخت ۴۵ پاس بود. تغییر به ZIP فاقد پرداخت برای سایتی با سفارش قبلی مجاز فرض نشده است. منطق در فایل‌های چندمنظوره و تمپلیت‌های Woo هنوز نیاز به بررسی مستقل دارد.


```text
theme=0 plugin=0
Carmilla\Core\Payment\PaymentCoreService=0 Carmilla\Core\Commerce\CartOrderService=0 CB_Payment_Controller=0 gateway-hook=0
200
theme=0 plugin=1
Carmilla\Core\Payment\PaymentCoreService=1 Carmilla\Core\Commerce\CartOrderService=1 CB_Payment_Controller=1 gateway-hook=20
200
theme=1 plugin=0
Carmilla\Core\Payment\PaymentCoreService=1 Carmilla\Core\Commerce\CartOrderService=1 CB_Payment_Controller=0 gateway-hook=20
200
theme=1 plugin=1
Carmilla\Core\Payment\PaymentCoreService=1 Carmilla\Core\Commerce\CartOrderService=1 CB_Payment_Controller=1 gateway-hook=20
200
```

GitNexus تعداد ۹ مسیر منتهی به get_host_core_dirs را HIGH گزارش کرد. بدنهٔ این متد تغییر نکرده است. test-builder-jobs-033a.php و test-builder-pairing-033.php هرکدام ۱۷ پاس، پنل و resolver مجوز exit 0 داشتند. 039 در نصب بدون docs/contracts خطا داد و در محیط تعیین‌شده با mount قرارداد و سورس در PHP 7.4 با exit 0 پاس شد.
