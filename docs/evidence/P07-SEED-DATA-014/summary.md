# Evidence for P07-SEED-DATA-014

- **Task ID:** `P07-SEED-DATA-014`
- **Date:** `2026-12-20`
- **Branch:** `develop`
- **Baseline HEAD:** `013ab841` (`test(seed-clinic): verify clinic-public-fa-v1 synthetic pack and gating (P07-SEED-DATA-013)`)
- **Final Status:** `DONE`

## Real Bug Found & Fixed
- Added `wordpress/packages/carmilla-core/tests/test-seed-psych-pack-014.php` and ran it inside Docker `test-env-wordpress-test-1`.
- **Before fix (`1 passed, 7 failed`, exit `1`):** `wordpress/carmilla-bridge/seeds/psych-synthetic-fa-v1.json` started with a UTF-8 BOM (`EF BB BF`), causing PHP `json_decode()` (and `Carmilla_Importer`) to return `null`.
- **Minimal fix:** Re-encoded `psych-synthetic-fa-v1.json` as UTF-8 **without BOM** (`UTF8Encoding(false)`).
- Updated test regex scan to inspect `chunks` payload (not the explanatory `notes` metadata stating no MMPI/BDI are used).

## Verification Results (Docker `test-env-wordpress-test-1`)
| Check | Result | Exit Code |
| --- | --- | --- |
| `test-seed-psych-pack-014.php` (before BOM fix) | `1 passed, 7 failed` | `1` |
| `test-seed-psych-pack-014.php` (after BOM fix) | **8 passed, 0 failed** (`pack_id=psych-synthetic-fa-v1`, non-diagnostic `psych-disclaimer` page, 2 synthetic assessments, zero copyrighted instruments in payload, zero response/result chunks & PII, `psych.assessment` gating: inactive `0/0/2/0`, active `2/0/0/0`) | `0` |

## Rollback
- Revert commit (`git revert <commit>`) to restore `psych-synthetic-fa-v1.json` and remove `test-seed-psych-pack-014.php`.

## Reviewer
- Reviewer: AI Agent (verified live in Docker WordPress container)
- Result: **PASS (`DONE`)**
