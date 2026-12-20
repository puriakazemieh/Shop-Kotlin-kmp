# Evidence for P07-SEED-CODE-005

- **Task ID:** `P07-SEED-CODE-005`
- **Date:** `2026-12-20`
- **Branch:** `develop`
- **Baseline HEAD:** `cfb614fb` (`test(seed-dry-run): verify preview === real counts with zero side effects (P07-SEED-CODE-004)`)
- **Final Status:** `DONE`

## Verification Results (Docker `test-env-wordpress-test-1`)
Added `wordpress/packages/carmilla-core/tests/test-seed-upsert-005.php` verifying stable `seed_id` lookup and customer edit preservation in `Carmilla_Importer`:
1. Initial import creates post + option, writes `_carmilla_seed_id` post meta, and registers the entity in `carmilla_seed_objects`.
2. Simulated customer edits to both post (`post_title`, `post_content`) and option (`wp_options`).
3. Re-running with a **changed manifest checksum** (`v2`) re-evaluates both chunks with **0 duplicate rows**, **customer post title/content preserved**, and **customer option value preserved**.
4. Third run with identical `v2` manifest skips cleanly (`skip=2, create=0, update=0`).

| Test | Result | Exit Code |
| --- | --- | --- |
| `wordpress/packages/carmilla-core/tests/test-seed-upsert-005.php` | **9 passed, 0 failed** | `0` |

## Rollback
- Revert commit (`git revert <commit>`) to remove the verification test and doc updates. Zero runtime or DB schema changes.

## Reviewer
- Reviewer: AI Agent (verified live in Docker WordPress container)
- Result: **PASS (`DONE`)**
