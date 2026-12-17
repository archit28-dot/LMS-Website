<?php
/**
 * Certificate page background type enum.
 *
 * @since 5.3.0
 *
 * @package LearnDash\Core
 */

namespace LearnDash\Core\Modules\Certificates\V3\Template\Enums;

use StellarWP\Learndash\MyCLabs\Enum\Enum;

/**
 * Certificate page background type enum: whether the page's background is a color or an image.
 *
 * @since 5.3.0
 *
 * @extends Enum<string>
 *
 * @method static self COLOR()
 * @method static self IMAGE()
 */
class Background_Type extends Enum {
	/**
	 * Type 'Color'.
	 *
	 * @since 5.3.0
	 */
	private const COLOR = 'color';

	/**
	 * Type 'Image'.
	 *
	 * @since 5.3.0
	 */
	private const IMAGE = 'image';

	/**
	 * Returns the human-readable label for the type.
	 *
	 * @since 5.3.0
	 *
	 * @return string
	 */
	public function label(): string {
		switch ( $this->getValue() ) {
			case self::COLOR:
				return esc_html__( 'Color', 'learndash' );
			case self::IMAGE:
				return esc_html__( 'Image', 'learndash' );
			default:
				return '';
		}
	}
}
