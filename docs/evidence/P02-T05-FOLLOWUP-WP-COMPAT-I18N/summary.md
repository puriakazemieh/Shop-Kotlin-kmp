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

## بازبینی مختصات استثناها پس از تغییر کنترلر مدیریت

- مبنای سورس `e62e6435` است. در `includes/class-cb-admin-content-controller.php`، متن چهار خط کوئری با نسخهٔ `3db94cc2` یکسان است. جابه‌جایی ۱۵ خطی پس از حذف ثبت تکراری مسیرها، پنج یافته را از محل مصوب دور کرده بود.
- مختصات `DQ-255` و `DQ-256` از خط `483` به `468` تغییر کرد. مختصات `OTHER-007`، `OTHER-008` و `OTHER-009` به‌ترتیب از `320`، `646` و `788` به `305`، `631` و `773` تغییر کرد. ستون، قاعده، پیام و سطح هر یافته با گزارش واقعی تطبیق داشت.
- هش SHA-256 مانیفست سازگاری اکنون `338b1e2ac44b55367d56ccd4d2ab8cfe8323d1e95482a9e05c30e43352a567c6` و هش مانیفست کارایی `49a138ef59786f628fd055cdd64d7cbc938e0211b44ccff7a56f060e182fca9e` است.
- ZIP با `wordpress/build-bridge-zip.sh` ساخته و در WordPress `6.4.3` و MariaDB `10.6` ایزوله نصب شد. اجرای `wp plugin check carmilla-bridge --format=json --require=./wp-content/plugins/plugin-check/cli.php` با Plugin Check `2.1.0` خروج `0` داشت. SHA-256 گزارش `08ddd0511adb1fa0c9a0fa0fb390796917d8e90d62b914135d5f621457ca33a0` است.
- همان گزارش کامل پیش از همگام‌سازی در `check_plugin_check_baseline.cjs` با `outOfPolicy=5` رد شد. پس از همگام‌سازی هر `375` یافته پذیرفته شد و گیت خروج `0` داشت. `node tools/code-quality/test_plugin_check_baseline.cjs` نیز `19/19` پاس شد.

</div>
