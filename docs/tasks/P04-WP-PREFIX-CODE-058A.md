# P04-WP-PREFIX-CODE-058A — Migrate Bridge global helper functions to `carmilla_bridge_`

- Status: DONE
- Phase/Area/Type: P04 / WordPress / CODE
- Priority/Risk/Size: P2 / MEDIUM / M
- Owner: AI
- Depends on: P04-WP-ADMIN-CODE-054
- Blocks: P04-WP-PREFIX-CODE-058B

## Scope and acceptance

Rename all 39 global `cb_*` helper functions in `wordpress/carmilla-bridge/includes/helpers.php` (from P02 C3B3A1 ledger) to the `carmilla_bridge_*` prefix and update all internal callers across `wordpress/carmilla-bridge/` (`carmilla-bridge.php`, `includes/`, `tests/`). Do not change REST contracts, post/user meta keys, option names, or hook names (hooks are handled in `058B`). Verify with `php -l`, focused helper tests, and `verify-all-phase04-real-wp.php` in Docker WordPress. Evidence: `docs/evidence/P04-WP-PREFIX-CODE-058A/summary.md`.

## Completion record

- Final status: DONE on 2026-11-30; all 39 global helper functions in `includes/helpers.php`, internal callers across 35 Bridge PHP files, and 2 shared `carmilla-core` callers migrated to `carmilla_bridge_*`. Verified via `php -l`, `smoke-phase2/6/7`, `test-admin-pagination-054.php` (6/6), and `verify-all-phase04-real-wp.php` (78/78). Evidence: `docs/evidence/P04-WP-PREFIX-CODE-058A/summary.md`.
