# ADR-039: Dual-Host Payment Platform, Ownership Matrix, and Provider Capability Contract

- **Status:** Accepted
- **Date:** 2026-12-14
- **Task:** `P05-PAYMENT-ADR-001`
- **Supersedes:** [ADR-007: Payment Infrastructure & Unified Checkout](ADR-007-PAYMENT-INFRASTRUCTURE.md)
- **Aligns With:** [INDEPENDENT_PRODUCTS_SPEC_FA](../../INDEPENDENT_PRODUCTS_SPEC_FA.md), [ADR-006](ADR-006-INDEPENDENT-PRODUCTS-AND-ENTITLEMENTS.md), [ADR-038](ADR-038-PRODUCT-OWNERSHIP-MATRIX.md), [ADR-026](ADR-026-TRUSTED-BACKEND-PROFILES-AND-WORDPRESS-HOST-MODES.md), [RTK.md](../../../RTK.md)

---

## 1. Context & Observed Baseline Gaps

Code inspection of repository HEAD (`592b3f1d`) and `ShopServer` shows the following baseline gaps relative to the dual-standalone WordPress contract and Phase 05 goals:

1. **Plugin-Only ZarinPal Controller (`Bridge`-coupled):** `wordpress/carmilla-bridge/includes/class-cb-payment-controller.php` (`CB_Payment_Controller`) registers `/api/payment/request` and `/api/payment/verify` strictly inside `carmilla-bridge` via `carmilla_bridge_zp_*` helpers in `helpers.php`. `wordpress/carmilla-theme/inc/class-theme-host-adapter.php` has **no** shared `/api/payment/*` endpoints, blocking standalone Theme payment parity.
2. **Wallet Atomicity & Minor Unit Gaps:** `Carmilla\Core\Payment\WalletService` (`wordpress/packages/carmilla-core/inc/Payment/WalletService.php`) currently disables `add_funds()` and `deduct_funds()` (`return false`) and reads balances as `float`. `WC_Gateway_Carmilla_Wallet` depends on those atomic operations.
3. **Opaque Session vs Raw Deep-Link Status Trust:** Both `CB_Payment_Controller::verify_payment()` and `ShopServer` `PaymentController.handleCallback()` redirect directly via custom deep links carrying client-readable `status=success|failed` flags, lacking an opaque server-verified HTTPS result session (`sessionToken` lookup) and authoritative post-verify order/payment query endpoints.
4. **Missing Lifecycle Operations & Reconciliation:** Neither `CB_Payment_Controller` nor `WooCommerceAdapter` yet implements unified `query`, `reverse`, `refund`, BNPL `deliver`, settlement ledger reconciliation, or crash-safe outbox entitlement fulfillment.
5. **Single-Provider Coupling:** Only ZarinPal & Wallet stubs exist; BNPL providers (`DigiPay`, `SnappPay`) and direct PSPs lack a capability-driven provider matrix decoupled from SKU domain entitlements.

---

## 2. Architectural Decisions

### 2.1 Single Shared Core Write Path (`Carmilla\Core\Payment`) Across Both Hosts
- All payment orchestration, state transitions, callback verification, idempotency locking, outbox fulfillment, settlement ledger writes, and secret loading reside exclusively inside **`wordpress/packages/carmilla-core/inc/Payment/**`**.
- Both **`carmilla-theme`** (Theme-only SKU containing `commerce.core`/`commerce.payment`) and **`carmilla-bridge`** (Plugin-only SKU on any third-party theme) boot the same `PaymentKernel` via `Carmilla_Kernel`.
- In **co-install mode**, `SchemaRunner::register_checkpoint(...)` and `WooCompat::init()` guarantee singular route registration, singular WooCommerce gateway registration (`woocommerce_payment_gateways`), and singular cron/reconciliation scheduling. Host-specific code may only adapt admin menus, enqueue scoped UI styles, or expose theme templates.

