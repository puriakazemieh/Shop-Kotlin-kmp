# بازآزمایی ماتریس پیام‌رسانی

نگاشت SMS با درخواست HTTPS واقعی روی ZIP فعلی در سه میزبان پاس شد. مدارک این بخش در [P06-MESSAGE-CODE-005](../P06-MESSAGE-CODE-005/shared-sms-mapping.md) ثبت شده است.

همان ZIP در آزمون ذخیرهٔ job با WooCommerce `8.9.3` و WordPress `6.4.3` مردود شد. Theme-only صف نداشت و در دو میزبان دیگر payload کامل در آرگومان ذخیره می‌شد. فرمان، نسخه‌ها و خروجی redacted در [بازآزمایی صف](../P06-MESSAGE-CODE-011/queue-recheck.md) ثبت شده است. معیار یک‌بارگی، حفاظت از PII و خاموشی قابلیت برای worker مشترک تا رفع `P06-MESSAGE-CODE-011` باز است.
