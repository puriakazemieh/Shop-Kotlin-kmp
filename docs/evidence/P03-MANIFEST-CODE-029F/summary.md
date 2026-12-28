<div dir="rtl" align="right">

# بررسی آمادگی اجرای verifier در iOS

۲۸ دسامبر ۲۰۲۶، ساعت `14:57 UTC` · وضعیت `BLOCKED`

پیش‌نیاز `029C` در صف `DONE` و در کامیت `7a7673a7` ثبت شده است. پس از ثبت جداگانهٔ `029E` در `8263a636`، شاخهٔ محلی `feature` پاک بود و ردیف `READY` دیگری در صف وجود نداشت. `029F` کارت بعدی واجد پیش‌نیاز صف بود و در بررسی آمادگی محیط متوقف شد.

| بررسی اجراشده | مشاهده |
| --- | --- |
| `Get-CimInstance Win32_OperatingSystem` | میزبان `Windows 11 Enterprise LTSC` است. |
| `Get-Command swift,xcodebuild,xcrun,gh -ErrorAction SilentlyContinue` | هیچ‌کدام در این نشست پیدا نشدند. تنظیم محلی `~/.ssh/config` هم alias میزبان نداشت. |
| بررسی [Build All](../../../.github/workflows/build-all.yml) | job دستی `ios` روی `macos-14` تعریف شده است. build بستهٔ شبیه‌ساز در آن `continue-on-error: true` دارد و گامی برای اجرای برنامه روی شبیه‌ساز یا آزمون HTTP fixture وجود ندارد. |
| `git ls-remote --exit-code origin refs/heads/feature` | شاخهٔ راه‌دور روی `7a7673a7` است. اجرای workflow فعلی روی این ref، checkout نوبت حاضر را در اختیار ندارد. |

پیاده‌سازی adapter در این نوبت شروع نشد. بیلد، شبیه‌ساز و آزمون HTTP کلاینت iOS اجرا نشدند و هر دو معیار پذیرش [کارت](../../tasks/P03-MANIFEST-CODE-029F.md) باز هستند.

## رفع مانع و معیار پذیرش

1. یک runner قابل دسترسی macOS با Xcode و runtime شبیه‌ساز متناسب با deployment target پروژه آماده شود. از همان محیط، `xcodebuild -version` و `xcrun simctl list devices booted` باید نسخهٔ Xcode و دست‌کم یک دستگاه بوت‌شده را نشان دهند. runner باید بتواند همین checkout را بسازد و fixture محلی را در کنار شبیه‌ساز اجرا کند.
2. پس از اتصال CryptoKit در bootstrap، اپ از همان checkout با مجموعهٔ عمومی آزمایشی build و روی شبیه‌ساز نصب شود. [fixture HTTP قبلی](../P03-MANIFEST-CODE-029D/serve-fixture.cjs) حالت‌های `valid`، `unsigned` و `invalid` دارد. در هر حالت، اپ اجرا و رفتار مؤثر قابلیت و درخواست HTTP ثبت شود.
3. حالت `valid` باید Manifest امضاشده را اعمال کند. در `unsigned` و `invalid` اپ باید پاسخ را رد کند و به حالت امن محلی برسد. نسخهٔ macOS/Xcode/runtime، فرمان‌های build و اجرا، SHA-256 بیلد، و شواهد UI و HTTP باید همراه نتیجه ثبت شوند.

</div>
