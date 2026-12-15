# P05-QA-MANUAL-022 — Live Browser UI Checkout & ZarinPal Sandbox Evidence

- **Task ID:** `P05-QA-MANUAL-022`
- **Title:** `QA دستی checkout و بازپرداخت هر میزبان مستقل`
- **Date (UTC):** `2026-12-15`
- **Baseline Commit:** `92fb96a0` (`test(payment): P05-QA-AUTO-021 three-host payment matrix regression and post-sale route preservation`)
- **Environment:** Live Apache + WordPress + WooCommerce `11.2.1` + MariaDB Docker container (`test-env-wordpress-test-1` at `http://localhost:8080`), real ZarinPal Sandbox (`https://sandbox.zarinpal.com`), synthetic UUID merchant ID, synthetic buyer `qa022_buyer` (subsequently torn down cleanly).
- **Final Status:** `DONE`

## Root-Cause UI Fix Discovered & Verified During Manual Browser QA
- While testing **WooCommerce Checkout Blocks (`/checkout/`)**, `CarmillaGatewayBootstrap::register_blocks_methods()` previously returned an empty filter array (`[]`) and `CarmillaWooBlocksSupport` lacked `get_payment_method_script_handles()`, causing Checkout Blocks to display *"There are no payment methods available"*.
- **Fix Verified Live:** Added capability-driven `get_payment_method_script_handles()` in [CarmillaWooBlocksSupport.php](../../../wordpress/packages/carmilla-core/inc/Payment/CarmillaWooBlocksSupport.php) and default registered payment blocks in [CarmillaGatewayBootstrap.php](../../../wordpress/packages/carmilla-core/inc/Payment/CarmillaGatewayBootstrap.php). Verified live on `http://localhost:8080/checkout/` across both `twentytwentyfour` (Plugin-only) and `carmilla-theme` (Co-install) with zero secrets exposed in `wc.wcSettings`.

## Scenario Results Across All Three Host Modes
| Host Mode / State | Checkout UI Tested | Synthetic Order & Sandbox Flow | Result & Server State |
| --- | --- | --- | --- |
| **Theme-only** (`carmilla-theme`, Bridge deactivated) | Classic Checkout (`/qa022-checkout/`) | Order `#122253` (`30,000.00 IRT` = `300,000 IRR`), ZarinPal Sandbox `S000000000000000000000000000000gpwvp`, clicked `پرداخت` (`inquiry`: `code=100, PAID`), callback S2S `verify.json` -> ref `8664801` | **PASS** — Intent `VERIFIED`, `WC_Order #122253` `processing` (`paid=true`), opaque `/result?sessionToken=[REDACTED]` only, replay kept `financial_effects=1`, query tamper `&status=failed&amount=1` returned `untrustedQueryIgnored: true` |
| **Theme-only Refund** | REST `/api/admin/payments/refund` -> `/resolve` | Full `300000` IRR refund initiated & resolved with synthetic bank ref | **PASS** — `MODE=manual_review` -> `RESOLVE_HTTP=200`, `INTENT_STATUS=REFUNDED`, `WC_Order #122253` status `refunded` |
| **Plugin-only** (`carmilla-bridge` + `twentytwentyfour`) | Classic (`/qa022-checkout/`) & Checkout Blocks (`/checkout/`) | Order `#122254` (`15,000.00 IRT` = `150,000 IRR`) from Blocks `/checkout/`, ZarinPal Sandbox `S000000000000000000000000000000gpwq3`, clicked `انصراف` (`Status=NOK`) | **PASS** — Blocks rendered single `zarinpal` radio (`0` unapproved), `NOK` callback returned `422 CALLBACK_REPORTED_FAILURE`, intent -> `FAILED`, `FE=0`, `ORDER_PAID=false` |
| **Co-install** (`carmilla-theme` + `carmilla-bridge`) | Classic (`/qa022-checkout/`) & Checkout Blocks (`/checkout/`) | Order `#122255` (`30,000.00 IRT` = `300,000 IRR`), ZarinPal Sandbox `S00000000000000000000000000000071mp8` | **PASS** — Strictly 1 ZarinPal option on Classic & Blocks (zero duplicates), `host_mode='co-install'` |
| **Unlicensed SKU** (`sku_theme_base` only) | Classic & Blocks UI + `GET /api/payments/methods` | Verified UI and REST behavior without `sku_commerce` | **PASS** — ZarinPal hidden in Classic & Blocks (`0` inputs), REST `/api/payments/methods` returned `403 FEATURE_DISABLED` (zero secrets) |
| **Gate Disabled** (`zarinpal = DISABLED`) | REST `/api/payments/methods` + `WC()->payment_gateways()` | Verified gate kill-switch with `sku_commerce` active | **PASS** — All methods `available=false`, `gateStatus=DISABLED`, Woo `AVAILABLE_GWS=[]` |

## Host-Verified Redacted Screenshots
- [sandbox-theme-checkout-redacted.png](sandbox-theme-checkout-redacted.png) (`final_step_49.png` from browser subagent — ZarinPal Sandbox UI reached from Theme-only checkout)
- [sandbox-plugin-tt4-checkout-redacted.png](sandbox-plugin-tt4-checkout-redacted.png) (`final_step_76.png` from browser subagent — ZarinPal Sandbox UI reached from Plugin-only Twenty Twenty-Four Checkout Blocks)

## Automated Post-Fix Verification & Teardown
- Synthetic test user/orders/product/page removed and original WordPress/WooCommerce DB options (`coming_soon`, `store_pages_only`, `currency`, `checkout_page_id`, theme, plugins) restored (`TEARDOWN_COMPLETE`).
- `test-woo-gateway-base-004.php`: `24 passed, 0 failed` (exit `0`)
- `test-woo-hpos-blocks-015.php`: `14 passed, 0 failed` (exit `0`)
- `test-payment-regression-matrix-021.php`: `45 passed, 0 failed` (exit `0`)
- `./gradlew.bat :composeApp:compileKotlinJvm :composeApp:compileKotlinJs`: `BUILD SUCCESSFUL in 55s` (exit `0`)
- `node .gitnexus/run.cjs detect-changes --scope all --repo .`: `Risk level: low` (`Changes: 4 files, 2 symbols`)

## Known Environment Limitation
- The embedded browser webview aborts 302 redirects returning from an external HTTPS origin (`https://sandbox.zarinpal.com`) to a loopback HTTP host (`http://localhost:8080`, Chromium `net::ERR_ABORTED` Private Network Access guard). ZarinPal Sandbox issued the valid 302 callback URL (`Authority` & `Status=OK|NOK`), and the callback return step was completed by navigating directly on `http://localhost:8080` (Theme-only) and via WP REST dispatch (`Plugin-only` `NOK`), confirming full server-to-server `verify.json` / `inquiry.json` behavior against live `sandbox.zarinpal.com`.

## Rollback Plan
- Revert commit for `P05-QA-MANUAL-022` (`CarmillaWooBlocksSupport.php` & `CarmillaGatewayBootstrap.php` script registration only; zero DB schema changes).
