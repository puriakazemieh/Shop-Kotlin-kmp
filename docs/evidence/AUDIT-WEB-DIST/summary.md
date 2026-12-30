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
