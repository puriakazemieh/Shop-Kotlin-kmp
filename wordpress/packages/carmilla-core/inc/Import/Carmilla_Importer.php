<?php
namespace Carmilla\Core\Import;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Shared Importer for Seed Packs.
 * Lives in Carmilla Core, so both Theme and Plugin can use it.
 */
class Carmilla_Importer {

    private $manifest;
    private $state_key = 'carmilla_import_state';

    private $cursor_key = 'carmilla_import_cursor';
    private $lock_key = 'carmilla_import_lock';

    public function __construct($manifest_path = null) {
        if ($manifest_path && file_exists($manifest_path)) {
            $loaded = [];
            $this->manifest = json_decode(file_get_contents($manifest_path), true);
            $this->manifest['chunks'] = $this->load_manifest_chunks($manifest_path, $loaded);
        }
    }

    private function load_manifest_chunks($path, &$loaded) {
        $real_path = realpath($path);
        if (!$real_path || isset($loaded[$real_path])) {
            return [];
        }
        $loaded[$real_path] = true;

        $manifest = json_decode(file_get_contents($real_path), true);
        $chunks = $manifest['chunks'] ?? [];

        foreach ($chunks as $i => $chunk) {
            if (strpos((string) ($chunk['schema'] ?? ''), 'academy_') === 0) {
                $chunks[$i]['pack_id'] = $manifest['pack_id'] ?? '';
            }
        }

        if (!empty($manifest['includes'])) {
            $dir = dirname($real_path);
            foreach ((array)$manifest['includes'] as $inc) {
                $inc_path = $dir . '/' . $inc;
                if (file_exists($inc_path)) {
                    $chunks = array_merge($chunks, $this->load_manifest_chunks($inc_path, $loaded));
                }
            }
        }
        return $chunks;
    }

    /** Keep the academy journal separate from generic option/post cursors. */
    private function academy_batch(bool $dry_run, bool $rollback) {
        $chunks = $this->manifest['chunks'];
        $academy = array_filter($chunks, static function ($chunk) {
            return ($chunk['pack_id'] ?? '') === 'academy-fa-v1'
                && ($chunk['feature'] ?? '') === 'academy.core'
                && strpos((string) ($chunk['schema'] ?? ''), 'academy_') === 0;
        });
        if (!$academy) {
            return null;
        }
        $rest = array_diff_key($chunks, $academy);
        $class = '\Carmilla\Core\Academy\AcademySeed';
        $active = class_exists('\Carmilla\Core\Academy\CourseCatalogService')
            && \Carmilla\Core\Academy\CourseCatalogService::is_enabled();
        if (!$active || !current_user_can('manage_options')) {
            if ($dry_run && !current_user_can('manage_options')) {
                return null; // Existing read-only feature simulation.
            }
            $result = $rollback ? ['deleted' => 0, 'skipped_modified' => 0]
                : ['create' => 0, 'update' => 0, 'skip' => count($academy), 'conflict' => 0];
        } else {
            require_once dirname(__DIR__) . '/Academy/AcademySeed.php';
            $result = $class::run($academy, $dry_run, $rollback);
        }
        if (!$rest || is_wp_error($result) || !empty($result['conflict'])) {
            return $result;
        }
        $other = clone $this;
        foreach ($rest as $index => $item) {
            $rest[$index]['id'] = $this->chunk_state_key($item, $index);
            $rest[$index]['checksum'] = $item['checksum'] ?? md5(json_encode($item));
        }
        $other->manifest['chunks'] = array_values($rest);
        $more = $rollback ? $other->rollback_import() : $other->process_import($dry_run);
        if (is_wp_error($more)) {
            return $more;
        }
        foreach ($more as $key => $value) {
            $result[$key] += $value;
        }
        return $result;
    }

