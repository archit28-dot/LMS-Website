<?php
/**
 * Certificate template PDF renderer.
 *
 * @since 5.3.0
 *
 * @package LearnDash\Core
 */

namespace LearnDash\Core\Modules\Certificates\V3\Pdf\Mpdf;

use LearnDash\Core\Modules\Certificates\V3\Credentials\DTO\Credential;
use LearnDash\Core\Modules\Certificates\V3\Pdf\Contracts\Renderer as Renderer_Contract;
use LearnDash\Core\Modules\Certificates\V3\Pdf\Mpdf\Painters\Background;
use LearnDash\Core\Modules\Certificates\V3\Pdf\Mpdf\Painters\Contracts\Painter;
use LearnDash\Core\Modules\Certificates\V3\Template\DTO\Document;
use LearnDash\Core\Modules\Certificates\V3\Template\DTO\Elements\Element;
use LearnDash\Core\Modules\Certificates\V3\Tokens\Substituter;
use LearnDash\Core\Utilities\Cast;
use StellarWP\Learndash\Mpdf\Mpdf;
use StellarWP\Learndash\Mpdf\MpdfException;
use StellarWP\Learndash\Mpdf\Output\Destination;

/**
 * Renders a v3 template document to a one page PDF with mPDF.
 *
 * It reads the document, the token values it is given and the font families the site offers, and nothing else: not the
 * request, the current user or the main query. The credential it is given only reaches its hooks. The PDF is returned
 * as a string and is never written to disk.
 *
 * @since 5.3.0
 */
final class Renderer implements Renderer_Contract {
	/**
	 * Page background painter.
	 *
	 * @since 5.3.0
	 *
	 * @var Background
	 */
	private Background $background;

	/**
	 * Token substituter.
	 *
	 * @since 5.3.0
	 *
	 * @var Substituter
	 */
	private Substituter $substituter;

	/**
	 * Element painters, by element class.
	 *
	 * @since 5.3.0
	 *
	 * @var array<class-string<Element>,Painter>
	 */
	private array $painters;

	/**
	 * Fonts mPDF is given.
	 *
	 * @since 5.3.0
	 *
	 * @var Font_Registry
	 */
	private Font_Registry $font_registry;

	/**
	 * Constructor.
	 *
	 * @since 5.3.0
	 *
	 * @param Background                           $background    Page background painter.
	 * @param Substituter                          $substituter   Token substituter.
	 * @param array<class-string<Element>,Painter> $painters      Element painters, by element class.
	 * @param Font_Registry                        $font_registry Fonts mPDF is given.
	 */
	public function __construct( Background $background, Substituter $substituter, array $painters, Font_Registry $font_registry ) {
		$this->background    = $background;
		$this->substituter   = $substituter;
		$this->painters      = $painters;
		$this->font_registry = $font_registry;
	}

