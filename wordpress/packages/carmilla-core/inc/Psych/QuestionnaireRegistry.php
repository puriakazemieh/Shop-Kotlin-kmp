<?php
namespace Carmilla\Core\Psych;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( __NAMESPACE__ . '\QuestionnaireRegistry', false ) ) {
	final class QuestionnaireRegistry {
		private const KEY = '_carmilla_questionnaire_registry';

		public static function metadata( $input ): array {
			$fields = [];
			foreach ( [ 'owner', 'license', 'version', 'norm', 'locale' ] as $field ) {
				$value = $input[ $field ] ?? null;
				if ( ! is_string( $value ) || strlen( $value ) > 256 || '' === sanitize_text_field( $value ) ) {
					return [];
				}
				$fields[ $field ] = sanitize_text_field( $value );
			}
			if ( ! preg_match( '/^[a-zA-Z0-9._-]{1,48}$/D', $fields['version'] )
				|| ! preg_match( '/^[a-z]{2,3}(?:[-_][a-zA-Z0-9]{2,8})*$/D', $fields['locale'] ) ) {
				return [];
			}
			return $fields;
		}

		public static function configure( int $id, $input ): void {
			update_post_meta( $id, self::KEY, wp_slash( self::metadata( $input ) ) );
		}

		private static function key( int $id, string $version ): string {
			return 'carmilla_questionnaire_' . $id . '_' . hash( 'sha256', $version );
		}

		/** Freeze once, without exposing the scoring rules to the user or autoloading them. */
		public static function freeze( int $id ): ?string {
			$meta = self::metadata( get_post_meta( $id, self::KEY, true ) );
			if ( ! $meta ) {
				return null;
			}
			$value = $meta + [
				'title' => get_the_title( $id ),
				'questions' => PsychTestService::questions( $id ),
				'ranges' => PsychTestService::ranges( $id ),
				'mode' => PsychTestService::result_mode( $id ),
			];
			if ( ! $value['questions'] ) {
				return null;
			}
			$key = self::key( $id, $meta['version'] );
			if ( false === get_option( $key ) ) {
				add_option( $key, $value, '', false );
			}
			return $value === get_option( $key ) ? $meta['version'] : null;
		}

		public static function read( array $attempt ): ?array {
			$id = (int) ( $attempt['testId'] ?? 0 );
			$version = $attempt['questionnaireVersion'] ?? null;
			if ( ! is_string( $version ) || ! $id ) {
				return null;
			}
			$data = get_option( self::key( $id, $version ) );
			return is_array( $data ) && $version === ( $data['version'] ?? null ) ? $data : null;
		}
	}
}
