<?php
/**
 * Certificate template document.
 *
 * @since 5.3.0
 *
 * @package LearnDash\Core
 */

namespace LearnDash\Core\Modules\Certificates\V3\Template\DTO;

use LearnDash\Core\Modules\Certificates\V3\Template\DTO\Elements\Element;
use Learndash_DTO;

/**
 * Certificate template document: a schema version, a page and a flat list of elements painted in order.
 *
 * Every consumer reads a stored document through `Migrator::migrate()`, which migrates it to `VERSION` and then calls
 * `create()` to fill defaults, drop unknown keys and element types, and fit elements to the page. `to_array()` is the
 * canonical form.
 *
 * @since 5.3.0
 */
final class Document extends Learndash_DTO {
	/**
	 * Current schema version. Bumped only for a rename, a removed field, a changed unit or a changed meaning.
	 *
	 * @since 5.3.0
	 *
	 * @var int
	 */
	private const VERSION = 1;

	/**
	 * Returns the current schema version.
	 *
	 * @since 5.3.0
	 *
	 * @return int
	 */
	public static function version(): int {
		return self::VERSION;
	}

	/**
	 * Property casts.
	 *
	 * @since 5.3.0
	 *
	 * @var array<string,string>
	 */
	protected $cast = [
		'version' => 'int',
		'page'    => Page::class,
	];

	/**
	 * Schema version of the document.
	 *
	 * @since 5.3.0
	 *
	 * @var int
	 */
	public int $version = self::VERSION;

	/**
	 * Page.
	 *
	 * @since 5.3.0
	 *
	 * @var Page
	 */
	public Page $page;

	/**
	 * Elements in paint order.
	 *
	 * @since 5.3.0
	 *
	 * @var Element[]
	 */
	public array $elements = [];

	/**
	 * Builds a document from a raw document already at the current version.
	 *
	 * Callers with a stored document use `Migrator::migrate()`, which migrates it first.
	 *
	 * @since 5.3.0
	 *
	 * @param array<string|int,mixed> $args Raw document at the current version.
	 *
	 * @return self
	 */
	public static function create( array $args = [] ): self {
		$raw_page     = $args['page'] ?? [];
		$raw_elements = (array) ( $args['elements'] ?? [] );

		$page     = Page::create( is_array( $raw_page ) ? $raw_page : [] );
		$elements = [];

		foreach ( array_filter( $raw_elements, 'is_array' ) as $raw_element ) {
			$element = Element::from_array( $raw_element );

			if ( $element ) {
				$elements[] = $element->fit( $page );
			}
		}

		return new self(
			[
				'version'  => self::VERSION,
				'page'     => $page,
				'elements' => $elements,
			]
		);
	}
}
