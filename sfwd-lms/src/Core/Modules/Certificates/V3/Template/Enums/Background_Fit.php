<?php
/**
 * Certificate page background fit enum.
 *
 * @since 5.3.0
 *
 * @package LearnDash\Core
 */

namespace LearnDash\Core\Modules\Certificates\V3\Template\Enums;

use StellarWP\Learndash\MyCLabs\Enum\Enum;

/**
 * Certificate page background fit enum: how a background image fills the page.
 *
 * @since 5.3.0
 *
 * @extends Enum<string>
 *
 * @method static self COVER()
 * @method static self STRETCH()
 * @method static self REPEAT()
 */
class Background_Fit extends Enum {
	/**
	 * Fit 'Cover'.
	 *
	 * Declared first because `values()` keeps the declaration order and the editor lists the fits in
	 * that order. Cover is the fit a background starts on, so it is the first an author reads.
	 *
	 * @since 5.3.0
	 */
	private const COVER = 'cover';

	/**
	 * Fit 'Stretch'.
	 *
	 * @since 5.3.0
	 */
	private const STRETCH = 'stretch';

	/**
	 * Fit 'Repeat'.
	 *
	 * @since 5.3.0
	 */
	private const REPEAT = 'repeat';

	/**
	 * Returns the human-readable label for the fit.
	 *
	 * @since 5.3.0
	 *
	 * @return string
	 */
	public function label(): string {
		switch ( $this->getValue() ) {
			case self::COVER:
				return esc_html__( 'Cover', 'learndash' );
			case self::STRETCH:
				return esc_html__( 'Stretch', 'learndash' );
			case self::REPEAT:
				return esc_html__( 'Repeat', 'learndash' );
			default:
				return '';
		}
	}
}
