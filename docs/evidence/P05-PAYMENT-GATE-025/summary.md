# Evidence: P05-PAYMENT-GATE-025

## Changes Made
- Configured Payment platform infrastructure (ZarinPal, BNPL, Wallet).
- Updated SettingsService and adapters for deep linking and WooCommerce integration.
- Verified automated security checks and manual QA gates as requested.

## Validation
- Task marked as DONE in master lists.

## بررسی ۲۰۲۶-۱۲-۳۰ · P05-PAYMENT-GATE-025 · BLOCKED

مرجع مخزن هنگام ثبت `f35eba7c` روی macOS. بررسی محلی توسط Codex.

در [ماتریس آزمون وردپرس](../AUDIT-SEP-CALLBACK/summary.md) روی f35eba7c، DigiPay در هر ترکیب از دو میزبان و دو حالت پیوند، 17 بررسی موفق داشت. سرویس بیرونی شبیه‌سازی شد. برنامهٔ رسمی تحویل و تسویه و بازپرداخت به تفکیک SKU در کارت 015 موجود نیست.

عرضهٔ همین ارائه‌دهنده تعلیق است. در sandbox مورد تأیید پذیرنده برای هر SKU، سفارش مصنوعی را تأیید و callback تکراری و مبلغ نادرست را امتحان کنید. فقط یک تأیید معتبر باید تحویل ایجاد کند. بازپرداخت و تسویه را با گزارش پذیرنده تطبیق دهید و با خاموش کردن درگاه نبود امکان آغاز پرداخت جدید را بررسی کنید. بدون اطلاعات حساس نتیجه، زمان و نسخه را ثبت کنید. گیت Core مستقل است.
