# بودجهٔ کارایی و بازآزمایی نامزد PWA

پایش مرورگر در bootstrap بازیابی شد. آستانهٔ قبلی ۳۰۰۰ میلی‌ثانیه برای FCP و LCP حفظ شد و برای مدت درخواست فایل و API نیز به‌عنوان آستانهٔ اولیه به کار رفت. گزارش کنسول فقط نام دسته و زمان را می‌نویسد. سنجش مرورگر علاوه بر paint، زمان رسیدن به Canvas و حجم پاسخ فایل‌ها را ثبت می‌کند. [API مرورگر برای LCP](https://developer.mozilla.org/en-US/docs/Web/API/LargestContentfulPaint)

Chrome `153.0.8010.36` از یک سرور محلی با فشرده‌سازی gzip و WordPress واقعی `6.4.3` در Bridge-only استفاده کرد. برای اجرای سرد Service Worker غیرفعال بود. نمای موبایل با CPU چهار برابر کندتر، تأخیر ۱۵۰ میلی‌ثانیه و دانلود ۱۹۲ KiB/s اجرا شد. LCP در این نمونه‌ها ثبت نشد. Canvas جداگانه اندازه‌گیری شد.

| ساخت | حالت | FCP | Canvas | کندترین فایل | Manifest |
| --- | --- | ---: | ---: | ---: | ---: |
| باندل minified قبلی | دسکتاپ | ۴۸۰ ms | ۲۶۰۷ ms | ۹۴۱ ms | ۸۳۱ ms، ۲۰۰ |
| باندل minified قبلی | موبایل محدود | ۴۳۶ ms | ۱۰۶۹۱۵ ms | ۵۷۲۰۶ ms | ۱۶۶ ms، ۲۰۰ |
| همان باندل و bootstrap جدید | دسکتاپ | ۲۲۰ ms | ۲۴۶۶ ms | ۸۷۷ ms | ۴۲۲ ms، ۲۰۰ |
| همان باندل و bootstrap جدید | موبایل محدود | ۴۲۰ ms | ۱۰۹۵۳۶ ms | ۵۷۲۱۰ ms | ۱۶۵ ms، ۲۰۰ |
| کامپایل فعلی، بسته‌بندی محلی بدون minify | دسکتاپ | ۶۸ ms | ۴۱۶۰ ms | ۲۲۰۶ ms | ۴۳۷ ms، ۲۰۰ |

در نمونهٔ موبایل با bootstrap جدید، مرورگر `Performance Budget Exceeded: asset 57210 ms` را ثبت کرد و `--enforce` با exit `1` پایان یافت. نسخهٔ unminified نیز برای زمان آماده‌شدن Canvas از بودجه عبور کرد. پایش FCP/LCP و هدرهای fixture در اجرای تک‌ناوبری ۴/۴ پاس شدند. [مبنای minified](measurement-before.json) · [پیش‌نمایش پایش جدید](measurement-preview.json) · [بستهٔ فعلی بدون minify](measurement-current.json)

```powershell
.\gradlew.bat --offline --no-daemon --max-workers=2 --console=plain '-Pkotlin.compiler.execution.strategy=in-process' :composeApp:compileKotlinJvm :composeApp:compileKotlinJs :composeApp:jsBrowserProductionWebpack
node docs/evidence/P08-PWA-PERF-014/pack-verification-build.cjs
$env:E2E_BROWSER_CHANNEL='chrome'
node docs/evidence/P08-PWA-PERF-014/measure-browser.cjs .artifacts/P07-SEED-DATA-003 .artifacts/P08-PWA-PERF-014/observer-production-preview --enforce
node docs/evidence/P08-PWA-PERF-014/measure-browser.cjs .artifacts/P07-SEED-DATA-003 .artifacts/P08-PWA-PERF-014/current-unminified --desktop-only --enforce
```

Gradle تا کامپایل production و `jsProductionExecutableCompileSync` جلو رفت. فرایند Webpack پس از حدود ۱۵ دقیقه در مرحلهٔ فشرده‌سازی متوقف شد. برای آزمایش روی کد فعلی، همان خروجی کامپایل با config تولیدشدهٔ Webpack در یک دایرکتوری ایزوله، بدون minify و source map بسته‌بندی شد. اسکریپت بسته‌بندی و fingerprint هر اجرا قابل بازبینی‌اند. [بسته‌بندی آزمایشی](pack-verification-build.cjs)

وضعیت `CODE_COMPLETE` است. بودجه و آزمون fail روی عبور از آستانه آماده‌اند. ازسرگیری ساخت minified فعلی و بهبود startup/حجم فایل برای پذیرش انتشار باقی مانده‌اند. روند این اندازه‌گیری از یک اجرای محلی و دو پروفایل آزمایشی به دست آمده است.
