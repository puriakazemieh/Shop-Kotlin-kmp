# وضعیت Web Push و ثبت اشتراک

`BLOCKED`. چهار آزمون Playwright روی Chrome و fixture دسکتاپ و نمای موبایل شکست خوردند. در هر دو حالت grant و deny، رابطی که آزمون فراخواند موجود نبود (`window.requestPushPermission is not a function`). [خلاصهٔ آزمون](before.txt)

```powershell
$env:E2E_BROWSER_CHANNEL='chrome'
node node_modules/@playwright/test/cli.js test --config=playwright.config.cjs --project=fake-desktop --project=fake-mobile tests/e2e/manifest-push.spec.cjs --grep 'permission|subscription'
```

Service Worker نمایش اعلان ورودی دارد. رضایت کاربر و API ثبت/لغو اشتراک برای tenant جاری در مسیر محصول بررسی‌شده پیدا نشدند. کارت برای backend خارج از محدودهٔ فایل‌های مجاز فعلی است و تکمیل قابل پذیرش بیش از M است.

ترتیب پیشنهادی شامل **M** برای قرارداد مالکیت tenant، ثبت/لغو اشتراک و سیاست payload در backend انتخابی، **M** برای اتصال consent و unsubscribe در مرورگر پس از آماده‌شدن قرارداد، و **S** برای اجرای grant/deny/revoke و deep link در محیط مجاز و تحت کنترل است. ارسال به کاربر واقعی یا کلید تولیدی در این بازآزمایی وجود نداشت.
