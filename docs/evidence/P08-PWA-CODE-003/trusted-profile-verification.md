# پذیرش هویت BuildSpec وب

تنظیم backend، tenant، برند، SKU و سقف قابلیت از مسیر صریح BuildSpec تولید می‌شود. برای artifact انتشار، bootstrap منبع پیکربندی را با هویت تعبیه‌شدهٔ همان بیلد تطبیق می‌دهد و `api` و `wpApi` در query پروفایل را تغییر نمی‌دهند. کلاینت Kotlin و worker از همان هویت tenant استفاده می‌کنند.

- [ساخت تنظیمات و ورودی‌های مردود](../P08-PWA-CODE-003A/web-build-config.md)
- [هفت آزمون bootstrap و دست‌کاری پیکربندی در Chrome](../P08-PWA-CODE-003B/trusted-bootstrap.md)
- [بیلدهای کامپایل‌شده، محیط HTTP و شواهد شبکه](../P08-PWA-CODE-003C/network-acceptance.md)

هر سه پیش‌نیاز تکمیل شدند. ترکیب‌های واقعی WordPress شش از شش و fixture Spring یک از یک پاس شدند. Kotlin نسخهٔ `WordpressDebug` اندروید نیز با `./gradlew.bat --offline --max-workers=2 --console=plain :androidApp:compileWordpressDebugKotlin`، exit `0` و `BUILD SUCCESSFUL` تکمیل شد.

دامنهٔ این پذیرش، پیکربندی Web/PWA و اتصال به WordPress در محیط نماینده و Spring در fixture قرارداد است. پذیرش release candidate، عملکرد موبایل و فرایند انتشار کارهای مستقل‌اند. برای بازگردانی استقرار، فایل‌ پیکربندی، worker و JS باید با هم از یک artifact تأییدشدهٔ همان tenant و backend سرو شوند.
