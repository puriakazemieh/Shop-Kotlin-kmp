<div dir="rtl" align="right">

# شواهد `P02-T05-FOLLOWUP-WP-COMPAT-I18N` — بازتولید قفل ۱۲ موردی روی Windows

- **تاریخ:** ۲۰۲۶-۱۲-۲۷
- **کامیت مبنا:** `5b6d21a5` (شاخهٔ `feature`، حاوی قاعدهٔ `.gitattributes` برای `docs/evidence/*/approved-findings.json` و `docs/evidence/*/ledger.json`)
- **محیط:** Windows، Git با `core.autocrlf=true` (`file:C:/Program Files/Git/etc/gitconfig`)، Node.js `v24.16.0`
- **وضعیت:** `DONE`

## راستی‌آزمایی EOL و هش SHA-256

| مورد | نتیجه |
| --- | --- |
| فایل مانیفست | `docs/evidence/P02-T05-FOLLOWUP-WP-COMPAT-I18N-APPROVED-12-20261227/approved-findings.json` |
| `git ls-files --eol` | `i/lf w/lf attr/text eol=lf` |
| SHA-256 اندازه‌گیری‌شده | `a9df12f1b3862e4330c8730f18cb874b5f27dc3644dbf3180dd58dcb9256b56f` |
| تطابق با قفل `check_plugin_check_baseline.cjs` | مطابق (بدون تغییر محتوای استثناها یا هش) |

## آزمون رسمی

- **دستور:** `node tools/code-quality/test_plugin_check_baseline.cjs`
- **کد خروج:** `0`
- **نتیجه:** **۱۹/۱۹ سناریو پاس** (`PASS all baseline scenarios`) شامل رد ورودی‌های دست‌کاری‌شده (`current ledger tamper rejected`، `current report tamper rejected`، `duplicate or tampered ledger rejected`، `message mutation rejected`، `version drift rejected`، `malformed baseline rejected` و `missing ledger/report rejected`).

## یادداشت

- تصمیم مصوب ۱۲ استثنا دست‌نخورده حفظ شده است: [decision.md](../P02-T05-FOLLOWUP-WP-COMPAT-I18N-APPROVED-12-20261227/decision.md).
- اجرای تازهٔ GitHub Actions روی کامیت حاوی `.gitattributes` پس از push در ارزیابی مجدد `P02-CI-CODE-010` بررسی می‌شود.

</div>
