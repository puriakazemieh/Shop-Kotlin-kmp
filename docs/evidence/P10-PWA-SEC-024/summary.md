# Evidence for P10-PWA-SEC-024 — Move `frame-ancestors` CSP to HTTP Reverse Proxy Header

- **Task ID:** `P10-PWA-SEC-024`
- **Date:** `2026-12-21`
- **Branch:** `develop`
- **Status:** `AWAITING_MANUAL_QA` *(source cleanup & reverse-proxy config completed; live `curl -I` check awaits real staging/production reverse proxy)*

## Completed Changes
1. **`composeApp/src/jsMain/resources/index.html`:** Removed ignored `frame-ancestors 'none';` directive from `<meta http-equiv="Content-Security-Policy">` to eliminate browser console warnings.
2. **`docs/operations/PWA_DEPLOYMENT_RUNBOOK.md`:** Added ready-to-deploy HTTP security header blocks for **Nginx**, **Caddy**, and **Apache** setting `Content-Security-Policy: frame-ancestors 'none';`, `X-Frame-Options: DENY`, `X-Content-Type-Options: nosniff`, and `Referrer-Policy: strict-origin-when-cross-origin`.

## Remaining Check (Needs Live Reverse Proxy)
- After deploying to staging/production, run `curl -I https://<your-domain>/` and confirm `Content-Security-Policy: frame-ancestors 'none';` is present in the HTTP response headers, then record redacted output here.

## بررسی ۲۰۲۶-۱۲-۳۰ · P10-PWA-SEC-024 · AWAITING_MANUAL_QA

مرجع مخزن هنگام ثبت `4bf2f1be` روی macOS. بررسی محلی توسط Codex.

[خروجی پالایش‌شدهٔ HTTP محلی](headers.txt) از آزمون Apache در این نشست، وضعیت ۲۰۰ و هدر frame-ancestors را نشان می‌دهد. این شاهد مربوط به reverse proxy محیط نهایی نیست. در index.html منبع، دستور frame-ancestors در meta وجود ندارد.

روی نشانی تأییدشدهٔ staging و مقصد انتشار، curl -I را روی صفحهٔ اصلی اجرا کنید. در آخرین پاسخ پس از redirect باید Content-Security-Policy حاوی frame-ancestors 'none' یا فهرست مجاز تأییدشده وجود داشته باشد. در Chrome نیز نبود هشدار meta را بررسی کنید. فقط سطر وضعیت و هدرهای سیاست را ذخیره کنید.
