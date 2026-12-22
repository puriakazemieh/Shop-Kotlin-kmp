<?php
namespace Carmilla\Core\Admin;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( __NAMESPACE__ . '\AdminItemOwnershipIndex', false ) ) {

/**
 * Durable Ownership Index for Admin Review Items
 * (refund, therapist_switch, psych_attempt, return).
 *
 * Maps `(item_type, item_id) -> user_id` in a dedicated MariaDB table so
 * review-by-ID endpoints do not scan a capped `get_users(meta_key)` list.
 * Preserves all existing user-meta payloads and IDs. Supports idempotent
 * backfill and automatic repair of missing/stale mappings.
 *
 * Part of Task P04-WP-ADMIN-DATA-052.
 */
class AdminItemOwnershipIndex {

	public const SCHEMA_VERSION = '1.0.0';
	public const OPT_VERSION    = 'carmilla_admin_ownership_index_version';

	public const TYPE_REFUND           = 'refund';
	public const TYPE_THERAPIST_SWITCH = 'therapist_switch';
	public const TYPE_PSYCH_ATTEMPT    = 'psych_attempt';
	public const TYPE_RETURN           = 'return';

	/** @var array<string, string> */
	public const META_KEY_MAP = [
		self::TYPE_REFUND           => 'cb_course_refunds',
		self::TYPE_THERAPIST_SWITCH => 'cb_switch_requests',
		self::TYPE_PSYCH_ATTEMPT    => 'cb_psych_attempts',
		self::TYPE_RETURN           => 'cb_returns',
	];

	public static function table_name(): string {
		global $wpdb;
		return $wpdb->prefix . 'carmilla_admin_item_ownership';
	}

	public static function resolve_item_type_for_meta_key( string $meta_key ): ?string {
		$flip = array_flip( self::META_KEY_MAP );
		return $flip[ $meta_key ] ?? null;
	}

	/**
	 * Creates or upgrades the ownership index table idempotently.
	 */
	public static function ensure_table(): bool {
		global $wpdb;
		if ( ! isset( $wpdb ) || ! is_object( $wpdb ) ) {
			return false;
		}

		$table   = self::table_name();
		$charset = $wpdb->get_charset_collate();

		$sql = "CREATE TABLE IF NOT EXISTS {$table} (
			id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
			item_type VARCHAR(32) NOT NULL,
			item_id BIGINT(20) UNSIGNED NOT NULL,
			user_id BIGINT(20) UNSIGNED NOT NULL,
			meta_key VARCHAR(64) NOT NULL,
			updated_at BIGINT(20) UNSIGNED NOT NULL DEFAULT 0,
			PRIMARY KEY  (id),
			UNIQUE KEY uq_type_item (item_type, item_id),
			KEY idx_user_type (user_id, item_type)
		) {$charset};";

		if ( ! function_exists( 'dbDelta' ) && defined( 'ABSPATH' ) ) {
			require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		}

		if ( function_exists( 'dbDelta' ) ) {
			dbDelta( $sql );
		} else {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQL.NotPrepared -- Fallback CREATE TABLE DDL when dbDelta() is unavailable.
			$wpdb->query( $sql );
		}

		update_option( self::OPT_VERSION, self::SCHEMA_VERSION, false );
		return true;
	}

	/**
	 * Upserts an ownership mapping without touching user_meta payloads.
	 */
	public static function index_item( string $item_type, int $item_id, int $user_id ): bool {
		global $wpdb;
		if ( ! isset( self::META_KEY_MAP[ $item_type ] ) || $item_id <= 0 || $user_id <= 0 ) {
			return false;
		}
		self::ensure_table();
		$table    = self::table_name();
		$meta_key = self::META_KEY_MAP[ $item_type ];
		$now      = time();

		$res = $wpdb->query(
			$wpdb->prepare(
				'INSERT INTO %i (item_type, item_id, user_id, meta_key, updated_at)
				 VALUES (%s, %d, %d, %s, %d)
				 ON DUPLICATE KEY UPDATE user_id = VALUES(user_id), meta_key = VALUES(meta_key), updated_at = VALUES(updated_at)',
				$table,
				$item_type,
				$item_id,
				$user_id,
				$meta_key,
				$now
			)
		);
		return false !== $res;
	}

	/**
	 * Removes a mapping (e.g., when item was deleted from user meta).
	 */
	public static function remove_item( string $item_type, int $item_id ): void {
		global $wpdb;
		if ( ! isset( self::META_KEY_MAP[ $item_type ] ) || $item_id <= 0 ) {
			return;
		}
		$table = self::table_name();
		$wpdb->query(
			$wpdb->prepare(
				'DELETE FROM %i WHERE item_type = %s AND item_id = %d',
				$table,
				$item_type,
				$item_id
			)
		);
	}

