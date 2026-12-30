<div dir="rtl">

# شواهد اجرای ممیزی فازهای ۰۰ تا ۱۰

۲۸ دسامبر ۲۰۲۶ · Windows، Java 17.0.17، Node 24.16.0، Docker Desktop 29.2.1

## فرامین و نتیجه

| محیط و فرمان | خروجی قابل مشاهده |
|---|---|
| KMP: `./gradlew.bat :composeApp:compileKotlinJs :composeApp:compileKotlinJvm` | `exit 0`. JVM کامپایل شد و JS از cache همان ورودی‌های Gradle بازگشت. |
| Spring: `./gradlew.bat test --console=plain --tests '*ZarinPalServiceTest' --tests '*UserEntityDefaultsTest' --tests '*RefreshLogoutOrderingCharacterizationTest' --tests '*WebSessionCookieFactoryTest'` | `exit 0`. در چهار suite، ۵ تست اجرا و هر ۵ مورد پاس شدند. اجرای نخست `test` فقط خروجی up-to-date داشت. اجرای دوبارهٔ کامل با `cleanTest test` ابتدا به خطاهای شبکهٔ Docker Hub خورد و مدت طولانی روی دریافت `postgres:15-alpine` ماند. پس از تلاش دوم برای pull، این اجرا متوقف و suite غیروابسته به DB اجرا شد. اجرای کامل پیشین در [ممیزی P00 تا P05](../P00-P05-STATUS-AUDIT-20261228/summary.md) ثبت شده است. |
| `node tools/architecture/verify_feature_inversion.cjs` و `node tools/navigation/verify_navigation_graphs.cjs` | `exit 0` برای هر دو. به‌ترتیب ۴/۴ و ۴/۴ کنترل. |
| `node tools/wordpress-packaging/test-sku-packager.cjs` | ۱۴ پاس، ۰ شکست. آزمون محلی packager، schema مانیفست بسته و سقف SKU. |
| `node tools/wordpress-packaging/assemble-sku-zip.cjs --verify-matrix` | `exit 0`. ۱۶ ترکیب Builder برای هر میزبان Theme و Bridge. |
| `node tools/code-quality/test_plugin_check_baseline.cjs` | `exit 0`. همهٔ ۱۹ سناریوی کنترل baseline پاس شدند. اجرای اسکن جدید Plugin Check روی ZIP در دامنهٔ این آزمون نبود. |
| `node tools/ci/verify_release_workflow.cjs` | ۶/۶. تولید آزمایشی CycloneDX/SPDX و SHA256 برای سه فایل و رد مسیر خروجی خالی پاس شدند. |
| PHP 7.4 CLI با Docker، فقط فایل‌های PHP تحت Git در Theme، Bridge و Shared Core و mount خواندنی | ۴۴۱ فایل پاس، ۱ شکست و `exit 1`. فقط `smoke-message-secret-key.php:18` در پوشهٔ tests از syntax PHP 8 استفاده می‌کند. |
| PHP 8.1 CLI با Docker بدون شبکه | `smoke-security.php`، `smoke-manifest-security.php`، `smoke-web-request-policy.php` ‏۹۷/۹۷، `test-client-manifest-v1-wire.php` و `test-theme-host-kernel-005.php` ‏۵۳/۵۳ پاس. تست‌های وابسته به WP با PHP CLI تنها اجرا نمی‌شوند و در دور جدا روی وردپرس بالا آمدند. |
| PWA: `npm run test:e2e:prepare-pwa` | `generatePwaFiles` موفق. نخستین اجرای پیش‌فرض Playwright مرورگر bundled را نداشت. اجرای بعد با Edge نصب‌شده انجام شد. |
| PWA: `E2E_BROWSER_CHANNEL=msedge` و `npx playwright test --config=playwright.config.cjs --project=fake-desktop --project=fake-mobile --workers=2` | `exit 1`، ۱۸ پاس و ۱۰ شکست. این محیط مرورگر واقعی با backend آزمایشی است. |
| `tar -tf .artifacts/P03-MANIFEST-CODE-029B/packed-theme.zip` | پنج فایل Vazirmatn، دو readme و screenshot دیده شدند. بررسی readme و فهرست ZIP متن انتساب/مجوز فونت را پیدا نکرد. |
| `git tag --list '*1.0.0*' '*0.9.0*'` و `git ls-remote --tags origin 'refs/tags/v1.0.0' 'refs/tags/v1.0.0^{}' 'refs/tags/*0.9.0*'` | پرس‌وجوی remote با `exit 0` و بدون ref منطبق. فیلتر local هم بدون ref بود. |
| اسناد و صف | بررسی برنامه‌ای ۵۴۰ ردیف اصلی، انطباق ۴۰ کارت تصحیح‌شده با صف و Master، و شمارش ۲۲۳ سناریوی نام‌دار در راهنما. [نمایه](queue-inventory.csv) |
| GitNexus روی KMP | اجرای دوبارهٔ `analyze --index-only` با `exit 0` و commit `4a2cd2d` پایان یافت. `status` به‌دلیل تغییرات هم‌زمان فایل‌های مستندات همچنان `stale` نشان داد. افزونهٔ FTS روی Windows با error 126 لود نشد. جست‌وجوی مفهومی خروجی نداشت و `context SchemaRunner` ارجاع‌های KernelArbitrator و LifecycleManager را پیدا کرد. نتیجهٔ مسیرها با سورس و اجرای Docker تأیید شد. |

