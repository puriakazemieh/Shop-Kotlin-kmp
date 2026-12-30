<?php
namespace Carmilla\Core\Adapter;

defined( 'ABSPATH' ) || exit;

/** Web discovery for published pages only. Never serialize Elementor settings. */
final class ElementorPublication {
    private const ROUTE = 'carmilla-design/v1';

    public static function init(): void {
        add_action( 'rest_api_init', static function () {
            register_rest_route( self::ROUTE, '/pages/(?P<id>[1-9][0-9]*)', [
                'methods' => \WP_REST_Server::READABLE,
                'permission_callback' => '__return_true',
                'callback' => static function ( $request ) {
                    $page = self::published( (int) $request->get_url_params()['id'] );
                    $response = $page
                        ? new \WP_REST_Response( $page )
                        : new \WP_REST_Response( [ 'code' => 'not_found' ], 404 );
                    $response->header( 'Cache-Control', 'no-store' );
                    return $response;
                },
            ] );
        } );
        add_action( 'wp_head', static function () {
            if ( ! is_singular( 'page' ) || is_preview() ) {
                return;
            }
            $id = get_queried_object_id();
            if ( self::published( $id ) ) {
                printf( '<link rel="alternate" type="application/json" href="%s">' . "\n",
                    esc_url( rest_url( self::ROUTE . '/pages/' . $id ) ) );
            }
        } );
    }

    private static function published( int $id ): ?array {
        $page = get_post( $id );
        if ( ! $page || 'page' !== $page->post_type || 'publish' !== $page->post_status
            || '' !== $page->post_password || ! is_post_publicly_viewable( $page )
            || 'builder' !== get_post_meta( $id, '_elementor_edit_mode', true )
            || ! ( \Carmilla_Kernel::is_feature_active( 'theme.base' ) || \Carmilla_Kernel::is_feature_active( 'plugin.base' ) ) ) {
            return null;
        }
        $url = get_permalink( $page );
        $version = [
            get_current_blog_id(), $id, $url, $page->post_title, $page->post_content,
            get_post_meta( $id, '_elementor_data', true ),
            get_post_meta( $id, '_elementor_page_settings', true ),
            get_page_template_slug( $page ),
        ];
        return [
            'schema' => 1,
            'id' => $id,
            'permalink' => $url,
            'revision' => wp_hash( wp_json_encode( $version ) ),
        ];
    }
}
