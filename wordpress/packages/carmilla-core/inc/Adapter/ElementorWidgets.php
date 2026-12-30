<?php
namespace Carmilla\Core\Adapter;

use Elementor\Controls_Manager;
use Elementor\Widget_Base;

defined( 'ABSPATH' ) || exit;

abstract class SiteWidget extends Widget_Base {
    public static function enabled(): bool {
        return \Carmilla_Kernel::is_feature_active( 'theme.base' )
            || \Carmilla_Kernel::is_feature_active( 'plugin.base' );
    }

    public function get_categories() { return [ 'carmilla' ]; }
    public function get_name() { return 'carmilla_' . static::SLUG; }
    public function get_title() { return static::TITLE; }
    protected function is_dynamic_content(): bool { return true; }

    protected function register_controls() {
        $this->start_controls_section( 'site_content', [ 'label' => $this->get_title() ] );
        $this->add_control( 'label', [ 'label' => 'عنوان', 'type' => Controls_Manager::TEXT ] );
        $this->fields();
        $this->end_controls_section();
    }

    protected function fields(): void {}

    final protected function render() {
        if ( static::enabled() ) {
            $settings = $this->get_settings_for_display();
            $label = is_string( $settings['label'] ?? null ) ? trim( $settings['label'] ) : '';
            $this->output( $settings, $label );
        }
    }

    abstract protected function output( array $settings, string $label ): void;
}

final class IdentityWidget extends SiteWidget {
    const SLUG = 'identity';
    const TITLE = 'هویت سایت';

    protected function output( array $settings, string $label ): void {
        echo wp_kses_post( get_custom_logo() );
        printf( '<a href="%s">%s</a>', esc_url( home_url( '/' ) ), esc_html( $label ?: get_bloginfo( 'name' ) ) );
    }
}

final class SiteLinkWidget extends SiteWidget {
    const SLUG = 'link';
    const TITLE = 'پیوند سایت';

    protected function fields(): void {
        $this->add_control( 'url', [ 'label' => 'نشانی', 'type' => Controls_Manager::URL, 'options' => [ 'is_external', 'nofollow' ] ] );
    }

    protected function output( array $settings, string $label ): void {
        $link = $settings['url'] ?? [];
        $url = is_string( $link['url'] ?? null ) ? esc_url_raw( $link['url'] ) : '';
        if ( '' !== $url ) {
            printf( '<a href="%s" target="%s" rel="%s">%s</a>', esc_url( $url ),
                empty( $link['is_external'] ) ? '_self' : '_blank',
                empty( $link['nofollow'] ) ? 'noopener' : 'noopener nofollow',
                esc_html( $label ?: self::TITLE ) );
        }
    }
}

final class SearchWidget extends SiteWidget {
    const SLUG = 'search';
    const TITLE = 'جست‌وجوی سایت';

    protected function output( array $settings, string $label ): void {
        printf( '<div role="group" aria-label="%s">', esc_attr( $label ?: self::TITLE ) );
        get_search_form();
        echo '</div>';
    }
}

final class NavigationWidget extends SiteWidget {
    const SLUG = 'navigation';
    const TITLE = 'ناوبری سایت';

    protected function fields(): void {
        $this->add_control( 'menu_id', [
            'label' => 'فهرست',
            'type' => Controls_Manager::SELECT,
            'options' => wp_list_pluck( wp_get_nav_menus(), 'name', 'term_id' ),
        ] );
    }

    protected function output( array $settings, string $label ): void {
        $id = absint( $settings['menu_id'] ?? 0 );
        if ( $id && is_nav_menu( $id ) ) {
            wp_nav_menu( [
                'menu' => $id, 'container' => 'nav', 'container_aria_label' => $label ?: self::TITLE,
                'fallback_cb' => false, 'depth' => 0,
            ] );
        }
    }
}
