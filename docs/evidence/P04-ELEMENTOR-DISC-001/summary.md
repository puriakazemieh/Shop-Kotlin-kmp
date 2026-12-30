# کشف سازگاری Elementor

۳۰ دسامبر ۲۰۲۶ روی macOS و Docker در محیط محلی بدون دادهٔ مشتری، WordPress 6.4.3، PHP 8.1.27 و MariaDB 10.6. بسته‌های مستقل با کد پایه ea14f5c8 و ترکیب base و commerce ساخته شدند. نسخه آزمایش Free از [آرشیو WordPress](https://downloads.wordpress.org/plugin/elementor.3.25.11.zip) با SHA-256 برابر f8a06a21d8144546f89a4d160f0abfa3f0dea283803e1cc994213e093c31cc17 بود. این محیط صرفاً برای بازتولید محلی است.

## بازتولید

۱. در نصب خالی یک صفحهٔ منتشرشده با container و Heading و متن QA-Heading بسازید. در هر ترکیب افزونه و Twenty Twenty-Four، هر دو میزبان، سپس قالب تنها، Elementor را یک بار خاموش و یک بار روشن کنید. Woo غیرفعال است. با GET مهمان صفحه را باز کنید. شش پاسخ ۲۰۰ دریافت شد. برای فهرست ثبت در حالت روشن، فایل inventory.php را بیرون webroot در کانتینر بگذارید و با php /tmp/inventory.php اجرا کنید. [ماتریس ثبت و سناریو](matrix.md) برای پیش از تغییر است.
۲. در Chrome با Playwright، heading در frontend و iframe ویرایشگر قابل مشاهده بود. تعداد کلیدهای carmilla در ثبت PHP به ترتیب ۰، ۷، ۷ است. در پنل ادیتور قالب هم ۷ مورد دیده شد. در Twenty Twenty-Four بدون میزبان کارمیلا و در قالب کارمیلا خطاهای wp-auth-check و frontend.min.js در کنار styleguide-app-initiator تکرار شدند. کنترل مستقل خطا را بازتولید کرد. این اجرا گواه سلامت تمام عملیات ویرایش نیست.
۳. شکاف‌ها شامل نبود ثبت مستقل روی افزونه و ظاهر شدن ویجت‌های دوره، درمانگر و آزمون در زمان خاموش بودن مجوز دامنه است. برای هر دامنه باید ثبت، رندر داده ذخیره‌شده و حالت لغو دسترسی جداگانه تست شود.
۴. برای بازگشت از محیط آزمایشی، کانتینرهای موقت را جمع کنید. داده یا تنظیمات سایت واقعی تغییر نکرد.

## کاتالوگ تکمیلی، نسخهٔ بررسی ۲۰۲۶-۱۲-۳۰

مرجع دسته‌ها [راهنمای ویجت‌ها](https://elementor.com/help/simple-widgets/) و [مقایسهٔ رسمی Free و Pro](https://elementor.com/help/elementor-pro-vs-free/) است. جدول زیر برای برنامه‌ریزی آزمون است. نسخهٔ Pro نصب نشده و فهرست دقیق build و دسترسی هر plan باید با اجرای inventory.php روی همان نصب مجاز تکمیل شود. هیچ ادعای پشتیبانی از Pro یا برابری فهرست زیر با تمام شناسه‌های یک نسخه وجود ندارد. برای همه ردیف‌ها وضعیت BLOCKED و شرط شروع، مجوز معتبر و تطبیق نسخه است. علاوه بر سناریوی عمومی ماتریس، برای هر عضو گروه سناریوی ویژه زیر اجرا می‌شود.

| خانواده | هدف‌های بررسی | آزمون اختصاصی |
|---|---|---|
| پوسته | Site Logo، Site Title، Page Title، Breadcrumbs، Sitemap، WordPress Menu، Search، Search Form | تعویض پوسته، شرایط نمایش، fallback و ترتیب focus |
| پست | Post Title، Excerpt، Featured Image، Content، Author Box، Comments، Post Info، Navigation، Archive Title، Archive Posts، Single Post | نویسنده و مهمان، نوشته خصوصی و آرشیو خالی |
| فهرست | Posts، Portfolio، Loop Grid، Loop Carousel، Taxonomy Filter، Template | صفحه‌بندی، فیلتر، تغییر نوشته و تخلیه کش |
| تعامل | Form، Login، Menu، Off-Canvas، Countdown، Hotspot، Table of Contents، Progress Tracker | دادهٔ نامعتبر، لمس، Escape، RTL، نبود nested elements |
| معرفی | Animated Headline، Flip Box، Price List، Price Table، Call to Action، Blockquote، Code Highlight، Lottie | کنترل ورودی نشانی، escaping و reduced motion |
| چندرسانه‌ای | Slides، Media Carousel، Carousel، Gallery، Reviews، Testimonial Carousel، Video Playlist | موبایل، صفحه‌کلید و فایل حذف‌شده |
| اجتماعی | Share Buttons، Facebook Button، Comments، Embed، Page | مسدود بودن سرویس خارجی و عدم ارسال اطلاعات خصوصی |
| ووکامرس | Products، Archive Products، Archive Description، Product Title، Images، Price، Rating، Stock، Meta، Description، Short Description، Content، Data Tabs، Related، Upsells، Additional Information، Add to Cart، Custom Add to Cart، Product Categories، Menu Cart، Cart، Checkout، My Account، Purchase Summary، WC Elements، WooCommerce Breadcrumbs، Notices، Pages | با و بدون Woo و مجوز، سبد مهمان، موجودی، عدم افشای سفارش حساب دوم |
| پرداخت | PayPal Button، Stripe Button | فقط sandbox مجاز، غیرفعال در نبود مجوز، بدون تراکنش واقعی |

افزونهٔ ثالث ویجت‌ساز در دامنهٔ مصوب مشخص نشده است. WooCommerce 8.5.2 وابستگی هدف فروشگاه است. برای محصولات و تخفیف و دسته‌های Carmilla، لغو entitlement و غیرفعال کردن Woo و toggle باید جداگانه رندر را متوقف کند. برای هویت، جست‌وجو، پیوند و منو، خروجی هر دو میزبان و نصب هم‌زمان بررسی شود. برای دوره، درس، مشاوره و رزرو دادهٔ خصوصی در تنظیمات، خروجی مهمان یا کش مشترک مجاز نیست.
