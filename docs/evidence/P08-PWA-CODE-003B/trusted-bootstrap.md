# bootstrap وب از هویت ثابت بیلد

bootstrap مرورگر ابتدا `web-build-profile.js` تولیدشده هنگام ساخت را می‌خواند. نسخهٔ غیرمحلی بدون BuildSpec معتبر بالا نمی‌آید. محتوای `app-config.json` قبل از آغاز اپ با هویت همان build تطبیق داده می‌شود. در build صریح، query پروفایل، API root و origin را تغییر نمی‌دهد. رفتار توسعهٔ بدون BuildSpec فقط روی loopback در دسترس است. کامپایل Kotlin مستقل از `window.appConfig` از نسخهٔ تعبیه‌شدهٔ همان BuildSpec استفاده می‌کند.

هویت tenant به worker تولیدشده منتقل می‌شود. سیاست CSP در meta همان HTML، originهای صریح API و منبع فایل‌ها را از BuildSpec می‌گیرد. روی دو build مشخص WordPress و Spring، Chrome هفت سناریو را پاس کرد. انتخاب عادی، افزودن query مخالف پروفایل و scope کش tenant تأیید شدند. نبود BuildSpec انتشار و تغییر `apiRoot`، `allowedAuthHosts` یا feature به توقف پیش از شروع اپ رسیدند. در هیچ مورد Chrome درخواست به origin دیگری نفرستاد. [شواهد Chrome](verification.json)

```powershell
./gradlew.bat --offline --max-workers=2 --console=plain `
  '-PcarmillaWebBuildSpecFile=.artifacts/P08-PWA-CODE-003A/wordpress-release.json' `
  :composeApp:jsProcessResources :composeApp:compileKotlinJs
./gradlew.bat --offline --max-workers=2 --console=plain `
  '-PcarmillaWebBuildSpecFile=.artifacts/P08-PWA-CODE-003A/spring-release.json' `
  :composeApp:jsProcessResources
# خروجی‌های پردازش‌شدهٔ هر بیلد در زیردایرکتوری wordpress یا spring کپی شدند.
$env:E2E_BROWSER_CHANNEL='chrome'
node docs/evidence/P08-PWA-CODE-003B/verify-trusted-bootstrap.cjs .artifacts/P08-PWA-CODE-003B
```

هر دو فرمان Gradle و آزمون مرورگر exit `0` داشتند. آزمون B فایل‌ها و bootstrap ساخته‌شده را با HTTP واقعی در Chrome اجرا می‌کند و شروع `composeApp.js` را با نشانگر آزمایشی می‌سنجد. اجرای UI کامپایل‌شده به‌همراه Manifest واقعی سه میزبان در کارت C است. GitNexus مسیر bootstrap را `CRITICAL` و `initKoin` را `UNKNOWN` گزارش کرد. چهار فراخوان مستقیم پلتفرم‌ها در سورس بازبینی شدند و پارامتر جدید اختیاری است.
