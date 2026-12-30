<?php
namespace Carmilla\Core\Adapter;

use Carmilla\Core\Clinic\AppointmentBookingService;
use Carmilla\Core\Clinic\TherapistCatalogService;

defined( 'ABSPATH' ) || exit;

abstract class ClinicWidget extends SiteWidget {
    public static function enabled(): bool {
        return parent::enabled() && class_exists( TherapistCatalogService::class )
            && TherapistCatalogService::is_enabled() && \Carmilla_Kernel::is_feature_active( 'clinic.therapists' );
    }

    protected function fields(): void {
        $this->add_control( 'provider_id', [
            'type' => \Elementor\Controls_Manager::NUMBER, 'label' => 'شناسه ارائه‌دهنده', 'min' => 1,
        ] );
    }

    protected static function provider( int $id ): array {
        if ( ! $id || 'cb_therapist' !== get_post_type( $id ) || 'publish' !== get_post_status( $id )
            || post_password_required( $id ) ) {
            return [];
        }
        return TherapistCatalogService::summary_dto( get_post( $id ) );
    }
}

final class ProviderWidget extends ClinicWidget {
    const SLUG = 'provider';
    const TITLE = 'معرفی ارائه‌دهنده';

    protected function output( array $settings, string $label ): void {
        $provider = self::provider( absint( $settings['provider_id'] ?? 0 ) );
        if ( $provider ) {
            printf( '<h3>%s</h3><p>%s</p>', esc_html( $label ?: $provider['name'] ), esc_html( $provider['specialty'] ?? '' ) );
        }
    }
}

final class BookingWidget extends ClinicWidget {
    const SLUG = 'booking';
    const TITLE = 'رزرو نوبت';

    public static function enabled(): bool {
        return parent::enabled() && class_exists( AppointmentBookingService::class )
            && AppointmentBookingService::is_enabled();
    }

    private static function available( int $id ): array {
        $provider = self::provider( $id );
        // Paid appointments must go through the dedicated purchase flow.
        if ( ! $provider || $provider['requiresPurchase'] || $provider['isPaid'] || $provider['sessionPrice'] > 0 ) {
            return [];
        }
        return TherapistCatalogService::slot_dtos( $id );
    }

    protected function output( array $settings, string $label ): void {
        $id = absint( $settings['provider_id'] ?? 0 );
        $slots = self::available( $id );
        if ( ! $slots ) {
            echo '<p>نوبتی برای رزرو مستقیم وجود ندارد.</p>';
            return;
        }
        if ( ! is_user_logged_in() ) {
            printf( '<a href="%s">ورود برای رزرو</a>', esc_url( wp_login_url( get_permalink() ) ) );
            return;
        }
        foreach ( $slots as $slot ) {
            $value = $slot['startTime'];
            printf( '<form method="post" action="%s">', esc_url( admin_url( 'admin-post.php' ) ) );
            echo '<input type="hidden" name="action" value="carmilla_widget_booking">';
            printf( '<input type="hidden" name="provider" value="%d"><input type="hidden" name="start" value="%s">',
                absint( $id ), esc_attr( $value ) );
            printf( '<input type="hidden" name="_wpnonce" value="%s">', esc_attr( wp_create_nonce( "carmilla_booking_{$id}_{$value}" ) ) );
            printf( '<button type="submit">%s — %s</button></form>', esc_html( $label ?: self::TITLE ),
                esc_html( $slot['dayLabel'] . ' ' . $slot['timeLabel'] . ' ' . $slot['timezone'] ) );
        }
    }

    public static function submit(): void {
        $id = absint( $_POST['provider'] ?? 0 );
        $start = sanitize_text_field( wp_unslash( $_POST['start'] ?? '' ) );
        if ( 'POST' !== sanitize_text_field( wp_unslash( $_SERVER['REQUEST_METHOD'] ?? '' ) ) || ! current_user_can( 'read' ) || ! self::enabled() ) {
            wp_die( 'رزرو فعال نیست.', '', [ 'response' => 403 ] );
        }
        check_admin_referer( "carmilla_booking_{$id}_{$start}" );
        foreach ( self::available( $id ) as $slot ) {
            if ( $slot['startTime'] !== $start ) {
                continue;
            }
            $result = AppointmentBookingService::book( get_current_user_id(), [ 'slotId' => $slot['id'] ] );
            if ( ! is_wp_error( $result ) ) {
                wp_die( 'درخواست نوبت ثبت شد.', 'رزرو', [ 'response' => 200, 'back_link' => true ] );
            }
            break;
        }
        wp_die( 'نوبت در دسترس نیست.', '', [ 'response' => 409, 'back_link' => true ] );
    }
}
