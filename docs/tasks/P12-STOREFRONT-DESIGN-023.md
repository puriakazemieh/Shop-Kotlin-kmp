# P12-STOREFRONT-DESIGN-023 — پذیرش artifact واقعی برابری طراحی فروشگاه

- Status: AWAITING_MANUAL_QA
- Phase/Area/Type: P12 / STOREFRONT / DESIGN
- Priority/Risk/Size: P0/HIGH / HIGH / M
- Owner: BOTH
- Completion authority: BOTH
- Depends on: P04-STOREFRONT-CODE-049, P04-WORDPRESS-GATE-037
- استقلال اجرا با مجوز مالک ۲۰۲۶/۱۲/۳۰. پذیرش طراحی می‌تواند با خروجی محلی آغاز شود. تحویل از پنل در گیت 019 محفوظ است.
- Blocks: P12-BUILDER-GATE-019
- Requirement source: درخواست مالک محصول 2026-10-13؛ تکمیل صریح P04-WPTHEME-CODE-030، P08 و P12-BUILDER-CODE-012.

## هدف قابل اندازه‌گیری

این کارت پیاده‌سازی P04 را روی artifactهای واقعی می‌پذیرد؛ قرارداد و کد طراحی در `P04-STOREFRONT-CODE-049` ساخته می‌شوند. فروشگاه Theme WordPress و Kotlin build‌شده باید طبق همان قرارداد و stateهای فروشگاه دیده شوند؛ این به معنی embed کردن KMP در WordPress نیست.

## خروجی و معیار پذیرش

- design contract نسخه‌دار P04 برای رنگ، typography، spacing، card، navigation، RTL و breakpointها بدون drift استفاده شود.
- صفحه‌های catalog، detail، cart، empty/loading/error و حالت feature-off در Theme، PWA و Android build‌شده golden screenshot داشته باشند.
- داده synthetic واحد از Woo/REST در هر سه client نشان داده شود؛ فیلد یا قیمت canonical متفاوت نباشد.
- اختلاف عمدی platform-native مستند شود؛ شباهت مبهم یا "تقریباً مشابه" معیار PASS نیست.

## محدوده و منع‌ها

- مجاز: artifact،harness،golden/evidence و مستندات پذیرش.
- ممنوع: ساخت contract یا refactor UI پایه؛ آن‌ها به P04 تعلق دارند. همچنین clone کردن UI Kotlin داخل WordPress، secret/PII، یا ادعای parity iOS/Desktop پیش از Gateهای P16/P17 ممنوع است.

## Verification

- characterization و visual-regression با viewportهای RTL موبایل/desktop؛ command و artifact در Evidence ثبت شود.
- UAT انسانی: WordPress Theme،PWA و Android با catalog synthetic یکسان باز شوند؛ مسیر cart و خطای شبکه نیز مقایسه شود.
- Success: تفاوت خارج از specification وجود نداشته باشد و هر exception ownerدار باشد.

## Evidence و وضعیت

- مسیر: `docs/evidence/P12-STOREFRONT-DESIGN-023/`
- تا ثبت tester/date/build/fingerprint و تأیید انسانی، Status باید `AWAITING_MANUAL_QA` بماند.

## Completion record

- ۲۰۲۶/۱۲/۳۱ · Codex · [تغییرات، آزمون، محدودیت و بازگشت](../evidence/P12-STOREFRONT-DESIGN-023/summary.md)
- Final status: AWAITING_MANUAL_QA
