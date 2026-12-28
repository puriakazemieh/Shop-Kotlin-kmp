<div dir="rtl" align="right">

# پذیرش مهاجرت خودکار Bridge

۲۸ دسامبر ۲۰۲۶، آزمون‌گر Codex، شاخهٔ `feature` و کامیت مبنا `fb2da349`. کارت پس از تأیید `P03-MIGRATION-DATA-018` به `READY` رفت و پس از دو اجرای کامل روی وردپرس واقعی به `DONE` رسید.

## تغییر و نتیجه

Bridge مهاجرت موجود را پس از بارگذاری کلاس‌ها و پیش از اعمال قابلیت‌ها در `init` اجرا می‌کند. اگر نوشتن گزینه موفق گزارش نشود، مهاجرت cache گزینه را تازه می‌کند. اگر گزینه هنوز ذخیره نشده باشد، marker ثبت نمی‌شود تا بارگذاری بعدی دوباره تلاش کند. اگر درخواست هم‌زمان تنظیمات را ثبت کرده باشد، همان دادهٔ ذخیره‌شده در پاسخ جاری استفاده می‌شود.

| سناریو | نتیجه |
| --- | --- |
| baseline پیش از تغییر | فعال‌سازی واقعی افزونه و پاسخ HTTP ‏`200` انجام شد. پس از آن marker صفر و گزینهٔ canonical خالی بود. فراخوانی مستقیم مهاجرت در fixture کنترل هر دو را ثبت کرد. |
| فعال‌سازی Bridge روی Twenty Twenty-Four | دو درخواست اولیهٔ HTTP هم‌زمان هر دو `200` و `commerce.core=false` برگرداندند. MariaDB هر دو مقدار قدیمی، از جمله shop خاموش، را در `cb_manifest_features` و marker نسخهٔ ۱ ثبت کرد. درخواست بعدی همان داده را خواند. |
| شکست موقت نوشتن | fixture یک بار نوشتن گزینه را با فیلتر WordPress متوقف کرد. marker صفر و canonical خالی ماند. با برداشتن فیلتر، همان افزونه در درخواست‌های بعدی خودکار مهاجرت کرد. |
| حفاظت از canonical موجود | گزینهٔ canonical از قبل موجود با مقدارهای متفاوت از Theme Mod، پس از بارگذاری عادی Bridge عیناً حفظ شد و marker نسخهٔ ۱ ثبت شد. |
| ارتقای افزونهٔ فعال در co-install | ابتدا Bridge با فایل bootstrap مبنا، Manifest را با marker صفر ارائه کرد. با جایگزینی فایل اصلاح‌شده در نصب فعال، درخواست بعدی HTTP ‏`200` داد و گزینهٔ canonical و marker ثبت شدند. زمان ثبت فعال‌سازی تغییر نکرد و تکرار HTTP بی‌اثر بود. کنترل Theme-only پیش از فعال شدن Bridge، REST ‏`200` داد و marker را ننوشت. |

[خط مبنا با exit 1](baseline-wordpress.json) · [اجرای نهایی با exit 0](live-wordpress.json) · [تکرار مستقل با exit 0](live-wordpress-repeat.json)

آزمون روی بسته‌های ZIP واقعی در WordPress ‏`6.4.3` با PHP ‏`8.1.27`، WooCommerce ‏`8.9.3` و MariaDB ‏`10.6.28` اجرا شد. خواندن نتیجهٔ دیتابیس با `SHORTINIT` انجام شد تا خود مشاهده افزونه یا migration را اجرا نکند. برای تعویض فایل در سناریوی ارتقا، PHP OPcache فقط در کانتینر آزمون غیرفعال شد. داده‌ها مصنوعی بودند و کانتینرهای همان آزمون پس از اجرا پاک شدند.

