<?php
/**
 * Drops enumerated values a DTO does not allow, so the property default applies.
 *
 * @since 5.3.0
 *
 * @package LearnDash\Core
 */

namespace LearnDash\Core\Modules\Certificates\V3\Template\Traits;

use Learndash_DTO;

/**
 * Drops enumerated values a DTO does not allow, so the property default applies.
 *
 * The using class declares `ENUMS`: property name to the list of allowed values, or overrides
 * `allowed_values()` to build that list, for example from enum classes.
 *
 * @since 5.3.0
 */
trait Normalizes_Enums {
	/**
	 * Creates the DTO, replacing an invalid enumerated value with the property default.
	 *
	 * @since 5.3.0
	 *
	 * @param array<string|int,mixed> $args DTO properties.
	 *
	 * @return Learndash_DTO
	 */
	public static function create( array $args = [] ): Learndash_DTO {
		return parent::create( self::without_invalid_enums( $args ) );
	}

	/**
	 * Removes the keys whose value is not one of the allowed enumerated values.
	 *
	 * @since 5.3.0
	 *
	 * @param array<string|int,mixed> $args DTO properties.
	 *
	 * @return array<string|int,mixed>
	 */
	protected static function without_invalid_enums( array $args ): array {
		foreach ( static::allowed_values() as $key => $allowed ) {
			if (
				array_key_exists( $key, $args )
				&& ! in_array( $args[ $key ], $allowed, true )
			) {
				unset( $args[ $key ] );
			}
		}

		return $args;
	}

	/**
	 * Returns the allowed values of the enumerated properties: property name to the list of values.
	 *
	 * @since 5.3.0
	 *
	 * @return array<string,string[]>
	 */
	public static function allowed_values(): array {
		return self::ENUMS;
	}
}
