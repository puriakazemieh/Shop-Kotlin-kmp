# کاتالوگ و پیوند دوره

Codex، ۳۱ دسامبر ۲۰۲۶، 07a4d20b، [محیط 025](../P12-CLIENT-HOST-ADAPTER-025/summary.md) با مجوز و تنظیمات [آموزش](../P13-LMS-ADR-002/summary.md). فایل‌های نصب از bash wordpress/build-theme-zip.sh و bash wordpress/build-bridge-zip.sh باز شدند. هش‌ها به ترتیب زیرند.

    9c70f8e69420b00f1dd9d5d875c1492a1fc65ee418d49e2f7f15fe46a0316cc7  theme.zip
    86dea7a16d961f000274aff7c62ac936b707ae793743e1098eea8717278851fc  bridge.zip

صفحهٔ آزمایش با شناسه ۳۰۱ می‌داد. با permalink، لینک مستقیم در پوسته ۵۰۰ داد چون تابع قدیمی درس در بسته وجود نداشت. قالب اکنون از DTO مشترک با وضعیت پیشرفت و پنهان‌سازی URL استفاده می‌کند. پس از خاموشی، rewrite قدیمی خانه را با ۲۰۰ نشان می‌داد و در نصب مشترک ثبت دوم افزونه هنوز دوره را نمایش می‌داد. هر دو مسیر ثبت افزونه و مسیر پوسته به کنترل مؤثر مجوز و دو قابلیت متصل شدند. فیلتر REST و وضعیت Elementor نیز همین کنترل را مصرف می‌کنند.

فایل http.php را به /tmp منتقل کنید. برای theme، plugin و both با خانه و سایت و مجوز روی http://localhost و permalink فعال در کانتینر اجرا شد.

    php /tmp/switch.php "$MODE"
    php /tmp/http.php

خروجی صفر. ۴۸ درخواست واقعی به Apache برای دو API فهرست و جزئیات، صفحهٔ shortcode و پیوند مستقیم در سه نصب و چهار وضعیت. حالت مجاز عنوان را نشان داد. حالت خاموش، فاقد SKU و بدون claims به‌ترتیب برای APIها ۴۰۳، صفحهٔ عمومی بدون عنوان و پیوند مستقیم ۴۰۴ دادند. URL درس قفل‌شده در هیچ پاسخ نبود.

- تست‌های 027 و 027a و 027b با فعال‌سازی صریح academy.courses در کنار academy.core در مجموع ۱۱۱ قبولی داشتند.
- test-plugin-host-standalone-007.php ابتدا ۶ شکست بابت نبود Storefront و اختلاف پورت داشت. پس از نصب Storefront 4.6.2 و تغییر سایت به localhost:8080، چهار شکست بابت ناهماهنگی مجوز رخ داد. با تطبیق site_url مجوز آزمایش، ۵۳ قبولی از ۵۳. نشانی‌های آزمایش به تنظیم قبلی برگشتند.
- ./gradlew --offline :core:data:jvmTest --tests '*AcademyOperationalGuardTest' :composeApp:compileKotlinJvm با init محلی موفق و هر پنج تست بدون پرش. transport آزمایشی بود.
- [تصمیم Plugin Check](../P02-T05-FOLLOWUP-WP-COMPAT-I18N-APPROVED-12-20261227/decision.md) بازبینی شد. ثابت‌های سازگاری خط ۱۱۳ و ۱۱۶ تغییر نکردند. اسکن کامل انتشار در این بررسی اجرا نشده است.

آزمون مرورگر Elementor و مسیر کلاینت ساخته‌شده با SKU آموزش و میزبان HTTPS باز است. عنوان، لینک، قفل درس، عدم نمایش در ویجت و رفتار خاموشی را در همان سه نصب بررسی کنید. بازگشت با بسته‌های هماهنگ و غیرفعال نگه داشتن مسیر آموزش تا اصلاح انجام شود.

[بازآزمون فاز ۱۳ در ۱ ژانویهٔ ۲۰۲۷](../P13-QA-MANUAL-022/recheck-20270101/summary.md).

## پذیرش فهرست و جزئیات از کلاینت واقعی · ۱ ژانویهٔ ۲۰۲۷

