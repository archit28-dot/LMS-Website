<?php
/**
 * Certificate PDF page background painter.
 *
 * @since 5.3.0
 *
 * @package LearnDash\Core
 */

namespace LearnDash\Core\Modules\Certificates\V3\Pdf\Mpdf\Painters;

use LearnDash\Core\Modules\Certificates\V3\Template\DTO\Page;
use LearnDash\Core\Modules\Certificates\V3\Template\Enums\Background_Fit;
use LearnDash\Core\Modules\Certificates\V3\Template\Enums\Background_Type;
use LearnDash\Core\Utilities\Cast;
use LearnDash\Core\Utilities\Distance;
use StellarWP\Learndash\Mpdf\Mpdf;

/**
 * Prints the background of a template page: its color over the whole page, then its image in its fit.
 *
 * @since 5.3.0
 */
final class Background {
	/**
	 * Dots per inch a tiled image's pixels are taken at: a pixel is 1/96 inch, as it is in CSS.
	 *
	 * @since 5.3.0
	 *
	 * @var float
	 */
	private const TILE_DPI = 96.0;

	/**
	 * Most tiles printed, past which the background is the color alone: the request is public, and a one pixel image would
	 * otherwise print about 900,000 of them on an A4 page.
	 *
	 * @since 5.3.0
	 *
	 * @var int
	 */
	private const MAX_TILES = 10000;

	/**
	 * Prints the background on the current page.
	 *
	 * @since 5.3.0
	 *
	 * @param Mpdf $mpdf Document, with its page added.
	 * @param Page $page Template page.
	 *
	 * @return void
	 */
	public function paint( Mpdf $mpdf, Page $page ): void {
		$mpdf->SetFillColor( $page->background->color );
		$mpdf->Rect( 0, 0, $page->width(), $page->height(), 'F' );

		if ( Background_Type::IMAGE()->getValue() !== $page->background->type ) {
			return;
		}

		$file = $this->get_file( $page->background->attachment_id );

		if ( $file === null ) {
			return;
		}

		$size = $this->get_pixel_size( $page->background->attachment_id, $file );

		if ( $size === null ) {
			return;
		}

		// Whatever the image draws outside the page is cut off.
		$mpdf->_out( sprintf( 'q 0 0 %.3F %.3F re W n', $page->width() * Mpdf::SCALE, $page->height() * Mpdf::SCALE ) );

		try {
			switch ( $page->background->fit ) {
				case Background_Fit::STRETCH()->getValue():
					$mpdf->Image( $file, 0, 0, $page->width(), $page->height(), '', '', true, false, false, false );
					break;

				case Background_Fit::REPEAT()->getValue():
					$this->tile( $mpdf, $page, $file, $size );
					break;

				default:
					$this->cover( $mpdf, $page, $file, $size );
			}
		} finally {
			$mpdf->_out( 'Q' );
		}
	}

	/**
	 * Prints the image scaled to cover the whole page at its own ratio, centred.
	 *
	 * @since 5.3.0
	 *
	 * @param Mpdf               $mpdf Document.
	 * @param Page               $page Template page.
	 * @param string             $file Image file.
	 * @param array{float,float} $size Image width and height in pixels.
	 *
	 * @return void
	 */
	private function cover( Mpdf $mpdf, Page $page, string $file, array $size ): void {
		$scale  = max( $page->width() / $size[0], $page->height() / $size[1] );
		$width  = $size[0] * $scale;
		$height = $size[1] * $scale;

		$mpdf->Image(
			$file,
			( $page->width() - $width ) / 2,
			( $page->height() - $height ) / 2,
			$width,
			$height,
			'',
			'',
			true,
			false,
			false,
			false
		);
	}

	/**
	 * Prints the image tiled from the page's top-left corner, each tile at the image's pixel size taken at 96 dots per inch.
	 *
	 * @since 5.3.0
	 *
	 * @param Mpdf               $mpdf Document.
	 * @param Page               $page Template page.
	 * @param string             $file Image file.
	 * @param array{float,float} $size Image width and height in pixels.
	 *
	 * @return void
	 */
	private function tile( Mpdf $mpdf, Page $page, string $file, array $size ): void {
		$width  = Distance::from_inches( $size[0] / self::TILE_DPI )->to_millimeters();
		$height = Distance::from_inches( $size[1] / self::TILE_DPI )->to_millimeters();

		if (
			$width <= 0
			|| $height <= 0
		) {
			return;
		}

		$columns = (int) ceil( $page->width() / $width );
		$rows    = (int) ceil( $page->height() / $height );

		if ( $columns * $rows > self::MAX_TILES ) {
			return;
		}

		for ( $row = 0; $row < $rows; $row++ ) {
			for ( $column = 0; $column < $columns; $column++ ) {
				$mpdf->Image( $file, $column * $width, $row * $height, $width, $height, '', '', true, false, false, false );
			}
		}
	}

	/**
	 * Returns the file of an attachment, or null when the attachment or its file is not there.
	 *
	 * @since 5.3.0
	 *
	 * @param int $attachment_id Attachment ID.
	 *
	 * @return string|null
	 */
	private function get_file( int $attachment_id ): ?string {
		if ( $attachment_id <= 0 ) {
			return null;
		}

		$file = get_attached_file( $attachment_id );

		return is_string( $file ) && is_readable( $file )
			? $file
			: null;
	}

	/**
	 * Returns the width and height of an image in pixels, from the attachment's metadata or else from the file.
	 *
	 * @since 5.3.0
	 *
	 * @param int    $attachment_id Attachment ID.
	 * @param string $file          Image file.
	 *
	 * @return array{float,float}|null Null when the size is not known.
	 */
	private function get_pixel_size( int $attachment_id, string $file ): ?array {
		$metadata = wp_get_attachment_metadata( $attachment_id );
		$metadata = is_array( $metadata ) ? $metadata : [];

		// An attachment that is not an image, or whose sizes were not generated, has no width and height.
		$width  = Cast::to_float( $metadata['width'] ?? 0 );
		$height = Cast::to_float( $metadata['height'] ?? 0 );

		if (
			$width <= 0
			|| $height <= 0
		) {
			$info   = getimagesize( $file );
			$width  = $info ? (float) $info[0] : 0.0;
			$height = $info ? (float) $info[1] : 0.0;
		}

		return $width > 0 && $height > 0
			? [ $width, $height ]
			: null;
	}
}
