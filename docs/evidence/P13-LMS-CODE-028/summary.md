# پخش وب و PWA

Codex، ۳۱ دسامبر ۲۰۲۶، macOS، Chrome 159، مبنای d7043d28. جای متن ثابت VideoPlayer اکنون یک video بومی با کنترل پخش و پاک‌سازی هنگام خروج قرار دارد. LessonPlayer در JS موقعیت و پایان را گزارش می‌کند. درس بدون دسترسی و لینک منقضی پخش نمی‌شوند. دانلود مستقیم به پیش‌نمایش محدود شد. مسیرهای بومی همان پخش‌کنندهٔ قبلی را فراخوانی می‌کنند.

از ریشه با تنظیمات آفلاین Android و Web مرحلهٔ P12 و JDK پروژه، خروجی صفر

    ./gradlew --offline :core:config:capabilities:jvmTest :core:navigation:jvmTest :core:network:jvmTest :composeApp:compileKotlinJs :composeApp:compileKotlinJvm
    # در کپی آزمایشی با همین تغییرات
    cp docs/evidence/P13-LMS-CODE-028/demo.kt composeApp/src/webMain/kotlin/com/kazemieh/shop/main.kt
    ./gradlew --offline -Pkotlin.js.yarn=false :composeApp:jsBrowserDevelopmentWebpack

کامپایل معمول ۲۹۸ وظیفه، ۴۹ ثانیه. بیلد آزمایش ۳۶۵ وظیفه، ۱۶۴ ثانیه، دو هشدار webpack. شناسه‌های SHA256

    7fbed2888df705a2668bb94ff714b9e20e7eeb85e1e322fceced7514b0f45402 composeApp.js
    e0c93e2a1836c62460184c8f9e854ae5de736c07399d0336bf51bd2f78deee49 sw-wp.js

از [محیط 009](../P13-LMS-CODE-009/summary.md) با همان سرور 8190 و WebM، Chrome و Playwright استفاده کنید. grant.php فقط از طریق آزمون با pipe اجرا شود. PWA پوشهٔ خروجی P12-QA-AUTO-016 با worker و icon و صفحهٔ آفلاین است. دستورها از ریشه

    QA=docs/evidence/P13-LMS-CODE-028
    docker cp "$QA/grant.php" "$CONTAINER:/tmp/grant.php"
    JS=composeApp/build/kotlin-webpack/js/developmentExecutable
    for mode in theme plugin both; do
      docker exec "$CONTAINER" php /tmp/switch.php "$mode"
      node "$QA/browser.cjs" "$CONTAINER" "$JS"
      node "$QA/browser.cjs" "$CONTAINER" "$JS" "$PWA"
    done

تست اولیه هنگام بررسی ادامهٔ پخش به دلیل تعویض عنصر و Shadow DOM شکست خورد. آزمون نهایی منتظر شکست درخواست آفلاین می‌ماند و از locator برای دسترسی به video استفاده می‌کند.

هر شش اجرا خروجی صفر داشتند. لینک منقضی بدون درخواست، نشست غایب 403، قطع اتصال و تلاش دوباره، پاسخ 206 با no-store، شروع متوقف در ثانیه ۲، پخش واقعی، seek و توقف در ثانیه ۴، دریافت callback و پایان موفق بودند. CacheStorage هیچ درخواست درس نداشت و در PWA کنترل worker و وجود composeApp.js در کش هم بررسی شد.

محدودیت پذیرش سراسری باقی است. در این اجرا ورودی Compose خود BrowserVideo بود. تعویض URL با دادهٔ آزمایشی صورت گرفت. روی نسخهٔ متصل در صفحهٔ یادگیری درس پولی، ورود، توقف، بستن، بازکردن و تازه‌سازی پس از انقضا باید موقعیت سرور را بازیابی کند. پس از لغو دسترسی نباید پخش شود. Android و iOS در این آزمون اجرا نشدند. بازگشت با برگرداندن تغییرات همین کارت و غیرفعال کردن پخش خصوصی وب تا رفع اشکال، بدون تغییر داده.

[بازآزمون فاز ۱۳ در ۱ ژانویهٔ ۲۰۲۷](../P13-QA-MANUAL-022/recheck-20270101/summary.md).
