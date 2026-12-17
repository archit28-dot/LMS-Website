<?php
/**
 * Certificate PDF element painter.
 *
 * @since 5.3.0
 *
 * @package LearnDash\Core
 */

namespace LearnDash\Core\Modules\Certificates\V3\Pdf\Mpdf\Painters\Contracts;

use LearnDash\Core\Modules\Certificates\V3\Template\DTO\Elements\Element;
use StellarWP\Learndash\Mpdf\Mpdf;

/**
 * Prints one type of template element on the page of a PDF, at the element's own position.
 *
 * @since 5.3.0
 */
interface Painter {
	/**
	 * Prints an element.
	 *
	 * Sets the colors it draws with, and puts back any opacity or clip it set, so the next element is not changed by this one.
	 *
	 * @since 5.3.0
	 *
	 * @param Mpdf    $mpdf    Document, with its page added.
	 * @param Element $element Element to print, with its tokens already replaced.
	 *
	 * @return void
	 */
	public function paint( Mpdf $mpdf, Element $element ): void;
}
