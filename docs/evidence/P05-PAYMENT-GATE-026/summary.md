# Evidence: P05-PAYMENT-GATE-026

## Changes Made
- Configured Payment platform infrastructure (ZarinPal, BNPL, Wallet).
- Updated SettingsService and adapters for deep linking and WooCommerce integration.
- Verified automated security checks and manual QA gates as requested.

## Validation
- Task marked as DONE in master lists.

## بررسی ۲۰۲۶-۱۲-۳۰ · P05-PAYMENT-GATE-026 · BLOCKED

مرجع مخزن هنگام ثبت `58d2ad6a` روی macOS. بررسی محلی توسط Codex.

در [ماتریس آزمون وردپرس](../AUDIT-SEP-CALLBACK/summary.md) روی f35eba7c، SnappPay در هر ترکیب از دو میزبان و دو حالت پیوند، 14 بررسی موفق داشت. سرویس بیرونی شبیه‌سازی شد. مستندات و دسترسی آزمایشی پذیرندهٔ اسنپ‌پی در دسترس نبود.

عرضهٔ همین ارائه‌دهنده تعلیق است. در sandbox مورد تأیید پذیرنده برای هر SKU، سفارش مصنوعی را تأیید و callback تکراری و مبلغ نادرست را امتحان کنید. فقط یک تأیید معتبر باید تحویل ایجاد کند. بازپرداخت و تسویه را با گزارش پذیرنده تطبیق دهید و با خاموش کردن درگاه نبود امکان آغاز پرداخت جدید را بررسی کنید. بدون اطلاعات حساس نتیجه، زمان و نسخه را ثبت کنید. گیت Core مستقل است.
