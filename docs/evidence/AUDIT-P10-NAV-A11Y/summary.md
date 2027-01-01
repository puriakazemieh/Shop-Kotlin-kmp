# ناوبری در دستگاه باریک و عریض · ۲۰۲۶-۱۲-۳۰

مبنای 9ff658ca، macOS و Chrome 159 با API مصنوعی، سرویس‌ورکر خاموش و کد واقعی Kotlin production با webpack بدون فشرده‌سازی. ریسک Graph برای RailIcon و BottomBarItem و SideNavRailItem پایین بود. فراخوانی‌ها از نوار پایین و کناری به MainGraphScreen و AppNavHost می‌رسند.

درخت دسترس‌پذیری Chrome قبل از اصلاح برای سه دکمه نام واحد «آیکون نوار پایین» را نشان داد. اکنون وقتی عنوان مقصد دیده می‌شود، آیکون تزئینی است. در موبایل برای مقصدهای بدون متن از عنوان بومی به‌عنوان نام آیکون استفاده می‌شود. هنگام فوکوس مرز رنگی ۲dp نمایان است.

    QA_PORT=18776 CHROME_CHANNEL=chrome node docs/evidence/AUDIT-P10-NAV-A11Y/key-test.cjs

در عرض ۱۲۰۰ و ۳۹۰ هر سه نام خانه، جستجو، پروفایل در درخت AX تأیید شد. تصاویر .artifacts/a11y نشان دادند با Tab نشانگر از خانه به جستجو رفت و Enter صفحهٔ جستجو را باز کرد. درخت AX نیز عنوان جستجوهای پرطرفدار را داشت. compileKotlinJs و compileProductionExecutableKotlinJs و compileKotlinJvm و core:navigation:jvmTest موفق شدند.

در سطح سند، میزبان Shadow DOM همان BODY و عنصر فعال داخلی CANVAS است. این شاهد فوکوس داخلی Compose است. تست دستی با صفحه‌خوان و تمرکز DOM روی خود کنترل همچنان در 022 بازند.