Codex، مبنا `1e864a00`. در [محیط محلی WordPress/HTTPS همین بازبینی](../P13-LMS-CODE-009/summary.md) فایل واقعی Compose/JS با SKU آموزشی و مانیفست tenant آزمایشی اجرا شد. قبل از تغییر، WordPress برای `academy.core` و `content.blog` هر دو true می‌داد، ولی پروفایل کلاینت فهرست دوره‌ها را نشان نمی‌داد. علت، اشتراک محدودیت مانیفست آنلاین با fallback آفلاین چهارقابلیتی بود.

تغییر مجوز به coordinator محدود شد. نماد جایگزینِ دورهٔ بدون تصویر در فهرست و جزئیات با آیکون کتاب موجود سیستم طراحی ارائه می‌شود. قابلیت آموزش فقط از مانیفست معتبر یا cache معتبر و بعد از اعمال سقف قابلیت‌های کامپایل‌شده و وابستگی محتوا در دسترس است. fallback خالص محلی آموزش را روشن نمی‌کند. سایر پرچم‌ها همان محدودیت قبلی را دارند. GitNexus وابستگی سازندهٔ coordinator را UNKNOWN اعلام کرد و کاربردهای آن در تزریق App و تست‌ها با جست‌وجوی سورس بررسی شدند.

- `:core:config:capabilities:jvmTest :composeApp:compileKotlinJvm :composeApp:compileKotlinJs` با خروجی صفر. XML آزمون قابلیت‌ها ۶۸ قبول، صفر شکست و صفر پرش. موارد مجاز، فاقد قابلیت کامپایل‌شده، خاموش و قطع مانیفست در تست رگرسیون پوشش داده شده‌اند.
- در کپی آزمایشی با یک BuildSpec برای `academy`، پلتفرم WEB و backend WORDPRESS با مبدأ `https://localhost:18443`، کد Kotlin/JS و executable توسعه کامپایل شدند. پیوند executable پس از غیرفعال کردن پیوند افزایشی معیوب تکمیل شد. کار Gradle مربوط به اجرای webpack، Node 24.9.0 مدیریت‌شده را در cache نیافت. همان webpack config تولیدشده با Node محلی و webpack 5.101.3 خروجی صفر داد. هش `composeApp.js` برابر `e0aa464812338a4e01bccffea387b38e6dc8e11b95ee9b52e336d694c1e69cbb` و هش `app-config-wp.json` برابر `ae33f1a482c1d4d89d686374216f5e55d8d108dee0299322ebae546ed09b7899` است. فایل‌های بستهٔ آزمایشی و پیکربندی tenant وارد سورس نشدند.
- برای بازتولید، کاتالوگ کپی موقت را به کلید آموزش با `academy.core` و `content.blog` محدود کنید. در WordPress آزمایشی `cb_manifest_tenant_id` را با BuildSpec یکی کنید، یک دورهٔ عمومی با عنوان `Catalog QA Course` و slug برابر `catalog-qa-course` بسازید و فایل‌های processed resources، bundle و wasm تولیدشده را در `/qa-client/` سرو کنید. [اسکریپت ماتریس](https-catalog.cjs) از پروفایل مرورگر واقعی استفاده می‌کند. متغیر `QA_SPKI` برابر SHA-256 base64 کلید عمومی گواهی آزمایش است. دستور از ریشه `node docs/evidence/P13-LMS-CODE-006/https-catalog.cjs "$CONTAINER" "$OUTPUT"` است. برای برگشت، diff coordinator را برگردانید و artifact همان SKU را دوباره بسازید.
- [نتیجهٔ نهایی ۹ حالت](https-catalog-results.txt) شامل Theme-only، Plugin-only با Twenty Twenty-Four و هم‌نصب است. در هر حالت مجاز، فهرست و جزئیات از UI واقعی درخواست HTTP 200 داشتند. URL مستقیم وردپرس هم عنوان دوره را نشان داد. در حالت خاموش و فاقد مجوز، کلاینت درخواست فهرست نفرستاد و API و URL مستقیم به‌ترتیب 403 و 404 دادند. [جزئیات دوره و آیکون جایگزین](https-course-detail.png) و [نمای فاقد مجوز](https-course-no-license.png). پیش از این دور، [ویجت و مسیر‌های غیرمجاز](../P13-QA-MANUAL-022/recheck-20270101/summary.md) روی وردپرس واقعی بررسی شده بودند.
