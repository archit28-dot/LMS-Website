<?php
/**
 * LearnDash distance unit enum.
 *
 * @since 5.3.0
 *
 * @package LearnDash\Core
 */

namespace LearnDash\Core\Enums;

use LearnDash\Core\Utilities\Distance;
use StellarWP\Learndash\MyCLabs\Enum\Enum;

/**
 * A unit a distance can be expressed in.
 *
 * Millimeters and inches, and no further. The name bounds what belongs here the way `Distance`'s
 * does: a typographic point is also a length, and it has `Typographic_Points` rather than a third
 * member here.
 *
 * Each member's value is the key a consumer matches on, so it is not translated. `label()` returns
 * the abbreviation a reader sees, which a locale may translate.
 *
 * @since 5.3.0
 *
 * @extends Enum<Distance_Unit::*>
 *
 * @method static self MILLIMETERS()
 * @method static self INCHES()
 */
class Distance_Unit extends Enum {
	/**
	 * Distance unit 'millimeters'.
	 *
	 * @since 5.3.0
	 */
	private const MILLIMETERS = 'mm';

	/**
	 * Distance unit 'inches'.
	 *
	 * @since 5.3.0
	 */
	private const INCHES = 'in';

	/**
	 * Returns the unit's abbreviation, as a reader sees it.
	 *
	 * @since 5.3.0
	 *
	 * @return string
	 */
	public function label(): string {
		switch ( $this->getValue() ) {
			case self::MILLIMETERS:
				return esc_html__( 'mm', 'learndash' );
			case self::INCHES:
				return esc_html__( 'in', 'learndash' );
			default:
				return '';
		}
	}

	/**
	 * Returns a length given in millimeters, expressed in this unit.
	 *
	 * Both units go through `Distance`, so the conversion has one home even where it is the identity.
	 *
	 * @since 5.3.0
	 *
	 * @param float $millimeters Length in millimeters.
	 *
	 * @return float
	 */
	public function from_millimeters( float $millimeters ): float {
		$distance = Distance::from_millimeters( $millimeters );

		return self::INCHES === $this->getValue()
			? $distance->to_inches()
			: $distance->to_millimeters();
	}
}