در دادهٔ آزمایشی، `content.blog=false` در canonical حفظ شد و HTTP همچنان `true` گزارش کرد. resolver مشترک مقدار alias را از `content.core` می‌گیرد. شواهد HTTP تغییر مؤثر این کارت از `commerce.core` استفاده می‌کنند و رفتار alias در این کارت تغییر نکرد. [نگاشت resolver](../../../wordpress/packages/carmilla-core/inc/Catalog/CapabilityResolver.php#L340)

## بازتولید

از ریشهٔ مخزن اجرا کنید. ZIP ووکامرس همان فایل مصنوعی مورد استفاده در آزمون گیت است و بسته‌های Bridge و Theme با فرمان‌های بسته‌بندی مخزن ساخته می‌شوند.

```powershell
$qa = '.artifacts/P03-MIGRATION-CODE-028'
node docs/evidence/P03-MANIFEST-GATE-022/verify-wordpress-migration.cjs
wsl -d Ubuntu --cd /mnt/d/Android/AndroidStudioProjects/kmp-shop bash -ec 'bash wordpress/build-bridge-zip.sh /mnt/d/Android/AndroidStudioProjects/kmp-shop/.artifacts/P03-MIGRATION-CODE-028/packed-bridge.zip; bash wordpress/build-theme-zip.sh /mnt/d/Android/AndroidStudioProjects/kmp-shop/.artifacts/P03-MIGRATION-CODE-028/packed-theme.zip'
node --check docs/evidence/P03-MIGRATION-CODE-028/verify-live.cjs
node docs/evidence/P03-MIGRATION-CODE-028/verify-live.cjs $qa .artifacts/P03-QA-MANUAL-027/woocommerce.8.9.3.zip
docker run --pull never --rm --network none -v "${PWD}:/app:ro" -w /app php:8.1-cli sh -ec 'php -l wordpress/carmilla-bridge/includes/class-cb-standalone-boot.php; php -l wordpress/carmilla-bridge/includes/class-cb-legacy-migration.php; php wordpress/carmilla-bridge/tests/smoke-legacy-migration.php; php wordpress/carmilla-bridge/tests/smoke-manifest-security.php'
```

آزمون baseline را روی مبنا اجرا کنید. اسکریپت آزمون اثر انگشت بسته را در خروجی JSON ثبت می‌کند. SHA-256 بستهٔ Bridge آزموده‌شده `9926e45410d85a92b55792665e75087f84749698d85b8b5966d31f8a92a5f4e3` است.

PHP lint هر دو فایل، smoke مهاجرت ۴/۴ و smoke کنترل دسترسی ۵/۵ پاس شدند. Plugin Check نسخهٔ `2.1.0` روی ZIP واقعی در WordPress ‏`6.4.3` و مقایسه با خط مبنای CI با exit ‏`0` تمام شد. دو استثنای ثابت‌های سازگاری Bridge بررسی شدند و در گزارش نهایی هر دو با سیاست موجود تطبیق داشتند. [PHP](php-checks.txt) · [Plugin Check](plugin-check-baseline.txt) · [تصمیم مصوب](../P02-T05-FOLLOWUP-WP-COMPAT-I18N-APPROVED-12-20261227/decision.md)

GitNexus برای کلاس bootstrap و ورود افزونه، ریسک `UNKNOWN` گزارش کرد و متدها را به‌طور کامل تفکیک نکرد. اتصال واقعی `plugins_loaded`، فراخوانی `load_dependencies` و ثبت `resolve_features` روی `init` در سورس و با HTTP واقعی تطبیق داده شدند.

برای بازگشت کد، patch همین کارت را برگردانید. انتقال گزینه داده‌های مبدأ را حذف نمی‌کند و نیازی به برگشت دیتابیس برای بازگرداندن کد ندارد. دادهٔ محیط‌های موجود در این آزمون دست‌کاری نشد. وضعیت آخرین ارزیابی گیت `FAIL` باقی است و کارت امضا `P03-MANIFEST-CODE-029` در `TODO` است.

</div>
