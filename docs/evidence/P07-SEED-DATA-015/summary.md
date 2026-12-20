# Evidence for P07-SEED-DATA-015

- **Task ID:** `P07-SEED-DATA-015`
- **Date:** `2026-12-20`
- **Branch:** `develop`
- **Baseline HEAD:** `fe2d9f82` (`fix(seed-psych): strip UTF-8 BOM from psych-synthetic-fa-v1.json and verify gating (P07-SEED-DATA-014)`)
- **Final Status:** `DONE`

## Real Bug Found & Fixed
- Added `wordpress/packages/carmilla-core/tests/test-seed-all-pack-015.php` and ran it inside Docker `test-env-wordpress-test-1`.
- **Before fix (`1 passed, 4 failed`, exit `1`):** `wordpress/carmilla-bridge/seeds/all-fa-v1.json` started with a UTF-8 BOM (`EF BB BF`), causing PHP `json_decode()` (and `Carmilla_Importer`) to return `null`.
- **Minimal fix:** Re-encoded `all-fa-v1.json` as UTF-8 **without BOM** (`UTF8Encoding(false)`).
- With this fix, **all 6 seed manifests** in `wordpress/carmilla-bridge/seeds/` are now clean, BOM-free UTF-8 JSON.

## Verification Results (Docker `test-env-wordpress-test-1`)
| Check | Result | Exit Code |
| --- | --- | --- |
| `test-seed-all-pack-015.php` (before BOM fix) | `1 passed, 4 failed` | `1` |
| `test-seed-all-pack-015.php` (after BOM fix) | **5 passed, 0 failed** (`pack_id=all-fa-v1`, `includes[]` composition with zero duplicate inline chunks, default core-only `create=2/skip=15`, all 5 features active `create=17/skip=0`, duplicate+self-cycle resolves `base-fa-v1.json` exactly once `create=2`) | `0` |

## Rollback
- Revert commit (`git revert <commit>`) to restore `all-fa-v1.json` and remove `test-seed-all-pack-015.php`.

## Reviewer
- Reviewer: AI Agent (verified live in Docker WordPress container)
- Result: **PASS (`DONE`)**
