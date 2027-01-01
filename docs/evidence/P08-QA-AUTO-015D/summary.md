
## ۲۰۲۶-۱۲-۳۰ · Chrome / macOS · 4a708381

قبل از اصلاح، چهار آزمون به جای پاسخ عمومی مقدار foreign را برگرداندند. حالا نام کش به پروفایل، مستأجر و scope وابسته است. خروج، با پیام CARMILLA_LOGOUT به worker واقعی، فقط کش فعال را حذف کرد. ۱۲ مسیر حساس جدا بررسی شدند. شاخهٔ Kotlin در main از نظر فراخوانی بازبینی شد، ولی اجرای دکمهٔ خروج در نسخهٔ کامل به علت وابستگی‌های JS باز است. کش‌های قدیمی فاقد شناسهٔ قطعی به‌عمد خوانده یا پاک نمی‌شوند.

    E2E_BROWSER_CHANNEL=chrome node_modules/.bin/playwright test tenant-cache --config=playwright.config.cjs --project=fake-desktop --project=fake-mobile --workers=2
  8 passed (9.4s)
محیط محلی با دادهٔ مصنوعی و worker تولیدشده در generatePwaFiles. این اجرا گیت انتشار نیست.
