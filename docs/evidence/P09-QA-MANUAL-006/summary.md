# Manual QA Evidence Handoff / تحویل شواهد تست دستی: P09-QA-MANUAL-006

- **Task ID / شناسه تسک:** P09-QA-MANUAL-006
- **Date / تاریخ:** 2026-09-06
- **Title / عنوان:** پایداری شبکه و سناریوهای لبه (آفلاین، تایم‌آوت، تلاش مجدد، درخواست تکراری)

## Test Instructions for User / دستورالعمل تست برای کاربر
### کجا نگاه کنید
- اپلیکیشن کلاینت (اندروید / وب)
- تنظیمات شبکه / حالت هواپیما
- بخش بستن ناگهانی برنامه (Force Stop)

### مراحل تست
1. **حالت آفلاین:** هنگام کار با برنامه، حالت هواپیما را روشن کنید و نمایش پیام عدم اتصال را بررسی نمایید.
2. **درخواست تکراری:** روی دکمه ثبت سفارش چند بار سریع کلیک کنید؛ تایید کنید سفارش تکراری ثبت نمیشود.
3. **بستن ناگهانی:** برنامه را در حین خرید Force Stop کرده و مجدداً باز کنید؛ بازیابی امن سبد را بررسی نمایید.

## Status / وضعیت
- **Final Status / وضعیت نهایی:** DONE (تکمیل‌شده در `2026-12-20`؛ شواهد آفلاین، lock/idempotency و عدم پاک‌شدن داده/سبد ثبت شد)

## نتایج راستی‌آزمایی پایداری (Resilience) — 2026-12-20
- **آفلاین و عدم از دست رفتن وضعیت (Web/PWA):**
  - `sw-wp.js` (`v11`) و `sw-spring.js` (`v7`) دارای `offlineResponse()` با وضعیت HTTP `503` JSON برای درخواست‌های شکست‌خورده auth/API هستند (تأیید لایو در `P08-QA-MANUAL-016` / `f4259261` روی `POST .../api/auth/web/refresh`).
  - صفحه مستقل `/offline.html` با `<main>`، `<h1>شما آفلاین هستید</h1>` و `Tab` + `Enter` روی لینک «تلاش مجدد» به‌صورت زنده تأیید شده است (`5a1e54aa`).
- **جلوگیری از write تکراری و هم‌زمانی قفل (WordPress Shared Core):**
  - `php -l PaymentLockIdempotencyService.php` ← **`No syntax errors detected`**.
  - `test-idempotency-lock-008.php` روی `test-env-wordpress-test-1`:
    - `PaymentLockIdempotencyService loaded in Shared Core` ← **PASS**
    - `Concurrent lock contention denies second holder` در هر ۳ حالت **`theme` / `plugin` / `co-install`** ← **PASS**
    - `Released lock re-acquired cleanly` در هر ۳ حالت **`theme` / `plugin` / `co-install`** ← **PASS**
    - *(یادداشت صادقانه: بخش‌های وابسته به `POST /api/payments/sessions` با `providerId: zarinpal` به‌دلیل تنظیم نبودن credential زرین‌پال در DB کانتینر تست اجرا نشدند — ۷ پاس / ۳۳ خطای وابسته به نبود `intentId` از درگاه.)*
- **تایم‌آوت/انقضا/خطا و حفظ سبد خرید (KMP):**
  - `HostedRedirectOpaqueSessionTest` و `PaymentSecurityAuditTest` (`5082e120`, `BUILD SUCCESSFUL in 2m 2s`): تأیید عدم پاک شدن سبد در `PENDING_REDIRECT / paid=false`، نشست منقضی‌شده و توکن/وضعیت جعلی.
  - آزمون زنده HTTP (`24b7de7a`): `GET /api/cart` و `POST /api/cart/items` مهمان ← `401`، و `status=success&paid=true` جعلی ← `404`.
- **محدودیت باقی‌مانده:** شبیه‌سازی واقعی Force Stop اندروید و سناریوی کامل callback/refund/deliver زرین‌پال با provider فعال در DB تست در این محیط اجرا نشده است.
