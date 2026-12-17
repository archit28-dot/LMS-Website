<?php
/**
 * Certificate PDF divider painter.
 *
 * @since 5.3.0
 *
 * @package LearnDash\Core
 */

namespace LearnDash\Core\Modules\Certificates\V3\Pdf\Mpdf\Painters;

use LearnDash\Core\Modules\Certificates\V3\Pdf\Mpdf\Painters\Contracts\Painter;
use LearnDash\Core\Modules\Certificates\V3\Template\DTO\Elements\Divider as Divider_Element;
use LearnDash\Core\Modules\Certificates\V3\Template\DTO\Elements\Element;
use StellarWP\Learndash\Mpdf\Mpdf;

/**
 * Prints a divider as a solid horizontal bar: as wide as the element, as thick as its thickness, its top edge at the element's `y`.
 *
 * @since 5.3.0
 */
final class Divider implements Painter {
	/**
	 * Prints a divider.
	 *
	 * @since 5.3.0
	 *
	 * @param Mpdf    $mpdf    Document, with its page added.
	 * @param Element $element Element to print.
	 *
	 * @return void
	 */
	public function paint( Mpdf $mpdf, Element $element ): void {
		if ( ! $element instanceof Divider_Element ) {
			return;
		}

		$mpdf->SetFillColor( $element->color );
		$mpdf->Rect( $element->x, $element->y, $element->w, $element->thickness, 'F' );
	}
}
