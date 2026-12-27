<div dir="rtl" align="right">

# شواهد `P02-T05-FOLLOWUP-CLINIC` — رفع CRLF مانیفست‌های Plugin Check روی Windows

- **تاریخ:** ۲۰۲۶-۱۲-۲۷
- **مبنای سورس:** شاخهٔ `feature`، کامیت پایه `a39ded59`
- **محیط:** Windows، Git با `core.autocrlf=true` (`file:C:/Program Files/Git/etc/gitconfig`)، Node.js `v24.16.0`
- **تغییر سطح مخزن:** [.gitattributes](../../../.gitattributes)
  - افزودن `docs/evidence/*/approved-findings.json text eol=lf`
  - افزودن `docs/evidence/*/ledger.json text eol=lf` (برای جلوگیری از drift هش `P02-CI-CODE-010C3C4D/ledger.json` در checkout ویندوز)

> محتوای استثناها، هش‌های مورد انتظار SHA-256 و سخت‌گیری گیت در `tools/code-quality/check_plugin_check_baseline.cjs` بدون هیچ تغییری حفظ شدند.

## راستی‌آزمایی EOL و هش SHA-256 تحت `core.autocrlf=true`

پس از حذف و checkout تازهٔ `docs/evidence` با `-c core.autocrlf=true`:

| مانیفست | وضعیت EOL | هش SHA-256 | تطابق با قفل |
| --- | --- | --- | --- |
| `P02-T05-FOLLOWUP-CLINIC-APPROVED-11-20261227/approved-findings.json` | `i/lf w/lf attr/text eol=lf` | `b08b04b32d86168da9574d29a3001aac8dc3254430b9a12c959a7554174c0250` | مطابق |
| `P02-T05-FOLLOWUP-MIGRATION-IMPORT-APPROVED-29-20261227/approved-findings.json` | `i/lf w/lf attr/text eol=lf` | `a234247a54b52ef5e5f9c8376bd91f6c14023fc77103d684a91c719298e21130` | مطابق |
| `P02-T05-FOLLOWUP-WP-COMPAT-I18N-APPROVED-12-20261227/approved-findings.json` | `i/lf w/lf attr/text eol=lf` | `a9df12f1b3862e4330c8730f18cb874b5f27dc3644dbf3180dd58dcb9256b56f` | مطابق |
| `P02-T05-FOLLOWUP-SLOW-QUERIES-APPROVED-35-20261227/approved-findings.json` | `i/lf w/lf attr/text eol=lf` | `95b51f3d402fc47d0c578ebd70ce28eb4726c60d613be45db143b39a3987af8b` | مطابق |
| `P02-T05-OWNER-APPROVED-215-20261226/approved-findings.json` | `i/lf w/lf attr/text eol=lf` | — (پاس در تست) | مطابق |
| `P02-CI-CODE-010C3C4D/ledger.json` | `i/lf w/lf attr/text eol=lf` | — (پاس در تست) | مطابق |

## نتیجهٔ آزمون رسمی `node tools/code-quality/test_plugin_check_baseline.cjs`

- **کد خروج:** `0`
- **نتیجه:** **۱۹/۱۹ سناریو پاس** (`PASS all baseline scenarios`) شامل موارد مثبت و منفی:
  - `approved subset`، `current shipped reviewed report`، `resolved finding may disappear`، `fixture ledgers accepted`
  - رد ورودی‌های دست‌کاری‌شده/غیرمجاز: `current report new finding rejected`، `unresolved P02 finding rejected`، `new security`، `new DB`، `new other`، `message mutation rejected`، `duplicate report finding rejected`، `empty report rejected`، `missing report rejected`، `version drift rejected`، `malformed baseline rejected`، `current ledger tamper rejected`، `current report tamper rejected`، `duplicate or tampered ledger rejected`، `missing ledger rejected`.

## یادداشت صادقانه دربارهٔ CI و کامیت

- در [اجرای PR شمارهٔ ۴۴](https://github.com/puriakazemieh/Shop-Kotlin-kmp/actions/runs/52101856242) (روی `81a071cf`، مانیفست‌های یکسان با همان هش‌ها) هر پنج job کیفیت از جمله `WordPress Plugin Check` سبز بوده‌اند.
- تغییر محلی `.gitattributes` هنوز push نشده و اجرای جدید GitHub Actions پس از push روی PR بررسی و در `P02-CI-CODE-010` ثبت می‌شود.
- یادداشت فنی: در اجرای دستور `task-133` به‌دلیل خطای `sh.exe` در `git clone` محلی، یک کامیت موقت `e0f49559` روی ریشه ایجاد شد که بلافاصله با `git reset --mixed HEAD~1` به `a39ded59` برگردانده شد و تمام تغییرات درخت کاری بدون هیچ از‌دست‌رفتنی حفظ شدند.

</div>
