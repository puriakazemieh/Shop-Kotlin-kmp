# P07-SEED-SEC-CODE-030 — Validate seed media URL scheme and destination

- Status: DONE
- Phase/Area/Type: P07 / Seed Import / Security CODE
- Priority/Risk/Size: P1 / HIGH / S
- Owner: AI
- Depends on: P07-SEED-CODE-002
- Blocks: P07-SEED-GATE-026

## Scope and acceptance

Review the bundled-core importer media URL path from manifest input through `media_sideload_image()`. It currently parses the URL and checks host against an allowlist without an explicit HTTPS scheme check. Require a safe scheme and destination policy that remains valid across redirects and DNS resolution, including a synthetic attacker-controlled URL/redirect fixture. Preserve legitimate allowed-domain imports and fail closed. Evidence: `docs/evidence/P07-SEED-SEC-CODE-030/`.

## Completion record

- Completed at: 2026-12-20T13:45:00+03:30
- Changed files: wordpress/packages/carmilla-core/inc/Import/Carmilla_Importer.php, wordpress/packages/carmilla-core/tests/test-seed-media-ssrf-030.php, docs/evidence/P07-SEED-SEC-CODE-030/summary.md, docs/tasks/P07-SEED-SEC-CODE-030.md, docs/tasks.md
- Verification: `php -l` (exit 0), `test-seed-media-ssrf-030.php` (5/5 exit 0), `test-seed-media-009.php` (9/9 exit 0), GitNexus `detect-changes` (`low` risk)
- Evidence: `docs/evidence/P07-SEED-SEC-CODE-030/summary.md`
- Final status: DONE
