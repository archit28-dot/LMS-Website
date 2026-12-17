<?php
/**
 * Certificate template attachments.
 *
 * @since 5.3.0
 *
 * @package LearnDash\Core
 */

namespace LearnDash\Core\Modules\Certificates\V3\Template;

use LearnDash\Core\Modules\Certificates\V3\Template\DTO\Document;
use LearnDash\Core\Modules\Certificates\V3\Template\DTO\Elements\Image;
use LearnDash\Core\Modules\Certificates\V3\Template\Enums\Background_Type;

/**
 * Reads the attachments a template document names.
 *
 * @since 5.3.0
 */
final class Attachments {
	/**
	 * Returns the distinct attachment IDs a document names in its page background and its image elements.
	 *
	 * An ID of 0 means no attachment was chosen, so it is left out. A color background draws no image, so an ID it still
	 * holds is left out as well. The attachments are not checked against the Media Library.
	 *
	 * @since 5.3.0
	 *
	 * @param Document $document Template document.
	 *
	 * @return int[]
	 */
	public function named_by( Document $document ): array {
		$ids = [];

		if ( Background_Type::IMAGE()->getValue() === $document->page->background->type ) {
			$ids[] = $document->page->background->attachment_id;
		}

		foreach ( $document->elements as $element ) {
			if ( $element instanceof Image ) {
				$ids[] = $element->attachment_id;
			}
		}

		return array_values(
			array_unique(
				array_filter( $ids, static fn( int $id ): bool => $id > 0 )
			)
		);
	}
}
