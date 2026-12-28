# پذیرش شبکهٔ BuildSpec روی بیلد Web/PWA

۲۸ دسامبر ۲۰۲۶، Codex، Chrome `153.0.8010.36` روی loopback. هر tenant با `jsBrowserDevelopmentWebpack`، BuildSpec صریح و مجموعهٔ اعتماد عمومی خودش ساخته شد. دو سایت WordPress پایگاه داده و کلید مستقل داشتند. ZIPها از `P07-SEED-DATA-003` استفاده شدند. SHA-256 پوسته `3c862b83c8ca71a55a4aadf707ff5e3145976ea0bf059c4ae88761b3e893d0ad` و Bridge `25500ebe90fa3865275f6c2684ebc2dcf904160cd65a065a67bd7f9467f41f0e` است. محیط WordPress `6.4.3`، PHP `8.1.27`، WooCommerce `8.9.3` و MariaDB `10.6.28` بود.

با کد پایه، Chrome فایل‌ها را می‌گرفت و Kotlin/JS در `readBundledWebSpec` با `Serializer for class 'WebBuildConfig' is not found` متوقف می‌شد. درخواست Manifest از اپ ارسال نمی‌شد. مسیر WordPress همان fixture در درخواست مستقیم `200` می‌داد. خواندن envelope تولیدشده به `JsonElement` منتقل شد و مدل‌های `BrandingConfig` و `BackendProfile` با serializerهای صریح ماژول capability خوانده شدند. بررسی محیط، tenant، برند و سقف قابلیت بیلد برقرار است و dependency lock تغییر نکرد.

هر سه فرمان Gradle برای تهیهٔ بیلد و آزمون شبکه با exit `0` تمام شدند. در تمام هفت مورد، اپ HTTP `200`، Manifest امضاشده با tenant مورد انتظار، منوی فروشگاه و Service Worker پروفایل صحیح داشت. query مخالف پروفایل از ابتدا در URL قرار داده شد. [نتیجهٔ هر مورد و SHA-256 سه بیلد و تنظیمات](network-matrix.json)

| محیط | حالت‌ها | نتیجه |
| --- | --- | --- |
| `wordpress-a-003c` | Theme-only، Bridge-only، co-install | ۳ از ۳ |
| `wordpress-b-003c` | Theme-only، Bridge-only، co-install | ۳ از ۳ |
| `spring-fixture-003c` | fixture قرارداد با مسیر `/api/v1/manifest` | ۱ از ۱ |

```powershell
$env:E2E_BROWSER_CHANNEL='chrome'
node docs/evidence/P08-PWA-CODE-003C/verify-live-builds.cjs .artifacts/P07-SEED-DATA-003
node docs/evidence/P08-PWA-CODE-003B/verify-trusted-bootstrap.cjs .artifacts/P08-PWA-CODE-003B
node node_modules/@playwright/test/cli.js test --config=playwright.config.cjs --project=fake-desktop --project=fake-mobile --workers=2
```

آزمون دوم هر هفت سناریوی bootstrap انتشار را دوباره پاس کرد. آزمون فراگیر Playwright در نمای عادی و موبایل ۲۴ نتیجهٔ موفق و چهار شکست ثبت کرد. چهار شکست به تابع در دسترس‌نبودۀ Push تعلق داشتند. دو تست update نیز در fixture به placeholder رسیدند. این موارد بخشی از پذیرش شبکهٔ BuildSpec نیستند و در کارت‌های Push و update باز می‌مانند.

محیط آزمون Spring یک fixture HTTP قرارداد v1 با Manifest امضاشده و دادهٔ مصنوعی است. پذیرش server و انتشار Spring در دامنهٔ مستقل P15 باقی است. بیلدهای این اجرا از نوع development مرورگر هستند. بودجهٔ کارایی و انتشار minified در کارت‌های مستقل پیگیری می‌شوند.
