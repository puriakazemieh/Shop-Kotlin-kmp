# چهار ویجت مشترک

۳۰ دسامبر، پایه 986afd6d، همان نسخه‌ها، بسته‌ها و نصب ۰۰۳ و منوی ۲ در ۰۰۵. پیش از تغییر، برگهٔ آزمایشی با تنظیمات پیوست هیچ QA-link نداشت. بعد از بازسازی هر دو ZIP یک container شامل heading و چهار ویجت با [تنظیمات](settings.json) را روی برگهٔ آزمایشی منتشر و کش عناصر را پاک کنید. با Playwright روی Chrome 159 در هر یک از سه ترکیب، یک‌بار به عنوان مهمان و یک‌بار در iframe ویرایشگر با حساب مدیر محلی این چهار selector باید visible شوند.

- .elementor-widget-carmilla_identity a
- .elementor-widget-carmilla_search input[name=s]
- .elementor-widget-carmilla_link a[href="#leaf"]
- .elementor-widget-carmilla_navigation .sub-menu .sub-menu a

هر ۲۴ بررسی موفق بود. [ثبت پنل و خطاهای کنترل قبلی](results.txt). در تست بعدی لینک با پروتکل javascript نمایش داده نشد و برچسب حاوی b به صورت متن escape شد. php -l و git diff --check موفق بودند. فایل ویجت فقط روی hook ثبت بار می‌شود و asset تازه‌ای ندارد. در GitNexus فراخوان register نامشخص بود. اتصال از init_core به elementor/init در kernel بررسی شد. بازگشت با ZIP قبلی و پاک کردن کش Elementor بدون حذف دادهٔ صفحه.
