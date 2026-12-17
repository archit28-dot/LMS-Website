<?php
/**
 * Certificate template element.
 *
 * @since 5.3.0
 *
 * @package LearnDash\Core
 */

namespace LearnDash\Core\Modules\Certificates\V3\Template\DTO\Elements;

use Closure;
use LearnDash\Core\Modules\Certificates\V3\Template\DTO\Page;
use LearnDash\Core\Utilities\Cast;
use Learndash_DTO;

/**
 * Certificate template element: an id, a type and a top-left position with a width, in millimeters.
 *
 * No element has a height: text wraps, a divider has a thickness, QR is square and an image keeps its ratio.
 *
 * @since 5.3.0
 */
abstract class Element extends Learndash_DTO {
	/**
	 * Element type to its class.
	 *
	 * @since 5.3.0
	 *
	 * @var array<string,class-string<Element>>
	 */
	private const TYPES = [
		'text'    => Text::class,
		'divider' => Divider::class,
		'image'   => Image::class,
		'qr'      => QR::class,
	];

	/**
	 * Property casts. An element type lists these six again before its own.
	 *
	 * @since 5.3.0
	 * @since 5.3.3 Lists `name`.
	 *
	 * @var array<string,string>
	 */
	protected $cast = [
		'id'   => 'string',
		'type' => 'string',
		'name' => 'string',
		'x'    => 'float',
		'y'    => 'float',
		'w'    => 'float',
	];

	/**
	 * Element ID, unique within the document.
	 *
	 * @since 5.3.0
	 *
	 * @var string
	 */
	public string $id = '';

	/**
	 * Element type: a key of `TYPES`.
	 *
	 * @since 5.3.0
	 *
	 * @var string
	 */
	public string $type = '';

	/**
	 * Name the author gave the element, shown only by the editor. Empty when the element has none.
	 *
	 * @since 5.3.3
	 *
	 * @var string
	 */
	public string $name = '';

	/**
	 * Top-left X in millimeters from the page's left edge.
	 *
	 * @since 5.3.0
	 *
	 * @var float
	 */
	public float $x = 0.0;

	/**
	 * Top-left Y in millimeters from the page's top edge.
	 *
	 * @since 5.3.0
	 *
	 * @var float
	 */
	public float $y = 0.0;

	/**
	 * Width in millimeters.
	 *
	 * @since 5.3.0
	 *
	 * @var float
	 */
	public float $w = 50.0;

	/**
	 * Returns the element types: type to its class.
	 *
	 * @since 5.3.0
	 *
	 * @return array<string,class-string<Element>>
	 */
	public static function types(): array {
		return self::TYPES;
	}

	/**
	 * Returns the allowed values of the enumerated properties: none, unless the element type lists its own.
	 *
	 * @since 5.3.0
	 *
	 * @return array<string,string[]>
	 */
	public static function allowed_values(): array {
		return [];
	}

	/**
	 * Creates the element with its class's type, whatever `type` the array carries.
	 *
	 * @since 5.3.0
	 *
	 * @param array<string|int,mixed> $args DTO properties.
	 *
	 * @return Learndash_DTO
	 */
	public static function create( array $args = [] ): Learndash_DTO {
		unset( $args['type'] );

		return new static( $args );
	}

	/**
	 * Builds the element for the array's `type`, or null when the type is unknown.
	 *
	 * @since 5.3.0
	 *
	 * @param array<string|int,mixed> $raw Element array.
	 *
	 * @return Element|null
	 */
	public static function from_array( array $raw ): ?Element {
		$type = $raw['type'] ?? null;

		if (
			! is_string( $type )
			|| ! isset( self::TYPES[ $type ] )
		) {
			return null;
		}

		$class = self::TYPES[ $type ];

		$element = $class::create( $raw );

		return $element instanceof Element ? $element : null;
	}

	/**
	 * Returns the element as an array with the shared fields first, then the type's own.
	 *
	 * PHP lists a subclass's own properties before the inherited ones, which would put `id` after `content`.
	 *
	 * @since 5.3.0
	 * @since 5.3.3 Lists `name` after `type`.
	 *
	 * @return array<string,mixed>
	 */
	public function to_array(): array {
		$array = parent::to_array();

		return array_replace( array_fill_keys( [ 'id', 'type', 'name', 'x', 'y', 'w' ], null ), $array );
	}

	/**
	 * Rounds the position and width to 0.01 mm, keeps the element inside the page and cleans its name.
	 *
	 * The width is clamped first so the left edge can then stop where the right edge meets the page edge.
	 *
	 * The name only has its whitespace cleaned. The editor applies the same rule before it stores a name, so a saved name
	 * reads back exactly as the editor stored it. The editor escapes the name when it shows it, and the name is never
	 * printed, so nothing else is removed or encoded.
	 *
	 * @since 5.3.0
	 * @since 5.3.3 Cleans the whitespace in `name`.
	 *
	 * @param Page $page Page the element sits on.
	 *
	 * @return self
	 */
	public function fit( Page $page ): self {
		$this->w = min( max( round( $this->w, 2 ), 0.01 ), $page->width() );
		$this->x = min( max( round( $this->x, 2 ), 0.0 ), $page->width() - $this->w );
		$this->y = min( max( round( $this->y, 2 ), 0.0 ), $page->height() );

		/*
		 * The characters are listed rather than matched with `\s` or trimmed with `trim()`'s default list, because the
		 * editor's rule has to match this one exactly and the two languages define whitespace differently.
		 */
		$this->name = trim( Cast::to_string( preg_replace( '/[ \t\r\n]+/', ' ', $this->name ) ), ' ' );

		return $this;
	}

	/**
	 * Returns a copy of the element with each of its text properties passed through the callback.
	 *
	 * The element is unchanged. An element with no text returns an unchanged copy, and one with text overrides this.
	 *
	 * @since 5.3.0
	 *
	 * @param Closure $map Gets the text and returns it changed.
	 *
	 * @return self
	 */
	public function map_text( Closure $map ): self { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.Found -- Part of the contract; an element with no text has nothing to map.
		return clone $this;
	}

	/**
	 * Returns a copy of the element with its font family passed through the callback.
	 *
	 * The element is unchanged. An element with no font family returns an unchanged copy, and one with a font family
	 * overrides this.
	 *
	 * @since 5.3.0
	 *
	 * @param Closure $map Gets the font family and returns it changed.
	 *
	 * @return self
	 */
	public function map_font_family( Closure $map ): self { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.Found -- Part of the contract; an element with no font family has nothing to map.
		return clone $this;
	}

	/**
	 * Returns a copy of the element set in the face the callback returns.
	 *
	 * The element is unchanged. An element with no font family returns an unchanged copy, and one with a font family
	 * overrides this.
	 *
	 * @since 5.3.0
	 *
	 * @param Closure $map Gets the font family, weight and italic setting, and returns a face name.
	 *
	 * @return self
	 */
	public function map_font_face( Closure $map ): self { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.Found -- Part of the contract; an element with no font family has no face to map.
		return clone $this;
	}
}
