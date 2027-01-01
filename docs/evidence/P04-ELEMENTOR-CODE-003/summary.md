# ثبت مستقل

۳۰ دسامبر ۲۰۲۶، محیط و داده مطابق [کشف](../P04-ELEMENTOR-DISC-001/summary.md). کد init_core با یک فراخوان boot و ریسک LOW تغییر کرد. فایل پوسته در گراف UNKNOWN بود و مسیر functions.php → carmilla_require_inc بررسی شد. PHP از ۷٫۴ و Elementor از ۳٫۲۵ تا پیش از ۴ به‌عنوان بازهٔ محافظه‌کارانهٔ adapter انتخاب شد. فقط ۳٫۲۵٫۱۱ با PHP ۸٫۱٫۲۷ اجرا شد. php -l سه فایل موفق بود.

برای هر h برابر theme و plugin بسته را با دستور زیر ساخته و روی نصب آزمایشی جایگزین کنید. پس از reload وب‌سرور، به ترتیب Plugin روی Twenty Twenty-Four، هر دو، سپس Theme تنها را با Elementor خاموش و روشن تست کنید. Woo خاموش است.

```sh
node tools/wordpress-packaging/assemble-sku-zip.cjs --host "$h" --skus "sku_${h}_base,sku_commerce" --out "$h.zip"
```

در هر درخواست پس از wp-load.php تعداد did_action برای carmilla/elementor/ready باید به ترتیب ۰ و ۱ باشد. در حالت روشن دستهٔ carmilla در elements_manager موجود باشد و چهار ویجت بدون مجوز محصول، دوره، درمانگر و آزمون در widgets_manager وجود نداشته باشند. در Chrome 159 تیتر QA-Heading در صفحهٔ مهمان و iframe ویرایشگر دیده شد. ۶ پاسخ ۲۰۰، شمارنده‌ها و دسته و بررسی منفی ثبت درست بود. [خروجی](results.txt) خطاهای JS کنترل مستقل در کشف را هم نشان می‌دهد. پنل Plugin تا ۰۰۷ ویجت مشترک ندارد. بازگشت با نصب دو بستهٔ قبل، بدون حذف محتوای برگه.
