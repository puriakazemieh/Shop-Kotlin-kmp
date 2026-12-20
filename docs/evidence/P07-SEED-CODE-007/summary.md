# Evidence for P07-SEED-CODE-007

- **Task ID:** `P07-SEED-CODE-007`
- **Date:** `2026-12-20`
- **Branch:** `develop`
- **Baseline HEAD:** `7faab201` (`test(seed-resume): verify lock, mid-import interruption, cursor, and resume (P07-SEED-CODE-006)`)
- **Final Status:** `DONE`

## Verification Results (Docker `test-env-wordpress-test-1`)
Added `wordpress/packages/carmilla-core/tests/test-seed-rollback-007.php` verifying `Carmilla_Importer::rollback_import()`:
1. Created 1 unrelated customer post, imported 2 seed posts + 2 seed options.
2. Modified 1 seed post (`post_title` + `post_modified`) and 1 seed option to simulate customer edits.
3. Executed `rollback_import()`:
   - `deleted = 2` (unmodified seed post & unmodified seed option removed; registry row deleted).
   - `skipped_modified = 2` (customer-modified post & option strictly preserved).
   - Unrelated customer post completely untouched.
   - `carmilla_import_state` and `carmilla_import_cursor` cleared cleanly.

| Test | Result | Exit Code |
| --- | --- | --- |
| `wordpress/packages/carmilla-core/tests/test-seed-rollback-007.php` | **10 passed, 0 failed** | `0` |

## Rollback
- Revert commit (`git revert <commit>`) to remove the verification test and doc updates. Zero runtime or DB schema changes.

## Reviewer
- Reviewer: AI Agent (verified live in Docker WordPress container)
- Result: **PASS (`DONE`)**
