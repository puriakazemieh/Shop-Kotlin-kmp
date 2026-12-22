<?php
namespace Carmilla\Core\Settings;

use Carmilla\Core\Catalog\DependencyResolver;
use Carmilla\Core\Entitlement\EntitlementResolver;
use Carmilla\Core\Entitlement\FeatureToggleService;
use Carmilla\Core\Health\HealthChecker;
use Carmilla\Core\Lifecycle\LifecycleManager;
use Carmilla\Core\Payment\SettlementLedgerService;

class AdminSettingsPage {

    public static function init() {
        add_action('admin_menu', [self::class, 'add_menu_page']);
    }

    public static function add_menu_page() {
        add_menu_page(
            'Carmilla Capabilities',
            'Carmilla',
            'manage_options',
            'carmilla-settings',
            [self::class, 'render_page'],
            'dashicons-superhero',
            58
        );
    }

    public static function render_page() {
        if (!current_user_can('manage_options')) {
            return;
        }

        // Get effective features from Kernel
        global $carmilla_active_features;
        $active_features = $carmilla_active_features ?? [];

        $stored_claims = function_exists('get_option') ? get_option('carmilla_license_claims', null) : null;
        $license_status = (is_array($stored_claims) && class_exists(EntitlementResolver::class))
            ? EntitlementResolver::get_license_status($stored_claims)
            : 'unconfigured';
        $grace_days_left = null;
        if ('grace_period' === $license_status && !empty($stored_claims['expires_at'])) {
            $exp_ts = is_numeric($stored_claims['expires_at'])
                ? (int) $stored_claims['expires_at']
                : (int) strtotime((string) $stored_claims['expires_at']);
            if ($exp_ts > 0) {
                $grace_days_left = max(0, (int) ceil(($exp_ts + (14 * 86400) - time()) / 86400));
            }
        }
        ?>
        <style>
            .carmilla-settings-wrap { max-width: 100%; box-sizing: border-box; }
            .carmilla-table-scroll { width: 100%; overflow-x: auto; -webkit-overflow-scrolling: touch; margin-bottom: 16px; }
            .carmilla-settings-wrap a:focus-visible,
            .carmilla-settings-wrap button:focus-visible,
            .carmilla-settings-wrap input:focus-visible,
            .carmilla-settings-wrap summary:focus-visible {
                outline: 2px solid #2271b1;
                outline-offset: 2px;
                box-shadow: 0 0 0 2px rgba(34, 113, 177, 0.25);
            }
            .carmilla-builder-grid { display: flex; flex-wrap: wrap; gap: 12px 20px; align-items: center; }
        </style>
        <div class="wrap carmilla-settings-wrap" dir="rtl">
            <h1>تنظیمات و قابلیت‌های Carmilla</h1>
            
            <p>در این بخش می‌توانید وضعیت لایسنس، فعال/غیرفعال‌سازی قابلیت‌های خریداری‌شده و اهداف ساخت را مدیریت کنید.</p>

            <?php // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only redirect notice flag after nonce-verified POST save. ?>
            <?php if (!empty($_GET['carmilla_toggles_saved'])) : ?>
                <div class="notice notice-success is-dismissible" role="status">
                    <p>تنظیمات قابلیت‌ها با موفقیت ذخیره شد (اطلاعات موجود سایت دست‌نخورده حفظ شدند).</p>
                </div>
            <?php endif; ?>

            <?php if ('grace_period' === $license_status) : ?>
                <div class="notice notice-warning carmilla-license-notice" role="status" data-license-status="grace_period">
                    <p>
                        <strong>هشدار مهلت ارفاق ۱۴ روزه (Grace Period):</strong>
                        اعتبار لایسنس این سایت به پایان رسیده است، اما قابلیت‌ها تا
                        <?php echo esc_html(null !== $grace_days_left ? (string) $grace_days_left : '۱۴'); ?>
                        روز آینده فعال می‌مانند. پس از اتمام مهلت، قابلیت‌ها بدون حذف هیچ داده‌ای غیرفعال می‌شوند.
                    </p>
                </div>
            <?php elseif (in_array($license_status, ['expired', 'revoked', 'invalid', 'transferred', 'suspended'], true)) : ?>
                <div class="notice notice-error carmilla-license-notice" role="alert" data-license-status="<?php echo esc_attr($license_status); ?>">
                    <p>
                        <strong>وضعیت لایسنس: <?php echo esc_html(strtoupper($license_status)); ?> —</strong>
                        لایسنس فعلی منقضی یا نامعتبر است؛ قابلیت‌های پولی به‌صورت امن غیرفعال شده‌اند و تمام داده‌های ثبت‌شده سایت (دوره‌ها، مشاوران و نوبت‌ها) دست‌نخورده حفظ شده‌اند.
                    </p>
                </div>
            <?php elseif ('active' === $license_status) : ?>
                <div class="notice notice-info carmilla-license-notice" role="status" data-license-status="active">
                    <p><strong>وضعیت لایسنس: فعال (ACTIVE)</strong> — مجوز خرید با دامنه فعلی سایت تطبیق دارد.</p>
                </div>
            <?php endif; ?>

            <?php if (class_exists(FeatureToggleService::class)) :
                $panel_state = FeatureToggleService::get_panel_state();
            ?>
            <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" style="margin-bottom: 24px;">
                <?php wp_nonce_field(FeatureToggleService::NONCE_ACTION); ?>
                <input type="hidden" name="action" value="carmilla_save_feature_toggles">
                <h2>قابلیت‌های خریداری‌شده (Purchased Features)</h2>
                <div class="carmilla-table-scroll">
                <table class="widefat fixed striped">
                    <thead>
                        <tr>
                            <th>قابلیت (Feature)</th>
                            <th>وضعیت (Badge)</th>
                            <th>فعال‌سازی مدیر (Toggle)</th>
                            <th>توضیحات / نیازمندی</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($panel_state['features'] as $f_id => $f_item) : ?>
                        <tr>
                            <td><strong><?php echo esc_html($f_item['title']); ?></strong><br><code><?php echo esc_html($f_id); ?></code></td>
                            <td><code><?php echo esc_html($f_item['badge']); ?></code></td>
                            <td>
                                <label>
                                    <input type="checkbox" name="cb_manifest_features[<?php echo esc_attr($f_id); ?>]" value="1" <?php checked(!empty($f_item['admin_enabled'])); ?> <?php disabled(empty($f_item['can_toggle'])); ?>>
                                    <?php echo !empty($f_item['can_toggle']) ? 'روشن' : 'غیرقابل تغییر'; ?>
                                </label>
                            </td>
                            <td>
                                <?php echo esc_html($f_item['reason']); ?>
                                <?php if (!empty($f_item['upgrade_message'])) : ?>
                                    <br><small style="color: #b32d2e;"><?php echo esc_html($f_item['upgrade_message']); ?></small>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                </div>

                <h3 style="margin-top: 16px;">اهداف ساخت مستقل (Builder Targets)</h3>
                <p class="carmilla-builder-grid">
                    <?php foreach ($panel_state['builders'] as $b_target => $b_info) : ?>
                    <label style="margin-left: 16px;">
                        <input type="checkbox" name="carmilla_builder_targets[<?php echo esc_attr($b_target); ?>]" value="1" <?php checked(!empty($b_info['enabled'])); ?> <?php disabled(empty($b_info['can_toggle'])); ?>>
                        <strong><?php echo esc_html(strtoupper($b_target)); ?></strong>
                    </label>
                    <?php endforeach; ?>
                </p>
                <button type="submit" class="button button-primary">ذخیره تنظیمات قابلیت‌ها</button>
            </form>
            <?php endif; ?>

            <div class="carmilla-table-scroll">
            <table class="widefat fixed striped">
                <thead>
                    <tr>
                        <th>قابلیت (Feature)</th>
                        <th>وضعیت (Status)</th>
                        <th>نیازمندی (Prerequisites)</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($active_features as $feature => $is_active) : ?>
                    <tr>
                        <td><strong><?php echo esc_html($feature); ?></strong></td>
                        <td>
                            <?php if ($is_active) : ?>
                                <span style="color: green;">فعال (Active)</span>
                            <?php else : ?>
                                <span style="color: red;">غیرفعال (Inactive)</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php 
                                if (strpos($feature, 'commerce') === 0 && !class_exists('WooCommerce')) {
                                    echo '<span style="color: orange;">نیازمند نصب WooCommerce</span>';
                                } else {
                                    echo 'برآورده شده';
                                }
                            ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            </div>

            <hr style="margin: 24px 0;">
            <h2>پیش‌بررسی راه‌اندازی و عیب‌یابی سیستم (Preflight & Diagnostics)</h2>
            <?php
                $preflight = class_exists(HealthChecker::class) ? HealthChecker::run_preflight('auto') : null;
                $diagnostics = class_exists(HealthChecker::class) ? HealthChecker::get_diagnostics() : null;
            ?>
            <?php if ($preflight) : ?>
                <p>
                    <strong>میزبان فعال:</strong> <code><?php echo esc_html($preflight['host_context']); ?></code> |
                    <strong>وضعیت آماده‌به‌کار:</strong>
                    <?php if ($preflight['ready']) : ?>
                        <span style="color: green; font-weight: bold;">آماده (Ready)</span>
                    <?php else : ?>
                        <span style="color: red; font-weight: bold;">نیازمند اصلاح (Blocked)</span>
                    <?php endif; ?>
                    <a href="<?php echo esc_url(add_query_arg('carmilla_recheck', '1')); ?>" class="button button-secondary" style="margin-right: 12px;">بررسی مجدد (Re-run Preflight)</a>
                </p>

                <div class="carmilla-table-scroll">
                <table class="widefat fixed striped">
                    <thead>
                        <tr>
                            <th>بررسی (Check)</th>
                            <th>دامنه (Scope)</th>
                            <th>وضعیت (Status)</th>
                            <th>پیام و راه رفع (Message & Remediation)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($preflight['checks'] as $chk) : ?>
                        <tr>
                            <td><strong><?php echo esc_html($chk['name']); ?></strong></td>
                            <td><code><?php echo esc_html($chk['scope'] ?? 'shared'); ?></code></td>
                            <td><code><?php echo esc_html(strtoupper($chk['status'])); ?></code></td>
                            <td>
                                <?php echo esc_html($chk['message']); ?>
                                <?php if (!empty($chk['remediation'])) : ?>
                                    <br><small style="color: #b32d2e;"><strong>راه رفع:</strong> <?php echo esc_html($chk['remediation']); ?></small>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                </div>

                <?php if ($diagnostics) : ?>
                    <details style="margin-top: 16px;">
                        <summary style="cursor: pointer; font-weight: bold;">گزارش تشخیصی بدون اطلاعات محرمانه (Redacted Diagnostics JSON)</summary>
                        <pre dir="ltr" style="background: #f6f7f7; padding: 12px; border: 1px solid #dcdcde; overflow: auto; max-height: 300px;"><?php echo esc_html(wp_json_encode($diagnostics, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)); ?></pre>
                    </details>
                <?php endif; ?>
            <?php endif; ?>

            <hr style="margin: 24px 0;">
            <h2>چرخه حیات میزبان و پاک‌سازی صریح داده (Lifecycle & Data Retention)</h2>
            <?php
                $lifecycle = class_exists(LifecycleManager::class) ? LifecycleManager::get_host_lifecycle_status() : null;
            ?>
            <?php if ($lifecycle) : ?>
                <p>
                    <strong>وضعیت اجرای خدمات:</strong> <code><?php echo esc_html($lifecycle['execution_status']); ?></code> |
                    <strong>میزبان‌های فعال:</strong> <code><?php echo esc_html(!empty($lifecycle['active_hosts']) ? implode(', ', $lifecycle['active_hosts']) : 'none'); ?></code> |
                    <strong>سیاست نگهداری داده:</strong> <span>حفظ پیش‌فرض داده‌ها هنگام غیرفعال‌سازی یا تعویض پوسته</span>
                </p>
                <p class="description">
                    انتقال مالکیت و مجوز بین میزبان‌ها در کارت <code><?php echo esc_html($lifecycle['adoption_task_ref']); ?></code> مدیریت می‌شود.
                </p>
                <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" style="margin-top: 12px; padding: 12px; background: #fff; border: 1px solid #dcdcde;">
                    <?php wp_nonce_field(LifecycleManager::CLEANUP_NONCE_ACTION); ?>
                    <input type="hidden" name="action" value="carmilla_explicit_cleanup">
                    <label>
                        <input type="checkbox" name="carmilla_confirm_cleanup" value="1">
                        تأیید می‌کنم که می‌خواهم تنظیمات و کش‌های کارمیلا را به‌صورت صریح پاک‌سازی کنم (opt-in).
                    </label>
                    <br><br>
                    <button type="submit" class="button button-secondary">پاک‌سازی صریح تنظیمات کارمیلا</button>
                </form>
            <?php endif; ?>

            <?php if ( class_exists( SettlementLedgerService::class ) ) :
                $ledger_view = SettlementLedgerService::query_ledger( [ 'limit' => 25 ] );
                $s_sum       = (array) ( $ledger_view['summary'] ?? [] );
                $s_items     = (array) ( $ledger_view['items'] ?? [] );
            ?>
            <hr style="margin: 24px 0;">
            <section class="carmilla-settlement-ledger" aria-label="دفتر تسویه حساب مالی">
                <h2>دفتر کل تسویه پرداخت‌ها و خروجی/ورودی CSV (Settlement Ledger)</h2>
                <p>
                    <strong>تعداد رکورد:</strong> <code><?php echo esc_html( (string) (int) ( $s_sum['entryCount'] ?? 0 ) ); ?></code> |
                    <strong>جمع ناخالص (Gross):</strong> <code><?php echo esc_html( number_format( (int) ( $s_sum['totalGrossIrr'] ?? 0 ) ) ); ?> ریال</code> |
                    <strong>جمع کارمزد (Fee):</strong> <code><?php echo esc_html( number_format( (int) ( $s_sum['totalFeeIrr'] ?? 0 ) ) ); ?> ریال</code> |
                    <strong>جمع ذخیره (Reserve):</strong> <code><?php echo esc_html( number_format( (int) ( $s_sum['totalReserveIrr'] ?? 0 ) ) ); ?> ریال</code> |
                    <strong>جمع خالص (Net):</strong> <code><?php echo esc_html( number_format( (int) ( $s_sum['totalNetIrr'] ?? 0 ) ) ); ?> ریال</code>
                </p>

                <p>
                    <a href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=carmilla_settlement_csv_export' ), SettlementLedgerService::NONCE_CSV_EXPORT ) ); ?>" class="button button-secondary">دانلود خروجی CSV تسویه (CSV Export)</a>
                </p>

                <div class="carmilla-table-scroll">
                <table class="widefat fixed striped">
                    <thead>
                        <tr>
                            <th>شناسه تسویه</th>
                            <th>سفارش / درگاه</th>
                            <th>بچ (Batch)</th>
                            <th>ناخالص (Gross ریال)</th>
                            <th>کارمزد (Fee ریال)</th>
                            <th>ذخیره (Reserve ریال)</th>
                            <th>خالص (Net ریال)</th>
                            <th>وضعیت و تاریخ تسویه</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ( empty( $s_items ) ) : ?>
                            <tr><td colspan="8">هنوز رکورد تسویه‌ای ثبت نشده است.</td></tr>
                        <?php else : ?>
                            <?php foreach ( $s_items as $st ) : ?>
                            <tr>
                                <td><code><?php echo esc_html( (string) $st['settlementId'] ); ?></code></td>
                                <td>#<?php echo esc_html( (string) (int) $st['orderId'] ); ?> (<code><?php echo esc_html( (string) $st['providerId'] ); ?></code>)</td>
                                <td><code><?php echo esc_html( (string) $st['batchId'] ); ?></code></td>
                                <td><?php echo esc_html( number_format( (int) $st['grossIrr'] ) ); ?></td>
                                <td><?php echo esc_html( number_format( (int) $st['feeIrr'] ) ); ?></td>
                                <td><?php echo esc_html( number_format( (int) $st['reserveIrr'] ) ); ?></td>
                                <td><strong><?php echo esc_html( number_format( (int) $st['netIrr'] ) ); ?></strong></td>
                                <td><code><?php echo esc_html( (string) $st['status'] ); ?></code> — <?php echo esc_html( (string) $st['settledAt'] ); ?></td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
                </div>

                <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="margin-top: 12px; padding: 12px; background: #fff; border: 1px solid #dcdcde;">
                    <?php wp_nonce_field( SettlementLedgerService::NONCE_CSV_IMPORT ); ?>
                    <input type="hidden" name="action" value="carmilla_settlement_csv_import">
                    <label for="carmilla_settlement_provider"><strong>ورود فایل/متن CSV تسویه بانکی (Fallback):</strong></label>
                    <select id="carmilla_settlement_provider" name="provider_id">
                        <option value="zarinpal">zarinpal</option>
                        <option value="carmilla_wallet">carmilla_wallet</option>
                    </select>
                    <br><br>
                    <textarea name="settlement_csv_payload" rows="4" class="large-text code" dir="ltr" placeholder="batch_id,provider_ref,gross_irr,fee_irr,reserve_irr,net_irr,settled_at,status"></textarea>
                    <br><br>
                    <button type="submit" class="button button-secondary">واردکردن CSV تسویه</button>
                </form>
            </section>
            <?php endif; ?>
        </div>
        <?php
    }
}
