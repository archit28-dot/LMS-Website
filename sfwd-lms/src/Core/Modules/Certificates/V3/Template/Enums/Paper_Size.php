<?php
/**
 * Certificate paper size enum.
 *
 * @since 5.3.0
 *
 * @package LearnDash\Core
 */

namespace LearnDash\Core\Modules\Certificates\V3\Template\Enums;

use LearnDash\Core\Enums\Distance_Unit;
use StellarWP\Learndash\MyCLabs\Enum\Enum;

/**
 * Certificate paper size enum, with each size's portrait dimensions in millimeters.
 *
 * @since 5.3.0
 *
 * @extends Enum<string>
 *
 * @method static self A4()
 * @method static self LETTER()
 */
class Paper_Size extends Enum {
	/**
	 * Paper size 'A4'.
	 *
	 * @since 5.3.0
	 */
	private const A4 = 'a4';

	/**
	 * Paper size 'Letter'.
	 *
	 * @since 5.3.0
	 */
	private const LETTER = 'letter';

	/**
	 * Returns the human-readable label for the paper size.
	 *
	 * @since 5.3.0
	 *
	 * @return string
	 */
	public function label(): string {
		switch ( $this->getValue() ) {
			case self::A4:
				return esc_html__( 'A4', 'learndash' );
			case self::LETTER:
				return esc_html__( 'Letter', 'learndash' );
			default:
				return '';
		}
	}

	/**
	 * Returns the unit the paper size is named in.
	 *
	 * A size is named in the unit its dimensions are round numbers in: A4 is 210 x 297 mm but
	 * 8.27 x 11.69 in, and Letter is 8.5 x 11 in but 215.9 x 279.4 mm.
	 *
	 * @since 5.3.0
	 *
	 * @return Distance_Unit
	 */
	public function unit(): Distance_Unit {
		return self::LETTER === $this->getValue()
			? Distance_Unit::INCHES()
			: Distance_Unit::MILLIMETERS();
	}

	/**
	 * Returns the paper size's dimensions, in the unit the size is named in.
	 *
	 * The numbers come from dimensions(), expressed in that unit, so the millimeters this class already
	 * holds stay the only copy of them.
	 *
	 * @since 5.3.0
	 *
	 * @return string
	 */
	public function dimensions_label(): string {
		$unit = $this->unit();

		return sprintf(
			/* translators: 1: width. 2: height. 3: unit, such as mm or in. */
			esc_html__( '%1$s x %2$s %3$s', 'learndash' ),
			$this->format_dimension( $unit->from_millimeters( $this->width() ) ),
			$this->format_dimension( $unit->from_millimeters( $this->height() ) ),
			$unit->label()
		);
	}

	/**
	 * Returns the paper size as the builder's paper size control offers it: its label, its dimensions, the unit it is
	 * named in, and its portrait width and height in millimeters.
	 *
	 * The label and the dimensions are sent apart rather than joined, because they are read in different places. The
	 * paper size control shows both, so an author can tell the sizes apart by their dimensions. The canvas sheet's
	 * accessible name uses the label alone, so a screen reader does not read the measurements out every time focus
	 * enters the canvas.
	 *
	 * The unit is sent so the editor can display millimeters or inches by the paper the author picked while its units
	 * setting is left on automatic. It comes from here rather than from a list in the editor, so a paper size added to
	 * the enum arrives with its unit and needs no JavaScript change. The enum's value is sent rather than its label,
	 * because the editor matches on it and a label is translated.
	 *
	 * @since 5.3.0
	 *
	 * @return array{label:string,dimensions:string,unit:string,width:float,height:float}
	 */
	public function to_option(): array {
		return [
			'label'      => $this->label(),
			'dimensions' => $this->dimensions_label(),
			'unit'       => $this->unit()->getValue(),
			'width'      => $this->width(),
			'height'     => $this->height(),
		];
	}

	/**
	 * Returns the portrait width in millimeters.
	 *
	 * @since 5.3.0
	 *
	 * @return float
	 */
	public function width(): float {
		return self::dimensions()[ $this->getValue() ][0];
	}

	/**
	 * Returns the portrait height in millimeters.
	 *
	 * @since 5.3.0
	 *
	 * @return float
	 */
	public function height(): float {
		return self::dimensions()[ $this->getValue() ][1];
	}

	/**
	 * Returns every paper size's portrait dimensions in millimeters, keyed by paper size: width, height.
	 *
	 * A method rather than a constant, because the enum treats every constant as a member.
	 *
	 * Every pair is the portrait width followed by the portrait height, so the width is always the smaller of the two:
	 * `Page::width()` and `Page::height()` swap the pair for landscape.
	 *
	 * @since 5.3.0
	 *
	 * @return array<string,array{float,float}>
	 */
	public static function dimensions(): array {
		return [
			self::A4     => [ 210.0, 297.0 ],
			self::LETTER => [ 215.9, 279.4 ],
		];
	}

	/**
	 * Formats one of the label's dimensions, without trailing zeros.
	 *
	 * A size is a round number in the unit it is labeled in, so the decimals a float carries are
	 * noise: A4 reads 210 rather than 210.0, and Letter reads 8.5 rather than 8.50. Rounded to two
	 * decimals first, so the division in Distance_Unit::from_millimeters() cannot leave a value such
	 * as 0.75000000000000011 in the label.
	 *
	 * @since 5.3.0
	 *
	 * @param float $dimension Width or height, in the unit the label shows.
	 *
	 * @return string
	 */
	private function format_dimension( float $dimension ): string {
		return rtrim( rtrim( number_format( $dimension, 2, '.', '' ), '0' ), '.' );
	}
}
