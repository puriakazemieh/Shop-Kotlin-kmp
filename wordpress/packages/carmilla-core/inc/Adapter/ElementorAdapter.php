<?php
namespace Carmilla\Core\Adapter;

defined( 'ABSPATH' ) || exit;

/** Shared by both hosts. Do not autoload Widget_Base before Elementor initializes. */
final class ElementorAdapter {
    public static function compatible(): bool {
        return PHP_VERSION_ID >= 70400
            && defined( 'ELEMENTOR_VERSION' )
            && version_compare( ELEMENTOR_VERSION, '3.25.0', '>=' )
            && version_compare( ELEMENTOR_VERSION, '4.0.0', '<' )
            && class_exists( '\Elementor\Plugin' );
    }

    public static function register(): void {
        static $registered = false;
        if ( $registered || ! self::compatible() ) {
            return;
        }
        $registered = true;
        require_once __DIR__ . '/ElementorPublication.php';
        ElementorPublication::init();
        add_action( 'elementor/elements/categories_registered', static function ( $manager ) {
            $manager->add_category( 'carmilla', [
                'title' => 'کارمیلا',
                'icon'  => 'fa fa-star',
            ] );
        } );
        add_action( 'elementor/widgets/register', static function ( $manager ) {
            require_once __DIR__ . '/ElementorWidgets.php';
            $types = [ IdentityWidget::class, SiteLinkWidget::class, SearchWidget::class, NavigationWidget::class ];
            if ( is_file( __DIR__ . '/../Commerce/Elementor.php' ) && WooCommerceAdapter::is_available() ) {
                require_once __DIR__ . '/../Commerce/Elementor.php';
                $types[] = ShopListWidget::class;
                $types[] = ShopProductWidget::class;
                $types[] = ShopCartWidget::class;
            }
            if ( is_file( __DIR__ . '/../Academy/Elementor.php' ) ) {
                require_once __DIR__ . '/../Academy/Elementor.php';
                $types[] = CourseListWidget::class;
                $types[] = CourseDetailWidget::class;
                $types[] = CourseLessonsWidget::class;
            }
            if ( is_file( __DIR__ . '/../Clinic/Elementor.php' ) ) {
                require_once __DIR__ . '/../Clinic/Elementor.php';
                $types[] = ProviderWidget::class;
                $types[] = BookingWidget::class;
            }
            foreach ( $types as $type ) {
                if ( $type::enabled() ) {
                    $manager->register( new $type() );
                }
            }
        } );
        add_action( 'admin_post_carmilla_widget_booking', static function () {
            if ( ! is_file( __DIR__ . '/../Clinic/Elementor.php' ) ) {
                wp_die( 'رزرو فعال نیست.', '', [ 'response' => 403 ] );
            }
            require_once __DIR__ . '/ElementorWidgets.php';
            require_once __DIR__ . '/../Clinic/Elementor.php';
            BookingWidget::submit();
        } );
        do_action( 'carmilla/elementor/ready' );
    }
}
