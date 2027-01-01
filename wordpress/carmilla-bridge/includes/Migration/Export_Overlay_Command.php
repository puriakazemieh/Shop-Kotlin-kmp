<?php
namespace Carmilla\Bridge\Migration;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Export_Overlay_Command {

    public static function execute( $args, $assoc_args ): void {
        global $wpdb;

        $output_dir     = $assoc_args['output'] ?? wp_upload_dir()['basedir'] . '/carmilla-overlay';
        $customer_uuid  = $assoc_args['customer_uuid'] ?? '';
        $encryption_key = $assoc_args['encryption_key'] ?? '';
        $expiry         = isset( $assoc_args['expiry'] ) ? (int) $assoc_args['expiry'] : time() + DAY_IN_SECONDS;
        if ( '' === $customer_uuid || '' === $encryption_key ) {
            \WP_CLI::error( 'A customer UUID and a 32-byte encryption key are required for overlay export.' );
            return;
        }
        if ( ! wp_mkdir_p( $output_dir ) ) {
            \WP_CLI::error( "Could not create overlay directory: {$output_dir}" );
            return;
        }

        $denied_post_types = array_values( Migration_Config::get_denied_post_types() );
        $seed_table        = $wpdb->prefix . 'carmilla_seed_objects';
        if ( empty( $denied_post_types ) ) {
            $sql = "
                SELECT p.ID, p.post_title, p.post_content, p.post_type, p.post_status, p.post_parent
                FROM {$wpdb->posts} p
                LEFT JOIN {$seed_table} s ON p.ID = s.wp_entity_id AND s.wp_entity_type = 'post'
                WHERE (s.id IS NULL OR p.post_modified_gmt > s.created_at)
            ";
        } else {
            $placeholders = implode( ', ', array_fill( 0, count( $denied_post_types ), '%s' ) );
            $sql          = $wpdb->prepare(
                // phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare -- Internal $wpdb->prefix table and dynamic %s placeholders match $denied_post_types count.
                "
                    SELECT p.ID, p.post_title, p.post_content, p.post_type, p.post_status, p.post_parent
                    FROM {$wpdb->posts} p
                    LEFT JOIN {$seed_table} s ON p.ID = s.wp_entity_id AND s.wp_entity_type = 'post'
                    WHERE p.post_type NOT IN ({$placeholders})
                      AND (s.id IS NULL OR p.post_modified_gmt > s.created_at)
                ",
                // phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare
                ...$denied_post_types
            );
        }
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQL.NotPrepared -- CLI overlay export query prepared immediately above.
        $records = $wpdb->get_results( $sql );
        if ( ! is_array( $records ) || ! empty( $wpdb->last_error ) ) {
            \WP_CLI::error( 'Could not select records for overlay export.' );
            return;
        }

        $payload = '';
        foreach ( $records as $post ) {
            $meta = self::exportable_meta( (int) $post->ID, $wpdb );
            if ( null === $meta ) {
                \WP_CLI::error( 'Could not read overlay metadata.' );
                return;
            }
            $record = array(
                'id'         => (int) $post->ID,
                'title'      => $post->post_title,
                'content'    => $post->post_content,
                'type'       => $post->post_type,
                'status'     => $post->post_status,
                'parent_id'  => (int) $post->post_parent,
                'is_overlay' => true,
                'meta'       => $meta,
            );
            $line = wp_json_encode( $record, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
            if ( false === $line ) {
                \WP_CLI::error( 'Could not encode overlay record.' );
                return;
            }
            $payload .= $line . "\n";
        }

        $output_file = trailingslashit( $output_dir ) . 'customer-overlay.enc';
        $temp = null;
        $published = false;
        try {
            $encrypted = Migration_Crypto::encrypt_payload( $payload, $encryption_key, $customer_uuid, $expiry );
            $temp = $output_file . '.' . bin2hex( random_bytes( 8 ) ) . '.tmp';
            if ( strlen( $encrypted ) === @file_put_contents( $temp, $encrypted, LOCK_EX ) ) {
                $published = @rename( $temp, $output_file );
            }
        } catch ( \Throwable $error ) {
            $published = false;
        } finally {
            if ( ! $published && null !== $temp && file_exists( $temp ) ) {
                wp_delete_file( $temp );
            }
        }
        if ( ! $published ) {
            \WP_CLI::error( 'Could not publish encrypted overlay. Check the key, expiry and output directory.' );
            return;
        }
        \WP_CLI::success( 'Encrypted ' . count( $records ) . " overlay records to: {$output_file}" );
    }

    private static function exportable_meta( int $post_id, $wpdb ): ?array {
        $rows = $wpdb->get_results( $wpdb->prepare( "SELECT meta_key, meta_value FROM {$wpdb->postmeta} WHERE post_id = %d", $post_id ) );
        if ( ! is_array( $rows ) || ! empty( $wpdb->last_error ) ) {
            return null;
        }
        $meta = array();
        foreach ( $rows as $row ) {
            if ( ! Migration_Config::is_denied_meta_key( $row->meta_key ) ) {
                $meta[ $row->meta_key ] = $row->meta_value;
            }
        }

        return $meta;
    }
}

if ( defined( 'WP_CLI' ) && WP_CLI ) {
    \WP_CLI::add_command( 'carmilla export-overlay', array( Export_Overlay_Command::class, 'execute' ) );
}
