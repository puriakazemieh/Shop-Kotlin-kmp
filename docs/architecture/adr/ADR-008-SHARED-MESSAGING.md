# ADR 008: Shared Messaging Infrastructure (SMS, Email, Generic HTTP)

## Status
Accepted (Updated 2026-12-20 under `P06-MESSAGE-ADR-001`)

## Context
Under [ADR-006](ADR-006-INDEPENDENT-PRODUCTS-AND-ENTITLEMENTS.md) and [INDEPENDENT_PRODUCTS_SPEC_FA.md](../../INDEPENDENT_PRODUCTS_SPEC_FA.md), both WordPress products (**Carmilla Theme** and **Carmilla Bridge Plugin**) must operate independently without forcing the Theme to depend on Bridge or vice versa, while sharing a single kernel (`wordpress/packages/carmilla-core`) in co-install mode. Messaging (SMS, Email, Generic HTTP) must run strictly server-side with site-owned encrypted credentials, and must never expose secrets, API keys, SMTP passwords, or recipient PII to client payloads, HTML templates, REST responses, or logs.

## Decision

### 1. Single Shared Core Inclusion & Existing Baseline
All messaging abstractions and core adapters live inside `wordpress/packages/carmilla-core` so every Theme or Plugin ZIP includes them natively:
- `Carmilla\Core\Messaging\MessageSender` (`configure_smtp`, `send_email` via `wp_mail`, `send_sms` via `wp_safe_remote_request` with `https://` enforcement and `redirection => 0`).
- `Carmilla\Core\Settings\MessageSettings` (site-owned `OPTION_NAME`, encrypted credential helpers `encrypt_secret` / `decrypt_secret`).
- Note: Full Action Scheduler queue orchestration, Generic Email REST/SMTP validation, template allowlisting, SSRF hardening audit, and OTP `ProviderResult` binding are delivered by subsequent Phase 06 cards (`P06-MESSAGE-DATA-002` through `P06-MESSAGE-CODE-012`).

### 2. Three Host States (Singular Kernel Contract)
| Host Mode | Active Components | Behavior & Ownership |
| --- | --- | --- |
| **Theme-only** | `carmilla-theme` (bundled `carmilla-core`), Bridge absent | Theme initializes `MessageSender` and exposes site settings UI independently; zero Bridge dependency. |
| **Plugin-only** | `carmilla-bridge` (bundled `carmilla-core`) + third-party theme | Plugin initializes `MessageSender` and exposes site settings UI independently on standard themes. |
| **Co-install** | `carmilla-theme` + `carmilla-bridge` | `Carmilla_Kernel` arbitrates and boots **one** compatible `carmilla-core` instance. Hooks (`phpmailer_init`), queues, routes, and settings share a single site-owned state without duplicate sends or registrations. |

Deactivating one host while another compatible host remains preserves messaging configuration and history. Deactivating the sole host halts delivery without deleting credentials or audit records.

### 3. Provider, Queue & Audit Contract
1. **Provider Contract:**
   - Every adapter returns a normalized server-side result (`success` boolean, `message_id`, `provider`, `retryable` flag, and sanitized error code on failure) — never leaking raw HTTP authorization headers, keys, or unredacted provider responses.
   - `send_sms` / Generic HTTP endpoints strictly require `https://`, `redirection => 0`, and SSRF protections (private/loopback/metadata hosts blocked in `P06-SECURITY-SEC-008`).
   - Templates never allow `eval` or arbitrary PHP execution; variables pass through an explicit allowlist and HTML sanitization (`P06-MESSAGE-CODE-009`).
2. **Queue & Idempotency Contract:**
   - Outgoing messages flow through a single server-side queue contract supporting idempotency/deduplication keys so repeated domain events produce **at most one** send.
   - Transient transport errors retry with backoff; non-retryable config/4xx errors fail fast without blind retry storms.
   - Disabled capabilities or unconfigured credentials reject new sends safely without deleting queued history.
3. **Audit & Privacy Contract:**
   - Delivery logs store timestamp, channel (`sms` / `email` / `http`), provider id, event/template id, host mode, attempt count, sanitized status/error code, and **masked** recipient identifiers (e.g., last digits of phone or masked email).
   - Secrets (`sms_api_key`, `smtp_pass`, Bearer/Basic tokens, signing keys) and unmasked recipient PII are **strictly excluded** from REST responses, HTML templates, client payloads, exports, and logs.

### 4. Security & Configuration Boundary
- Credentials are site-owned, encrypted at rest using a site-specific key managed outside the public client surface (`P06-SECURITY-CODE-007`), and never autoloaded into public page memory.
- Settings read/write and test-send endpoints require administrator capability plus CSRF/nonce verification.
- On KMP/Web clients, `SPRING` and `WORDPRESS` remain the only two backend profiles; neither receives messaging provider secrets.

## Consequences
- **Positive:** Complete Theme/Plugin independence, unified provider/queue/audit contract across all 3 host modes, zero client-side secret exposure.
- **Negative:** Requires consistent packaging of `carmilla-core` inside both ZIP artifacts and disciplined secret/PII redaction across follow-up Phase 06 adapters.