	/**
	 * Renders a document.
	 *
	 * An element type with no painter is skipped, with a notice under `WP_DEBUG`. A painter is given the element with its
	 * tokens replaced, its font family resolved to one the PDF has, and its weight and italic setting set to a face that
	 * family has, so only the renderer deals with token values, offered families and their faces.
	 *
	 * @since 5.3.0
	 *
	 * @param Document             $document   Template document.
	 * @param array<string,string> $values     Token values, by `group.name`.
	 * @param Credential|null      $credential Credential the PDF is printed for, which only the hooks receive. Default
	 *                                         null, for a document printed without one.
	 *
	 * @throws MpdfException If the PDF cannot be made.
	 *
	 * @return string PDF.
	 */
	public function render( Document $document, array $values, ?Credential $credential = null ): string {
		$page = $document->page;

		$config = array_merge(
			[
				'mode'            => '',
				'format'          => [ $page->width(), $page->height() ],
				'orientation'     => 'P',
				// Elements are printed where they are stored, so mPDF's own default margins are cleared.
				'margin_left'     => 0,
				'margin_right'    => 0,
				'margin_top'      => 0,
				'margin_bottom'   => 0,
				'margin_header'   => 0,
				'margin_footer'   => 0,
				// An image mPDF cannot decode throws, so a render never returns a PDF with an element missing.
				'showImageErrors' => true,
				// The canvas kerns pairs of letters, and a line that mPDF sets without kerning is wider and breaks earlier.
				'useKerning'      => true,
				'tempDir'         => $this->get_temp_dir(),
			],
			$this->font_registry->get_config()
		);

		/**
		 * Filters the mPDF configuration a v3 certificate's PDF is created with.
		 *
		 * The configuration holds the page's format, the cleared page margins and the fonts the site offers. A callback
		 * that changes the format or the margins moves the page away from the certificate builder's canvas. A return
		 * that is not an array keeps the configuration as it was built.
		 *
		 * @since 5.3.0
		 *
		 * @param array<string,mixed> $config     mPDF configuration.
		 * @param Credential|null     $credential Credential the PDF is printed for, or null for a document printed
		 *                                        without one.
		 *
		 * @return array<string,mixed> mPDF configuration.
		 */
		$filtered = apply_filters( 'learndash_certificate_v3_mpdf_config', $config, $credential );

		$mpdf = new Mpdf( $this->array_or( $filtered, $config ) );

		$mpdf->setMBencoding( 'UTF-8' );

		$mpdf->SetDirectionality( $page->direction );

		// Elements sit at fixed positions, so nothing may flow onto a second page.
		$mpdf->SetAutoPageBreak( false );

		/**
		 * Fires once the mPDF instance of a v3 certificate's PDF is set up, before its page is added.
		 *
		 * A callback can set the document's metadata, protection or a watermark here. The PDF is also served at the
		 * credential's public verification address, so anyone with that link sees what a callback adds.
		 *
		 * @since 5.3.0
		 *
		 * @param Mpdf            $mpdf       mPDF instance.
		 * @param Credential|null $credential Credential the PDF is printed for, or null for a document printed without one.
		 */
		do_action( 'learndash_certificate_v3_mpdf_created', $mpdf, $credential );

		$mpdf->AddPage();

		$this->background->paint( $mpdf, $page );

		/**
		 * Fires once the page background of a v3 certificate's PDF is printed, before its first element.
		 *
		 * What a callback writes here is printed under the elements. The PDF is also served at the credential's public
		 * verification address, so anyone with that link sees what a callback adds.
		 *
		 * @since 5.3.0
		 *
		 * @param Mpdf            $mpdf       mPDF instance.
		 * @param Credential|null $credential Credential the PDF is printed for, or null for a document printed without one.
		 */
		do_action( 'learndash_certificate_v3_mpdf_write_before', $mpdf, $credential );

		foreach ( $document->elements as $element ) {
			$painter = $this->painters[ get_class( $element ) ] ?? null;

			if ( ! $painter ) {
				// An element the template reader keeps always has a painter, so this is a bug. It is a notice under
				// WP_DEBUG so development and CI see it, and the element is skipped so a certificate still renders.
				_doing_it_wrong(
					__METHOD__,
					esc_html( sprintf( 'No PDF painter for %s.', get_class( $element ) ) ),
					'5.3.0'
				);

				continue;
			}

			$painter->paint(
				$mpdf,
				$element
					->map_text(
						fn( string $text ): string => $this->substituter->replace( $text, $values )
					)
					->map_font_family(
						fn( string $family ): string => $this->font_registry->resolve( $mpdf, $family )
					)
					->map_font_face(
						fn( string $family, int $weight, bool $italic ): string => $this->font_registry->resolve_face( $mpdf, $family, $weight, $italic )
					)
			);
		}

		/**
		 * Fires once the last element of a v3 certificate's PDF is printed, before the PDF is returned.
		 *
		 * What a callback writes here is printed over the elements. The PDF is also served at the credential's public
		 * verification address, so anyone with that link sees what a callback adds.
		 *
		 * @since 5.3.0
		 *
		 * @param Mpdf            $mpdf       mPDF instance.
		 * @param Credential|null $credential Credential the PDF is printed for, or null for a document printed without one.
		 */
		do_action( 'learndash_certificate_v3_mpdf_write_after', $mpdf, $credential );

		return Cast::to_string( $mpdf->Output( '', Destination::STRING_RETURN ) );
	}

	/**
	 * Returns what a filter returned when it is an array, and the value it was given otherwise.
	 *
	 * @since 5.3.0
	 *
	 * @param mixed               $filtered What the filter returned.
	 * @param array<string,mixed> $given    What the filter was given.
	 *
	 * @return array<mixed>
	 */
	private function array_or( $filtered, array $given ): array {
		return is_array( $filtered )
			? $filtered
			: $given;
	}

	/**
	 * Returns a writable directory for mPDF's temporary files, which holds its font cache and no PDF.
	 *
	 * @since 5.3.0
	 *
	 * @return string
	 */
	private function get_temp_dir(): string {
		$uploads  = wp_upload_dir();
		$temp_dir = trailingslashit( Cast::to_string( $uploads['basedir'] ) ) . 'learndash/mpdf-tmp';

		wp_mkdir_p( $temp_dir );

		return $temp_dir;
	}
}
