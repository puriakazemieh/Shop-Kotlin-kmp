# مانیفست واقعی در زیرمسیر وردپرس · ۲۰۲۶-۱۲-۳۰

مبنای 7a746263، macOS، Chrome 159، PHP 8.1، WordPress 6.4.3، MariaDB 10.6 و WooCommerce 8.5.2. در نصب دورریختنی شناسهٔ tenant را با local-default یکسان کردیم. قبل از اصلاح، دو پاسخ ۲۰۰ در صفحهٔ ورود به بنر حالت امن می‌انجامید. علت در اجرای تشخیصی Unknown manifest feature بود.

در ۵۱ کلید خروجی یکسان سه حالت میزبان، ۴۰ نام مخصوص میزبان یا alias وجود داشت. اکنون پس از کنترل یکپارچگی و زمان، فقط این ۴۰ کلید در پاسخ WordPress کنار گذاشته می‌شوند. مجوز از alias استنتاج نمی‌شود. کلید تازهٔ ناشناس، ناسازگاری backend و تلاش برای عبور از سقف کامپایل همچنان پذیرفته نمی‌شوند.

تست منفی RemoteFeatureManifestClientTest پیش از تغییر شکست خورد و بعد از آن پاس شد. Gradle برای :core:config:capabilities:jvmTest و :core:navigation:jvmTest و :composeApp:compileKotlinJvm با کد صفر پایان یافت. گزارش XML شامل ۶۱ و ۲۲ تست با صفر skip و خطا بود. compileKotlinJs و compileProductionExecutableKotlinJs نیز پاس شدند.

خروجی Kotlin production را با webpack بدون فشرده‌سازی در /pwa/ روی 127.0.0.1:18840 نصب کردیم. REST در /wp-json/ فعال بود. قالب تنها، افزونه روی Twenty Twenty-Four و سپس هر دو را با دادهٔ آزمایشی به ترتیب آزمودیم.

    HOST_MODE=theme node docs/evidence/AUDIT-P08-WP-MANIFEST/subdirectory.cjs

HOST_MODE فقط پیشوند تصویر است. برای هر نصب پس از تغییر واقعی میزبان از plugin و both هم استفاده کنید. در هر سه اجرا درخواست /pwa/#/admin/orders به /pwa/#/login رسید. پس از reload نیز در ورود ماند. جمعاً ۶ پاسخ ۲۰۰، صفر خطای صفحه و صفر بنر حالت امن در درخت دسترس‌پذیری. هیچ پاسخ ساختگی در این آزمون استفاده نشد.
