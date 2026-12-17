<?php
/**
 * Certificate page orientation enum.
 *
 * @since 5.3.0
 *
 * @package LearnDash\Core
 */

namespace LearnDash\Core\Modules\Certificates\V3\Template\Enums;

use StellarWP\Learndash\MyCLabs\Enum\Enum;

/**
 * Certificate page orientation enum.
 *
 * @since 5.3.0
 *
 * @extends Enum<string>
 *
 * @method static self LANDSCAPE()
 * @method static self PORTRAIT()
 */
class Orientation extends Enum {
	/**
	 * Orientation 'Landscape'.
	 *
	 * Declared first because `values()` keeps the declaration order and the editor lists the
	 * orientations in that order. Landscape is the page a new certificate starts on and the one most
	 * certificates use, so it is the first of the two an author reads.
	 *
	 * @since 5.3.0
	 */
	private const LANDSCAPE = 'landscape';

	/**
	 * Orientation 'Portrait'.
	 *
	 * @since 5.3.0
	 */
	private const PORTRAIT = 'portrait';

	/**
	 * Returns the human-readable label for the orientation.
	 *
	 * @since 5.3.0
	 *
	 * @return string
	 */
	public function label(): string {
		switch ( $this->getValue() ) {
			case self::LANDSCAPE:
				return esc_html__( 'Landscape', 'learndash' );
			case self::PORTRAIT:
				return esc_html__( 'Portrait', 'learndash' );
			default:
				return '';
		}
	}
}
