# راه‌اندازی وب Spring · ۲۰۲۶-۱۲-۳۰

پیش از تغییر روی localhost برنامه api=spring را نشانی خام تلقی می‌کرد. BackendProfile خطای API root must use HTTPS می‌داد و هیچ canvas ساخته نمی‌شد. تنظیم پیشین نیز atris را با backend وردپرس انتخاب می‌کرد و نشانی شروع نصب به WordPress بازمی‌گشت.

اکنون bootstrap انتخابگر را از URL جدا می‌کند و تنها در توسعهٔ محلی override معتبر می‌پذیرد. Kotlin پیکربندی حاصل را پس از اعتبارسنجی اصلی مصرف می‌کند. در تاریخچه هنگام تعویض مسیر تنها انتخابگر Spring حفظ می‌شود. از SKU موجود academy برای نمونهٔ Spring استفاده شد. قابلیت‌ها از BuildSpec همان محصول خوانده می‌شوند. این تغییر تأیید عرضهٔ Academy یا ایجاد SKU فروشگاهی Spring نیست.

در macOS با Chrome 159 روی پورت محلی 18776 و خروجی واقعی Kotlin production با webpack بدون فشرده‌سازی، compileKotlinJs و compileProductionExecutableKotlinJs و jsProcessResources موفق شدند. اجرای زیر برای مانیفست /api/v1/manifest روی 8081 و /wp-json/carmilla/v1/client-manifest روی 8080 با پاسخ مصنوعی، مسیر ورود و reload را تأیید کرد.

    QA_PORT=18776 node docs/evidence/AUDIT-P08-SPRING-BOOT/profiles.cjs

آزمون root-offline.cjs اکنون بازگشت canvas هر دو برنامه پس از اتصال را کنترل می‌کند. هر دو پاس شدند. دو پروژهٔ fixture در Playwright نیز ۳۲ پاس و ۴ مورد مخصوص staging خارج از اجرا داشتند. آزمون سرور عملیاتی Spring انجام نشد.
