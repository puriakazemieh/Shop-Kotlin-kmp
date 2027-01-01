# تولید وب و آزمون مرورگر

۳۰ دسامبر ۲۰۲۶، پایه 0ba27965، macOS arm64، Node 26.5.1، Gradle 8.14.3. پس از [آماده‌سازی Maven](../AUDIT-WEB-ANDROIDX/summary.md) و تولید rootPackageJson، npm در build/js با دستور زیر ۵۹۶ بسته نصب کرد. اجرای نهایی Gradle بدون حذف هیچ تسکی، شامل kotlinNpmInstall و kotlinStorePackageLock و jsBrowserProductionWebpack، در ۱۵ دقیقه و ۴۳ ثانیه موفق شد. ۳۹۴ کار، ۶۴ اجرا، ۳۳۰ به‌روز. خروجی در composeApp/build/dist/js/productionExecutable و هش SHA-256 فایل composeApp.js برابر ea793bec007b44579286d11fa70a0885c127af051cd7f258d6b4efe757ced951 بود.

```sh
(cd build/js && npm install --ignore-scripts --no-audit --no-fund --prefer-offline --fetch-retries=2)
NODE_OPTIONS=--max-old-space-size=6144 ./gradlew --no-daemon --offline -I "$init" -Pkotlin.js.yarn=false :composeApp:jsBrowserDistribution --max-workers=2 --console=plain
python3 -m http.server 18771 --bind 127.0.0.1 --directory composeApp/build/dist/js/productionExecutable
# در ترمینال دوم پس از آماده شدن سرور
CHROME_CHANNEL=chrome node docs/evidence/AUDIT-WEB-DIST/smoke.cjs
```

اتصال اولیه پیش از آماده شدن سرور timeout شد. پس از بررسی HTTP، Chrome 159.0.8154.113 با رندر نرم‌افزاری محلی برای WebGL، صفحه و canvas را نمایش داد. صفحه اصلی، JS، offline.html، icon-192.png، app-config-wp.json و sw-wp.js پاسخ ۲۰۰ دادند. پارامترهای status و paid حذف شدند و utm_source ماند. با تنظیم پیش‌فرض headless، getParameter خطا داشت. گزینهٔ رندر نرم‌افزاری فقط برای این تست محلی است.

دو یافتهٔ جدا از بیلد وجود دارد. تصاویر ۱۹۲ و ۵۱۲ هر دو ۱×۱ هستند و آزمون اندازهٔ P08-PWA-CODE-004 باید باز شود. در نبود backend پیکربندی، حالت امن دیده شد و لینک سفارش‌های مدیریت مهمان به خانه رفت. این نتیجه پذیرش P08-QA-AUTO-015F یا انتشار نیست. در اجرای تولیدی Kotlin هشدار بازنویسی مسیر source map، و در حالت آفلاین هشدارهای پلتفرم‌های غیر JS وجود داشت. بازگشت با کنار گذاشتن پوشهٔ خروجی محلی امکان‌پذیر است. هیچ استقراری انجام نشد.

## بازآزمایی خروجی تولیدی · ۲۰۲۷/۰۱/۰۱

Codex، macOS 26.6 arm64، سورس کلاینت ef4b7a4c، Gradle 8.14.3 و Node 26.5.1. Gradle در حالت آفلاین، Node پین‌شدهٔ 24.9.0 را در کش نداشت. اجرای محلی با Yarn هم به بسته‌های JS موجود در کش نرسید. اجرای نهایی از روش npm و Node نصب‌شدهٔ مستند بالا، آینهٔ محلی AndroidX و بررسی strict وابستگی‌ها استفاده کرد. init موقت وب فقط دانلود Node را غیرفعال و `node` موجود در PATH را معرفی کرد. تنظیمات ساخت پروژه تغییر نکردند.

```sh
NODE_OPTIONS=--max-old-space-size=6144 npm_config_offline=true npm_config_ignore_scripts=true ./gradlew --offline --max-workers=2 -I "$ANDROID_INIT" -I "$WEB_INIT" -Dcarmilla.qa.project="$PWD" -Pkotlin.js.yarn=false --dependency-verification strict :composeApp:jsBrowserDistribution
```

کد ۰ در ۲۹ دقیقه و ۹ ثانیه، ۳۶۶ تسک و ۳۸ اجرا. SHA-256 فایل `composeApp.js` برابر `d62f49c63170de7e67086fad13b8d7b7a9d15ffb45300b0ce21bd9c2c101f85d`. بازبینی PNG نشان داد آیکون‌های خروجی به‌ترتیب ۱۹۲×۱۹۲ و ۵۱۲×۵۱۲ هستند.

با HTTP loopback و همان smoke.cjs، پس از آماده شدن سرور Chrome 159.0.8154.113 صفحه، canvas و فایل‌های JS را باز کرد. offline.html، icon-192.png، app-config-wp.json و sw-wp.js هر یک ۲۰۰. پارامترهای پرداخت حذف و utm_source حفظ شدند. خطای page ثبت نشد. سناریو روی همین خروجی تازه و بدون استقرار اجرا شد.

Webpack چهار هشدار برای resolve نشدن ماژول‌های `os` و `path` و حجم asset و entrypoint ثبت کرد. فایل JS برابر 10.6 MiB و WASM برابر 8.24 MiB بود. نتیجهٔ فعلی پذیرش عملکرد شبکهٔ کند یا اتصال به کاتالوگ واقعی نیست.
