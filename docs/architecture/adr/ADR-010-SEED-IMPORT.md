# ADR-010: Seed Pack Contract and Shared Importer Ownership

## Status
Accepted (Aligned with `ADR-006`, `INDEPENDENT_PRODUCTS_SPEC_FA.md`, and `Carmilla\Core\Import\Carmilla_Importer` — `2026-12-20`)

## Context
Carmilla ships as two independent WordPress products (**Theme** `carmilla-theme` and **Plugin** `carmilla-bridge`) plus their **co-install** combination (`ADR-006`). Both products need deterministic, safe demo data import (**Seed Packs**) without:
- cross-product fatal errors when the sibling product or an optional plugin (e.g., WooCommerce) is absent;
- importing data for absent, disabled, or unlicensed features/SKUs;
- duplicating records on repeated runs or erasing existing user data when a feature is disabled.

## Decision
1. **Shared Importer Ownership (`carmilla-core`):**
   - The canonical importer engine lives in `wordpress/packages/carmilla-core/inc/Import/Carmilla_Importer.php` (`Carmilla\Core\Import\Carmilla_Importer`) so both `carmilla-theme` and `carmilla-bridge` share one contract.
   - Host entry points (e.g., WP-CLI `Import_Command.php` in `carmilla-bridge` and `demo-import.php` in `carmilla-theme`) delegate to this shared importer contract.
2. **Manifest & Chunk Schema:**
   - Each Seed Pack is a versioned JSON manifest (`version`, `pack_id`, optional `includes[]`, and `chunks[]`).
   - Recursive `includes` resolution prevents cycles via `realpath()` tracking.
   - Each chunk specifies `schema`, `feature`, `dependencies[]`, `data[]`, and optional `checksum` (computed via `md5(json_encode($chunk))` when omitted).
3. **Feature / SKU / Dependency Gate:**
   - Before importing any chunk, `is_feature_active($feature, $chunk)` checks active feature flags, SKU entitlements, and declared dependencies (e.g., WooCommerce availability).
   - Chunks for absent, disabled, or unlicensed features are skipped silently (`skip++`) without fatal errors or schema writes.
4. **Idempotency, Resume & Concurrency Lock:**
   - Import supports `dry_run` mode returning `{ create, update, skip, conflict }`.
   - Concurrency is guarded by transient lock `carmilla_import_lock` (TTL 300s).
   - Progress is tracked via `carmilla_import_state` (per-chunk checksum tracking; *implementation note:* keying strictly by `$feature` collides when a single feature spans multiple chunks — e.g., `core`, `woo`, `academy.core`, `clinic.booking`, `psych.assessment` — to be hardened in `P07-SEED-CODE-002` with chunk-level keys) and `carmilla_import_cursor`.
   - Re-running an identical chunk skips without duplication; records use deterministic `seed_id` identifiers.
5. **Data Preservation (Non-Destructive Toggle):**
   - Disabling or unlicensing a feature hides its UI and causes future seed runs to skip its chunks; existing database records are **never** erased on toggle-off or host switch.
6. **Privacy & Safety Rules:**
   - Seed packs contain strictly synthetic, non-PII, non-PHI demo data (e.g., `psych-synthetic-fa-v1.json`). No real customer credentials, API keys, or health records may ever be bundled in seeds.

## Pack → Feature → Schema → SKU Matrix (Verified Against `wordpress/carmilla-bridge/seeds/`)

| Seed Pack (`pack_id`) | Feature Gate | Schema(s) | Dependencies | SKU / Host Requirement |
| --- | --- | --- | --- | --- |
| `base-fa-v1` | `core` | `wp_posts`, `wp_options` | `[]` | Standalone Theme, Plugin, or Co-install |
| `shop-fa-v1` | `woo` | `wc_categories`, `wc_products`, `wc_coupons` | `["woo"]` | Shop SKU + WooCommerce active |
| `academy-fa-v1` | `academy.core` | `academy_courses`, `academy_sections`, `academy_lessons`, `academy_quizzes`, `academy_certificates`, `academy_entitlements` | `["academy.core"]` | Academy/LMS SKU entitlement + feature active |
| `clinic-public-fa-v1` | `clinic.booking` | `clinic_specialists`, `clinic_services`, `clinic_specialist_services`, `clinic_time_slots` | `["clinic.booking"]` | Clinic/Booking SKU entitlement + feature active |
| `psych-synthetic-fa-v1` | `psych.assessment` | `wp_posts`, `psych_assessments` | `["psych.assessment"]` | Psych Assessment SKU (strictly synthetic data) |
| `all-fa-v1` | composite | includes all 5 packs above | per included chunk | Imports only chunks whose feature & SKU are active |

## Consequences
- Both independent ZIPs (`carmilla-theme`, `carmilla-bridge`) can run any Seed Pack safely; unavailable/unlicensed chunks are skipped deterministically.
- Follow-up implementation task `P07-SEED-CODE-002` verifies chunk-level idempotency (preventing `$feature`-only checksum collision across multi-chunk packs), `dry_run`, locking, and 3-host behavior.
- Migration vs. Seed boundaries remain governed by `ADR-011-MIGRATION-VS-SEED.md`.
