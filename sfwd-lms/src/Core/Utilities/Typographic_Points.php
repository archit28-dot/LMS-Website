<?php
/**
 * LearnDash Typographic Points class.
 *
 * @since 5.3.0
 *
 * @package LearnDash\Core
 */

namespace LearnDash\Core\Utilities;

/**
 * A length, expressed in typographic points.
 *
 * Instances are made with a named constructor that states what the value is, and read back with an
 * accessor that states the unit the value is wanted in:
 *
 *     Typographic_Points::of( 841.89 )->to_millimeters();
 *     Typographic_Points::from_distance( Distance::from_inches( 1.0 ) )->to_points();
 *
 * A point is exactly 1/72 of an inch, so this class holds a Distance and converts against it rather
 * than duplicating the arithmetic. It holds that Distance rather than extending it, so the two do
 * not become interchangeable. Distance is limited to millimeters and inches so that its scope stays
 * readable from its name; points get their own name here for the same reason.
 *
 * The 1/72 inch value is the PostScript point. Other typographic points differ: the Didot point is
 * about 0.376 mm and the TeX point is 1/72.27 inch.
 *
 * @since 5.3.0
 */
final class Typographic_Points {
	/**
	 * Typographic points in one inch. Exact by definition, the PostScript point.
	 *
	 * @since 5.3.0
	 *
	 * @var float
	 */
	private const POINTS_PER_INCH = 72.0;

	/**
	 * The length this many points spans.
	 *
	 * @since 5.3.0
	 *
	 * @var Distance
	 */
	private $distance;

	/**
	 * Constructor.
	 *
	 * Private so that a value cannot be made without naming what it is. Use of() or from_distance().
	 *
	 * @since 5.3.0
	 *
	 * @param Distance $distance The length this many points spans.
	 */
	private function __construct( Distance $distance ) {
		$this->distance = $distance;
	}

	/**
	 * Returns a value from a number of points.
	 *
	 * @since 5.3.0
	 *
	 * @param float $points Length in points.
	 *
	 * @return self
	 */
	public static function of( float $points ): self {
		return new self( Distance::from_inches( $points / self::POINTS_PER_INCH ) );
	}

	/**
	 * Returns a value from a length, so that it can be read in points.
	 *
	 * @since 5.3.0
	 *
	 * @param Distance $distance The length to express in points.
	 *
	 * @return self
	 */
	public static function from_distance( Distance $distance ): self {
		return new self( $distance );
	}

	/**
	 * Returns the value in points.
	 *
	 * @since 5.3.0
	 *
	 * @return float
	 */
	public function to_points(): float {
		return $this->distance->to_inches() * self::POINTS_PER_INCH;
	}

	/**
	 * Returns the value in millimeters.
	 *
	 * @since 5.3.0
	 *
	 * @return float
	 */
	public function to_millimeters(): float {
		return $this->distance->to_millimeters();
	}
}
