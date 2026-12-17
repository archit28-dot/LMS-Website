<?php
/**
 * LearnDash Distance class.
 *
 * @since 5.3.0
 *
 * @package LearnDash\Core
 */

namespace LearnDash\Core\Utilities;

/**
 * A length, expressed in whichever unit the caller asks for.
 *
 * Instances are made with a named constructor that states the unit the value is in, and read back
 * with an accessor that states the unit the value is wanted in:
 *
 *     Distance::from_inches( 8.5 )->to_millimeters();
 *
 * Millimeters are the stored unit. The value never changes after construction.
 *
 * This class holds millimeters and inches, and stops there. Another unit does not belong here even
 * when it converts cleanly, because a class that accepts any unit stops saying what it is for.
 *
 * @since 5.3.0
 */
final class Distance {
	/**
	 * Millimeters in one inch. Exact by definition, not an approximation.
	 *
	 * @since 5.3.0
	 *
	 * @var float
	 */
	private const MILLIMETERS_PER_INCH = 25.4;

	/**
	 * The length, in millimeters.
	 *
	 * @since 5.3.0
	 *
	 * @var float
	 */
	private $millimeters;

	/**
	 * Constructor.
	 *
	 * Private so that a length cannot be made without naming the unit it is in. Use from_millimeters()
	 * or from_inches().
	 *
	 * @since 5.3.0
	 *
	 * @param float $millimeters The length, in millimeters.
	 */
	private function __construct( float $millimeters ) {
		$this->millimeters = $millimeters;
	}

	/**
	 * Returns a length from a value in millimeters.
	 *
	 * @since 5.3.0
	 *
	 * @param float $millimeters Length in millimeters.
	 *
	 * @return self
	 */
	public static function from_millimeters( float $millimeters ): self {
		return new self( $millimeters );
	}

	/**
	 * Returns a length from a value in inches.
	 *
	 * @since 5.3.0
	 *
	 * @param float $inches Length in inches.
	 *
	 * @return self
	 */
	public static function from_inches( float $inches ): self {
		return new self( $inches * self::MILLIMETERS_PER_INCH );
	}

	/**
	 * Returns the length in millimeters.
	 *
	 * @since 5.3.0
	 *
	 * @return float
	 */
	public function to_millimeters(): float {
		return $this->millimeters;
	}

	/**
	 * Returns the length in inches.
	 *
	 * @since 5.3.0
	 *
	 * @return float
	 */
	public function to_inches(): float {
		return $this->millimeters / self::MILLIMETERS_PER_INCH;
	}
}
