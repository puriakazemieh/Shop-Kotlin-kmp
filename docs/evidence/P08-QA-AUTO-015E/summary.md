
## ۲۰۲۶-۱۲-۳۰ · Chrome / macOS · 40f026d4

در هر دو اندازه فایل worker در سرور محلی تغییر کرد، updatefound، سؤال برای بازخوانی، تأیید، controllerchange و فعال شدن نسخهٔ جدید مشاهده شد. با قطع سرور و حالت آفلاین مرورگر، مسیر عمومی جدید صفحهٔ فارسی را از worker دریافت کرد. سیاست 015D تکمیل شد تا خروج فقط دادهٔ زمان اجرا را حذف و فایل‌های ثابت نصب را حفظ کند.

    E2E_BROWSER_CHANNEL=chrome node_modules/.bin/playwright test sw-lifecycle tenant-cache --config=playwright.config.cjs --project=fake-desktop --project=fake-mobile --workers=2
  12 passed (11.8s)
محیط محلی با دادهٔ مصنوعی و worker تولیدشده در generatePwaFiles. این اجرا گیت انتشار نیست.
