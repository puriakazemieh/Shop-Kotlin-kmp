<div dir="rtl" align="right">

# P04-WORDPRESS-CODE-051 — سازگاری Manifest وردپرس با v1 کلاینت

۲۸ دسامبر ۲۰۲۶، Codex. مبنای سورس `0fd8f34f` با تغییرهای موجود `009` و `011B` در workspace. پیش‌نیاز `P04-FEATURE-CODE-050` در صف و کارت `DONE` بود. اولین کارت `READY` پس از بررسی، همین کارت بود.

## علت و اصلاح

کارت ۰۲۷ در هر سه حالت ۵۱ شناسه در پاسخ عمومی مشاهده کرد. ۴۰ شناسه به کاتالوگ v1 Kotlin تعلق نداشتند و کلاینت کل پاسخ را رد می‌کرد. در سازندهٔ پاسخ عمومی مشترک، `RestInfrastructure::get_manifest_payload()`، خروجی resolver به ۱۲ شناسهٔ تعریف‌شده در ADR-004 محدود شد. مقدار مؤثر `true` بازتاب داده می‌شود و شناسهٔ غایب یا مقدار غیربولی به‌صورت `false` منتشر می‌شود. کلیدهای داخلی و aliasها همچنان در resolver برای میزبان و کنترل دسترسی استفاده می‌شوند. ETag از همین پاسخ عمومی محاسبه می‌شود.

GitNexus روی checkout ‏`Shop-Kotlin-kmp` و ایندکس `0fd8f34`، یک فراخوان مستقیم `get_manifest_response` و ریسک `LOW` برای تابع ویرایش‌شده گزارش کرد. ثبت REST وردپرس و واگذاری مسیر Bridge به پاسخ مشترک در سورس و ماتریس HTTP بررسی شد. تغییر در فایل مشترک REST به هیچ‌یک از محل‌های استثنای تصویب‌شدهٔ Plugin Check مربوط نبود.

## شواهد

- آزمون دقیق PHP پیش از تغییر با exit ‏`1`، شناسه‌های داخلی و نوع غیربولی را بازتولید کرد. همان آزمون و lint هر دو فایل PHP بعد از تغییر exit ‏`0` داشتند. [قبل](wire-before.log) · [بعد](wire-after.log)
- Gradle ساخت `assembleWordpressDebug` را با exit ‏`0` تکمیل کرد. گزارش‌های XML شامل ۶۲ آزمون capabilities و ۲۵ آزمون Compose، بدون شکست، خطا یا skip بودند. [گزارش Gradle، JVM و اثرانگشت APK](build-verification.log)
- PWA کارمیلا با Chrome و همان SHA-256 آزمون ناموفق کارت ۰۲۷، به WordPress ‏`6.4.3`، PHP ‏`8.1.27` و WooCommerce ‏`8.9.3` وصل شد. هر شش بررسی PWA پاس شدند. پنل در Chrome با فرم واقعی `wp-admin` خاموش و روشن شد. Service Worker در این اجرای مقایسهٔ پاسخ wire غیرفعال بود. [ماتریس PWA](pwa-matrix.json) · [لینک در حالت روشن](pwa-co-install-on.png) · [مسدودشدن لینک در حالت خاموش](pwa-co-install-off.png)
- APK واقعی WordPress Debug با شناسهٔ آزمایشی `com.kazemieh.shop.qa051` روی شبیه‌ساز اختصاصی Android API 35 نصب شد. شش بررسی Android پاس شد. در هر حالت، بعد از خاموش یا روشن‌کردن در پنل، اپ با force-stop و launch از نو شروع شد. خود APK مانیفست `200` دریافت کرد. هنگام روشن‌بودن، چهار آیکون ناوبری و پاسخ `200` کاتالوگ دیده شد. هنگام خاموشی، سه آیکون ناوبری و صفر درخواست فروشگاهی در لاگ Apache ثبت شد. پیام fallback در هیچ حالت ظاهر نشد. در اجرای اولیه، دیالوگ System UI و شمارش برچسب متنیِ گزینه‌های بدون متن، آزمون UI را مختل کردند. اجرای نهایی پس از رفع مانع در شبیه‌ساز، تعداد خود آیکون‌های ناوبری را بررسی کرد. [ماتریس Android](android-matrix.json) · [روشن](android-co-install-on.png) · [خاموش](android-co-install-off.png)

