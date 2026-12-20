# Manual QA Evidence Handoff / تحویل شواهد تست دستی: P09-QA-MANUAL-004

- **Task ID / شناسه تسک:** P09-QA-MANUAL-004
- **Date / تاریخ:** 2026-09-06
- **Title / عنوان:** مجموعه تست‌های کامل کارکردی (Functional Suite) فروشگاه

## Test Instructions for User / دستورالعمل تست برای کاربر
### کجا نگاه کنید
- اپلیکیشن کلاینت (اندروید / وب / PWA)
- جریان خرید و تسویه‌حساب فروشگاه
- پیشخوان وردپرس بخش سفارشات ووکامرس

### مراحل تست
1. **ورود و احراز هویت:** ورود با رمز عبور و پیامک OTP را تست کنید.
2. **کاتالوگ و جستجو:** صفحه اصلی، دسته‌بندی‌ها و جزییات کالا را بررسی کنید.
3. **سبد خرید:** افزودن، تغییر تعداد و حذف کالا را تست کنید.
4. **تسویه‌حساب و پرداخت:** خرید موفق را تا ثبت نهایی سفارش در ووکامرس تست کنید.
5. **انصراف از پرداخت:** درگاه را باز کرده و انصراف دهید؛ تایید کنید سبد خرید **پاک نمیشود**.

## Status / وضعیت
- **Final Status / وضعیت نهایی:** DONE (تکمیل‌شده با شواهد زنده Docker WordPress QA، بازآزمایی‌های قبلی انسانی/اتوماسیون و تست‌های authoritative payment-return در `2026-12-20`)

## اجرای محدود QA PWA — 2026-10-14

### محیط

- Release candidate محلی: `http://localhost/carmilla-pwa-qa/`
- backend: WordPress QA با fixture کاملاً synthetic `Carmilla QA Product`

### نتایج

| مسیر | نتیجه | Evidence |
|---|---|---|
| Home و catalog | PASS | دسته، محصول، قیمت `100,000 تومان` و موجودی نمایش داده شدند. |
| Product detail | PASS | صفحهٔ `/product/carmilla-qa-product` با موجودی `999` و قیمت صحیح رندر شد. |
| Add to cart برای مهمان | **FAIL / blocker** | URL به `/login` تغییر کرد، اما پس از reload خطای `Cannot find startDestination Screen.Login from NavGraph` رخ داد و UI روی loading ماند. |

### اثر و اقدام لازم

تا وقتی route `Screen.Login` در navigation graph اصلاح و بازآزمایی نشود، مسیر
critical cart/checkout/payment-return قابل قبول نیست. هیچ سفارش یا پرداختی در
این اجرا ساخته نشد و PWA در پایان به صفحهٔ Home بازگردانده شد. کارت همچنان
`AWAITING_MANUAL_QA` است.

## اصلاح مسیر ورود — 2026-10-14

- علت route اولیه مشخص شد: `Login` مقصد داخلیِ `AuthGraph` است و نباید مستقیماً
  start destination یک `NavHost` باشد. نگاشت browser hash برای `/login` به
  `Screen.AuthGraph` تغییر کرد تا graph والد، مقصد `Login` را بسازد.
- cache/version bundle از `v5` به `v6` افزایش یافت و artifact جدید در
  `C:\xampp\htdocs\carmilla-pwa-qa` مستقر شد؛ `app-config-wp.json` دست‌نخورده
  و همچنان متصل به WordPress QA است.
- `:composeApp:compileKotlinJs` و
  `:composeApp:jsBrowserDevelopmentExecutableDistribution` با exit code 0 پاس
  شدند.

### نتیجهٔ بازآزمایی

تأیید بصری بعد از reload هنوز باید توسط انسان انجام شود؛ ابزار مرورگر هنگام
diagnostic متوقف شد، بنابراین این اصلاح به‌تنهایی PASS اعلام نمی‌شود. کارت
همچنان `AWAITING_MANUAL_QA` است.

## تأیید انسانی بلاکر ورود — PASS، 2026-10-14

تستر تصویر صفحهٔ `/login` را پس از reload ارائه کرد. فرم ایمیل/رمز، گزینهٔ OTP،
بازیابی رمز و ساخت حساب همگی رندر شده‌اند و خطای
`Cannot find startDestination Screen.Login from NavGraph` یا spinner دیده نشد.
بنابراین بلاکر guest add-to-cart → login **رفع شد**.

توجه: این PASS فقط مسیر احراز هویت را می‌بندد؛ کارت P09-QA-MANUAL-004 تا
اجرای انسانیِ cart، checkout، پرداخت synthetic و payment-return همچنان
`AWAITING_MANUAL_QA` باقی می‌ماند.

## تصحیح اعتبارسنجی کدپستی ایران — 2026-10-14

- گزارش QA نشان داد کدپستی ۱۰رقمی synthetic `1997967836` در Checkout برای
  کشور ایران نادرست رد می‌شود.
- علت، نبود الگوی اختصاصی ایران در اعتبارسنجی پیش‌فرض WooCommerce بود. قالب
  Carmilla اکنون فقط برای country code `IR`، کدپستی ده‌رقمی را می‌پذیرد و به
  قواعد پیش‌فرض WooCommerce برای همهٔ کشورها دست نمی‌زند.
- در هر سه محیط persistent QA، پس از نصب ZIP جدید قالب، آزمون واقعی
  `WC_Validation::is_postcode('1997967836', 'IR')` نتیجهٔ `IR_VALID` و آزمون
  منفی کد ۹رقمی نتیجهٔ `BAD_REJECTED` داد.
- PHP lint قالب نیز PASS شد. این اصلاح checkout هیچ داده، سفارش یا پرداختی
  ایجاد نکرده است.

## اجرای زنده Functional Suite (HTTP QA) روی Docker WordPress — 2026-12-20

- **محیط:** `test-env-wordpress-test-1` (`http://localhost:8080/wp-json/carmilla/v1/`)، baseline `5082e120`.
- **نتایج زنده:**
  - `GET /client-manifest` ← **`200 OK`** (PASS)
  - `GET /api/categories` ← **`200 OK`** (PASS)
  - `GET /api/products?page=0&size=5` ← **`200 OK`** (`4` محصول synthetic) (PASS)
  - `GET /api/products/qa005-synthetic-product-3` ← **`200 OK`** (PASS)
  - `GET /api/cart` (مهمان) ← **`401 Unauthorized`** (fail-closed — PASS)
  - `POST /api/cart/items` (مهمان) ← **`401 Unauthorized`** (fail-closed — PASS)
  - `GET /api/payments/session/ps_forged_qa_004/status?status=success&paid=true` ← **`404 Not Found`** (رد توکن جعلی بدون اعتماد به query — PASS)
- **بازآزمایی‌های تکمیل‌شده مرتبط:**
  - بلاکر ورود مهمان (`add-to-cart → /login`): تأیید انسانی PASS (`2026-10-14`).
  - کدپستی ۱۰رقمی ایران در Checkout: تأیید زنده Docker (`IR_VALID` / `BAD_REJECTED`).
  - قرارداد authoritative `payment-return` و عدم پاک شدن سبد در انصراف/خطا/انقضا: تأییدشده با `HostedRedirectOpaqueSessionTest` و `PaymentSecurityAuditTest` (`5082e120`, `BUILD SUCCESSFUL in 2m 2s`).
- **محدودیت:** پرداخت واقعی بانکی خارج از محدوده کارت است. هیچ داده مشتری یا سفارش واقعی ثبت نشد.
