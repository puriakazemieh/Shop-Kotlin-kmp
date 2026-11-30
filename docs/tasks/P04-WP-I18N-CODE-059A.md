# P04-WP-I18N-CODE-059A — Fix Bridge-local i18n findings and PrivacyManager string literals

- Status: READY
- Phase/Area/Type: P04 / WordPress / CODE
- Priority/Risk/Size: P2 / MEDIUM / S
- Owner: AI
- Depends on: P04-WP-ADMIN-CODE-054
- Blocks: P04-WP-I18N-CODE-059B

## Scope and acceptance

Fix the 4 non-domain-mismatch i18n findings from `docs/evidence/P02-CI-CODE-010C3B3B/ledger.json`:
1. Add `'carmilla-bridge'` text domain in `wordpress/carmilla-bridge/includes/class-cb-integrations-controller.php:18`.
2. Add missing `translators:` comment above placeholder `__()` call in `wordpress/carmilla-bridge/includes/class-cb-manifest-controller.php`.
3. Refactor `PrivacyManager::get_privacy_policy_content()` in `wordpress/packages/carmilla-core/inc/Privacy/PrivacyManager.php` to use singular translatable string literals (resolving `NonSingularStringLiteralText`) while preserving HTML structure and meaning.
4. Add missing `translators:` comment above placeholder `__()` call in `PrivacyManager.php` (near line 478).

Verify with `php -l`, `test-i18n-escaping-018.php`, and `test-privacymanager-policy-content.php` in Docker WordPress. Evidence: `docs/evidence/P04-WP-I18N-CODE-059A/summary.md`.

## Completion record

- Final status: READY (decomposed from `P04-WP-I18N-CODE-059`).
