<?php
namespace Carmilla\Core\Clinic;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
require_once __DIR__ . '/ClinicalStorage.php';
require_once __DIR__ . '/TherapistSwitch.php';

if ( ! class_exists( __NAMESPACE__ . '\ClinicalList', false ) ) {
final class ClinicalList {
	private $uid;
	private $key;
	private $previous;
	private $rows;

	public function __construct( int $uid, string $key ) {
		$this->uid = $uid;
		$this->key = $key;
		if ( $uid <= 0 || ! ClinicalStorage::available() ) {
			return;
		}
		$values = get_user_meta( $uid, $key, false );
		if ( [] === $values ) {
			$this->rows = [];
		} elseif ( is_array( $values ) && 1 === count( $values ) && is_string( $values[0] ) ) {
			$this->previous = $values[0];
			$this->rows = ClinicalStorage::open( $this->previous, "user/$uid/$key" );
		}
	}

	public function rows(): ?array {
		return $this->rows;
	}

	public function save( array $rows ): bool {
		if ( null === $this->rows ) {
			return false;
		}
		$value = ClinicalStorage::seal( array_values( $rows ), "user/{$this->uid}/{$this->key}" );
		if ( null === $value ) {
			return false;
		}
		if ( null === $this->previous ) {
			return (bool) add_user_meta( $this->uid, $this->key, $value, true );
		}
		return (bool) update_user_meta( $this->uid, $this->key, $value, $this->previous );
	}
}
}
