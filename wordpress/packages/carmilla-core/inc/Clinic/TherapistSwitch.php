<?php
namespace Carmilla\Core\Clinic;

use Carmilla\Core\Admin\AdminItemOwnershipIndex as Ownership;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
if ( ! class_exists( __NAMESPACE__ . '\TherapistSwitch', false ) ) {
final class TherapistSwitch {
	private const KEY = 'cb_switch_requests';
	private $uid;
	private $previous;
	private $rows;

	public function __construct( int $uid ) {
		$this->uid = $uid;
		if ( $uid <= 0 || ! ClinicalStorage::available() ) {
			return;
		}
		$values = get_user_meta( $uid, self::KEY, false );
		if ( [] === $values ) {
			$this->rows = [];
			return;
		}
		if ( ! is_array( $values ) || 1 !== count( $values ) || ! is_array( $values[0] ) ) {
			return;
		}
		$this->previous = $values[0];
		$rows = [];
		foreach ( $this->previous as $record ) {
			$id = $record['id'] ?? null;
			if ( ! is_int( $id ) || isset( $rows[ $id ] ) || ! is_string( $record['sealed'] ?? null ) ) {
				return;
			}
			$entry = ClinicalStorage::open( $record['sealed'], "switch/$uid/$id" );
			if ( $id !== ( $entry['id'] ?? null ) ) {
				return;
			}
			$rows[ $id ] = $entry;
		}
		$this->rows = $rows;
	}

	public function entries(): ?array {
		return $this->rows;
	}

	public function save( array $entry ): bool {
		$id = $entry['id'];
		if ( null === $this->rows || ! is_int( $id ) || $id <= 0 ) {
			return false;
		}
		$sealed = ClinicalStorage::seal( $entry, "switch/{$this->uid}/$id" );
		if ( null === $sealed ) {
			return false;
		}
		$next = $this->previous ?? [];
		$record = [ 'id' => $id, 'sealed' => $sealed ];
		if ( isset( $this->rows[ $id ] ) ) {
			$next[ array_search( $id, array_keys( $this->rows ), true ) ] = $record;
		} else {
			array_unshift( $next, $record );
		}
		if ( null === $this->previous ) {
			return (bool) add_user_meta( $this->uid, self::KEY, $next, true );
		}
		return (bool) update_user_meta( $this->uid, self::KEY, $next, $this->previous );
	}

	public function submit( array $entry ): ?array {
		$type = Ownership::TYPE_THERAPIST_SWITCH;
		if ( null === $this->rows ) {
			return null;
		}
		// Use the network-wide usermeta sequence. The transient row carries no clinical data.
		$id = add_user_meta( $this->uid, '_carmilla_switch_sequence', 1 );
		if ( ! is_int( $id ) || $id <= 0 ) {
			return null;
		}
		delete_metadata_by_mid( 'user', $id );
		if ( isset( $this->rows[ $id ] ) || null !== Ownership::resolve_owner( $type, $id, true ) ) {
			return null;
		}
		$entry['id'] = $id;
		if ( ! $this->save( $entry ) ) {
			return null;
		}
		Ownership::index_item( $type, $id, $this->uid );
		return $entry;
	}
}
}