برای Playwright در PowerShell ابتدا `$env:E2E_BROWSER_CHANNEL = 'msedge'` را تنظیم کنید. چهار شکست manifest در اتصال `server.url` به href نسبی با `Invalid URL` رخ دادند. چهار شکست Push پیام `window.requestPushPermission is not a function` داشتند. دو شکست Performance Budget صفر هشدار از دو هشدار مورد انتظار داشتند. در دو اجرای update، تست پیغام `No hook to trigger SW update prompt` چاپ کرد و سبز شد. بنابراین ۱۸ پاس مشاهده‌شده شامل دو سناریوی دارای placeholder است. JSONL محلی زیر `test-results/e2e/results.jsonl` است و ردیف‌های پاس با عنوان `FIXTURE_PASS_NOT_PRODUCTION` ثبت شدند.

## WordPress در Docker جداگانه

از [fixture WordPress](../P03-MANIFEST-CODE-029B/verify-live.cjs) و سه ZIP محلی استفاده شد. نسخه‌ها WordPress 6.4.3، PHP 8.1.27، WooCommerce 8.9.3 و MariaDB 10.6.28 بودند. ZIPها آزمایشی‌اند. DB و فایل‌ها موقت بودند و دسترسی بیرونی WordPress مسدود بود.

| ZIP | SHA256 |
|---|---|
| `packed-theme.zip` | `48b706769607108497b348cf605b42beb249cabbec90451a0a7b86c2f5923b17` |
| `packed-bridge.zip` | `59527ceeca2ac6b15bb60bd16b2d063e072b8b0d82cf2a723a315cd4f52a9569` |
| `woocommerce.8.9.3.zip` | `d95cd3f308f3428883c9040c310ecb983c50e93c6298f4225fe400849ddc80ac` |

