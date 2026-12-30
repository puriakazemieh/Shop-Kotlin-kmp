# بازآزمایی ویجت‌ها، ۳۰ دسامبر ۲۰۲۶

در محیط AUDIT-P04-ZIP با Elementor Free 3.25.11 فعال و Chrome 159، تنظیمات settings.json روی برگهٔ آزمایشی ۵ با محصول ۱۸، دوره ۲۱ و ارائه‌دهنده ۲۲ اعمال شد. در افزونه، هم‌زمان و قالب، روی صفحه و سپس در iframe مدیر، این چهار انتخابگر قابل مشاهده بودند.

    .elementor-widget-carmilla_link a[href="#leaf"]
    .elementor-widget-carmilla_shop_cart button[value="18"]
    .elementor-widget-carmilla_course_lessons ol a
    .elementor-widget-carmilla_provider h3

در حالت قالب یک نوبت جدید برای هفت روز بعد اضافه شد. لینک ورود مهمان و فرم پیش‌نمایش مدیر دیده شدند. subscriber با nonce نامعتبر ۴۰۳، با کلیک دکمه ۲۰۰ و پیام ثبت نوبت و با ارسال مجدد همان فرم ۴۰۹ گرفت. خطای e.O is not a function ویرایشگر در هر سه حالت باقی است، مطابق کنترل QA-012. نسخه Pro اجرا نشد.

PHP lint هر چهار فایل گذشت. خروجی لینک در محل چاپ escape شد، اعداد به absint و روش درخواست به wp_unslash و sanitize_text_field سپرده شدند. در ZIP مستقل build-bridge-zip.sh با wp plugin check carmilla-bridge --format=json و نسخهٔ 2.1.0، شش یافته ویجت به صفر رسید. گیت check_plugin_check_baseline.cjs هنوز با ۳۷ مورد خارج از سیاست رد می‌شود. هیچ استثنایی اضافه نشده است.
