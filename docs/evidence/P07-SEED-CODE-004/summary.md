# Evidence for P07-SEED-CODE-004

- **Task ID:** `P07-SEED-CODE-004`
- **Date:** `2026-12-20`
- **Branch:** `develop`
- **Baseline HEAD:** `707162b5` (`test(seed-data): verify seed_runs/seed_objects registry and multisite isolation (P07-SEED-DATA-003)`)
- **Final Status:** `DONE`

## Verification Results (Docker `test-env-wordpress-test-1`)
Added `wordpress/packages/carmilla-core/tests/test-seed-dry-run-004.php` verifying `Carmilla_Importer::process_import(true)` vs `process_import(false)` across all 3 lifecycle states:
1. **Initial create:** `preview === real` (`create=2, update=0, skip=1, conflict=0`), zero DB/state/cursor/lock writes during `dry_run`.
2. **Idempotent re-run:** `preview === real` (`create=0, update=0, skip=3, conflict=0`).
3. **Modified chunk checksum (update):** `preview === real` (`create=0, update=1, skip=2, conflict=0`).

| Test | Result | Exit Code |
| --- | --- | --- |
| `wordpress/packages/carmilla-core/tests/test-seed-dry-run-004.php` | **7 passed, 0 failed** | `0` |

## Rollback
- Revert commit (`git revert <commit>`) to remove the verification test and doc updates. Zero runtime or DB schema changes.

## Reviewer
- Reviewer: AI Agent (verified live in Docker WordPress container)
- Result: **PASS (`DONE`)**
