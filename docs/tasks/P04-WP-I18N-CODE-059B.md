# P04-WP-I18N-CODE-059B — Implement dual-host text-domain loading and Bridge ZIP alignment

- Status: DONE
- Phase/Area/Type: P04 / WordPress / CODE
- Priority/Risk/Size: P2 / MEDIUM / M
- Owner: AI
- Depends on: P04-WP-I18N-CODE-059A
- Blocks: P04-WP-I18N-CODE-059C

## Scope and acceptance

Implement the dual-host translation loading and packaging strategy from `docs/evidence/P04-WP-I18N-CODE-059/plan.md`:
1. Ensure `wordpress/carmilla-theme/functions.php` loads `packages/carmilla-core/languages` for `'carmilla'` in Theme-only mode without breaking co-install.
2. Ensure `wordpress/carmilla-bridge/carmilla-bridge.php` loads `'carmilla-bridge'` and `'carmilla'` fallback cleanly in source/dev mode.
3. Update `wordpress/build-bridge-zip.sh` and `tools/wordpress-packaging/assemble-sku-zip.cjs` (for `host === 'plugin'`) to rewrite literal `'carmilla'` text-domain arguments in the staged `packages/carmilla-core/` copy to `'carmilla-bridge'` and stage core translation files under `carmilla-bridge`.

Verify with `php -l`, `test-sku-packager.cjs`, `test-kernel-bootstrap-004.php`, and `verify-all-phase04-real-wp.php`. Evidence: `docs/evidence/P04-WP-I18N-CODE-059B/summary.md`.

## Completion record

- Final status: DONE on 2026-11-30; implemented dual-host text-domain loading in `carmilla-theme/functions.php` and `carmilla-bridge/carmilla-bridge.php` plus packaging-time text-domain alignment in `wordpress/build-bridge-zip.sh`. Verified via `php -l`, `test-sku-packager.cjs` (12/12), ZIP inspection (`old_carmilla_count=0`, `new_bridge_count=41`), `test-i18n-escaping-018.php` (15/15), and `verify-all-phase04-real-wp.php` (78/78). Evidence: `docs/evidence/P04-WP-I18N-CODE-059B/summary.md`.
