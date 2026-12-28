# بازآزمایی انتخاب پروفایل PWA

Chrome `153.0.8010.36` صفحهٔ واقعی `pwa-bootstrap.js` و JSONهای Gradle را روی یک HTTP fixture با hostname غیر loopback باز کرد. بدون query، Manifest وردپرس و SKU `carmila` دریافت شدند. همان URL با `?api=spring` Manifest و JSON سرور Spring را با SKU `atris` دریافت کرد. مرورگر هیچ endpoint خارجی را فراخوانی نکرد. [خروجی آزمون](preview.json)

```powershell
$env:E2E_BROWSER_CHANNEL='chrome'
node docs/evidence/P08-PWA-CODE-003/probe-preview-profile.cjs
```

نتیجه exit `1` است. در generator، پروفایل Spring با کلید `atris` انتخاب و backend و origin مجاز ثابت نوشته می‌شوند. در JSON محصول، `atris.backendProfile.kind` در حال حاضر `WORDPRESS` است. لایهٔ Kotlin وب نیز فقط `sku` و `apiRoot` را برداشت می‌کند. به همین دلیل اصلاح کامل به سه مرز مستقل می‌رسد و اندازهٔ آن L است.

ترتیب پیشنهادی:

1. **M — تولید artifact وب از BuildSpec**. با تعیین ورودی رسمی BuildSpec وب، Gradle برای SKU و tenant صریح، config و هویت immutable شامل backend، origin، برند و compiled ceiling تولید کند. دو خروجی با برند مشترک و backend متفاوت و دو tenant با hash و schema آزموده شوند.
2. **M — مصرف config و اعتبارسنجی**. پس از مرحلهٔ اول، bootstrap مرورگر و resolver Kotlin از هویت build استفاده کنند. انتخاب آزاد با query در release حذف شود. مسیر هدفمند fixture محلی صریح باشد. تست مرورگر تغییر query و JSON و رد origin و feature اضافی را پوشش دهد.
3. **M — پذیرش شبکه**. پس از دو مرحلهٔ قبل، artifact WordPress روی سه host mode و دو tenant با HTTP واقعی اجرا شود و artifact Spring به محیط آزمون صریح وصل شود. fingerprint، Network و نتیجهٔ هر نصب ثبت شوند.
