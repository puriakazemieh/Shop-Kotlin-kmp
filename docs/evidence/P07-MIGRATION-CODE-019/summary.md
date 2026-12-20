# Evidence for P07-MIGRATION-CODE-019

- **Task ID:** `P07-MIGRATION-CODE-019`
- **Date:** `2026-12-20`
- **Branch:** `develop`
- **Baseline HEAD:** `40b6ef79` (`test(migration-two-pass): verify source mapping and update-not-duplicate (P07-MIGRATION-CODE-018)`)
- **Final Status:** `DONE`

## Verification Results (Docker `test-env-wordpress-test-1`)
Added `wordpress/carmilla-bridge/tests/test-migrator-delta-rewrite-019.php` verifying delta import, `record_hash`, relation preservation, and URL/media rewrite in `Migrator`:
1. `rewrite_urls()` replaces both anchor (`href`) and media (`src`) URLs from legacy domain to target domain and no-ops safely on empty domain arguments.
2. Initial batch inserts 3 records (`parent`, `child 1`, `unchanged`) and stores `record_hash` values.
3. Delta batch reports exact counts (`skipped=2, updated=1, inserted=1, rejected=0`), keeps unchanged `record_hash` identical, updates modified `record_hash`, links new delta child `c-2` to existing parent `local_id`, and rewrites updated record URLs to target domain.

| Check | Result | Exit Code |
| --- | --- | --- |
| `test-migrator-delta-rewrite-019.php` | **8 passed, 0 failed** | `0` |

## Rollback
- Revert commit (`git revert <commit>`) to remove `test-migrator-delta-rewrite-019.php` and doc updates. Zero runtime or DB schema changes.

## Reviewer
- Reviewer: AI Agent (verified live in Docker WordPress container)
- Result: **PASS (`DONE`)**
