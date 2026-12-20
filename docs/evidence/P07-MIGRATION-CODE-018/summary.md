# Evidence for P07-MIGRATION-CODE-018

- **Task ID:** `P07-MIGRATION-CODE-018`
- **Date:** `2026-12-20`
- **Branch:** `develop`
- **Baseline HEAD:** `350b1b8e` (`docs(migration-export): verify NDJSON encrypted export and checksums (P07-MIGRATION-DATA-017)`)
- **Final Status:** `DONE`

## Verification Results (Docker `test-env-wordpress-test-1`)
Added `wordpress/carmilla-bridge/tests/test-migrator-two-pass-018.php` verifying `Migrator` (`(source_site_uuid, source_object_id, object_type)` mapping + two-pass relations):
1. Pass 1 inserts 2 valid records and rejects 1 denied post type (`revision`).
2. Pass 2 resolves `post_parent` even when child appears **before** parent in input stream.
3. URL rewrite replaces legacy domain with new domain.
4. Second run with unchanged records skips both (`skipped=2, inserted=0, updated=0`).
5. Third run with modified child updates the **same `local_id`** in place (`updated=1, inserted=0`, mapping count = `1`, title updated).

| Check | Result | Exit Code |
| --- | --- | --- |
| `php -l Migrator.php` | `No syntax errors detected` | `0` |
| `php -l Import_Command.php` | `No syntax errors detected` | `0` |
| `test-migrator-two-pass-018.php` | **8 passed, 0 failed** | `0` |

## Rollback
- Revert commit (`git revert <commit>`) to remove `test-migrator-two-pass-018.php` and doc updates. Zero runtime or DB schema changes.

## Reviewer
- Reviewer: AI Agent (verified live in Docker WordPress container)
- Result: **PASS (`DONE`)**
