<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

if ( ! class_exists( 'Carmilla_Kernel', false ) ) {
    require_once __DIR__ . '/inc/Catalog/EntitlementSchema.php';
    require_once __DIR__ . '/inc/Catalog/EntitlementClaims.php';
    require_once __DIR__ . '/inc/Catalog/DependencyResolver.php';
    require_once __DIR__ . '/inc/Catalog/CapabilityResolver.php';
    require_once __DIR__ . '/inc/Migration/SchemaRunner.php';
    require_once __DIR__ . '/inc/Entitlement/EntitlementResolver.php';
    require_once __DIR__ . '/inc/Entitlement/FeatureToggleService.php';
    require_once __DIR__ . '/inc/Adapter/WooCommerceAdapter.php';
    require_once __DIR__ . '/inc/Rest/RestInfrastructure.php';
    require_once __DIR__ . '/inc/Capabilities/CapabilityRegistry.php';
    require_once __DIR__ . '/inc/Health/HealthChecker.php';
    require_once __DIR__ . '/inc/Lifecycle/LifecycleManager.php';
    require_once __DIR__ . '/inc/Lifecycle/HostAdoptionService.php';
    require_once __DIR__ . '/inc/Lifecycle/KernelArbitrator.php';
    require_once __DIR__ . '/inc/Privacy/PrivacyManager.php';
    require_once __DIR__ . '/inc/Settings/SettingsService.php';
    require_once __DIR__ . '/inc/Settings/MessageSettings.php';
    require_once __DIR__ . '/inc/Messaging/MessageSender.php';
    require_once __DIR__ . '/inc/Content/BlockMapper.php';
    require_once __DIR__ . '/inc/Content/ContentService.php';
    require_once __DIR__ . '/inc/Content/ContentRestController.php';
    require_once __DIR__ . '/inc/Catalog/CatalogService.php';
    require_once __DIR__ . '/inc/Catalog/CatalogRestController.php';
    require_once __DIR__ . '/inc/Commerce/CartOrderService.php';
    require_once __DIR__ . '/inc/Commerce/CartOrderRestController.php';
    require_once __DIR__ . '/inc/Payment/Money.php';
    require_once __DIR__ . '/inc/Payment/PaymentStateMachine.php';
    require_once __DIR__ . '/inc/Payment/PaymentModels.php';
    require_once __DIR__ . '/inc/Payment/PaymentCoreService.php';
    require_once __DIR__ . '/inc/Payment/PaymentSchemaMigration.php';
    require_once __DIR__ . '/inc/Payment/ProviderCapabilityRegistry.php';
    require_once __DIR__ . '/inc/Payment/ZarinPalProvider.php';
    require_once __DIR__ . '/inc/Payment/DigiPayProvider.php';
    require_once __DIR__ . '/inc/Payment/SnappPayProvider.php';
    require_once __DIR__ . '/inc/Payment/DirectPspProvider.php';
    require_once __DIR__ . '/inc/Payment/PaymentPolicyRouter.php';
    require_once __DIR__ . '/inc/Payment/ZarinPalRefundWorkflowService.php';
    require_once __DIR__ . '/inc/Payment/PaymentReconciliationService.php';
    require_once __DIR__ . '/inc/Payment/SettlementLedgerService.php';
    require_once __DIR__ . '/inc/Payment/CarmillaGatewayBootstrap.php';
    require_once __DIR__ . '/inc/Payment/HostedRedirectService.php';
    require_once __DIR__ . '/inc/Payment/PaymentLockIdempotencyService.php';
    require_once __DIR__ . '/inc/Payment/OutboxFulfillmentService.php';
    require_once __DIR__ . '/inc/Payment/CallbackVerifierService.php';
    require_once __DIR__ . '/inc/Payment/CheckoutSessionService.php';
    require_once __DIR__ . '/inc/Payment/PaymentRestController.php';
    \Carmilla\Core\Payment\CarmillaGatewayBootstrap::ensure_gateway_classes();
    $carmilla_optional_modules = [
        '/inc/Academy/CourseCatalogService.php',
        '/inc/Academy/CourseCatalogRestController.php',
        '/inc/Academy/CourseEnrollmentService.php',
        '/inc/Academy/CourseEnrollmentRestController.php',
        '/inc/Academy/CourseQuizService.php',
        '/inc/Academy/CourseQuizRestController.php',
        '/inc/Clinic/TherapistCatalogService.php',
        '/inc/Clinic/TherapistCatalogRestController.php',
        '/inc/Clinic/AppointmentBookingService.php',
        '/inc/Clinic/AppointmentBookingRestController.php',
        '/inc/Psych/PsychTestService.php',
        '/inc/Psych/PsychTestRestController.php',
    ];
    foreach ( $carmilla_optional_modules as $carmilla_optional_file ) {
        $carmilla_optional_path = __DIR__ . $carmilla_optional_file;
        if ( file_exists( $carmilla_optional_path ) ) {
            require_once $carmilla_optional_path;
        }
    }
    require_once __DIR__ . '/inc/Support/SupportService.php';
    require_once __DIR__ . '/inc/Support/SupportRestController.php';
    require_once __DIR__ . '/inc/Interactions/InteractionService.php';
    require_once __DIR__ . '/inc/Interactions/InteractionRestController.php';
    require_once __DIR__ . '/inc/Builder/BuilderPairingService.php';
    require_once __DIR__ . '/inc/Builder/BuilderPairingRestController.php';
    require_once __DIR__ . '/inc/Builder/BuilderJobService.php';
    require_once __DIR__ . '/inc/Builder/BuilderJobRestController.php';
    require_once __DIR__ . '/inc/Storefront/StorefrontDesignContract.php';
    require_once __DIR__ . '/inc/Entitlement/FeatureLifecycleService.php';
    require_once __DIR__ . '/inc/Entitlement/SkuUpgradeAndUpdaterService.php';
    require_once __DIR__ . '/inc/Admin/AdminItemOwnershipIndex.php';
    require_once __DIR__ . '/inc/Import/Carmilla_Importer.php';

/**
 * Carmilla Shared Kernel
 * Used by both Carmilla Theme and Carmilla Bridge to initialize
 * the base schema, capabilities, and migrations without duplicating boots.
 */
class Carmilla_Kernel {
    private const OPTIONAL_MODULE_FILES = [
        '/inc/Academy/CourseCatalogService.php',
        '/inc/Academy/CourseCatalogRestController.php',
        '/inc/Academy/CourseEnrollmentService.php',
        '/inc/Academy/CourseEnrollmentRestController.php',
        '/inc/Academy/CourseQuizService.php',
        '/inc/Academy/CourseQuizRestController.php',
        '/inc/Clinic/TherapistCatalogService.php',
        '/inc/Clinic/TherapistCatalogRestController.php',
        '/inc/Clinic/AppointmentBookingService.php',
        '/inc/Clinic/AppointmentBookingRestController.php',
        '/inc/Psych/PsychTestService.php',
        '/inc/Psych/PsychTestRestController.php',
    ];
    public const VERSION = '1.0.0';
    private static $booted_by = [];
    private static $host_core_dirs = [];
    private static $version = '1.0.0';

    private static function load_optional_modules(string $core_dir): void {
        foreach (self::OPTIONAL_MODULE_FILES as $optional_file) {
            $optional_path = $core_dir . $optional_file;
            if (file_exists($optional_path)) {
                require_once $optional_path;
            }
        }
        if (class_exists('\Carmilla\Core\Clinic\AppointmentBookingService') && function_exists('did_action') && did_action('plugins_loaded')) {
            \Carmilla\Core\Clinic\AppointmentBookingService::ensure_bookings_table();
        }
    }

    private static function resolve_host_core_dir(string $context): string {
        if ('theme' === $context && function_exists('get_template_directory')) {
            $candidate = get_template_directory() . '/packages/carmilla-core';
            if (is_dir($candidate)) {
                return $candidate;
            }
        }
        if ('plugin' === $context && defined('WP_PLUGIN_DIR')) {
            $candidate = WP_PLUGIN_DIR . '/carmilla-bridge/packages/carmilla-core';
            if (is_dir($candidate)) {
                return $candidate;
            }
        }
        return __DIR__;
    }

    /**
     * Returns core directories of compatible booted hosts.
     *
     * @return array<string, string>
     */
    public static function get_host_core_dirs(): array {
        return self::$host_core_dirs;
    }

    /**
     * Boot the shared kernel.
     * Can be called by 'plugin' or 'theme'.
     */
    public static function boot(string $context, string $product_version, array $meta = []) {
        $arbitration = \Carmilla\Core\Lifecycle\KernelArbitrator::register_candidate($context, $product_version, $meta);
        if (empty($arbitration['compatible'])) {
            return; // Fail-closed on incompatible host/kernel/schema mismatch
        }

        self::$booted_by[$context] = $product_version;
        $core_dir = self::resolve_host_core_dir($context);
        self::$host_core_dirs[$context] = $core_dir;
        self::load_optional_modules($core_dir);

        // Register boot checkpoint
        if (\Carmilla\Core\Migration\SchemaRunner::register_checkpoint("boot_kernel")) {
            // First time this request boots the kernel
            self::init_core();
        }
    }

    public static function get_arbitration_report(): array {
        return \Carmilla\Core\Lifecycle\KernelArbitrator::get_report();
    }

    private static function init_core() {
        // Run core migrations
        \Carmilla\Core\Migration\SchemaRunner::run_migrations();
        
        // Register custom capabilities and roles in kernel
        \Carmilla\Core\Capabilities\CapabilityRegistry::register_capabilities();
        \Carmilla\Core\Capabilities\CapabilityRegistry::register_roles();

        // Messaging settings are shared by the Theme and Bridge.  Register the
        // schema during the canonical Kernel boot so either host can save the
        // same site-owned option.
        ( new \Carmilla\Core\Settings\MessageSettings() )->init();
        \Carmilla\Core\Messaging\MessageSender::init();

        // Initialize Entitlements and Claims
        add_action('init', [self::class, 'resolve_features']);
        // WooCommerce Compatibility
        require_once __DIR__ . '/inc/Adapter/WooCompat.php';
        \Carmilla\Core\Adapter\WooCompat::init();

        // Register admin page
        require_once __DIR__ . '/inc/Settings/AdminSettingsPage.php';
        \Carmilla\Core\Settings\AdminSettingsPage::init();

        // Initialize unified REST infrastructure
        \Carmilla\Core\Rest\RestInfrastructure::init();

        // Register single shared payment write-path checkpoint (P05-PAYMENT-CODE-002)
        if ( \Carmilla\Core\Migration\SchemaRunner::register_checkpoint( 'payment_core_init' ) && class_exists( '\Carmilla\Core\Payment\PaymentCoreService' ) ) {
            \Carmilla\Core\Payment\PaymentCoreService::instance();
        }
        if ( \Carmilla\Core\Migration\SchemaRunner::register_checkpoint( 'payment_schema_init' ) && class_exists( '\Carmilla\Core\Payment\PaymentSchemaMigration' ) ) {
            \Carmilla\Core\Payment\PaymentSchemaMigration::ensure_schema();
        }
        if ( \Carmilla\Core\Migration\SchemaRunner::register_checkpoint( 'payment_gateway_base_init' ) && class_exists( '\Carmilla\Core\Payment\CarmillaGatewayBootstrap' ) ) {
            \Carmilla\Core\Payment\CarmillaGatewayBootstrap::init();
        }
        if ( \Carmilla\Core\Migration\SchemaRunner::register_checkpoint( 'payment_reconciliation_init' ) && class_exists( '\Carmilla\Core\Payment\PaymentReconciliationService' ) ) {
            \Carmilla\Core\Payment\PaymentReconciliationService::init();
        }
        if ( \Carmilla\Core\Migration\SchemaRunner::register_checkpoint( 'payment_settlement_init' ) && class_exists( '\Carmilla\Core\Payment\SettlementLedgerService' ) ) {
            \Carmilla\Core\Payment\SettlementLedgerService::register_admin_post_handlers();
        }

        // Register shared lifecycle handlers (theme switch + explicit cleanup)
        \Carmilla\Core\Lifecycle\LifecycleManager::register_theme_switch_handler();
        \Carmilla\Core\Lifecycle\LifecycleManager::register_admin_cleanup_handler();

        // Boot host-agnostic GDPR/Privacy exporter, eraser, and retention policy
        \Carmilla\Core\Privacy\PrivacyManager::boot();

        // Register shared purchased-features toggle panel handler
        \Carmilla\Core\Entitlement\FeatureToggleService::register_admin_post_handler();

        // Ensure atomic appointment slot lock table exists in Theme-only & Co-install modes
        if ( class_exists( '\Carmilla\Core\Clinic\AppointmentBookingService' ) ) {
            \Carmilla\Core\Clinic\AppointmentBookingService::ensure_bookings_table();
        }

        // Isolate Q&A comments from normal WordPress comment feeds
        if ( class_exists( '\Carmilla\Core\Interactions\InteractionService' ) ) {
            \Carmilla\Core\Interactions\InteractionService::register_comment_filters();
        }
    }

    public static function resolve_features() {
        // Retrieve stored claims if present, or fallback to default unlocked fixture
        $claims = function_exists('get_option') ? get_option('carmilla_license_claims', null) : null;
        if (empty($claims) || !is_array($claims)) {
            $claims = \Carmilla\Core\Catalog\EntitlementClaims::get_fully_unlocked_fixture();
        }
        $admin_settings = function_exists('get_option') ? get_option('cb_manifest_features', null) : null;

        $matrix = \Carmilla\Core\Catalog\CapabilityResolver::resolve_matrix([
            'entitlements'   => $claims,
            'admin_settings' => is_array($admin_settings) ? $admin_settings : null,
        ]);

        // Store active features and full matrix in memory or global for this request
        global $carmilla_active_features, $carmilla_feature_matrix;
        $carmilla_active_features = $matrix['effective_features'];
        $carmilla_feature_matrix  = $matrix;
    }

    /**
     * Resolves an effective site-level quota, ensuring single-counting across co-installed hosts.
     *
     * @param string $quota_key Quota identifier.
     * @param int    $default   Default fallback value.
     * @return int
     */
    public static function get_quota(string $quota_key, int $default = 0): int {
        $claims = function_exists('get_option') ? get_option('carmilla_license_claims', null) : null;
        if (empty($claims) || !is_array($claims)) {
            $claims = \Carmilla\Core\Catalog\EntitlementClaims::get_fully_unlocked_fixture();
        }
        return \Carmilla\Core\Entitlement\EntitlementResolver::resolve_effective_quota($claims, $quota_key, $default);
    }

    /**
     * Returns the full capability resolution matrix for the current request.
     *
     * @return array
     */
    public static function get_feature_matrix(): array {
        global $carmilla_feature_matrix;
        if ($carmilla_feature_matrix === null) {
            self::resolve_features();
        }
        return $carmilla_feature_matrix ?? [];
    }

    /**
     * Returns all active features resolved by the kernel for this request.
     *
     * @return array<string, bool>
     */
    public static function get_active_features(): array {
        global $carmilla_active_features;
        if ($carmilla_active_features === null) {
            self::resolve_features();
        }
        return $carmilla_active_features ?? [];
    }

    /**
     * Checks whether a specific feature (by canonical id or alias) is currently active.
     *
     * @param string $feature_id
     * @return bool
     */
    public static function is_feature_active(string $feature_id): bool {
        $active = self::get_active_features();
        $canonical = class_exists('\Carmilla\Core\Catalog\EntitlementSchema')
            ? \Carmilla\Core\Catalog\EntitlementSchema::resolve_feature_id($feature_id)
            : $feature_id;
        return !empty($active[$canonical]);
    }

    public static function get_boot_contexts() {
        return self::$booted_by;
    }

    /**
     * Checks if the kernel has been booted by any host.
     *
     * @return bool
     */
    public static function is_booted(): bool {
        return !empty(self::$booted_by);
    }

    /**
     * Checks if the kernel was booted by a specific host context ('theme' or 'plugin').
     *
     * @param string $context
     * @return bool
     */
    public static function is_booted_by(string $context): bool {
        return isset(self::$booted_by[$context]);
    }

    /**
     * Resets kernel boot state and checkpoints (for testing and isolation).
     *
     * @return void
     */
    public static function reset_state(): void {
        self::$booted_by = [];
        self::$host_core_dirs = [];
        global $carmilla_active_features, $carmilla_feature_matrix;
        $carmilla_active_features = null;
        $carmilla_feature_matrix  = null;
        if (class_exists('\Carmilla\Core\Lifecycle\KernelArbitrator')) {
            \Carmilla\Core\Lifecycle\KernelArbitrator::reset();
        }
        if (class_exists('\Carmilla\Core\Migration\SchemaRunner')) {
            \Carmilla\Core\Migration\SchemaRunner::reset_checkpoints();
        }
        if (class_exists('\Carmilla\Core\Entitlement\EntitlementResolver')) {
            \Carmilla\Core\Entitlement\EntitlementResolver::reset_quota_cache();
        }
        if (class_exists('\Carmilla\Core\Rest\RestInfrastructure')) {
            \Carmilla\Core\Rest\RestInfrastructure::reset_state();
        }
        if (class_exists('\Carmilla\Core\Privacy\PrivacyManager')) {
            \Carmilla\Core\Privacy\PrivacyManager::reset_state();
        }
        if (class_exists('\Carmilla\Core\Payment\PaymentCoreService')) {
            \Carmilla\Core\Payment\PaymentCoreService::reset_state();
        }
        if (class_exists('\Carmilla\Core\Payment\CarmillaGatewayBootstrap')) {
            \Carmilla\Core\Payment\CarmillaGatewayBootstrap::reset_state();
        }
    }
}
}