    /**
     * Executes the import based on the provided JSON manifest.
     * @param bool $dry_run If true, only calculates counts without executing.
     * @return array|\WP_Error Results array with counts.
     */
    public function process_import(bool $dry_run = false) {
        if (empty($this->manifest) || !isset($this->manifest['chunks'])) {
            return new \WP_Error('invalid_manifest', 'Manifest is missing or invalid.');
        }

        $batch = $this->academy_batch($dry_run, false);
        if (null !== $batch) {
            return $batch;
        }

        if (!$dry_run) {
            // Check lock to prevent parallel imports
            $lock = get_transient($this->lock_key);
            if ($lock) {
                return new \WP_Error('import_locked', 'Another import is currently running.');
            }
            set_transient($this->lock_key, time(), 300); // 5 min lock
        }

        $state = get_option($this->state_key, []);
        $cursor = $dry_run ? 0 : (int) get_option($this->cursor_key, 0);
        
        $results = [
            'create' => 0,
            'update' => 0,
            'skip' => 0,
            'conflict' => 0
        ];

        $chunks = $this->manifest['chunks'];
        $total_chunks = count($chunks);

        try {
            for ($i = $cursor; $i < $total_chunks; $i++) {
                $chunk = $chunks[$i];
                $feature = $chunk['feature'];
                $state_id = $this->chunk_state_key($chunk, $i);
                $checksum = $chunk['checksum'] ?? md5(json_encode($chunk));

                // Skip if feature is not active/licensed, or dependencies are missing
                if (!$this->is_feature_active($feature, $chunk)) {
                    $results['skip']++;
                    if (!$dry_run) update_option($this->cursor_key, $i + 1);
                    continue;
                }

                // Idempotency: Skip if already imported with the same checksum
                if (isset($state[$state_id]) && $state[$state_id] === $checksum) {
                    $results['skip']++;
                    if (!$dry_run) update_option($this->cursor_key, $i + 1);
                    continue;
                }

                // If state exists but checksum differs, it's an update/conflict
                if (isset($state[$state_id])) {
                    $results['update']++;
                } else {
                    $results['create']++;
                }

                if (!$dry_run) {
                    // Process based on schema type
                    $result = $this->import_chunk($chunk);

                    if (!is_wp_error($result)) {
                        $state[$state_id] = $checksum;
                        update_option($this->state_key, $state);
                        update_option($this->cursor_key, $i + 1);
                    } else {
                        $results['conflict']++;
                        if (isset($state[$state_id])) {
                            $results['update']--;
                        } else {
                            $results['create']--;
                        }
                        // Break on conflict to allow manual resolution or retry
                        break;
                    }
                }
            }
        } finally {
            if (!$dry_run) {
                delete_transient($this->lock_key);
                if ((int) get_option($this->cursor_key, 0) >= $total_chunks) {
                    delete_option($this->cursor_key); // Finished successfully
                }
            }
        }

        return $results;
    }

    /**
     * Build a deterministic per-chunk state key so multiple chunks sharing
     * the same feature name never collide in carmilla_import_state.
     */
    private function chunk_state_key(array $chunk, int $index): string {
        if (!empty($chunk['id'])) {
            return (string) $chunk['id'];
        }
        $pack_id = (string) ($chunk['pack_id'] ?? ($this->manifest['pack_id'] ?? 'default_pack'));
        $feature = (string) ($chunk['feature'] ?? 'core');
        $schema  = (string) ($chunk['schema'] ?? 'chunk');
        return "{$pack_id}:{$feature}:{$schema}:{$index}";
    }

    private function is_feature_active($feature, $chunk = null) {
        // Abstract check for SKU/Feature
        $active_features = apply_filters('carmilla_active_features', ['core', 'messaging', 'payment']);
        $is_active = in_array($feature, $active_features, true);

        if (!$is_active) {
            return false;
        }

        // Check chunk dependencies
        if ($chunk && !empty($chunk['dependencies'])) {
            foreach ((array) $chunk['dependencies'] as $dep) {
                if (!in_array($dep, $active_features, true)) {
                    return false;
                }
            }
        }

        return true;
    }

