# P10-PWA-SEC-024 — ارسال هدر HTTP `frame-ancestors` CSP روی reverse proxy

- Status: AWAITING_MANUAL_QA
- Phase/Area/Type: P10 / PWA / SEC
- Priority/Risk/Size: P2/MEDIUM / S
- Owner: BOTH
- Completion authority: BOTH
- Depends on: P09-QA-GATE-018
- Requirement source: منتقل‌شده از `P08-PWA-GATE-019` و `P09-QA-GATE-018`

## هدف قابل اندازه‌گیری
انتقال دستور `frame-ancestors` از `<meta http-equiv="Content-Security-Policy">` (که مرورگرها آن را نادیده می‌گیرند) به هدر HTTP واقعی روی reverse proxy (Nginx / Caddy / Cloudflare) در محیط staging و production.

## پذیرش
- پاسخ HTTP صفحه اصلی شامل هدر `Content-Security-Policy` با `frame-ancestors 'none'` (یا allowlist مجاز) باشد.
- warning مربوط به نادیده گرفتن `frame-ancestors` در `<meta>` حذف یا مستند شود و خروجی `curl -I` در `docs/evidence/P10-PWA-SEC-024/` ثبت گردد.

## Completion record
- Removed ignored `frame-ancestors 'none';` from `<meta http-equiv="Content-Security-Policy">` in `composeApp/src/jsMain/resources/index.html`.
- Added Nginx, Caddy, and Apache HTTP security header snippets (`Content-Security-Policy: frame-ancestors 'none';`) to `docs/operations/PWA_DEPLOYMENT_RUNBOOK.md`.
- Evidence: `docs/evidence/P10-PWA-SEC-024/summary.md`.
- Remaining: run `curl -I https://<domain>/` on the real staging/production reverse proxy.
- Final status: AWAITING_MANUAL_QA

- ۲۰۲۶-۱۲-۳۰ · [بررسی جاری و شرط پذیرش](../evidence/P10-PWA-SEC-024/summary.md)
- Final status: AWAITING_MANUAL_QA
