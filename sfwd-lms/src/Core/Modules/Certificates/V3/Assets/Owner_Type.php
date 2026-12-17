<?php
/**
 * Certificate asset owner type enum.
 *
 * @since 5.3.0
 *
 * @package LearnDash\Core
 */

namespace LearnDash\Core\Modules\Certificates\V3\Assets;

use StellarWP\Learndash\MyCLabs\Enum\Enum;

/**
 * Certificate asset owner type enum: what uses an asset, a template snapshot or a certificate's template.
 *
 * @since 5.3.0
 *
 * @extends Enum<string>
 *
 * @method static self SNAPSHOT()
 * @method static self TEMPLATE()
 */
class Owner_Type extends Enum {
	/**
	 * Type 'Snapshot'.
	 *
	 * @since 5.3.0
	 */
	private const SNAPSHOT = 'snapshot';

	/**
	 * Type 'Template'.
	 *
	 * @since 5.3.0
	 */
	private const TEMPLATE = 'template';

	/**
	 * Returns the human-readable label for the type.
	 *
	 * @since 5.3.0
	 *
	 * @return string
	 */
	public function label(): string {
		switch ( $this->getValue() ) {
			case self::SNAPSHOT:
				return esc_html__( 'Snapshot', 'learndash' );
			case self::TEMPLATE:
				return esc_html__( 'Template', 'learndash' );
			default:
				return '';
		}
	}
}
