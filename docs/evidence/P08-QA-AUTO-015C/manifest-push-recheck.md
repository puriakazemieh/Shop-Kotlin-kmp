# بازآزمایی Manifest و Push در PWA

در Chrome `153.0.8010.36`، خط مبنا در desktop/mobile هشت شکست داشت. چهار تست Manifest آدرس نسبی را به‌اشتباه به origin می‌چسباندند یا مقدار نسبی `./` را با `/` مقایسه می‌کردند. اکنون آزمون آدرس را با پایهٔ URL همان Manifest در مرورگر resolve می‌کند و HTTP `200`، شناسه، `standalone`، scope، مسیر شروع و دو icon را برای هر دو فایل تولیدشده بررسی می‌کند. آزمون انتخاب پروفایل Spring داخل fixture محلی اجرا شد. اصلاح انتخاب پروفایل release در `P08-PWA-CODE-003` باز است.

```powershell
$env:E2E_BROWSER_CHANNEL='chrome'
node node_modules/@playwright/test/cli.js test --config=playwright.config.cjs --project=fake-desktop --project=fake-mobile tests/e2e/manifest-push.spec.cjs
node node_modules/@playwright/test/cli.js test --config=playwright.config.cjs --project=fake-desktop --project=fake-mobile
```

هر چهار تست Manifest پاس شدند. در اجرای کامل fixture، Playwright بیست‌وچهار نتیجهٔ موفق و چهار شکست اعلام کرد. همهٔ شکست‌ها متعلق به grant/deny Push در دو نمای مرورگر بودند. آزمون‌های update قدیمی نیز در نبود hook به placeholder می‌رسند. نتیجهٔ کامل به همین دلیل exit `1` و پذیرش این کارت `BLOCKED` است. برای پاس شدن grant/deny، مسیر رضایت و اشتراک `P08-PWA-CODE-011` باید آماده شود. [خلاصهٔ اجرای کامل](full-after.txt) · [مانع Push](../P08-PWA-CODE-011/push-recheck.md)
