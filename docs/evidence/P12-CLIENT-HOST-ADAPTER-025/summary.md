# پذیرش سمت میزبان

Codex، ۳۱ دسامبر ۲۰۲۶، 7c24177e، محیط [023](../P12-STOREFRONT-DESIGN-023/summary.md) با ZIP کامل Bridge به هش a4d145edc09a9af97a765c32aac467ae1b69ef8bec64c5f1c50637182f3af3c1. آزمون test-wp-kotlin-contract-051.php با ۲۰ قبولی. در ریشهٔ پروژه ./gradlew --offline :core:config:capabilities:jvmTest :composeApp:compileKotlinJvm :composeApp:compileKotlinJs با init محلی Android موفق شد. ۲۹۲ وظیفه، ۳۱ اجرا و ۲۶۱ به‌روز از جمله گزارش سه آزمون WordPressCanonicalContractTest بدون شکست.

در Docker مجزا siteurl و home برابر http://localhost و permalink برابر /%postname%/ بود. ابتدا Apache به دلیل .htaccess خالی ۴۰۴ داد. قواعد mod_rewrite_rules وردپرس را در همان کانتینر نوشتیم. test-rest-boundary-009.php باید داخل tests هستهٔ پوسته باشد. از /tmp ارجاعات نسبی آن شکست خورد. با مسیر درست، بدون فروشگاه، ۹ شکست از ۷۴ به دلیل ۴۰۳ FEATURE_DISABLED روی محصولات. پس از نصب WooCommerce 8.5.2 و ثبت claims آزمایشی فعال sku_theme_base و sku_plugin_base و sku_commerce و فعال‌کردن commerce.core و content.core در cb_manifest_features، همان آزمون با ۷۴ قبولی از ۷۴ تمام شد.

یک WC_Product_Simple منتشرشده به نام QA25 و regular_price برابر 450000 بسازید. در کانتینر یک محصول با شناسهٔ ۱۳ داشتیم. برای theme، plugin و both با MODE متناظر theme، plugin و co-install اجرا شد.

    docker exec "$CONTAINER" php /tmp/switch.php "$HOST"
    docker exec "$CONTAINER" php /tmp/manifest.php "$MODE" 13

هر سه خروجی HTTP PASS و کد صفر. هر دو درخواست به Apache رسیدند. شناسه، قیمت، موجودی و provider با انتظار تطابق داشتند. بازگشت با کنار گذاشتن محیط آزمایشی است.

[کلاینت‌های 016](../P12-QA-AUTO-016/summary.md) به این سایت متصل نیستند. در Android و PWA دارای مجوز فروشگاه با مبدأ HTTPS همین سه حالت، محصول و سبد، یک بار ثبت، خروج و پاک شدن کش خصوصی و خطای نسخه را باید آزمود. Spring منوط به P15 و iOS و Desktop به P16 و P17 هستند.
