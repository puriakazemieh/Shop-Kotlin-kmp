# Evidence for P07-SEED-DATA-010

- **Task ID:** `P07-SEED-DATA-010`
- **Date:** `2026-12-20`
- **Branch:** `develop`
- **Baseline HEAD:** `f2f6f8fe` (`fix(seed-media): enforce HTTPS, no-userinfo, MIME, license, size, and SHA-256 guards (P07-SEED-CODE-009)`)
- **Final Status:** `DONE`

## Real Bug Found & Fixed
- Added `wordpress/packages/carmilla-core/tests/test-seed-base-pack-010.php` and ran it inside Docker `test-env-wordpress-test-1`.
- **Before fix (`1 passed, 6 failed`, exit `1`):** `wordpress/carmilla-bridge/seeds/base-fa-v1.json` started with a UTF-8 BOM (`EF BB BF`), causing PHP `json_decode()` (and therefore `Carmilla_Importer`) to return `null`!
- **Minimal fix:** Re-encoded `base-fa-v1.json` as UTF-8 **without BOM** (`UTF8Encoding(false)`).
- **Note for subsequent tasks:** Also detected UTF-8 BOM in `shop-fa-v1.json`, `psych-synthetic-fa-v1.json`, and `all-fa-v1.json` — to be stripped and verified in their respective task cards (`011`+).

## Verification Results (Docker `test-env-wordpress-test-1`)
| Check | Result | Exit Code |
| --- | --- | --- |
| `test-seed-base-pack-010.php` (before BOM fix) | `1 passed, 6 failed` | `1` |
| `test-seed-base-pack-010.php` (after BOM fix) | **7 passed, 0 failed** (`pack_id=base-fa-v1`, `version=1.0`, 5 required pages, 6 RTL Persian posts, zero phone/email PII, `dry-run` `create=2/update=0/skip=0/conflict=0`) | `0` |

## Rollback
- Revert commit (`git revert <commit>`) to restore `base-fa-v1.json` and remove `test-seed-base-pack-010.php`.

## Reviewer
- Reviewer: AI Agent (verified live in Docker WordPress container)
- Result: **PASS (`DONE`)**
