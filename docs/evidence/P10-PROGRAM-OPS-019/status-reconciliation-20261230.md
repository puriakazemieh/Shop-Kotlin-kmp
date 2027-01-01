# تطبیق وضعیت گیت‌ها و عرضه — ۳۰ دسامبر ۲۰۲۶

محیط بررسی مخزن KMP و `origin`، مبنای محلی `3db94cc2`. این بازبینی مستندات است. نتایج قبلی از شواهد همان بیلد و دامنه خوانده شده‌اند.

## یافته‌های انتشار

| بررسی | نتیجه |
|---|---|
| `git tag --list '*1.0.0*'` | exit 0، بدون تگ منطبق محلی |
| `git ls-remote --tags --exit-code origin '*1.0.0*'` | exit 2، ارتباط با origin برقرار بود و ref منطبق برنگشت. بررسی دقیق `refs/tags/v1.0.0` و `refs/tags/1.0.0` نیز همین نتیجه را داشت. |
| `git ls-remote --tags --exit-code origin 'refs/tags/*0.9*rc*'` | exit 2، بدون ref منطبق. این کنترل به‌تنهایی وضعیت submission یا استقرار RC را تعیین نمی‌کند. |
| بررسی ZIPهای هم‌نام نسخهٔ ۱ در مسیر محلی `wordpress/` | فایلی با نام `carmilla-theme-v1.0.0.zip` یا `carmilla-bridge-v1.0.0.zip` یافت نشد. |
| هدرهای نسخه در سورس | پوسته `0.8.0` و Bridge `1.0.0`. هدر نسخه باید با manifest و بیلد تحویلی قابل تطبیق باشد. |
| شواهد ثبت اولیهٔ `019` | [خلاصهٔ ۶ سپتامبر](summary.md) نام tag و ZIPها و نتیجهٔ smoke را ذکر می‌کند. fingerprint قابل تطبیق، فایل checksum/SBOM و رویداد انتشار در آن درج نشده‌اند. Completion record اولیه فقط compile JVM را ثبت کرده است. |
| شواهد ثبت اولیهٔ `012` | [خلاصهٔ RC](../P10-PROGRAM-OPS-012/summary.md) نام `0.9.0-rc.1` و محدودهٔ SKU را ذکر می‌کند. release manifest نسخه‌دار، fingerprint و مدرک تحویل به کانال در آن درج نشده‌اند. مدرک ساخت RC و smoke فنی PWA مسیر جدا دارد. |

نتیجهٔ فعلی `P10-PROGRAM-OPS-012` و `P10-PROGRAM-OPS-019` برابر `TODO` است. پیش‌نیازهای صریح آن‌ها، submission کانال اول (`011`) و گیت تجاری (`018`)، هر دو در `AWAITING_MANUAL_QA` هستند. بررسی بیرونی به Git refs محدود بود. پنل Marketplace، سرور عملیاتی، انتشار خصوصی و فایل‌های خارج از مخزن بررسی نشده‌اند. هیچ build، انتشار، عملیات حساب کاربری یا تغییر tag اجرا نشد.

## منابع تصمیم گیت

| دامنه | تصمیم ثبت‌شده | منبع |
|---|---|---|
| P00 | PASS محدودهٔ پایه | [گیت P00](../P00-PROGRAM-GATE-019/summary.md) |
| P01 | baseline/routing بسته؛ پذیرش عملیاتی در فازهای مالک | [نقشهٔ انتقال](../P01-PLATFORM-SCOPE-TRANSFER-20261028/summary.md) |
| P02 | PASS جاری ۲۷ دسامبر | [گیت P02](../P02-CORE-GATE-018/summary-20261227.md) |
| P03 | PASS جاری ۲۷ دسامبر | [گیت P03](../P03-MANIFEST-GATE-022/summary-20261227.md) |
| P04 | PASS برای Theme، Plugin و co-install | [گیت P04](../P04-WORDPRESS-GATE-037/summary.md) |
| P05 | Core/ZarinPal PASS؛ گیت‌های provider مستقل DEFERRED | [گیت P05](../P05-PAYMENT-GATE-024/summary.md) |
| P06 | PASS در سه حالت WordPress با ارسال بیرونی رهگیری‌شده | [گیت P06](../P06-MESSAGE-GATE-016/summary.md) |
| P07 | PASS گیت A و B با پذیرش فنی و دادهٔ مصنوعی | [گیت A](../P07-SEED-GATE-026/summary.md) · [گیت B](../P07-MIGRATION-GATE-027/summary.md) |
| P08 | PASS برای RC وردپرس؛ Spring عملیاتی در P15 | [گیت P08](../P08-PWA-GATE-019/summary.md) |
| P09 | PASS ترکیب‌های تأییدشده با پیگیری باز P10 و P15 | [گیت P09](../P09-QA-GATE-018/summary.md) |
| P10 | گیت تجاری منتظر تصمیم مالک؛ انتشار پایدار تأیید نشده | [گیت فروش](../../tasks/P10-BUSINESS-GATE-018.md) |

## نامزد READY

`P11-ANDROID-DISC-001` اولین کارت توسعه در ترتیب صف است که سه گیت اعلام‌شدهٔ آن (`P03-MANIFEST-GATE-022`، `P05-PAYMENT-GATE-024` و `P08-PWA-GATE-019`) PASS ثبت کرده‌اند. گیت مستقل دیجی‌پی در ردیف بالاتر به قرارداد پذیرندگی خارجی وابسته است. کارهای انسانی P10 در انتظار QA/تصمیم‌اند.

اندازهٔ P11-001 هنوز `UNASSESSED` است. برای تبدیل به READY، اندازهٔ مرور inventory مخزن و Play Console و مسئول/دسترسی خواندنی به ثبت‌های انتشار و امضا باید مشخص شود. تأیید internal/debug شش شناسه در P03 یکی از ورودی‌های این بررسی است. [کارت](../../tasks/P11-ANDROID-DISC-001.md) · [موجودی تاریخی و گام‌های انسانی](../P11-ANDROID-DISC-001/summary.md)

هیچ کارت جدیدی READY نشد. در مسیر تجاری، تصمیم قرارداد و کانال اول `P10-BUSINESS-BIZ-001` نخستین اقدام انسانی ثبت‌شده است.
