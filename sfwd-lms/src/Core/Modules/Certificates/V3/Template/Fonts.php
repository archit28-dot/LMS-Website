<?php
/**
 * Certificate template fonts.
 *
 * @since 5.3.0
 *
 * @package LearnDash\Core
 */

namespace LearnDash\Core\Modules\Certificates\V3\Template;

use LearnDash\Core\Modules\Certificates\V3\Template\DTO\Document;
use LearnDash\Core\Modules\Certificates\V3\Template\DTO\Elements\Text;

/**
 * Reads the font families a template document names.
 *
 * @since 5.3.0
 */
final class Fonts {
	/**
	 * Returns the distinct font families a document's text elements name, as each element stores it.
	 *
	 * An empty family means none was chosen, so it is left out. The families are not checked against the font catalog,
	 * so a family a site no longer offers is still returned.
	 *
	 * @since 5.3.0
	 *
	 * @param Document $document Template document.
	 *
	 * @return string[]
	 */
	public function named_by( Document $document ): array {
		$families = [];

		foreach ( $document->elements as $element ) {
			if ( $element instanceof Text ) {
				$families[] = $element->font_family;
			}
		}

		return array_values(
			array_unique(
				array_filter( $families, static fn( string $family ): bool => '' !== $family )
			)
		);
	}
}