    private function import_chunk($chunk) {
        $schema = $chunk['schema'] ?? '';
        $data = $chunk['data'] ?? [];
        $pack_id = $chunk['pack_id'] ?? 'default_pack';
        $feature = $chunk['feature'] ?? 'core';

        global $wpdb;

        switch ($schema) {
            case 'wp_options':
                foreach ($data as $key => $value) {
                    if (get_option($key) === false) {
                        update_option($key, $value);
                        $this->log_seed_object($pack_id, $feature, 'option', 0, $key);
                    }
                }
                break;
            case 'wp_posts':
                foreach ($data as $post_data) {
                    $seed_id = $post_data['seed_id'];
                    // Check registry
                    $existing_registry = $wpdb->get_var($wpdb->prepare(
                        "SELECT wp_entity_id FROM {$wpdb->prefix}carmilla_seed_objects WHERE seed_entity_id = %s AND wp_entity_type = 'post'",
                        $seed_id
                    ));

                    if (empty($existing_registry)) {
                        $post_id = wp_insert_post([
                            'post_title'   => $post_data['title'],
                            'post_content' => $post_data['content'],
                            'post_type'    => $post_data['type'] ?? 'post',
                            'post_status'  => 'publish'
                        ]);
                        if (!is_wp_error($post_id)) {
                            update_post_meta($post_id, '_carmilla_seed_id', $seed_id);
                            $this->log_seed_object($pack_id, $feature, 'post', $post_id, $seed_id);
                        }
                    } else {
                        // Skip update to preserve customer modifications, or do smart merge if necessary.
                        // For now, stable key exists, we skip to preserve.
                    }
                }
                break;
            case 'wp_media':
                require_once(ABSPATH . 'wp-admin/includes/media.php');
                require_once(ABSPATH . 'wp-admin/includes/file.php');
                require_once(ABSPATH . 'wp-admin/includes/image.php');

                $allowed_domains = array_map(
                    'strtolower',
                    (array) apply_filters('carmilla_seed_allowed_domains', ['carmilla.local', 'assets.carmilla.com'])
                );
                $allowed_mimes = (array) apply_filters('carmilla_seed_allowed_mimes', [
                    'jpg|jpeg|jpe' => 'image/jpeg',
                    'png'          => 'image/png',
                    'webp'         => 'image/webp',
                    'gif'          => 'image/gif',
                ]);
                $max_bytes = (int) apply_filters('carmilla_seed_max_media_bytes', 5 * 1024 * 1024);
                $require_license = (bool) apply_filters('carmilla_seed_require_license', false);

                foreach ($data as $media_data) {
                    $seed_id = $media_data['seed_id'] ?? '';
                    $url = (string) ($media_data['url'] ?? '');
                    if ($seed_id === '' || $url === '') {
                        continue;
                    }

                    // Strict HTTPS, no-userinfo, domain allowlist, and SSRF destination checks.
                    if (!$this->is_safe_media_url($url, $allowed_domains)) {
                        continue; // Prevent SSRF, downgrade, private/metadata hosts, and hotlinking.
                    }

                    // Optional license guard for unlicensed assets.
                    if ($require_license && empty($media_data['license'])) {
                        continue;
                    }

                    // Strict MIME / extension allowlist (rejects .svg, .php, .html, etc.).
                    $parsed = wp_parse_url($url);
                    $path = (string) ($parsed['path'] ?? '');
                    $filetype = wp_check_filetype(wp_basename($path), $allowed_mimes);
                    if (empty($filetype['type'])) {
                        continue;
                    }

                    $existing_registry = $wpdb->get_var($wpdb->prepare(
                        "SELECT wp_entity_id FROM {$wpdb->prefix}carmilla_seed_objects WHERE seed_entity_id = %s AND wp_entity_type = 'attachment'",
                        $seed_id
                    ));

                    if (empty($existing_registry)) {
                        // Force zero redirects and reject_unsafe_urls during media_sideload_image()
                        // so redirects and DNS resolution can never pivot to internal/metadata endpoints.
                        $http_guard = static function ($args) {
                            $args['redirection'] = 0;
                            $args['reject_unsafe_urls'] = true;
                            return $args;
                        };
                        add_filter('http_request_args', $http_guard, 10, 1);
                        try {
                            $attachment_id = media_sideload_image($url, 0, $media_data['title'] ?? '', 'id');
                        } finally {
                            remove_filter('http_request_args', $http_guard, 10);
                        }
                        if (!is_wp_error($attachment_id)) {
                            $file_path = get_attached_file($attachment_id);
                            $file_size = ($file_path && file_exists($file_path)) ? (int) filesize($file_path) : 0;
                            $expected_hash = strtolower((string) ($media_data['sha256'] ?? ''));
                            $actual_hash = ($expected_hash !== '' && $file_path && file_exists($file_path))
                                ? strtolower((string) hash_file('sha256', $file_path))
                                : '';

                            if (
                                ($max_bytes > 0 && $file_size > $max_bytes)
                                || ($expected_hash !== '' && !hash_equals($expected_hash, $actual_hash))
                            ) {
                                wp_delete_attachment($attachment_id, true);
                                continue;
                            }

                            update_post_meta($attachment_id, '_carmilla_seed_id', $seed_id);
                            if (!empty($media_data['license'])) {
                                update_post_meta($attachment_id, '_carmilla_seed_license', sanitize_text_field((string) $media_data['license']));
                            }
                            $this->log_seed_object($pack_id, $feature, 'attachment', $attachment_id, $seed_id);
                        }
                    }
                }
                break;
            default:
                do_action('carmilla_import_chunk_' . $schema, $data, $pack_id, $feature);
                break;
        }

        return true;
    }

