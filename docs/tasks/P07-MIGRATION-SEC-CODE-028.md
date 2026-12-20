# P07-MIGRATION-SEC-CODE-028 — Prepare migration exclusion queries

- Status: DONE
- Phase/Area/Type: P07 / Migration / Security CODE
- Priority/Risk/Size: P1 / HIGH / S
- Owner: AI
- Depends on: P07-MIGRATION-CODE-019
- Blocks: P07-MIGRATION-PERF-REVIEW-029

## Scope and acceptance

Replace interpolated post-type exclusions in legacy and overlay export queries with `$wpdb->prepare()` value placeholders. Keep trusted table identifiers separate and preserve denied post types. Test generated SQL and export behavior against a disposable WordPress database with adversarial-looking post-type strings; verify excluded records remain excluded and encrypted output contains no excluded data. No production data. Allowed: migration export commands, focused tests, `docs/**`. Evidence: `docs/evidence/P07-MIGRATION-SEC-CODE-028/`.

## Completion record

- Completed at: 2026-12-20T13:52:00+03:30
- Changed files: wordpress/carmilla-bridge/includes/Migration/Export_Command.php, wordpress/carmilla-bridge/includes/Migration/Export_Overlay_Command.php, wordpress/carmilla-bridge/tests/test-migration-prepare-028.php, docs/evidence/P07-MIGRATION-SEC-CODE-028/summary.md, docs/tasks/P07-MIGRATION-SEC-CODE-028.md, docs/tasks.md
- Verification: `php -l` (exit 0), `test-migration-prepare-028.php` (5/5), `smoke-migration-export-no-plaintext.php` (3/3), `test-export-overlay-020.php` (6/6), `test-migration-denylist-022.php` (8/8), GitNexus `detect-changes` (`low` risk)
- Evidence: `docs/evidence/P07-MIGRATION-SEC-CODE-028/summary.md`
- Final status: DONE
