<?php
/**
 * Lists an enum's values as strings, for a DTO that declares its allowed values from enums.
 *
 * @since 5.3.0
 *
 * @package LearnDash\Core
 */

namespace LearnDash\Core\Modules\Certificates\V3\Template\Traits;

use StellarWP\Learndash\MyCLabs\Enum\Enum;

/**
 * Lists an enum's values as strings, for a DTO that declares its allowed values from enums.
 *
 * Separate from `Normalizes_Enums`, which drops a value a DTO does not allow. This only projects an
 * enum's members to the strings a stored document holds, which is what `allowed_values()` compares
 * against.
 *
 * @since 5.3.0
 */
trait Lists_Enum_Values {
	/**
	 * Returns the values of an enum as strings.
	 *
	 * @since 5.3.0
	 *
	 * @param string $enum_class Enum class.
	 *
	 * @phpstan-param class-string<Enum<string>> $enum_class
	 *
	 * @return string[]
	 */
	protected static function values_of( string $enum_class ): array {
		return array_map(
			static function ( Enum $value ): string {
				return $value->getValue();
			},
			$enum_class::values()
		);
	}
}