    public function rollback_import() {
        if (empty($this->manifest) || !isset($this->manifest['chunks'])) {
            return new \WP_Error('invalid_manifest', 'Manifest is missing or invalid.');
        }

        $batch = $this->academy_batch(false, true);
        if (null !== $batch) {
            return $batch;
        }

        global $wpdb;
        $results = ['deleted' => 0, 'skipped_modified' => 0];

        foreach ($this->manifest['chunks'] as $chunk) {
            $pack_id = $chunk['pack_id'] ?? 'default_pack';
            $feature = $chunk['feature'] ?? 'core';
            $schema = $chunk['schema'] ?? '';
            $data = $chunk['data'] ?? [];

            switch ($schema) {
                case 'wp_options':
                    foreach ($data as $key => $original_value) {
                        $current_value = get_option($key);
                        if ($current_value == $original_value) {
                            delete_option($key);
                            $wpdb->delete("{$wpdb->prefix}carmilla_seed_objects", ['pack_id' => $pack_id, 'feature' => $feature, 'seed_entity_id' => $key]);
                            $results['deleted']++;
                        } else {
                            $results['skipped_modified']++;
                        }
                    }
                    break;
                case 'wp_posts':
                    foreach ($data as $post_data) {
                        $seed_id = $post_data['seed_id'];
                        $wp_entity_id = $wpdb->get_var($wpdb->prepare(
                            "SELECT wp_entity_id FROM {$wpdb->prefix}carmilla_seed_objects WHERE seed_entity_id = %s AND wp_entity_type = 'post'",
                            $seed_id
                        ));

                        if ($wp_entity_id) {
                            $post = get_post($wp_entity_id);
                            if ($post && $post->post_date === $post->post_modified) {
                                wp_delete_post($wp_entity_id, true);
                                $wpdb->delete("{$wpdb->prefix}carmilla_seed_objects", ['wp_entity_id' => $wp_entity_id]);
                                $results['deleted']++;
                            } else {
                                $results['skipped_modified']++;
                            }
                        }
                    }
                    break;
                default:
                    do_action('carmilla_rollback_chunk_' . $schema, $data, $pack_id, $feature);
                    break;
            }
        }
        
        // Reset state
        delete_option($this->state_key);
        delete_option($this->cursor_key);

        return $results;
    }

    private function log_seed_object($pack_id, $feature, $wp_entity_type, $wp_entity_id, $seed_entity_id) {
        global $wpdb;
        $wpdb->insert(
            "{$wpdb->prefix}carmilla_seed_objects",
            [
                'pack_id' => $pack_id,
                'feature' => $feature,
                'wp_entity_type' => $wp_entity_type,
                'wp_entity_id' => $wp_entity_id,
                'seed_entity_id' => $seed_entity_id
            ],
            ['%s', '%s', '%s', '%d', '%s']
        );
    }

    /**
     * Validate seed media URL scheme, credentials, allowlist, and SSRF destination safety.
     */
    private function is_safe_media_url(string $url, array $allowed_domains): bool {
        $parsed = wp_parse_url($url);
        if (!is_array($parsed)) {
            return false;
        }
        $scheme = strtolower((string) ($parsed['scheme'] ?? ''));
        $host   = rtrim(strtolower((string) ($parsed['host'] ?? '')), '.');
        if ($scheme !== 'https' || !empty($parsed['user']) || !empty($parsed['pass']) || $host === '') {
            return false;
        }
        if (
            $host === 'localhost'
            || substr($host, -6) === '.local'
            || $host === 'metadata.google.internal'
            || $host === 'metadata.goog'
        ) {
            return false;
        }
        $unbracketed = trim($host, '[]');
        if (filter_var($unbracketed, FILTER_VALIDATE_IP)) {
            $is_public = filter_var(
                $unbracketed,
                FILTER_VALIDATE_IP,
                FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE
            );
            if (!$is_public) {
                return false;
            }
        }
        return in_array($host, $allowed_domains, true);
    }
}
