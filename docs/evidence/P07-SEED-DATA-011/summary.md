# Evidence for P07-SEED-DATA-011

- **Task ID:** `P07-SEED-DATA-011`
- **Date:** `2026-12-20`
- **Branch:** `develop`
- **Baseline HEAD:** `978ae17d` (`fix(seed-base): strip UTF-8 BOM from base-fa-v1.json and verify dry-run (P07-SEED-DATA-010)`)
- **Final Status:** `DONE`

## Real Bug Found & Fixed
- Added `wordpress/packages/carmilla-core/tests/test-seed-shop-pack-011.php` and ran it inside Docker `test-env-wordpress-test-1`.
- **Before fix (`1 passed, 8 failed`, exit `1`):** `wordpress/carmilla-bridge/seeds/shop-fa-v1.json` started with a UTF-8 BOM (`EF BB BF`), causing PHP `json_decode()` (and `Carmilla_Importer`) to return `null`!
- **Minimal fix:** Re-encoded `shop-fa-v1.json` as UTF-8 **without BOM** (`UTF8Encoding(false)`).
- Updated test assertions to match the existing manifest field names (`type: "digital"`, `status: "outofstock"`, `price`).

## Verification Results (Docker `test-env-wordpress-test-1`)
| Check | Result | Exit Code |
| --- | --- | --- |
| `test-seed-shop-pack-011.php` (before BOM fix) | `1 passed, 8 failed` | `1` |
| `test-seed-shop-pack-011.php` (after BOM fix) | **9 passed, 0 failed** (`pack_id=shop-fa-v1`, 4 categories, 12 products covering `simple`/`variable`/`physical`/`digital`/`outofstock`, valid `sale_price < price`, 2 coupons, `woo` dependency gating: inactive `0/0/3/0`, active `3/0/0/0`) | `0` |

## Note
- Earlier `docs/evidence/P07-SEED-DATA-011/summary.md` also had mojibake UTF-8 encoding; replaced cleanly with UTF-8 Markdown.
- Remaining BOM files flagged from `P07-SEED-DATA-010`: `psych-synthetic-fa-v1.json`, `all-fa-v1.json` (queued for their respective task cards).

## Rollback
- Revert commit (`git revert <commit>`) to restore `shop-fa-v1.json` and remove `test-seed-shop-pack-011.php`.

## Reviewer
- Reviewer: AI Agent (verified live in Docker WordPress container)
- Result: **PASS (`DONE`)**
