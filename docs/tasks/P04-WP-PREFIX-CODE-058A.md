# P04-WP-PREFIX-CODE-058A — Migrate Bridge global helper functions to `carmilla_bridge_`

- Status: READY
- Phase/Area/Type: P04 / WordPress / CODE
- Priority/Risk/Size: P2 / MEDIUM / M
- Owner: AI
- Depends on: P04-WP-ADMIN-CODE-054
- Blocks: P04-WP-PREFIX-CODE-058B

## Scope and acceptance

Rename all 39 global `cb_*` helper functions in `wordpress/carmilla-bridge/includes/helpers.php` (from P02 C3B3A1 ledger) to the `carmilla_bridge_*` prefix and update all internal callers across `wordpress/carmilla-bridge/` (`carmilla-bridge.php`, `includes/`, `tests/`). Do not change REST contracts, post/user meta keys, option names, or hook names (hooks are handled in `058B`). Verify with `php -l`, focused helper tests, and `verify-all-phase04-real-wp.php` in Docker WordPress. Evidence: `docs/evidence/P04-WP-PREFIX-CODE-058A/summary.md`.

## Completion record

- Final status: READY (decomposed from `P04-WP-PREFIX-CODE-058`).
