# Evidence: P04-WP-CONTENT-PERF-CODE-056

- **Date:** 2026-11-29T17:04:00+03:30
- **Task:** `P04-WP-CONTENT-PERF-CODE-056` — Bound banner listing
- **Scope:** Replaced unbounded `numberposts => -1` banner read/sort in `CatalogService::list_banners` and `CB_Catalog_Controller::banners` with SQL-level `is_active` filtering, deterministic `(sort_order ASC, ID ASC)` ordering, opt-in bounded pagination (`paginated=1`/`page`/`per_page`/`size`), and a safe 100-item cap for legacy unpaginated callers.

## Changed Files
- `wordpress/packages/carmilla-core/inc/Catalog/CatalogService.php`
- `wordpress/packages/carmilla-core/inc/Catalog/CatalogRestController.php`
- `wordpress/carmilla-bridge/includes/class-cb-catalog-controller.php`
- `wordpress/carmilla-bridge/tests/test-banners-bounded-056.php`
- `docs/tasks/P04-WP-CONTENT-PERF-CODE-056.md`
- `docs/tasks.md`

## Automated & Behavioral Verification
1. `php -l` inside `test-env-wordpress-test-1` on all modified PHP files -> `No syntax errors detected` (exit `0`).
2. Real WordPress/MariaDB behavioral & performance test (`test-banners-bounded-056.php`) with 3,000 synthetic banners (2,500 active + 500 inactive):
   - `P04-WP-CONTENT-PERF-CODE-056: 6 passed, 0 failed.` (exit `0`)
   - Verified:
     - Legacy unpaginated call preserves list array response shape (bounded at 100).
     - Full traversal across 25 pages (`per_page=100`) yields exact 2,500 unique active banners with zero duplicates, zero inactive banners, and strictly monotonic `sortOrder`.
     - Direct `CB_Catalog_Controller::banners` parity and SQL `EXPLAIN` verified.
     - Performance: `2500_active_traversal_ms=436.7`, `peak_mem_mb=105`.
3. Master Phase 04 regression (`verify-all-phase04-real-wp.php`) -> `ALL 78 MASTER PHASE 04 REAL WORDPRESS CHECKS PASSED!` (exit `0`).
4. `git diff --check` -> exit `0`.

## Scope Boundaries / Limitations
- Next queued task: `P04-WP-CONTENT-PERF-CODE-057`.
