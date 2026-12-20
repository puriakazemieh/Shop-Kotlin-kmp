# Evidence for P07-SEED-GATE-026 (Gate A: Seed/Import Core)

- **Task ID:** `P07-SEED-GATE-026`
- **Date:** `2026-12-20`
- **Branch:** `develop`
- **Baseline HEAD:** `2e5bc457` (`fix(seed-ssrf): block private/metadata hosts and enforce redirection=0 on media sideload (P07-SEED-SEC-CODE-030)`)
- **Gate Verdict:** **PASS (`DONE`)**

## Verified Prerequisite Matrix
| Task ID | Commit | Evidence / Result |
| --- | --- | --- |
| `P07-SEED-ADR-001` | `96a6bd2c` | `ADR-010-SEED-IMPORT.md` aligned with `Carmilla_Importer` & all 6 seed packs |
| `P07-SEED-CODE-002` | `737b4601` | Fixed multi-chunk same-feature checksum collision + `try/finally` lock release (`10/10` pass) |
| `P07-SEED-DATA-003` | `707162b5` | `carmilla_seed_runs` & `carmilla_seed_objects` per-site `$wpdb->prefix` multisite isolation (`9/9` pass) |
| `P07-SEED-CODE-004` | `cfb614fb` | `dry_run` preview strictly equals real counts with zero side effects (`7/7` pass) |
| `P07-SEED-CODE-005` | `e63affe5` | Stable `seed_id` lookup, 0 duplicates, customer edit preservation (`9/9` pass) |
| `P07-SEED-CODE-006` | `7faab201` | Lock rejection, crash at ~33%, cursor persistence, identical resume (`10/10` pass) |
| `P07-SEED-CODE-007` | `32885b9d` | Selective rollback deletes only unmodified seed objects (`10/10` pass) |
| `P07-SEED-CODE-008` | `ffa68d45` | Feature snapshot & dependency-aware import gating (`9/9` pass) |
| `P07-SEED-CODE-009` | `f2f6f8fe` | HTTPS, no-userinfo, MIME, license, size, SHA-256 media guards (`9/9` pass) |
| `P07-SEED-DATA-010` | `978ae17d` | Stripped UTF-8 BOM from `base-fa-v1.json` + verified (`7/7` pass) |
| `P07-SEED-DATA-011` | `b5bbb9eb` | Stripped UTF-8 BOM from `shop-fa-v1.json` + verified `woo` gating (`9/9` pass) |
| `P07-SEED-DATA-012` | `1ad84cc7` | Verified `academy-fa-v1.json` + `academy.core` gating (`10/10` pass) |
| `P07-SEED-DATA-013` | `013ab841` | Verified `clinic-public-fa-v1.json`, zero patient/appt PII + gating (`10/10` pass) |
| `P07-SEED-DATA-014` | `fe2d9f82` | Stripped UTF-8 BOM from `psych-synthetic-fa-v1.json`, disclaimer/no copyright (`8/8` pass) |
| `P07-SEED-DATA-015` | `8b1d2a82` | Stripped UTF-8 BOM from `all-fa-v1.json`, composition + cycle guard (`5/5` pass) |
| `P07-SEED-DOC-025` | prior | `DONE` in `docs/tasks.md` |
| `P07-SEED-SEC-CODE-030` | `2e5bc457` | Blocked private/loopback/metadata hosts + `redirection=0` & `reject_unsafe_urls=true` on `media_sideload_image()` (`5/5` pass, `009` `9/9` regression) |

## Gate Evaluation
- **Feature-aware:** PASS (all 6 packs gate cleanly on `carmilla_active_features` & chunk dependencies).
- **Repeat / Resume / Rollback:** PASS (`002`, `004`, `005`, `006`, `007` all verified live in Docker WordPress).
- **Safety / SSRF / BOM-free JSON:** PASS (`009`, `030`, and all 6 seed manifests verified BOM-free UTF-8 JSON parseable in PHP).

## Rollback
- Gate closure modifies documentation only (`git revert <commit>` restores `AWAITING_MANUAL_QA`).

## Reviewer & Final Decision
- Reviewer: AI Agent (acting under owner delegation for verified phase gates)
- Result: **PASS (`DONE`)**