### 2.2 WooCommerce Order Authority & Core Payment Ledger Separation
- **WooCommerce (`WC_Order` via `WooCommerceAdapter` / CRUD, strictly zero direct SQL on order tables)** is the single source of truth for **Order state**, taxes, coupons, line items, stock reduction, HPOS (`custom_order_tables`), and Checkout Blocks (`cart_checkout_blocks`).
- **Carmilla Payment Core Tables** (`P05-PAYMENT-DATA-003`) own **Payment Intents, Attempt Idempotency Keys, Provider References, Wallet Ledger Entries, Settlement Ledger Records, and Outbox Fulfillment Jobs**, enforcing `UNIQUE(idempotency_key)` and `UNIQUE(provider_id, provider_reference)`.
- Payment status transitions are strictly server-driven (`CREATED -> PENDING_REDIRECT -> AUTHORIZED/VERIFIED -> DELIVERED/SETTLED | FAILED | REVERSED | REFUNDED`). Order status changes ONLY after server-side `verify` succeeds (or explicit atomic wallet ledger debit succeeds).

### 2.3 Canonical Currency & Integer Minor Units
- All internal payment amounts, cart recalculations, wallet ledger entries, fee deductions, and reconciliation ledgers **MUST** use signed 64-bit integers in **`IRR` (Rial)** as the canonical minor unit.
- Toman (`IRT`) conversions (`1 IRT = 10 IRR`) and display formatting occur strictly at provider adapter boundaries (for providers expecting `IRR` vs `IRT`) and presentation layers, using explicit deterministic rounding rules validated in `P05-PAYMENT-CODE-002`. Floating-point arithmetic for monetary settlement is forbidden.

---

## 3. Operation Ownership & API Contract Matrix

| Operation | HTTP / Internal Surface | Authoritative Owner | Theme-Only | Plugin-Only (Third-Party Theme) | Co-Install | WooCommerce Role | KMP Client (`WORDPRESS` / `SPRING`) |
|---|---|---|---|---|---|---|---|
| **`create`** (Session + Intent) | `POST /carmilla/v1/api/payments/sessions` (+ compat alias `POST /api/payment/request`) | `Carmilla\Core\Payment\CheckoutSessionService` (`WORDPRESS`) / `PaymentService` (`SPRING`) | Shared Core REST + Theme Checkout | Shared Core REST + Shortcode/Blocks Checkout | Singular REST route (`Carmilla_Kernel`) | Recalculates cart totals server-side; creates/reads `pending` `WC_Order`; never trusts client amount | Sends `{ orderId, providerId?, returnMode }` + `Idempotency-Key`; receives opaque `{ sessionId, checkoutUrl }`; **no WebView card form, no merchant key** |
| **`verify`** (Callback & S2S Confirm) | `GET/POST /carmilla/v1/api/payments/callback/{provider}` (+ compat `/api/payment/verify`) | `Carmilla\Core\Payment\CallbackVerifierService` | Same server endpoint | Same server endpoint | Same server endpoint (single lock) | Mutates `WC_Order` (`payment_complete($ref)`) via `WooCommerceAdapter` only after S2S verify & amount/currency match | **Does not verify or trust redirect flags**; receives opaque `sessionToken` via HTTPS return page / App Link / Universal Link |
| **`query`** (Authoritative Status & Reconcile) | `GET /carmilla/v1/api/payments/sessions/{sessionToken}` & `POST /api/admin/payments/{id}/inquiry` | `Carmilla\Core\Payment\PaymentQueryService` | Same endpoint & admin action | Same endpoint & admin action | Same endpoint & reconciler cron | Reads authoritative `WC_Order` status + payment ledger state | Polls/fetches authoritative payment + order status using `sessionToken` or `orderId` |
| **`reverse`** (Void / Crash Recovery) | Internal `PaymentLifecycleService::reverse()` & Recovery Job | `Carmilla\Core\Payment\PaymentLifecycleService` | Scheduled / recovery via single Kernel | Scheduled / recovery via single Kernel | Singular cron/queue lock | Updates order note & keeps order cancellable/unpaid if pre-verify failed | Never invokes `reverse`; observes resulting failed/cancelled status |
| **`refund`** (Post-Verify Refund) | `POST /carmilla/v1/api/admin/payments/{id}/refund` (+ Woo `process_refund()`) | `Carmilla\Core\Payment\RefundService` + Woo Gateway `process_refund()` | Identical Core service & Woo admin refund | Identical Core service & Woo admin refund | Singular Woo hook | Triggers standard Woo refund record / note & restock policy | Views updated `REFUNDED` status only; merchant refund trigger requires server admin capability |
| **`deliver`** (BNPL Delivery & Fulfillment) | `PaymentOutboxService` (`WC` order / Academy / Clinic grant + BNPL `deliver`) | `Carmilla\Core\Payment\OutboxFulfillmentService` | Identical outbox consumer | Identical outbox consumer | Singular outbox processor | Provides line-item types (`physical` / `digital` / `appointment` / `course`) for SKU delivery rules | Consumes unlocked courses/appointments/orders after outbox commits |
| **`settlement`** (Ledger & Reconciliation) | `GET /carmilla/v1/api/admin/payments/settlements` + Daily Reconciler | `Carmilla\Core\Payment\SettlementLedgerService` | Shared wp-admin report | Shared wp-admin report | Single site ledger table | Cross-references `WC_Order` totals vs net/fee/reserve settlement entries | Never exposed to standard customer clients (`manage_options` + `payment_admin` capability only) |

