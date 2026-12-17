<?php
/**
 * Certificate text direction enum.
 *
 * @since 5.3.0
 *
 * @package LearnDash\Core
 */

namespace LearnDash\Core\Modules\Certificates\V3\Template\Enums;

use StellarWP\Learndash\MyCLabs\Enum\Enum;

/**
 * Certificate text direction enum.
 *
 * @since 5.3.0
 *
 * @extends Enum<string>
 *
 * @method static self LTR()
 * @method static self RTL()
 */
class Direction extends Enum {
	/**
	 * Direction 'Left to right'.
	 *
	 * @since 5.3.0
	 */
	private const LTR = 'ltr';

	/**
	 * Direction 'Right to left'.
	 *
	 * @since 5.3.0
	 */
	private const RTL = 'rtl';

	/**
	 * Returns the text direction of the site's language, not the current user's.
	 *
	 * @since 5.3.0
	 *
	 * @return self
	 */
	public static function of_site(): self {
		if ( determine_locale() === get_locale() ) {
			return is_rtl() ? self::RTL() : self::LTR();
		}

		$switched = switch_to_locale( get_locale() );
		$is_rtl   = is_rtl();

		if ( $switched ) {
			restore_previous_locale();
		}

		return $is_rtl ? self::RTL() : self::LTR();
	}

	/**
	 * Returns the human-readable label for the direction.
	 *
	 * @since 5.3.0
	 *
	 * @return string
	 */
	public function label(): string {
		switch ( $this->getValue() ) {
			case self::LTR:
				return esc_html__( 'Left to right', 'learndash' );
			case self::RTL:
				return esc_html__( 'Right to left', 'learndash' );
			default:
				return '';
		}
	}
}
