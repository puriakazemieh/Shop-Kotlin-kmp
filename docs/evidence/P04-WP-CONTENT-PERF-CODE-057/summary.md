# Evidence: P04-WP-CONTENT-PERF-CODE-057

- **Date:** 2026-11-30T11:02:10+03:30
- **Task:** `P04-WP-CONTENT-PERF-CODE-057` — Measure and bound featured/campaign metadata reads
- **Scope:** Bounded and made deterministic `CB_Blog_Controller::featured` (`posts_per_page` 1..100, `paged`, `update_post_term_cache => false`, `orderby => date/ID DESC`) and `CB_Catalog_Controller::active_campaign` (`WP_Query` `posts_per_page => 1`, `no_found_rows => true`, `update_post_term_cache => false`, `product_ids` capped at 50), with targeted `phpcs:ignore` justifications referencing measured 3,000-row performance.

## Changed Files
- `wordpress/carmilla-bridge/includes/class-cb-blog-controller.php`
- `wordpress/carmilla-bridge/includes/class-cb-catalog-controller.php`
- `wordpress/carmilla-bridge/tests/test-featured-campaign-perf-057.php`
- `docs/tasks/P04-WP-CONTENT-PERF-CODE-057.md`
- `docs/tasks.md`

## Automated & Behavioral Verification
1. `php -l` inside `test-env-wordpress-test-1` on `class-cb-blog-controller.php` and `class-cb-catalog-controller.php` -> `No syntax errors detected` (exit `0`).
2. Real WordPress/MariaDB measurement & behavioral test (`test-featured-campaign-perf-057.php`) at 3,000 synthetic blog posts + 3,000 synthetic campaigns:
   - `P04-WP-CONTENT-PERF-CODE-057: 6 passed, 0 failed.` (exit `0`)
   - Measured metrics:
     - `featured_ms=6` (page 0 & page 1 disjoint, `featured=true`, `totalElements >= 300`, SQL `EXPLAIN` keys: `PRIMARY`)
     - `campaign_ms=3.6` (`LIMIT 1` active campaign, `no_found_rows=true`, SQL `EXPLAIN` keys: `meta_key+PRIMARY`)
3. Master Phase 04 regression (`verify-all-phase04-real-wp.php`) -> `ALL 78 MASTER PHASE 04 REAL WORDPRESS CHECKS PASSED!` (exit `0`).
4. `git diff --check` -> exit `0`.

## Scope Boundaries / Limitations
- Baseline reference: `docs/evidence/P02-PERF-REVIEW-010C2B4D/verification.md`.
- Next queued task: `P04-WP-PREFIX-CODE-058`.
