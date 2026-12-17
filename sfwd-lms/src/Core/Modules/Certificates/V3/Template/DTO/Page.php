<?php
/**
 * Certificate template page.
 *
 * @since 5.3.0
 *
 * @package LearnDash\Core
 */

namespace LearnDash\Core\Modules\Certificates\V3\Template\DTO;

use LearnDash\Core\Modules\Certificates\V3\Template\Enums\Direction;
use LearnDash\Core\Modules\Certificates\V3\Template\Enums\Orientation;
use LearnDash\Core\Modules\Certificates\V3\Template\Enums\Paper_Size;
use LearnDash\Core\Modules\Certificates\V3\Template\Traits\Lists_Enum_Values;
use LearnDash\Core\Modules\Certificates\V3\Template\Traits\Normalizes_Enums;
use Learndash_DTO;

/**
 * Certificate template page: paper size, orientation, background, margin and text direction.
 *
 * @since 5.3.0
 */
final class Page extends Learndash_DTO {
	use Normalizes_Enums;
	use Lists_Enum_Values;

	/**
	 * Property casts.
	 *
	 * @since 5.3.0
	 *
	 * @var array<string,string>
	 */
	protected $cast = [
		'paper_size'  => 'string',
		'orientation' => 'string',
		'background'  => Background::class,
		'margin'      => 'float',
		'direction'   => 'string',
	];

	/**
	 * Paper size: a `Paper_Size` value.
	 *
	 * @since 5.3.0
	 *
	 * @var string
	 */
	public string $paper_size = 'a4';

	/**
	 * Orientation: an `Orientation` value.
	 *
	 * @since 5.3.0
	 *
	 * @var string
	 */
	public string $orientation = 'landscape';

	/**
	 * Background.
	 *
	 * @since 5.3.0
	 *
	 * @var Background
	 */
	public Background $background;

	/**
	 * Margin in millimeters.
	 *
	 * @since 5.3.0
	 *
	 * @var float
	 */
	public float $margin = 10.0;

	/**
	 * Text direction: a `Direction` value. `create()` fills it from the site locale when missing.
	 *
	 * @since 5.3.0
	 *
	 * @var string
	 */
	public string $direction = 'ltr';

	/**
	 * Creates the page, with the background read through its own tolerant path.
	 *
	 * @since 5.3.0
	 *
	 * @param array<string|int,mixed> $args DTO properties.
	 *
	 * @return self
	 */
	public static function create( array $args = [] ): self {
		$args = self::without_invalid_enums( $args );

		if ( ! isset( $args['direction'] ) ) {
			$args['direction'] = Direction::of_site()->getValue();
		}

		if ( is_array( $args['background'] ?? null ) ) {
			$args['background'] = Background::create( $args['background'] );
		}

		$page = new self( $args );

		$page->fit_margin();

		return $page;
	}

	/**
	 * Returns the allowed values of the enumerated properties, from their enums.
	 *
	 * @since 5.3.0
	 *
	 * @return array<string,string[]>
	 */
	public static function allowed_values(): array {
		return [
			'paper_size'  => self::values_of( Paper_Size::class ),
			'orientation' => self::values_of( Orientation::class ),
			'direction'   => self::values_of( Direction::class ),
		];
	}

	/**
	 * Returns the page width in millimeters for its paper size and orientation.
	 *
	 * @since 5.3.0
	 *
	 * @return float
	 */
	public function width(): float {
		return $this->is_landscape()
			? $this->paper()->height()
			: $this->paper()->width();
	}

	/**
	 * Returns the page height in millimeters for its paper size and orientation.
	 *
	 * @since 5.3.0
	 *
	 * @return float
	 */
	public function height(): float {
		return $this->is_landscape()
			? $this->paper()->width()
			: $this->paper()->height();
	}

	/**
	 * Returns the paper size. Default 'a4' when the property holds an unknown value.
	 *
	 * @since 5.3.0
	 *
	 * @return Paper_Size
	 */
	private function paper(): Paper_Size {
		return in_array( $this->paper_size, self::values_of( Paper_Size::class ), true )
			? Paper_Size::from( $this->paper_size )
			: Paper_Size::A4();
	}

	/**
	 * Rounds the margin to 0.01 mm and keeps it inside the page.
	 *
	 * The upper bound is half the page's shorter side, the largest margin that still leaves the guide
	 * an area to enclose. Taken as the smaller of the page's two sides rather than as the paper's
	 * portrait width: the two are the same number for every size in `Paper_Size`, and the smaller side
	 * is what the bound is about. The bound is rounded as well, so a clamped margin is still held at
	 * 0.01 mm like every other stored distance.
	 *
	 * Runs on the constructed page because it needs `width()` and `height()`, which read the paper size
	 * and orientation the page was built with. That is why it takes no page, where `Element::fit()` does.
	 *
	 * @since 5.3.0
	 *
	 * @return void
	 */
	private function fit_margin(): void {
		$bound = round( min( $this->width(), $this->height() ) / 2, 2 );

		$this->margin = min( max( round( $this->margin, 2 ), 0.0 ), $bound );
	}

	/**
	 * Returns whether the page is landscape. Default true when the property holds an unknown value.
	 *
	 * @since 5.3.0
	 *
	 * @return bool
	 */
	private function is_landscape(): bool {
		return Orientation::PORTRAIT()->getValue() !== $this->orientation;
	}
}
