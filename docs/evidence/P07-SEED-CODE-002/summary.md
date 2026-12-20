# Evidence for P07-SEED-CODE-002

- **Task ID:** `P07-SEED-CODE-002`
- **Date:** `2026-12-20`
- **Branch:** `develop`
- **Baseline HEAD:** `96a6bd2c` (`docs(seed-adr): align ADR-010 with Carmilla_Importer and seed packs (P07-SEED-ADR-001)`)
- **Final Status:** `DONE`

## Root Cause Found & Fixed
- Characterization test `wordpress/packages/carmilla-core/tests/test-seed-importer-002.php` reproduced the multi-chunk same-feature checksum collision flagged in `P07-SEED-ADR-001` (`8 passed, 2 failed` before fix):
  - `carmilla_import_state` was keyed strictly by `$feature`, so when a pack contained multiple chunks for the same feature (e.g., `core:wp_posts` + `core:wp_options`, or `woo:wc_categories` + `woo:wc_products` + `woo:wc_coupons`), chunk 1 miscounted as `update` instead of `create`, and a re-run miscounted chunk 0 as `update` instead of `skip`.
- **Minimal fix in `wordpress/packages/carmilla-core/inc/Import/Carmilla_Importer.php`:**
  - Added deterministic `chunk_state_key(array $chunk, int $index)` (`$chunk['id']` if present, otherwise `"{$pack_id}:{$feature}:{$schema}:{$index}"`).
  - Wrapped import execution in `try { ... } finally { ... }` so `carmilla_import_lock` and finished `carmilla_import_cursor` are always released cleanly.
- Verified `Carmilla_Importer.php` is loaded via shared `Carmilla_Kernel.php` line 87 (`require_once __DIR__ . '/inc/Import/Carmilla_Importer.php'`).

## Verification Results (Docker `test-env-wordpress-test-1`)
| Check | Result | Exit Code |
| --- | --- | --- |
| `test-seed-importer-002.php` (before fix) | `8 passed, 2 failed` (multi-chunk checksum collision reproduced) | `1` |
| `php -l Carmilla_Importer.php` (after fix) | `No syntax errors detected` | `0` |
| `test-seed-importer-002.php` (after fix) | **10 passed, 0 failed** (`dry_run`, lock rejection, unlicensed skip, zero collision/duplicate on re-run, cursor/lock cleanup) | `0` |

## Changed Files
- `wordpress/packages/carmilla-core/inc/Import/Carmilla_Importer.php`
- `wordpress/packages/carmilla-core/tests/test-seed-importer-002.php`
- `docs/evidence/P07-SEED-CODE-002/summary.md`
- `docs/tasks/P07-SEED-CODE-002.md`
- `docs/tasks.md`
- `docs/MASTER_IMPLEMENTATION_CHECKLIST_FA.md`

## Rollback
- Revert commit (`git revert <commit>`) to restore `Carmilla_Importer.php` and remove `test-seed-importer-002.php`. Zero database schema changes.

## Reviewer
- Reviewer: AI Agent (Docker WordPress live characterization + fix verification)
- Result: **PASS (`DONE`)**
