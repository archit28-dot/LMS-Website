<?php
/**
 * Certificate PDF image painter.
 *
 * @since 5.3.0
 *
 * @package LearnDash\Core
 */

namespace LearnDash\Core\Modules\Certificates\V3\Pdf\Mpdf\Painters;

use LearnDash\Core\Modules\Certificates\V3\Pdf\Mpdf\Painters\Contracts\Painter;
use LearnDash\Core\Modules\Certificates\V3\Template\DTO\Elements\Element;
use LearnDash\Core\Modules\Certificates\V3\Template\DTO\Elements\Image as Image_Element;
use StellarWP\Learndash\Mpdf\Mpdf;

/**
 * Prints an image element from its attachment: as wide as the element, as tall as the image's own ratio makes it, at the element's opacity.
 *
 * An element that names no attachment, or one the site no longer has, prints nothing.
 *
 * @since 5.3.0
 */
final class Image implements Painter {
	/**
	 * Prints an image.
	 *
	 * Opacity is drawing state in a PDF, so it is put back right after the image.
	 *
	 * @since 5.3.0
	 *
	 * @param Mpdf    $mpdf    Document, with its page added.
	 * @param Element $element Element to print.
	 *
	 * @return void
	 */
	public function paint( Mpdf $mpdf, Element $element ): void {
		if ( ! $element instanceof Image_Element ) {
			return;
		}

		$file = $element->attachment_id > 0
			? get_attached_file( $element->attachment_id )
			: false;

		if (
			! is_string( $file )
			|| ! is_readable( $file )
		) {
			return;
		}

		$transparent = $element->opacity < 1.0;

		if ( $transparent ) {
			$mpdf->SetAlpha( $element->opacity );
		}

		try {
			// With no height, mPDF takes it from the image's own ratio.
			$mpdf->Image( $file, $element->x, $element->y, $element->w, 0, '', '', true, false, false, false );
		} finally {
			if ( $transparent ) {
				$mpdf->SetAlpha( 1.0 );
			}
		}
	}
}
