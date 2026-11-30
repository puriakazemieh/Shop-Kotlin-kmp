# P04-WP-I18N-CODE-059C — Verify dual-host i18n with synthetic catalogs and close 059

- Status: DONE
- Phase/Area/Type: P04 / WordPress / QA
- Priority/Risk/Size: P2 / MEDIUM / M
- Owner: AI
- Depends on: P04-WP-I18N-CODE-059B
- Blocks: P04-WP-I18N-CODE-059

## Scope and acceptance

Write and run a real WordPress verification test using synthetic `.mo`/`.l10n.php` translation catalogs across Theme-only, Bridge-only, and Combined installs in Docker WordPress, verifying translated `PrivacyManager` and Bridge-local output and zero `TextDomainMismatch` in packaged Bridge `carmilla-core` files. Run `verify-all-phase04-real-wp.php`, record evidence in `docs/evidence/P04-WP-I18N-CODE-059C/summary.md` and `docs/evidence/P04-WP-I18N-CODE-059/summary.md`, and mark `P04-WP-I18N-CODE-059` DONE.

## Completion record

- Final status: DONE
- Verification: Passed `test-dual-host-i18n-059c.php` (12/12) and `verify-all-phase04-real-wp.php` (78/78). Evidence in `docs/evidence/P04-WP-I18N-CODE-059C/summary.md`.
