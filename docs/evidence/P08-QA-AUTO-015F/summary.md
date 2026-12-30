# 015F — BLOCKED · ۲۰۲۶-۱۲-۳۰ · 092cf3bc

اجرای مجدد فرمان AUDIT-P08 در Chrome محلی، ۳۲ پاس و ۴ ردشده از اجرا. مسیرهای profile، admin و product در هر دو اندازه با reload پوستهٔ عمومی را بار کردند. آزمون‌های قبلی فقط وجود رشتهٔ URL را می‌دیدند. آزمون‌های جدید نقش و قابلیت، برنامهٔ واقعی می‌خواهند. فایل اصلی fixture مصنوعی است. توزیع محلی به دلیل نبود androidx.compose.runtime:runtime:1.10.0 و runtime-retain در Gradle ساخته نشد. نشانی و شناسهٔ staging نیز تنظیم نشده‌اند.

روی نسخهٔ staging دارای checkout غیرفعال با E2E_STAGING_BASE_URL و E2E_SKU و E2E_BUILD_FINGERPRINT و E2E_CHECKOUT_DISABLED=1 دستور زیر را اجرا کنید. مهمان در /#/admin/orders پس از بازخوانی باید در ورود بماند. /#/checkout باید پیام غیرفعال بودن و بازگشت به خانه را نشان دهد. برای تولید هیچ درخواستی فرستاده نشد.

    node_modules/.bin/playwright test routing-guards --config=playwright.config.cjs --project=staging-desktop --project=staging-mobile

## بازآزمایی ۲۰۲۶-۱۲-۳۰ · DONE

روی c56a76be پیش از اصلاح، سفارش‌های مدیریت برای مهمان به خانه بازمی‌گشت. در ترکیب checkout غیرفعال نیز تاریخچه باعث بارگذاری خانه می‌شد. اکنون مسیر شروع یک بار خوانده می‌شود، مهمان وارد گراف ورود می‌شود و ورود مستقیم مدیریتی با نشست معتبر مستلزم نقش ADMIN در پروفایل است. این کنترل جایگزین مجوز سمت سرور نیست.

macOS، Chrome 159.0.8154.113، کاربر مصنوعی، بازبینی تصویری Codex. کامپایل JS و compileProductionExecutableKotlinJs و ۱۵ تست core:navigation:jvmTest پاس شدند. روی خروجی واقعی Kotlin production با webpack بدون فشرده‌سازی، پورت محلی 18775، دستور زیر صفر داد. API و فقط API در آزمون با پاسخ مانیفست WordPress و 401 شبیه‌سازی شد. سرویس‌ورکر این آزمون غیرفعال است.

    QA_PORT=18775 CHROME_CHANNEL=chrome node docs/evidence/P08-QA-AUTO-015F/real-guards.cjs

در عرض ۱۰۸۰ و ۳۹۰، /#/admin/orders به /#/login رفت و پس از reload در فرم ورود ماند. در /#/checkout پیام فارسی غیرفعال بودن commerce.core و دکمهٔ بازگشت دیده شدند. کلیک دکمه صفحهٔ خانه با ناوبری متناسب اندازه را نشان داد. تصاویر در .artifacts/routing بازبینی شدند. نقش مدیر واقعی و سرویس بیرونی با این آزمون بررسی نشده‌اند. برای توزیع عادی از پورت 18771 و بدون QA_PORT استفاده شود.