---

## 4. Separation of Domain Licensing vs. Provider Capability Matrix

### 4.1 Orthogonal Authorization Gates (Both Must Pass Before Checkout Execution)
1. **Layer 1 — Product / Domain Entitlement (`EntitlementSchema` + `CapabilityResolver`):**
   - Controls whether the WordPress site owns and enables **`commerce.core`**, **`commerce.cart`**, **`commerce.payment`**, **`commerce.wallet`** (or domain-linked paid booking/academy SKUs).
   - Controlled by ZIP `packaging-ceiling.json`, site-bound `carmilla_license_claims`, admin toggle (`cb_manifest_features`), and WooCommerce prerequisite.
2. **Layer 2 — Provider Capability & Verification Gate (`ProviderRegistry`):**
   - Independent per provider (`zarinpal`, `carmilla_wallet`, `digipay`, `snapppay`, `direct_psp`).
   - A provider appears in customer checkout **ONLY IF**: (a) its Feature/Provider Gate is `PASS` (not `DISABLED` / `DEFERRED`), (b) merchant credentials are configured server-side, (c) basket policy (`Product/Platform Payment Policy Router` in `P05-PAYMENT-CODE-020`) permits the basket's item types, and (d) the provider supports the required flow.

### 4.2 Provider Capability Matrix (`v1` Baseline Contract)

| Provider ID | Category | `create` | `verify` | `query` | `reverse` | `refund` | `deliver` (BNPL) | `settlement` | P05 Release Gate & Activation Rule |
|---|---|---|---|---|---|---|---|---|---|
| `zarinpal` | IPG Redirect | Yes | Yes (mandatory) | Yes | Partial / Account-dependent (verify in `011`) | Account-dependent (`011`: API or manual-review fallback queue) | N/A | Ledger / CSV fallback | Primary P05 IPG (`P05-PAYMENT-CODE-010/011`, `P05-PAYMENT-GATE-024`) |
| `carmilla_wallet` | Internal Ledger | Yes (atomic) | N/A (atomic ledger tx) | Yes | Yes (atomic compensation) | Yes (credit ledger tx) | N/A | Internal ledger | Requires atomic balance+ledger DB migration (`P05-PAYMENT-CODE-002/DATA-003`) |
| `digipay` | BNPL | Yes (OAuth+ticket) | Yes | Yes | Conditional | Yes (contract-governed) | **Mandatory** (`P05-PAYMENT-MANUAL-015` SKU contract) | Contract settlement SLA | **DISABLED** until `P05-PAYMENT-MANUAL-015` + `P05-PAYMENT-GATE-025` PASS |
| `snapppay` | BNPL | Yes (planned) | Yes | Yes | Yes (cancel/update) | Yes | **Mandatory** (merchants docs `016`) | Contract settlement SLA | **STRICTLY DISABLED** until `P05-PAYMENT-DISC-016` verified + `P05-PAYMENT-GATE-026` PASS |
| `direct_psp` | Direct Terminal (`SEP`/`PEC`/TBD) | Yes | Yes | Yes | Yes (mandatory S2S reverse) | Partial/Terminal rules | Conditional (`settle`) | Bank batch / CSV | **STRICTLY DISABLED** until `P05-PAYMENT-ADR-018` terminal selected + `P05-PAYMENT-GATE-027` PASS |

