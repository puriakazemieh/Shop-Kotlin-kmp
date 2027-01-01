# AUDIT-P06-PHP74 — سازگاری آزمون تنظیمات پیام با PHP 7.4

- Status: DONE
- Size: XS
- Depends on: AUDIT-P06
- Scope: فقط کلاس ساختگی WP_Error در wordpress/packages/carmilla-core/tests/smoke-message-secret-key.php.
- Acceptance: هر دو حالت keyed و keyless روی PHP 7.4 و 8.1 پاس شوند و lint سه مسیر محصول در PHP 7.4 بدون خطای نحوی باشد.
- Evidence: docs/evidence/AUDIT-P06-PHP74/summary.md شامل فرمان، مبنا و نتیجه. بازگشت فقط با برگرداندن تغییر همین fixture.

## Completion record

- 2026-12-30 — [نتیجه و محدودیت ممیزی](../evidence/AUDIT-P06-PHP74/summary.md)
- Final status: DONE
