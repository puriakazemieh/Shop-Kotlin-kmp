# باز کردن آفلاین صفحهٔ اصلی · ۲۰۲۶-۱۲-۳۰

در Chrome 159 روی macOS، روی هر دو worker قبل از اصلاح، بازخوانی آفلاین صفحهٔ اصلی پاسخ ۲۰۰ و بدنهٔ بدون متن و بدون canvas داشت. HTML کش‌شده برای راه‌اندازی کامل به منابع آنلاین نیاز داشت. برای navigation ریشه و index.html در هر دو حالت، در صورت قطع ارتباط اکنون offline.html از حافظهٔ همان scope ارائه می‌شود.

    node docs/evidence/AUDIT-P08-OFFLINE-ROOT/root-offline.cjs

ابتدا generatePwaFiles و jsProcessResources اجرا شد. با DIST برابر پوشهٔ محلی آزمایش Kotlin production و workerهای تازهٔ Gradle آزمون خروجی صفر داد. هر دو worker فعال بودند. تنها هفت فایل عمومی در کش بودند. اتصال سمت سرور محلی قطع شد. ریشه، index.html و مسیر عمومی تازه هر سه پیام فارسی آفلاین داشتند. POST آزمایشی ۵۰۳ گرفت و طی بررسی بعد از اتصال هیچ بازپخشی دیده نشد. هر دو پوسته آنلاین شدند. هنگام آزمون WP برنامه نیز canvas داشت. برای Spring خطای جداگانهٔ انتخابگر api=spring در راه‌اندازی برنامه به دست آمد. آزمون پوسته به تنهایی آن را نمی‌پوشاند.

رگرسیون مجدد روی workerهای جدید و fixture با CI=true، E2E_BROWSER_CHANNEL=chrome و دو پروژهٔ fake-desktop و fake-mobile، ۳۲ پاس و ۴ مورد staging خارج از اجرا داشت. هر دو تست notification-worker نیز پاس شدند.
