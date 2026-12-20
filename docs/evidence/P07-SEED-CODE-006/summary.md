# Evidence for P07-SEED-CODE-006

- **Task ID:** `P07-SEED-CODE-006`
- **Date:** `2026-12-20`
- **Branch:** `develop`
- **Baseline HEAD:** `e63affe5` (`test(seed-upsert): verify stable seed_id lookup and customer edit preservation (P07-SEED-CODE-005)`)
- **Final Status:** `DONE`

## Verification Results (Docker `test-env-wordpress-test-1`)
Added `wordpress/packages/carmilla-core/tests/test-seed-resume-006.php` verifying lock, cursor, interruption (~33%), and resume in `Carmilla_Importer`:
1. Active `carmilla_import_lock` transient rejects concurrent runs (`import_locked`).
2. Simulated runtime exception on chunk 1 of 3 (`~33%`) aborts safely, releases `carmilla_import_lock` via `finally`, persists `carmilla_import_cursor = 1`, and leaves only chunk 0 written.
3. Resume executes only remaining chunks 1 and 2 (`create=2, update=0, skip=0, conflict=0`), clears cursor & lock on completion, and yields final DB state identical to an uninterrupted full run.
4. Post-resume re-run skips all 3 chunks (`0/0/3/0`).

| Test | Result | Exit Code |
| --- | --- | --- |
| `wordpress/packages/carmilla-core/tests/test-seed-resume-006.php` | **10 passed, 0 failed** | `0` |

## Rollback
- Revert commit (`git revert <commit>`) to remove the verification test and doc updates. Zero runtime or DB schema changes.

## Reviewer
- Reviewer: AI Agent (verified live in Docker WordPress container)
- Result: **PASS (`DONE`)**
