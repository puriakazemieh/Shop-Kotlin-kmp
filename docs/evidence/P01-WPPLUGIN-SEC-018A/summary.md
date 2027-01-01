# کنترل مسیرهای مدیریت هنگام خاموشی صریح Bridge

۳۰ دسامبر ۲۰۲۶، مبنا 492e6090. GitNexus برای کلاس مدیریت LOW و برای دو متد register_routes نتیجهٔ UNKNOWN داشت. اتصال پویا از rest_api_init و فراخوانی CB_Admin_Content_Controller در CB_Plugin بررسی شد.

- از ریشهٔ مخزن `docker run --rm --network none -v "$PWD/wordpress:/app:ro" php:7.4-cli php /app/carmilla-bridge/tests/smoke-admin-vertical-routes.php` ابتدا با کد ۱ و پس از اصلاح با صفر تمام شد. حالت روشن و خاموش، نبود ثبت تکراری و ماندن Stories کنترل شد. smoke-security.php و php -l هر سه فایل نیز کد صفر دادند.
- در WordPress 6.4.3، PHP 8.1.27، MariaDB 10.6 جدا، با Twenty Twenty-Four و Bridge همراه هسته در packages/carmilla-core، یک MU آزمایشی فقط با `add_filter( 'carmilla_bridge_enable_health_lms', '__return_false', PHP_INT_MAX );` نصب شد. در GET /?rest_route=/carmilla/v1 زیرمجموعهٔ /api/admin/ با پیشوندهای academy، courses، clinic، therapists و psych-tests از ۱۶ مسیر به صفر رسید. درخواست GET با افزودن /api/admin/ و هر پسوند زیر به نام فضا از داخل همان محیط انجام شد.
- clinic/switch-requests برابر 403 FEATURE_DISABLED از rest_pre_dispatch، سه مسیر psych-tests و therapists/appointments و courses برابر 404 rest_no_route. مسیر stories در فهرست باقی ماند و 403 داد. پس از برداشتن فیلتر آزمایشی ۳۷ مسیر این گروه‌ها در فهرست نصب مستقل دیده شدند. این آزمون، آزمون مجوز خرید یا دسترسی به داده نیست.
- تصمیم‌های P02-T05-FOLLOWUP-SLOW-QUERIES و WP-COMPAT-I18N مرور شدند. تغییر فقط ثبت و فهرست REST است. کوئری‌ها، خطای ذخیره‌سازی، کش و سیاست Plugin Check تغییر نکردند. اسکن کامل CI در این آزمون اجرا نشد.

این اصلاح فقط مسیرهای مدیریت Bridge را هنگام خاموشی صریح پوشش می‌دهد. دامنهٔ P13/P14 شامل رسانه، job و مجوز هر قابلیت باز است. بازگشت تغییر کنترلرها فقط در محیط ایزوله مجاز است چون ثبت مسیرها برمی‌گردد.
