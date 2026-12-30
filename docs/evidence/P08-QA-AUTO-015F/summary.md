# 015F — BLOCKED · ۲۰۲۶-۱۲-۳۰ · 092cf3bc

اجرای مجدد فرمان AUDIT-P08 در Chrome محلی، ۳۲ پاس و ۴ ردشده از اجرا. مسیرهای profile، admin و product در هر دو اندازه با reload پوستهٔ عمومی را بار کردند. آزمون‌های قبلی فقط وجود رشتهٔ URL را می‌دیدند. آزمون‌های جدید نقش و قابلیت، برنامهٔ واقعی می‌خواهند. فایل اصلی fixture مصنوعی است. توزیع محلی به دلیل نبود androidx.compose.runtime:runtime:1.10.0 و runtime-retain در Gradle ساخته نشد. نشانی و شناسهٔ staging نیز تنظیم نشده‌اند.

روی نسخهٔ staging دارای checkout غیرفعال با E2E_STAGING_BASE_URL و E2E_SKU و E2E_BUILD_FINGERPRINT و E2E_CHECKOUT_DISABLED=1 دستور زیر را اجرا کنید. مهمان در /#/admin/orders پس از بازخوانی باید در ورود بماند. /#/checkout باید پیام غیرفعال بودن و بازگشت به خانه را نشان دهد. برای تولید هیچ درخواستی فرستاده نشد.

    node_modules/.bin/playwright test routing-guards --config=playwright.config.cjs --project=staging-desktop --project=staging-mobile