	/**
	 * Resolves owning user_id for `(item_type, item_id)`.
	 * When `$verify_and_repair` is true, verifies live user_meta and repairs
	 * missing or stale mappings automatically.
	 */
	public static function resolve_owner( string $item_type, int $item_id, bool $verify_and_repair = true ): ?int {
		global $wpdb;
		if ( ! isset( self::META_KEY_MAP[ $item_type ] ) || $item_id <= 0 ) {
			return null;
		}
		self::ensure_table();
		$table    = self::table_name();
		$meta_key = self::META_KEY_MAP[ $item_type ];

		$indexed_uid = $wpdb->get_var(
			$wpdb->prepare(
				'SELECT user_id FROM %i WHERE item_type = %s AND item_id = %d LIMIT 1',
				$table,
				$item_type,
				$item_id
			)
		);
		$uid = null !== $indexed_uid ? (int) $indexed_uid : null;

		if ( ! $verify_and_repair ) {
			return $uid;
		}

		if ( null !== $uid && self::user_owns_item( $uid, $meta_key, $item_id ) ) {
			return $uid;
		}

		// Repair path: scan usermeta rows for this specific meta_key to find true owner
		$true_uid = self::find_owner_in_usermeta( $meta_key, $item_id );
		if ( null !== $true_uid ) {
			self::index_item( $item_type, $item_id, $true_uid );
			return $true_uid;
		}

		// Orphaned stale mapping: remove from index
		if ( null !== $uid ) {
			self::remove_item( $item_type, $item_id );
		}
		return null;
	}

	/**
	 * Idempotently backfills all 4 item types from wp_usermeta in bounded batches.
	 * Never modifies or deletes user_meta payloads.
	 *
	 * @return array{scannedRows: int, indexedItems: int, removedStale: int}
	 */
	public static function backfill_from_usermeta( int $batch_size = 200 ): array {
		global $wpdb;
		self::ensure_table();

		$scanned = 0;
		$indexed = 0;
		$live_keys = [];

		foreach ( self::META_KEY_MAP as $item_type => $meta_key ) {
			$offset = 0;
			while ( true ) {
				$rows = $wpdb->get_results(
					$wpdb->prepare(
						"SELECT user_id, meta_value FROM {$wpdb->usermeta} WHERE meta_key = %s ORDER BY umeta_id ASC LIMIT %d OFFSET %d",
						$meta_key,
						$batch_size,
						$offset
					)
				);
				if ( empty( $rows ) ) {
					break;
				}
				foreach ( $rows as $row ) {
					$scanned++;
					$uid  = (int) $row->user_id;
					$list = maybe_unserialize( $row->meta_value );
					if ( ! is_array( $list ) ) {
						continue;
					}
					foreach ( $list as $item ) {
						if ( is_array( $item ) && ! empty( $item['id'] ) ) {
							$iid = (int) $item['id'];
							if ( $iid > 0 ) {
								self::index_item( $item_type, $iid, $uid );
								$live_keys[ $item_type . ':' . $iid ] = true;
								$indexed++;
							}
						}
					}
				}
				if ( count( $rows ) < $batch_size ) {
					break;
				}
				$offset += $batch_size;
			}
		}

		// Prune stale index rows no longer present in usermeta
		$table       = self::table_name();
		$existing    = $wpdb->get_results( $wpdb->prepare( 'SELECT item_type, item_id FROM %i', $table ) );
		$removed     = 0;
		if ( is_array( $existing ) ) {
			foreach ( $existing as $ex ) {
				$k = $ex->item_type . ':' . (int) $ex->item_id;
				if ( ! isset( $live_keys[ $k ] ) ) {
					self::remove_item( (string) $ex->item_type, (int) $ex->item_id );
					$removed++;
				}
			}
		}

		return [
			'scannedRows'  => $scanned,
			'indexedItems' => $indexed,
			'removedStale' => $removed,
		];
	}

