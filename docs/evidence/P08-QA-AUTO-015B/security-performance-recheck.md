# بازآزمایی هدر و بودجهٔ PWA

روی Chrome `153.0.8010.36` در ویندوز، CSP و `Referrer-Policy` در fixture دسکتاپ و نمای موبایل بررسی شدند. آزمون بودجه برای یک ناوبری سرد اجرا شد. در اجرای قبل از این تغییر، reload ناشی از فعال‌شدن Worker چهار هشدار برای دو شاخص ایجاد می‌کرد. اکنون همان آزمون worker را برای این منظور غیرفعال می‌کند و فقط هشدارهای FCP و LCP را می‌شمارد. چهار تست از چهار تست با exit `0` پاس شدند. [خروجی Playwright](after.txt)

```powershell
$env:E2E_BROWSER_CHANNEL='chrome'
node node_modules/@playwright/test/cli.js test --config=playwright.config.cjs --project=fake-desktop --project=fake-mobile tests/e2e/security-performance.spec.cjs
```

آزمون fixture هشدار `3001ms` برای FCP/LCP و هدرهایی را می‌سنجد که سرور آزمایشی از config جاری می‌سازد. برای کنترل عدد واقعی، harness کارت `P08-PWA-PERF-014` در Chrome با WordPress واقعی اجرا شد و به دلیل خروج از بودجهٔ ۳۰۰۰ میلی‌ثانیه، `--enforce` با exit `1` تمام شد. نتیجهٔ fixture مجوز انتشار یا شاهد هدرهای reverse proxy در staging محسوب نمی‌شود. [اندازه‌گیری واقعی](../P08-PWA-PERF-014/performance-recheck.md)
