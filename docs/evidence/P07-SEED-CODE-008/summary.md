# Evidence for P07-SEED-CODE-008

- **Task ID:** `P07-SEED-CODE-008`
- **Date:** `2026-12-20`
- **Branch:** `develop`
- **Baseline HEAD:** `32885b9d` (`test(seed-rollback): verify selective rollback preserves customer data (P07-SEED-CODE-007)`)
- **Final Status:** `DONE`

## Verification Results (Docker `test-env-wordpress-test-1`)
Added `wordpress/packages/carmilla-core/tests/test-seed-deps-008.php` verifying feature snapshot & dependency-aware import in `Carmilla_Importer::is_feature_active()`:
1. Enabled feature with satisfied dependencies (`core`) imports cleanly (`create=1`).
2. Disabled feature (`loyalty_off_008`) produces **0 options, 0 pages, 0 registry rows**.
3. Active feature (`messaging`) with missing dependency (`missing_dep_008`) produces **0 options, 0 pages, 0 registry rows**.
4. Enabling `missing_dep_008` on a subsequent run imports only its 2 chunks (`create=2, skip=3, update=0`) while skipping already-imported `core` and still-disabled `loyalty_off_008`.

| Test | Result | Exit Code |
| --- | --- | --- |
| `wordpress/packages/carmilla-core/tests/test-seed-deps-008.php` | **9 passed, 0 failed** | `0` |

## Rollback
- Revert commit (`git revert <commit>`) to remove the verification test and doc updates. Zero runtime or DB schema changes.

## Reviewer
- Reviewer: AI Agent (verified live in Docker WordPress container)
- Result: **PASS (`DONE`)**