	/**
	 * Returns bounded, deterministically ordered items for an admin list without
	 * the 500-user cap of get_users(meta_key).
	 *
	 * @param callable|null $item_filter Optional filter fn(array $item): bool.
	 * @return array{items: array<int, array<string, mixed>>, total: int, page: int, perPage: int, totalPages: int}
	 */
	public static function list_paginated_items( string $item_type, int $page = 0, int $per_page = 50, ?callable $item_filter = null ): array {
		global $wpdb;
		if ( ! isset( self::META_KEY_MAP[ $item_type ] ) ) {
			return [ 'items' => [], 'total' => 0, 'page' => 0, 'perPage' => $per_page, 'totalPages' => 0 ];
		}
		self::ensure_table();
		$table    = self::table_name();
		$meta_key = self::META_KEY_MAP[ $item_type ];
		$page     = max( 0, $page );
		$per_page = max( 1, min( 100, $per_page ) );

		// Fast path when no per-item filter is needed: SQL COUNT + LIMIT/OFFSET on indexed table
		if ( null === $item_filter ) {
			$total = (int) $wpdb->get_var(
				$wpdb->prepare(
					'SELECT COUNT(*) FROM %i WHERE item_type = %s',
					$table,
					$item_type
				)
			);
			$offset = $page * $per_page;
			$rows   = $wpdb->get_results(
				$wpdb->prepare(
					'SELECT item_id, user_id FROM %i WHERE item_type = %s ORDER BY id ASC LIMIT %d OFFSET %d',
					$table,
					$item_type,
					$per_page,
					$offset
				)
			);
			$items = self::hydrate_rows( is_array( $rows ) ? $rows : [], $meta_key );
			return [
				'items'      => $items,
				'total'      => $total,
				'page'       => $page,
				'perPage'    => $per_page,
				'totalPages' => $total > 0 ? (int) ceil( $total / $per_page ) : 0,
			];
		}

		// Filtered path (e.g. AWAITING_INTERPRETATION): stream in bounded keyset chunks
		$matched = [];
		$last_id = 0;
		while ( true ) {
			$chunk = $wpdb->get_results(
				$wpdb->prepare(
					'SELECT id, item_id, user_id FROM %i WHERE item_type = %s AND id > %d ORDER BY id ASC LIMIT 200',
					$table,
					$item_type,
					$last_id
				)
			);
			if ( empty( $chunk ) ) {
				break;
			}
			$last_id  = (int) end( $chunk )->id;
			$hydrated = self::hydrate_rows( $chunk, $meta_key );
			foreach ( $hydrated as $item ) {
				if ( $item_filter( $item ) ) {
					$matched[] = $item;
				}
			}
			if ( count( $chunk ) < 200 ) {
				break;
			}
		}

		$total = count( $matched );
		$slice = array_slice( $matched, $page * $per_page, $per_page );
		return [
			'items'      => array_values( $slice ),
			'total'      => $total,
			'page'       => $page,
			'perPage'    => $per_page,
			'totalPages' => $total > 0 ? (int) ceil( $total / $per_page ) : 0,
		];
	}

	/**
	 * @param array<int, object> $rows
	 * @return array<int, array<string, mixed>>
	 */
	private static function hydrate_rows( array $rows, string $meta_key ): array {
		$by_user = [];
		foreach ( $rows as $r ) {
			$uid = (int) $r->user_id;
			$iid = (int) $r->item_id;
			$by_user[ $uid ][ $iid ] = true;
		}

		$user_lists = [];
		$user_names = [];
		foreach ( array_keys( $by_user ) as $uid ) {
			$raw = get_user_meta( $uid, $meta_key, true );
			$map = [];
			if ( is_array( $raw ) ) {
				foreach ( $raw as $entry ) {
					if ( is_array( $entry ) && ! empty( $entry['id'] ) ) {
						$map[ (int) $entry['id'] ] = $entry;
					}
				}
			}
			$user_lists[ $uid ] = $map;
			$udata              = get_userdata( $uid );
			$user_names[ $uid ] = $udata ? (string) $udata->display_name : '';
		}

		$out = [];
		foreach ( $rows as $r ) {
			$uid = (int) $r->user_id;
			$iid = (int) $r->item_id;
			if ( isset( $user_lists[ $uid ][ $iid ] ) ) {
				$entry             = $user_lists[ $uid ][ $iid ];
				$entry['userId']   = $uid;
				$entry['userName'] = $user_names[ $uid ];
				$out[]             = $entry;
			}
		}
		return $out;
	}

	private static function user_owns_item( int $user_id, string $meta_key, int $item_id ): bool {
		$list = get_user_meta( $user_id, $meta_key, true );
		if ( ! is_array( $list ) ) {
			return false;
		}
		foreach ( $list as $item ) {
			if ( is_array( $item ) && (int) ( $item['id'] ?? 0 ) === $item_id ) {
				return true;
			}
		}
		return false;
	}

	private static function find_owner_in_usermeta( string $meta_key, int $item_id ): ?int {
		global $wpdb;
		$offset = 0;
		$limit  = 200;
		while ( true ) {
			$rows = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT user_id, meta_value FROM {$wpdb->usermeta} WHERE meta_key = %s ORDER BY umeta_id ASC LIMIT %d OFFSET %d",
					$meta_key,
					$limit,
					$offset
				)
			);
			if ( empty( $rows ) ) {
				return null;
			}
			foreach ( $rows as $row ) {
				$list = maybe_unserialize( $row->meta_value );
				if ( ! is_array( $list ) ) {
					continue;
				}
				foreach ( $list as $item ) {
					if ( is_array( $item ) && (int) ( $item['id'] ?? 0 ) === $item_id ) {
						return (int) $row->user_id;
					}
				}
			}
			if ( count( $rows ) < $limit ) {
				return null;
			}
			$offset += $limit;
		}
	}
}

}
