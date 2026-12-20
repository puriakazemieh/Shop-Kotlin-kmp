# ADR-011: Separation of Seed Import and Customer Migration Workflows

## Status
Accepted (Aligned with `Carmilla_Importer` and `wordpress/carmilla-bridge/includes/Migration/` — `2026-12-20`)

## Context
Carmilla populates data in two fundamentally different scenarios that must never share an unsafe code path:
1. **Seed / Demo Import:** Populating fresh installations with static, synthetic, non-PII demo manifests (`base-fa-v1`, `shop-fa-v1`, `academy-fa-v1`, `clinic-public-fa-v1`, `psych-synthetic-fa-v1`, `all-fa-v1`).
2. **Customer Migration:** Moving real, live, sensitive customer records (orders, accounts, appointments, assessments) from legacy systems into Carmilla.

## Decision
Strictly isolate Seed Import and Customer Migration into two separate workflows, modules, consent models, and retention policies.

### 1. Seed Import Workflow (Demo Data)
- **Scope:** Static, versioned JSON manifests in `wordpress/carmilla-bridge/seeds/` containing strictly synthetic data (zero PII, zero PHI, zero real responses/appointments, zero credentials).
- **Codebase:** Shared engine `Carmilla\Core\Import\Carmilla_Importer` (`wordpress/packages/carmilla-core/inc/Import/Carmilla_Importer.php`) loaded by `Carmilla_Kernel.php`.
- **Consent:** No customer-privacy consent required because zero real personal/health data is processed. Still gated by active SKU features and dependencies (`carmilla_active_features`).
- **Retention:** Seed manifests live in Git version control. Imported entities are tracked per site in `{$wpdb->prefix}carmilla_seed_objects` and `{$wpdb->prefix}carmilla_seed_runs` for idempotency and non-destructive selective rollback.
- **Security:** `wp_media` strictly enforces HTTPS-only, no userinfo, domain allowlist (`carmilla_seed_allowed_domains`), image MIME allowlist, optional license check, max file size, and SHA-256 verification.

### 2. Customer Migration Workflow (Live Data)
- **Scope:** Real customer accounts, WooCommerce orders, appointments, and legacy exports — physically isolated from demo seeds.
- **Codebase:** Dedicated migration module under `wordpress/carmilla-bridge/includes/Migration/` (`Migrator.php`, `Migration_Config.php`, `Migration_Crypto.php`, `Import_Command.php`), never mixed with `Carmilla_Importer`.
- **Consent (Mandatory):**
  - Requires explicit admin confirmation (UI consent checkbox or explicit CLI flag) acknowledging PII/PHI processing.
  - Requires verified pre-migration backup before any write executes.
- **Retention & Redaction (Mandatory):**
  - Temporary exports, staging CSVs, and migration artifacts enforce strict TTLs and automatic purge upon completion (or at most 7 days).
  - Migration logs must automatically redact passwords, tokens, emails, phone numbers, and health data (PHI).
- **Security:** Executes only in an authorized, isolated admin/CLI context; encrypted handling via `Migration_Crypto.php`; never fetches customer data from untrusted public URLs.

## Workflow Comparison Matrix
| Dimension | Seed / Demo Import | Customer Migration |
| --- | --- | --- |
| Data type | Strictly synthetic demo data | Real customer PII / PHI |
| Module | `carmilla-core/inc/Import/Carmilla_Importer.php` | `carmilla-bridge/includes/Migration/*` |
| Consent | Feature/SKU toggle only | Explicit admin consent + verified backup |
| Retention | Manifests in Git; objects tracked in `seed_objects` | Strict TTL purge (on finish / ≤ 7 days) |
| Rollback | Selective delete of unmodified seed objects only | Backup restore / non-destructive forward fix |

## Consequences
- **Positive:** Eliminates risk of mixing synthetic demo fixtures with real customer/health records; clear compliance, consent, and retention boundaries.
- **Trade-off:** Maintains two focused modules rather than one overloaded importer, which keeps both paths simpler and safer to audit.
