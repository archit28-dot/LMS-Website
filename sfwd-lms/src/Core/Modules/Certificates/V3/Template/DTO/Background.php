<?php
/**
 * Certificate template page background.
 *
 * @since 5.3.0
 *
 * @package LearnDash\Core
 */

namespace LearnDash\Core\Modules\Certificates\V3\Template\DTO;

use LearnDash\Core\Modules\Certificates\V3\Template\Enums\Background_Fit;
use LearnDash\Core\Modules\Certificates\V3\Template\Enums\Background_Type;
use LearnDash\Core\Modules\Certificates\V3\Template\Traits\Lists_Enum_Values;
use LearnDash\Core\Modules\Certificates\V3\Template\Traits\Normalizes_Enums;
use Learndash_DTO;

/**
 * Certificate template page background: a color, or an image attachment with a fit.
 *
 * @since 5.3.0
 */
final class Background extends Learndash_DTO {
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
		'type'          => 'string',
		'color'         => 'string',
		'attachment_id' => 'int',
		'fit'           => 'string',
	];

	/**
	 * Background type: `color` or `image`.
	 *
	 * @since 5.3.0
	 *
	 * @var string
	 */
	public string $type = 'color';

	/**
	 * Background color.
	 *
	 * @since 5.3.0
	 *
	 * @var string
	 */
	public string $color = '#ffffff';

	/**
	 * Attachment ID of the background image. 0 when none.
	 *
	 * @since 5.3.0
	 *
	 * @var int
	 */
	public int $attachment_id = 0;

	/**
	 * How the image fills the page: `cover`, `stretch` or `repeat`.
	 *
	 * @since 5.3.0
	 *
	 * @var string
	 */
	public string $fit = 'cover';

	/**
	 * Creates the background, reading one that names no attachment as a color background.
	 *
	 * @since 5.3.0
	 *
	 * @param array<string|int,mixed> $args DTO properties.
	 *
	 * @return self
	 */
	public static function create( array $args = [] ): self {
		$background = new self( self::without_invalid_enums( $args ) );

		$background->fit_type();

		return $background;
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
			'type' => self::values_of( Background_Type::class ),
			'fit'  => self::values_of( Background_Fit::class ),
		];
	}

	/**
	 * Reads an image background that names no attachment as a color background.
	 *
	 * There is no image for such a background to draw, so the type would describe something that
	 * cannot happen. The color and the fit are left as they are: the color is what the page is filled
	 * with, and the fit applies again as soon as an attachment is set.
	 *
	 * This is the only thing reading a background corrects. It does not check whether the attachment
	 * an id names still exists, which would put a query on every document read and would drop the id
	 * that records which attachments a certificate uses. What is drawn when an attachment is gone is
	 * the canvas's and the renderer's to decide.
	 *
	 * Runs on the constructed background rather than on the arguments, because an absent
	 * `attachment_id` has to count the same as one given as 0, and the property default is what
	 * settles that. That is why it takes nothing, as `Page::fit_margin()` does.
	 *
	 * @since 5.3.0
	 *
	 * @return void
	 */
	private function fit_type(): void {
		if (
			Background_Type::IMAGE()->getValue() !== $this->type
			|| $this->attachment_id > 0
		) {
			return;
		}

		$this->type = Background_Type::COLOR()->getValue();
	}
}
