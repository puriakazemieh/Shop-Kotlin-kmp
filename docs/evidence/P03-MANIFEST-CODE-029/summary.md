<div dir="rtl" align="right">

# پذیرش والد امضای Manifest v1

مبنا `0d302794` در شاخهٔ `feature`. دامنهٔ مصوب شامل WordPress، Android، Desktop، Web و PWA است. `029F` محل پذیرش جداگانهٔ iOS است.

| معیار | شواهد پذیرفته‌شده |
| --- | --- |
| قرارداد v1 و محدودهٔ اعتماد | تطبیق PHP و KMP برای canonicalization، fixtureهای WordPress و Spring و رد کلیدِ پروفایل دیگر در [029A](../P03-MANIFEST-CODE-029A/summary.md). |
| پاسخ مشترک WordPress | ۳۳ سناریوی HTTP در پوستهٔ تنها، افزونهٔ تنها و نصب هم‌زمان، شامل signer، گردش کلید، `304` و `503` در [029B](../P03-MANIFEST-CODE-029B/summary.md). |
| بررسی اجباری در bootstrap و کش | verifier واقعی Android/Desktop در [029D](../P03-MANIFEST-CODE-029D/summary.md)، verifier واقعی مرورگر در [029E](../P03-MANIFEST-CODE-029E/summary.md) و ۵۴ سناریوی نهایی با APK و PWA روی WordPress در [029G](../P03-MANIFEST-CODE-029G/summary.md). |

روی بیلد آزمایشی با pin تعریف‌شده، پاسخ معتبر اعمال و پاسخ بی‌امضا، دست‌کاری‌شده و دارای کلید خارج از مجموعهٔ اعتماد رد شد. گردش کلید، بازآزمایی `304` و قطع اتصال روی همان بیلد بررسی شدند. برای بازتولید از مسیر عادی Gradle و تنظیم signer به [دستورهای 029G](../P03-MANIFEST-CODE-029G/summary.md) مراجعه کنید.

تطبیق ماشینی شواهد با `node docs/evidence/P03-MANIFEST-CODE-029/verify-evidence.cjs` از ریشهٔ مخزن با exit `0` انجام شد. این تطبیق، گزارش HTTP و ماتریس ثبت‌شدهٔ زیرکارت‌ها را بررسی می‌کند. شواهد فنی برای بررسی گیت `022` آماده‌اند و تصمیم تجاری یا رأی گیت در این پذیرش ثبت نشده است.

</div>
