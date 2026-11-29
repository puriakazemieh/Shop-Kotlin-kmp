# Evidence: P04-WP-ADMIN-DATA-052

- **Date:** 2026-11-29T16:30:31+03:30
- **Task:** `P04-WP-ADMIN-DATA-052` — Index admin request/attempt ownership
- **Scope:** Durable `(item_type, item_id) -> user_id` ownership index table (`wp_carmilla_admin_item_ownership`) and `AdminItemOwnershipIndex` service (`carmilla-core`) covering `refund`, `therapist_switch`, `psych_attempt`, and `return`, with idempotent bounded backfill and automatic missing/stale/orphan repair, plus real MariaDB verification (`test-admin-ownership-index-052.php`).

## Changed Files
- `wordpress/packages/carmilla-core/inc/Admin/AdminItemOwnershipIndex.php`
- `wordpress/packages/carmilla-core/Carmilla_Kernel.php`
- `wordpress/packages/carmilla-core/tests/test-admin-ownership-index-052.php`
- `docs/tasks/P04-WP-ADMIN-DATA-052.md`
- `docs/tasks.md`

## Automated & Behavioral Verification
1. `php -l` inside `test-env-wordpress-test-1` on `AdminItemOwnershipIndex.php` and `Carmilla_Kernel.php` -> `No syntax errors detected` (exit `0`).
2. Real MariaDB/WordPress behavioral & migration test (`test-admin-ownership-index-052.php`) inside `test-env-wordpress-test-1`:
   - `P04-WP-ADMIN-DATA-052: 12 passed, 0 failed.` (exit `0`)
   - Verified:
     - Idempotent bounded backfill across `cb_course_refunds`, `cb_switch_requests`, `cb_psych_attempts`, and `cb_returns` without modifying or deleting user-meta payloads/IDs.
     - Direct O(1) `resolve_owner()` for all 4 types.
     - Repair of missing mapping from `wp_usermeta`, repair of stale/wrong-user mapping to true owner, and pruning of orphaned mapping when deleted from `wp_usermeta`.
3. Master Phase 04 regression (`verify-all-phase04-real-wp.php`) -> `ALL 78 MASTER PHASE 04 REAL WORDPRESS CHECKS PASSED!` (exit `0`).
4. `git diff --check` -> exit `0`.

## Scope Boundaries / Limitations
- Data/index layer only; wiring the admin review endpoints (`class-cb-admin-content-controller.php` and `class-cb-admin-controller.php`) to use this index belongs to `P04-WP-ADMIN-CODE-053`.
