# Evidence: P04-WPPLUGIN-CODE-031

- **Task ID**: `P04-WPPLUGIN-CODE-031`
- **Status**: `DONE`
- **Date**: `2026-11-28`
- **Repository**: `d:\Android\AndroidStudioProjects\kmp-shop` (`develop`)

## Multi-Theme Compatibility Matrix (Plugin-Only)

| Host Theme | `CB_Standalone_Boot::is_carmilla_theme_active()` | `providerMode` | Scoped CSS (`carmilla-public-scoped`) | Base SKU Gate (`403` + `*-disabled`) | Combined SKU Public Shortcodes + HTTP 200 |
|---|---|---|---|---|---|
| `twentytwentyfour` (WP Default) | `false` | `plugin` | Enqueued | Verified | Verified (`200 OK`) |
| `storefront` (WooCommerce) | `false` | `plugin` | Enqueued | Verified | Verified (`200 OK`) |
| `twentytwentyfive` (Third-Party) | `false` | `plugin` | Enqueued | Verified | Verified (`200 OK`) |

## Changes Implemented

1. **Bridge ZIP Build Fix** (`wordpress/build-bridge-zip.sh`):
   - Added `rm -rf "$stage/carmilla-bridge/packages/carmilla-core"` prior to copying `packages/carmilla-core` so an existing `carmilla-bridge/packages/carmilla-core` directory never causes nested packaging.
2. **Plugin-Only Multi-Theme Integration & Regression Suite** (`wordpress/carmilla-bridge/tests/test-plugin-integration-031.php`):
   - Switches active theme across `twentytwentyfour`, `storefront`, and `twentytwentyfive` with `carmilla-bridge` active, verifying scoped CSS, Base SKU `403 FEATURE_DISABLED` / disabled shortcodes, Combined SKU `FeatureToggleService` + `.carmilla-public-surface` shortcodes, `client-manifest` (`backendProfile: WORDPRESS`, `hostMode: plugin`), and front-end HTTP `200 OK`, then restores `carmilla-theme`.

## Verification & Results

- **`bash wordpress/build-bridge-zip.sh /tmp/carmilla-bridge-031.zip`**: exit code `0`, SHA-256 `a4014047f786b35d37935dd67b148cc08e1cb1d8f77a6cc419abe2b9ff7de35a`.
- **`docker compose -f tools/test-env/docker-compose.yml config -q`**: exit code `0`.
- **`.\gradlew.bat :composeApp:compileKotlinJs :composeApp:compileKotlinJvm`**: `BUILD SUCCESSFUL in 37s` (exit code `0`).
- **`test-plugin-integration-031.php` (Real WP 7.1.3 / MariaDB 10.6.28)**: `49 passed, 0 failed.`
- **`verify-all-phase04-real-wp.php`**: `ALL 78 MASTER PHASE 04 REAL WORDPRESS CHECKS PASSED!`
- **`git diff --check`**: exit code `0`.

## Limitations

- Client contract smoke (`client-manifest` + KMP JS/JVM compilation) does not claim Android/PWA/iOS/Desktop release readiness or P13/P14 commercial gates.