1. fixture را بالا بیاورید و به‌ترتیب Theme همراه Woo، Bridge همراه Woo و هر دو Carmilla همراه Woo را فعال کنید. در هر حالت `GET /wp-json/carmilla/v1/client-manifest` و `POST /wp-json/carmilla/v1/telemetry/events` با `{"name":"catalog_viewed","client":"pwa","tenantId":"fixture-wp-029b","consent":true}` را اجرا کنید. Manifest هر سه بار `200` داد. telemetry به‌ترتیب `404/202/202` بود. کلاس queue و کلاس Migration در Plugin-only و co-install حاضر بودند.
2. از DB همین fixture مقدار `carmilla_schema_version`، `SHOW COLUMNS FROM wp_carmilla_seed_objects` و `SHOW INDEX FROM wp_carmilla_seed_objects` را بخوانید. هیچ ستون `created_at` و هیچ کلید یکتای ترکیبی وجود نداشت. فایل بسته‌شدهٔ `SchemaRunner.php` و `Export_Overlay_Command.php` با hash سورس فعلی تطبیق داده شدند.
3. فایل‌های تست را در مسیر متناظرِ ZIP نصب‌شده در محیط موقت قرار دهید و با PHP همان کانتینر اجرا کنید. `test-migrator-two-pass-018.php` و `test-migrator-delta-rewrite-019.php` هرکدام ۸/۸ پاس شدند. `test-seed-importer-002.php`، `test-seed-dry-run-004.php`، `test-seed-resume-006.php` و `test-seed-rollback-007.php` به‌ترتیب ۱۰/۱۰، ۷/۷، ۱۰/۱۰ و ۱۰/۱۰ پاس شدند. `test-migration-denylist-022.php` پس از رسیدن به Overlay با `Unknown column 's.created_at' in 'WHERE'` شکست خورد. در اجرای مجدد، `test-message-queue-011.php` ۵/۵ و `test-payment-regression-matrix-021.php` ۴۵/۴۵ پاس شدند.
4. در co-install، با `CB_Message_Queue::queue_email()` یک گیرنده و متن کاملاً مصنوعی صف کنید. با شناسهٔ action از جدول `actionscheduler_actions` مقدار `args` را بخوانید. نتیجه برای وجود هر دو مقدار `true` بود. این مشاهده و تست dedupe از مسیر PHP/DB هستند. دریافت خارجی SMS/SMTP یا پرداخت واقعی اجرا نشد.

## جداسازی cache و تعیین پروفایل در مرورگر

Edge را با Playwright، یک origin محلی و یک context موقت باز کنید. در صفحه‌ای بیرون از scope worker، یک cache به نام `carmilla-cache-audit-neighbor-v1` با محتوای ساختگی ایجاد کنید. worker تولیدشده در `composeApp/build/generated/pwa/sw-wp.js` را زیر `/app/sw-wp.js` سرو و در scope `/app/` register کنید. پس از رسیدن worker به `activated`، دوباره `caches.keys()` را بخوانید. کلید cache سایت دیگر قبل از فعال‌سازی حاضر و پس از آن حذف شده بود. آزمون، جداسازی Cache Storage زیر یک origin را می‌سنجد.

برای پروفایل، صفحهٔ fixture مرجع Playwright را یک بار با URL بدون query و یک بار با `?api=spring` باز کنید و href عنصر `#pwa-manifest` را بخوانید. به‌ترتیب `./manifest-wp.json` و `./manifest-spring.json` دیده شدند. این آزمون روی bootstrap مرورگری فعلی انجام شد. [harness](../../../tests/e2e/pwa-test-server.cjs) · [bootstrap](../../../composeApp/src/jsMain/resources/pwa-bootstrap.js)

## مغایرت‌هایی که سابقه و دامنهٔ پذیرش متفاوت دارند

یازده ردیف تاریخی در صف `DONE` و در Master بدون تیک‌اند. P04 کارت‌های `040/019` شواهد محدود کد و بستهٔ سابق دارند. P08 کارت‌های `016/017` برای RC قبلی و استثنای دسترس‌پذیری مصوب ثبت شده‌اند. P09 کارت‌های `005/010/011/013/014/015/016` آزمون‌ها یا تصمیم‌های قبلی مدل تک‌نفره را مستند می‌کنند. تیک Master برای ادعای وسیع‌تر نامزد جاری بنا بر شواهد ثبت‌نشده اضافه نشد. [بررسی مجوز](../P04-ENTITLEMENT-CODE-040/summary.md) · [بسته‌بندی](../P04-CI-CODE-019/summary.md) · [دسترس‌پذیری ثبت‌شده](../P08-QA-MANUAL-017/summary.md) · [تصمیم P09](../P09-QA-GATE-018/summary.md)

</div>