| میزبان | Manifest روشن و خاموش | کاتالوگ و منوی PWA در روشن | PWA در خاموش |
| --- | --- | --- | --- |
| Theme-only | هر دو `200`، ۱۲ flag، ETag تغییر کرد | محصول `200`، چهار گزینه | محصول در فراخوان مستقیم API ‏`403 FEATURE_DISABLED`، سه گزینه، دیپ‌لینک با صفر درخواست محصول |
| Plugin-only با Twenty Twenty-Four | هر دو `200`، ۱۲ flag، ETag تغییر کرد | همان | همان |
| Co-install | هر دو `200`، ۱۲ flag، ETag تغییر کرد | همان | همان |

خواندن سبد بدون نشست در حالت روشن در هر سه میزبان `401` داد. آزمون‌های JVM قرارداد WordPress، mismatch اوریجین، tenant، mode و Manifest را نیز پوشش می‌دهند.

وضعیت کارت `AWAITING_MANUAL_QA` است. رفع ناسازگاری Manifest و ماتریس روشن/خاموش با بیلد واقعی تأیید شد. برای پذیرش کامل کارت، در هر دو کلاینت و هر سه حالت با حساب مشتری آزمایشی وارد شوید، یک محصول را یک‌بار به سبد اضافه کنید و تأیید کنید یک درخواست نوشتن و یک افزایش تعداد ثبت شده است. سپس خروج و جابه‌جایی به tenant دیگر را اجرا کنید. سبد و دادهٔ خصوصی نشست قبلی نباید بازیابی شوند و درخواست جدید باید با حساب و origin صحیح اجرا شود. این مسیر احرازشده در ماتریس حاضر اجرا نشد.

## بازتولید

از ریشهٔ مخزن، بیلد PWA و ZIP ووکامرس را طبق [شواهد کارت ۰۲۷](../P03-QA-MANUAL-027/live-client-qa-20261228.md) آماده کنید. با Chrome، Docker و وابستگی‌های نصب‌شدهٔ `package.json` اجرا کنید.

```powershell
docker run --rm --pull never --network none --mount "type=bind,source=$PWD,target=/app,readonly" -w /app php:8.1-cli php wordpress/packages/carmilla-core/tests/test-client-manifest-v1-wire.php
node docs/evidence/P04-WORDPRESS-CODE-051/verify-live-clients.cjs emulator-5570 --pwa-only
$qaRoot = '.artifacts/P04-WORDPRESS-CODE-051'
./gradlew.bat --offline --console=plain --max-workers=2 '-PcarmillaApiBase=http://10.0.2.2:8080/wp-json/carmilla/v1/' '-PcarmillaApplicationId=com.kazemieh.shop.qa051' :androidApp:assembleWordpressDebug :core:config:capabilities:jvmTest :composeApp:jvmTest
Copy-Item androidApp/build/outputs/apk/wordpress/debug/androidApp-wordpress-debug.apk "$qaRoot/qa051-wordpress-debug.apk"
node docs/evidence/P04-WORDPRESS-CODE-051/verify-live-clients.cjs emulator-5570 --android-only
```

آزمون Android یک شبیه‌ساز اختصاصی و پورت آزاد `127.0.0.1:8080` می‌خواهد. انتقال فایل‌های آزمون از آرشیو محلی به کانتینر انجام می‌شود. در تلاش اولیه، کپی فایل از bind mount به سقف زمانی رسید. کانتینرها و دیتابیس‌ها مصنوعی و یک‌بارمصرف هستند. برای بازگشت، تغییر محدود سازندهٔ پاسخ و آزمون مربوط را برگردانید. هر دو میزبان از همان سورس هسته بسته‌بندی می‌شوند.

</div>
