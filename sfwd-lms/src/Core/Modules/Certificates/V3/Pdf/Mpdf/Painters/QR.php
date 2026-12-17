<?php
/**
 * Certificate PDF QR code painter.
 *
 * @since 5.3.0
 *
 * @package LearnDash\Core
 */

namespace LearnDash\Core\Modules\Certificates\V3\Pdf\Mpdf\Painters;

use LearnDash\Core\Modules\Certificates\V3\Pdf\Mpdf\Painters\Contracts\Painter;
use LearnDash\Core\Modules\Certificates\V3\Template\DTO\Elements\Element;
use LearnDash\Core\Modules\Certificates\V3\Template\DTO\Elements\QR as QR_Element;
use StellarWP\Learndash\Mpdf\Mpdf;
use StellarWP\Learndash\Mpdf\QrCode\QrCode;
use StellarWP\Learndash\Mpdf\QrCode\QrCodeException;

/**
 * Prints a QR element as the QR code of its link, as a vector drawing: square, as wide as the element, with four blank
 * modules around the code inside that width.
 *
 * A link that is empty, or too long for a QR code, prints nothing.
 *
 * @since 5.3.0
 */
final class QR implements Painter {
	/**
	 * Error correction level. A scan needs only that the link is encoded, so the level is the middle one.
	 *
	 * @since 5.3.0
	 *
	 * @var string
	 */
	private const ERROR_CORRECTION = QrCode::ERROR_CORRECTION_MEDIUM;

	/**
	 * Prints a QR element.
	 *
	 * @since 5.3.0
	 *
	 * @param Mpdf    $mpdf    Document, with its page added.
	 * @param Element $element Element to print.
	 *
	 * @return void
	 */
	public function paint( Mpdf $mpdf, Element $element ): void {
		if ( ! $element instanceof QR_Element ) {
			return;
		}

		$link = $element->url;

		if ( '' === $link ) {
			return;
		}

		try {
			$code = new QrCode( $link, self::ERROR_CORRECTION );
		} catch ( QrCodeException $e ) {
			return;
		}

		// The code's own border is the four modules of quiet zone, so a module is the width over the size with it.
		$size   = $code->getQrSize();
		$module = $element->w / $size;
		$matrix = $code->getFinal();

		$mpdf->SetFillColor( $element->background );
		$mpdf->Rect( $element->x, $element->y, $element->w, $element->w, 'F' );

		$mpdf->SetFillColor( $element->color );

		for ( $row = 0; $row < $size; $row++ ) {
			$column = 0;

			while ( $column < $size ) {
				if ( empty( $matrix[ $column + $row * $size + 1 ] ) ) {
					++$column;

					continue;
				}

				// A run of dark modules in a row is one rectangle.
				$start = $column;

				while (
					$column < $size
					&& ! empty( $matrix[ $column + $row * $size + 1 ] )
				) {
					++$column;
				}

				$mpdf->Rect( $element->x + $start * $module, $element->y + $row * $module, ( $column - $start ) * $module, $module, 'F' );
			}
		}
	}
}
