# جداسازی کنترلرها در افزونه

۳۰ دسامبر ۲۰۲۶، مبنا `94b3ab7c`. آزمایش در Docker محلی macOS، روی دادهٔ ساختگی، بدون دسترسی به شبکهٔ بیرونی. این رکورد دامنهٔ اجرای حاضر را مشخص می‌کند و گیت فروش یا مجوز انتشار نیست.

## محیط و بازتولید وردپرس

WordPress 6.4.3 روی Apache، PHP 8.1.27، MariaDB 10.6 و WooCommerce 8.5.2. در نصب موقت، مطابق wordpress-integration.yml هستهٔ wordpress/packages/carmilla-core را در packages/carmilla-core هر دو میزبان کپی کنید. آدرس سایت http://localhost و ساختار پیوند /%postname%/ است. از /var/www/html در کانتینر با `php PATH` هر فایل را اجرا کنید. در جدول، c/ معادل wp-content/plugins/carmilla-bridge/packages/carmilla-core/tests/ و b/ و t/ به ترتیب tests/ افزونه و پوستهٔ نصب‌شده‌اند. دستورهای وابسته به HTTP روی loopback همان کانتینر اجرا شدند.

در محیط 8080 با قالب Twenty Twenty-Four، آزمون تازه پیش از تغییر روی Base has no optional controllers شکست خورد. node tools/wordpress-packaging/test-sku-packager.cjs پس از تغییر ۱۷ پاس داد. چهار بار assemble-sku-zip.cjs --host plugin --skus LIST --out ZIP اجرا شد. فهرست به ترتیب sku_plugin_base، پایه با sku_academy، پایه با sku_academy و sku_psych و sku_clinic_booking، سپس پایه بود.

ZIP قبلی را در نصب دورریختنی جابه‌جا کردیم و ZIP بعدی را در wp-content/plugins باز کردیم. به علت mtime ثابت ZIP تکرارپذیر، OPcache قدیمی در تعویض مستقیم HTTP 500 داد. پس از apache2ctl -k graceful و شروع پردازه با فایل‌های تازه، GET /wp-json/carmilla/v1/client-manifest در هر چهار مورد ۲۰۰ بود. وجود کلاس‌ها و تعداد مسیرهای admin این سه گروه با class_exists و rest_get_server()->get_routes() سنجیده شد. SHA-256 دو پایه برابر است. این آزمون، ارتقای داغ یا حذف همهٔ منطق مشترک را اثبات نمی‌کند.


```text
twentytwentyfour CB_Academy_Controller:0 CB_Clinic_Controller:0 CB_Psychtest_Controller:0 admin routes 0
200
9d40b00bda80e32f0fdee9dabc56402d0bd3750907dff747aed776054ed35851
twentytwentyfour CB_Academy_Controller:1 CB_Clinic_Controller:0 CB_Psychtest_Controller:0 admin routes 17
200
f98f96518b607a110c9804acefbf76802d779325697e4c235e1300537a42a838
twentytwentyfour CB_Academy_Controller:1 CB_Clinic_Controller:1 CB_Psychtest_Controller:1 admin routes 39
200
9d21b1e61471908a2390eec368f59f71a3f2f548a23faeff43929b36a9b66192
twentytwentyfour CB_Academy_Controller:0 CB_Clinic_Controller:0 CB_Psychtest_Controller:0 admin routes 0
200
9d40b00bda80e32f0fdee9dabc56402d0bd3750907dff747aed776054ed35851
```
