<?php
/**
 * Certificate template text element.
 *
 * @since 5.3.0
 *
 * @package LearnDash\Core
 */

namespace LearnDash\Core\Modules\Certificates\V3\Template\DTO\Elements;

use Closure;
use LearnDash\Core\Modules\Certificates\V3\Template\DTO\Page;
use LearnDash\Core\Modules\Certificates\V3\Template\Traits\Normalizes_Enums;
use LearnDash\Core\Modules\Certificates\V3\Tokens\Token;
use LearnDash\Core\Utilities\Cast;

/**
 * Certificate template text element. Its content is plain text with `{group.name}` tokens.
 *
 * @since 5.3.0
 */
final class Text extends Element {
	use Normalizes_Enums;

	/**
	 * Allowed values of the enumerated properties.
	 *
	 * Alignment follows the page's direction: `start` is the side a line begins on (left on an `ltr` page, right on
	 * an `rtl` page) and `end` the other side. A stored `left` or `right` is not allowed, so it reads back as `start`.
	 *
	 * @since 5.3.0
	 *
	 * @var array<string,string[]>
	 */
	private const ENUMS = [
		'align'     => [ 'start', 'center', 'end', 'justify' ],
		'transform' => [ 'none', 'uppercase', 'lowercase', 'capitalize' ],
	];

	/**
	 * The weight and italic setting of each face a font family can have, by its name in the font catalog.
	 *
	 * @since 5.3.0
	 *
	 * @var array<string,array{weight:int,italic:bool}>
	 */
	private const FACES = [
		'regular'     => [
			'weight' => 400,
			'italic' => false,
		],
		'bold'        => [
			'weight' => 700,
			'italic' => false,
		],
		'italic'      => [
			'weight' => 400,
			'italic' => true,
		],
		'bold_italic' => [
			'weight' => 700,
			'italic' => true,
		],
	];

	/**
	 * Property casts.
	 *
	 * @since 5.3.0
	 *
	 * @var array<string,string>
	 */
	protected $cast = [
		'id'             => 'string',
		'type'           => 'string',
		'name'           => 'string',
		'x'              => 'float',
		'y'              => 'float',
		'w'              => 'float',
		'content'        => 'string',
		'size'           => 'float',
		'letter_spacing' => 'float',
		'line_height'    => 'float',
		'font_family'    => 'string',
		'weight'         => 'int',
		'italic'         => 'bool',
		'color'          => 'string',
		'align'          => 'string',
		'transform'      => 'string',
	];

	/**
	 * Element type.
	 *
	 * @since 5.3.0
	 *
	 * @var string
	 */
	public string $type = 'text';

	/**
	 * Plain text content with tokens.
	 *
	 * @since 5.3.0
	 *
	 * @var string
	 */
	public string $content = '';

	/**
	 * Font size in points.
	 *
	 * @since 5.3.0
	 *
	 * @var float
	 */
	public float $size = 14.0;

	/**
	 * Letter spacing in points.
	 *
	 * @since 5.3.0
	 *
	 * @var float
	 */
	public float $letter_spacing = 0.0;

	/**
	 * Line height, as a multiple of the font size.
	 *
	 * @since 5.3.0
	 *
	 * @var float
	 */
	public float $line_height = 1.35;

	/**
	 * Font family: the key of a family the font catalog offers. Empty, or a key the catalog no longer offers, draws in
	 * the default family. Read unchanged, so the families a document names can still be found after one is removed.
	 *
	 * @since 5.3.0
	 *
	 * @var string
	 */
	public string $font_family = '';

	/**
	 * Font weight: 400 (Regular) or 700 (Bold). Whether the face is italic is `$italic`.
	 *
	 * @since 5.3.0
	 *
	 * @var int
	 */
	public int $weight = 400;

	/**
	 * Whether the text is set in its family's Italic face, or its Bold Italic face at weight 700.
	 *
	 * @since 5.3.0
	 *
	 * @var bool
	 */
	public bool $italic = false;

	/**
	 * Text color.
	 *
	 * @since 5.3.0
	 *
	 * @var string
	 */
	public string $color = '#000000';

	/**
	 * Alignment: `start`, `center`, `end` or `justify`. `start` is the side a line begins on, from the page's
	 * direction: left on an `ltr` page, right on an `rtl` page. `end` is the other side.
	 *
	 * @since 5.3.0
	 *
	 * @var string
	 */
	public string $align = 'start';

	/**
	 * Text transform: `none`, `uppercase`, `lowercase` or `capitalize`.
	 *
	 * @since 5.3.0
	 *
	 * @var string
	 */
	public string $transform = 'none';

	/**
	 * Keeps the element on the page, raises the font size to at least 1 pt and reads the weight as Regular or Bold.
	 *
	 * A weight above 550 reads as 700 and any other as 400, so 500 joins Regular and 600 joins Bold, the closer face.
	 *
	 * @since 5.3.0
	 *
	 * @param Page $page Page the element sits on.
	 *
	 * @return self
	 */
	public function fit( Page $page ): self {
		parent::fit( $page );

		$this->size   = max( $this->size, 1.0 );
		$this->weight = $this->weight > 550 ? 700 : 400;

		return $this;
	}

	/**
	 * Returns the `group.name` tokens found in the content, in order, with repeats.
	 *
	 * @since 5.3.0
	 *
	 * @return string[]
	 */
	public function tokens(): array {
		preg_match_all( Token::pattern(), $this->content, $matches );

		return $matches[1];
	}

	/**
	 * Returns a copy of the element with its content passed through the callback.
	 *
	 * @since 5.3.0
	 *
	 * @param Closure $map Gets the text and returns it changed.
	 *
	 * @return self
	 */
	public function map_text( Closure $map ): self {
		$text = clone $this;

		$text->content = Cast::to_string( $map( $this->content ) );

		return $text;
	}

	/**
	 * Returns a copy of the element with its font family passed through the callback.
	 *
	 * @since 5.3.0
	 *
	 * @param Closure $map Gets the font family and returns it changed.
	 *
	 * @return self
	 */
	public function map_font_family( Closure $map ): self {
		$text = clone $this;

		$text->font_family = Cast::to_string( $map( $this->font_family ) );

		return $text;
	}

	/**
	 * Returns a copy of the element set in the face the callback returns.
	 *
	 * The callback gets the element's font family, weight and italic setting, and returns the name of a face: `regular`,
	 * `bold`, `italic` or `bold_italic`. The copy takes that face's weight and italic setting. A name that is not a face
	 * leaves the copy's weight and italic setting as they were.
	 *
	 * @since 5.3.0
	 *
	 * @param Closure $map Gets the font family, weight and italic setting, and returns a face name.
	 *
	 * @return self
	 */
	public function map_font_face( Closure $map ): self {
		$text = clone $this;
		$face = self::FACES[ Cast::to_string( $map( $this->font_family, $this->weight, $this->italic ) ) ] ?? null;

		if ( null !== $face ) {
			$text->weight = $face['weight'];
			$text->italic = $face['italic'];
		}

		return $text;
	}
}
