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
<a id="pro372"></a>

## آزمایش نسخه ارسالی ۳.۷.۲ در ۲۰۲۷/۰۱/۰۱

با مجوز صریح مالک برای آزمون محلی. مبنای کارمیلا 8002437f، Docker با شبکه داخلی بدون دسترسی خروجی و پایگاه ساختگی، WordPress 6.4.3، PHP 8.1.27، MariaDB 10.6، Chrome 159.0.8154.113 و Elementor Free 3.25.11. مشخصات فایل دریافتی با SHA-256 زیر ثبت شد.

`e227fd8f2b531740b333eb6be924fc0ab93e978be78c53cd44b68659939a9efb`

۱۱۸۸ ورودی، آزمون CRC و محدودیت مسیر استخراج موفق. بسته حاوی بارگذار اضافی mega-theme است و هدر آن سازگاری را تا Free 3.6.0 ذکر می‌کند. فایل کاربر بدون تغییر نصب شد. لایهٔ مجوز دستکاری نشد. اصالت فروشنده، اشتراک و حق انتشار تأیید نشده‌اند. فایل افزونه، کلید و داده ورود خارج از Git هستند. نتایج این بخش برای همین فایل و همین ترکیب‌ها جایگزین مانع قبلی دسترسی به نمونه می‌شود.

### ثبت ابزارک‌ها

[ماتریس ۱۶۳ شناسه و کلاس](registration-3.7.2.csv) و [۲۷ پرچم و وضعیتشان](experiments-3.7.2.json) با [inventory.php](inventory.php) در ۹ پیکربندی استخراج شد. هر خانهٔ CSV ترکیب‌های ثبت آن ردیف را نشان می‌دهد. خط تیره یعنی ثبت نشد.

| میزبان | free فقط رایگان | pro هر دو | wc هر دو با WooCommerce 8.5.2 |
|---|---:|---:|---:|
| قالب کارمیلا | 69 | 116 | 163 |
| افزونه روی Twenty Twenty-Four | 63 | 110 | 154 |
| هر دو کارمیلا | 69 | 116 | 163 |

در هر سه میزبان ۴۷ ابزارک از Pro افزوده شد. با ووکامرس ۲۹ ابزارک دیگر از Pro و در مجموع ۷۶ کلاس از فضای نام ElementorPro ثبت شدند. هیچ شناسهٔ قبلی حذف نشد. nav-menu موجود بود. Menu جدید در این نسخه ثبت نشد، حتی با روشن بودن container و nested-elements. ستون wc شامل ابزارک‌های خود ووکامرس و کارمیلا نیز هست.

برای تکرار، از ریشهٔ پروژه برای h برابر theme و plugin به‌صورت جداگانه اجرا کنید.

```sh
node tools/wordpress-packaging/assemble-sku-zip.cjs --host "$h" --skus "sku_${h}_base,sku_commerce,sku_academy,sku_clinic_booking" --out "$h.zip"
```

روی سایت دورریختنی با همین نسخه‌ها، بسته‌ها را برای هر میزبان فعال کنید. ابتدا Free، سپس فایل ارسالی و سپس ووکامرس را با activate_plugin وردپرس فعال کنید. پس از هر تغییر در درخواست تازه در کانتینر php /tmp/inventory.php را اجرا کنید. برای هر شناسه در خانه‌های مثبت از پنل ابزارک همان ردیف را در صفحه آزمایشی درج، ذخیره و پس از بارگذاری دوباره در ویرایشگر و مرورگر مهمان از نظر تعداد، RTL، فوکوس، نبود اطلاعات خصوصی و رفتار داده خالی بررسی کنید. برای ابزارک‌های theme از سند متناسب در Theme Builder و برای wc از محصول و سبد ساختگی بدون تراکنش استفاده کنید. در خانه‌های منفی، ثبت نشدن و نبود خطای صفحهٔ ذخیره‌شده را کنترل کنید. ضوابط دامنه و فهرست منابع همین گزارش برقرار است. این ماتریس نتیجه کشف و ثبت است. آزمون رفتاری تک‌تک ۱۶۳ ردیف در گیت ۰۱۲ باز می‌ماند.

### ویرایش و بازگشت

در صفحهٔ آزمایشی ۵ با section و column، Heading و carmilla_identity و nav-menu سه‌سطحی و price-list قرار گرفتند. در هر سه میزبان با Playwright و Chrome روی ویجت فهرست قیمت کلیک شد، عنوان اولین ردیف از QA-Pro-Item به QA-Pro-Edited تغییر کرد و Publish فقط در سایت آزمایشی زده شد. هر سه بار save_builder با HTTP 200 و success=true برگشت. صفحهٔ مهمان هر سه بار متن جدید، هویت و منو را دقیقاً یک بار نشان داد. دادهٔ نمونه پس از هر اجرا به هش زیر برگشت.

`d1603b57cb9215a4a86b773ba579f76fd5efdab0297686cdfb804de705bcd528`

بدون Pro، عنوان و هویت باقی ماندند و منو و قیمت Pro نمایش داده نشدند. در حالت wc هر سه صفحه پاسخ ۲۰۰، عنوان و قیمت و هویت یکتا داشتند. [کنترل نقش‌ها](roles.txt) شامل پروفایل موفق مشترک و ۱۸ درخواست مهمان و مشترک برای ویرایش صفحه و دو سند قالب است. هیچ‌کدام تنظیمات ویرایشگر را نگرفتند. یک خطای frontend.min.js از Free حتی روی Twenty Twenty-Four بدون هر دو محصول کارمیلا و بدون Pro تکرار شد. در برخی کنترل‌های Free خطای wp-auth-check.min.js هم دیده شد. این آزمون سلامت کامل ویرایشگر یا بی‌خطر بودن کد ثالث را تضمین نمی‌کند.

در آغاز، آرشیوهای عمومی build-theme-zip و build-bridge-zip با همان صفحه بدنهٔ خالی داشتند. دادهٔ مبتنی بر container خاموش نیز در بستهٔ SKU محتوا نداشت. نتایج مثبت مربوط به بستهٔ SKU مستقل بالا و دادهٔ سازگار هستند. برای بازگشت، محیط ایزوله را متوقف کنید. نصب یا تغییر سایت واقعی انجام نشده است.