- **Fail-Safe Default Rule:** Unsupported operations (e.g., automated refund on an IPG account tier lacking refund API permissions) MUST NOT fail silently or mutate local order state without financial reconciliation — they must transition cleanly to `REFUND_MANUAL_REVIEW` with immutable audit notes (`P05-PAYMENT-CODE-011`).

---

## 5. Secret Boundary, Redaction & Security Invariants

1. **Zero Client / UI Secret Exposure:**
   - Merchant IDs, terminal passwords, OAuth `client_secret`s, gateway API keys, and HMAC callback secrets **MUST ONLY** be stored in dedicated server-side options (e.g., `carmilla_payment_secrets`, autoload `no`, `autoload=false` / `wp-config.php` env overrides) gated behind `manage_options` + specialized payment capability checks.
   - `/wp-json/carmilla/v1/client-manifest`, `HealthChecker::get_diagnostics()`, `AdminSettingsPage` HTML, public Woo blocks/shortcodes, WordPress Theme Mods, and KMP client source/configs **MUST NEVER** receive or transmit merchant secrets (may receive only public capability booleans like `enabledProviders: ["zarinpal", "carmilla_wallet"]`).
2. **Hosted Checkout & No Embedded Card Entry:**
   - Native Android, iOS, Desktop, and Web/PWA clients open the server-provided HTTPS `checkoutUrl` in Custom Tabs / system browser / top-level HTTPS navigation and complete flow via an opaque signed `sessionToken` return URL (no embedded untrusted WebView card capture, no client-controlled pricing).
3. **Callback Verification & Replay Resistance:**
   - Public gateway callback endpoints verify signed state/nonce, expiry window, `provider_reference` match, **server-recalculated IRR minor-unit total & currency match**, and S2S provider verification response before marking an intent/order paid.

---

## 6. Cross-Backend (`WORDPRESS` vs. `SPRING`) Alignment

- Per `RTK.md` and `INDEPENDENT_PRODUCTS_SPEC_FA.md` §8, `WORDPRESS` and `SPRING` remain the only two backend profiles.
- In Phase 05, implementation targets `Carmilla\Core\Payment` + WooCommerce across the three WordPress host modes (`Theme-only`, `Plugin-only`, `Co-install`), plus KMP `PaymentApi` contract alignment.
- Existing `ShopServer` endpoints (`POST /api/payment/request`, `GET /api/payment/callback`) reflect the older Phase 04 `ADR-007` deep-link pattern and will be aligned to the opaque `sessionToken` + reconciliation/ledger contract in **Phase 15 (`P15`)** without coupling WordPress runtime to Spring Boot.

---

## 7. Open Decisions & Designated Owners

| Decision ID | Description | Blocking Gate / Consumer | Designated Owner | Target Task |
|---|---|---|---|---|
| `OD-P05-01` | ZarinPal production/sandbox account capabilities for REST `refund` vs `reverse` vs `inquiry` | `ZarinPalProvider` automated refund enablement | Engineering / Merchant Account Owner | `P05-PAYMENT-CODE-011` |
| `OD-P05-02` | DigiPay per-SKU `deliver` trigger timing & settlement SLA (`physical` vs `digital` vs `booking`/`academy`) | Enabling `DigiPayProvider` in UI/listing | Product Owner + Partner Agreement | `P05-PAYMENT-MANUAL-015` |
| `OD-P05-03` | Official SnappPay merchant API docs, signature spec & sandbox credentials archive | Any code in `SnappPayProvider` (hard-gated) | Product Owner + External Partner | `P05-PAYMENT-DISC-016` |
| `OD-P05-04` | First Direct PSP (`SEP` / `PEC` / etc.) & merchant terminal agreement | Direct PSP adapter implementation | Product Owner + Merchant Ops | `P05-PAYMENT-ADR-018` |

---

## 8. Consequences & Rollback

- **Consequences:** All upcoming P05 tasks (`P05-PAYMENT-CODE-002` through `P05-PAYMENT-CODE-020`) implement strictly against `Carmilla\Core\Payment`, integer `IRR` minor units, WooCommerce HPOS-safe CRUD, server-side secret storage, and independent provider release gates.
- **Rollback Strategy:** Documentation-only ADR (`P05-PAYMENT-ADR-001`). Legacy `CB_Payment_Controller` remains undisturbed until `P05-PAYMENT-CODE-002`–`010` introduce the shared core payment layer cleanly with backward-compatible route adapters and feature flags.
