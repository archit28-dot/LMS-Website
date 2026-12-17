<?php
/**
 * Purchase invoice PDF renderer.
 *
 * @since 5.3.0
 *
 * @package LearnDash\Core
 */

// cSpell:ignore Lineheight -- mPDF configuration key.

namespace LearnDash\Core\Modules\Payments\Invoices;

use LearnDash\Core\Modules\Certificates\Legacy\Safe_Asset_Services;
use LearnDash\Core\Utilities\Cast;
use StellarWP\Learndash\Mpdf\HTMLParserMode;
use StellarWP\Learndash\Mpdf\Mpdf;
use StellarWP\Learndash\Mpdf\MpdfException;
use StellarWP\Learndash\Mpdf\Output\Destination;

/**
 * Writes a purchase invoice to disk with mPDF.
 *
 * Takes a document that has already been composed — the body markup, the metadata, the font and
 * the logo — and is responsible only for turning it into a file. Everything about which
 * transaction this is, what the fields say and how the price reads belongs to
 * `learndash_purchase_invoice_pdf()`.
 *
 * @since 5.3.0
 */
final class Pdf_Renderer {
	/**
	 * The font the invoice falls back to when the configured one is not bundled.
	 *
	 * @since 5.3.0
	 *
	 * @var string
	 */
	private const FALLBACK_FONT = 'freesans';

	/**
	 * The size the invoice falls back to when the configured one is not a positive number.
	 *
	 * @since 5.3.0
	 *
	 * @var float
	 */
	private const FALLBACK_FONT_SIZE = 12.0;

	/**
	 * Line height, as a multiple of the font size.
	 *
	 * Declared rather than left to mPDF, which derives `line-height: normal` from the font's own
	 * vertical metrics and so spaces the invoice differently for every family.
	 *
	 * @since 5.3.0
	 *
	 * @var float
	 */
	private const LINE_HEIGHT = 1.25;

	/**
	 * Page geometry, in millimeters, matching what the invoice has always used.
	 *
	 * @since 5.3.0
	 *
	 * @var array<string, int|string>
	 */
	private const PAGE = [
		'format'        => 'A4',
		'orientation'   => 'P',
		'margin_top'    => 27,
		'margin_bottom' => 25,
		'margin_left'   => 15,
		'margin_right'  => 15,
	];

	/**
	 * Distance from the top of the page to the top of the logo, in millimeters.
	 *
	 * Above `margin_top`, which is why the logo is taken out of the flow: the invoice has always
	 * drawn it in the band the fields do not occupy.
	 *
	 * @since 5.3.0
	 *
	 * @var int
	 */
	private const LOGO_TOP = 20;

	/**
	 * The font families the build leaves in the mPDF catalog.
	 *
	 * Matches the certificate builder's table, because it is the same pruned catalog: the build
	 * keeps only FreeMono, FreeSans and FreeSerif.
	 *
	 * @since 5.3.0
	 *
	 * @var array<string, array<string, string|int>>
	 */
	private const FONT_DATA = [
		'freesans'  => [
			'R'      => 'FreeSans.ttf',
			'B'      => 'FreeSansBold.ttf',
			'I'      => 'FreeSansOblique.ttf',
			'BI'     => 'FreeSansBoldOblique.ttf',
			'useOTL' => 0xFF,
		],
		'freeserif' => [
			'R'          => 'FreeSerif.ttf',
			'B'          => 'FreeSerifBold.ttf',
			'I'          => 'FreeSerifItalic.ttf',
			'BI'         => 'FreeSerifBoldItalic.ttf',
			'useOTL'     => 0xFF,
			'useKashida' => 75,
		],
		'freemono'  => [
			'R'  => 'FreeMono.ttf',
			'B'  => 'FreeMonoBold.ttf',
			'I'  => 'FreeMonoOblique.ttf',
			'BI' => 'FreeMonoBoldOblique.ttf',
		],
	];

	/**
	 * The transaction the invoice is for, which every hook this class fires is passed.
	 *
	 * @since 5.3.0
	 *
	 * @var int
	 */
	private $invoice_id;

	/**
	 * Constructor.
	 *
	 * @since 5.3.0
	 *
	 * @param int $invoice_id Transaction post ID the invoice is being written for.
	 */
	public function __construct( int $invoice_id ) {
		$this->invoice_id = $invoice_id;
	}

	/**
	 * Writes the invoice and reports where it went.
	 *
	 * @since 5.3.0
	 *
	 * @param array $document The composed document.
	 *
	 * @phpstan-param array{
	 *     path: string,
	 *     body: string,
	 *     font: string,
	 *     font_size: string,
	 *     metadata: array{
	 *         creator: string,
	 *         author: string,
	 *         title: string,
	 *         subject: string,
	 *         keywords: string
	 *     },
	 *     logo: array{url: string, side: string, width: float, ratio: float}
	 * } $document
	 *
	 * @throws MpdfException When mPDF cannot be constructed.
	 *
	 * @return string The path written, or an empty string when nothing was written.
	 */
	public function render( array $document ): string {
		$font      = $this->resolve_font( $document['font'] );
		$font_size = $this->resolve_font_size( $document['font_size'] );

		/**
		 * Filters the configuration the invoice's `Mpdf` instance is constructed with.
		 *
		 * @since 5.3.0
		 *
		 * @param array<string, mixed> $config              mPDF constructor configuration.
		 * @param int                  $purchase_invoice_id purchase_invoice post ID.
		 *
		 * @return array<string, mixed>
		 */
		$config = apply_filters(
			'learndash_purchase_invoice_mpdf_config',
			$this->get_config( $font, $font_size ),
			$this->invoice_id
		);

		$mpdf = new Mpdf( $config, ( new Safe_Asset_Services() )->get_container() );

		/*
		 * mPDF's own property names, which the naming sniff cannot know about.
		 */
		$mpdf->backupSubsFont = [ self::FALLBACK_FONT ]; // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- Third-party property name.

		$mpdf->setMBencoding( 'UTF-8' );
		$mpdf->usingCoreFont = false; // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- Third-party property name.
		$mpdf->onlyCoreFonts = false; // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- Third-party property name.

		/**
		 * Fires once the invoice's `Mpdf` instance has been built and configured.
		 *
		 * @since 5.3.0
		 *
		 * @param Mpdf $mpdf                `Mpdf` class instance.
		 * @param int  $purchase_invoice_id purchase_invoice post ID.
		 */
		do_action( 'learndash_purchase_invoice_mpdf_created', $mpdf, $this->invoice_id );

		$mpdf->SetCreator( $document['metadata']['creator'] );
		$mpdf->SetAuthor( $document['metadata']['author'] );
		$mpdf->SetTitle( $document['metadata']['title'] );
		$mpdf->SetSubject( $document['metadata']['subject'] );
		$mpdf->SetKeywords( $document['metadata']['keywords'] );

		/**
		 * Filters the invoice's stylesheet.
		 *
		 * This is the control point sites used `learndash_purchase_invoice_content_write_cell_args`
		 * for, since styling is what that filter was reached for.
		 *
		 * @since 5.3.0
		 *
		 * @param string $stylesheet          Stylesheet, including its `<style>` wrapper.
		 * @param int    $purchase_invoice_id purchase_invoice post ID.
		 *
		 * @return string
		 */
		$stylesheet = apply_filters(
			'learndash_purchase_invoice_stylesheet',
			$this->get_stylesheet( $font ),
			$this->invoice_id
		);

		$mpdf->WriteHTML( Cast::to_string( $stylesheet ), HTMLParserMode::HEADER_CSS );

		/**
		 * Fires before the invoice content is written to the document.
		 *
		 * Replaces both `learndash_purchase_invoice_after` and
		 * `learndash_purchase_invoice_content_write_cell_before`, two TCPDF moments that are one
		 * moment under mPDF.
		 *
		 * @since 5.3.0
		 *
		 * @param Mpdf $mpdf                `Mpdf` class instance.
		 * @param int  $purchase_invoice_id purchase_invoice post ID.
		 */
		do_action( 'learndash_purchase_invoice_mpdf_write_before', $mpdf, $this->invoice_id );

		$mpdf->WriteHTML( $this->get_logo_html( $document['logo'] ) . $document['body'] );

		/**
		 * Fires after the invoice content has been written to the document.
		 *
		 * @since 5.3.0
		 *
		 * @param Mpdf $mpdf                `Mpdf` class instance.
		 * @param int  $purchase_invoice_id purchase_invoice post ID.
		 */
		do_action( 'learndash_purchase_invoice_mpdf_write_after', $mpdf, $this->invoice_id );

		$mpdf->Output( $document['path'], Destination::FILE );

		return file_exists( $document['path'] ) ? $document['path'] : '';
	}

	/**
	 * Builds the mPDF constructor configuration.
	 *
	 * The geometry is the invoice's own rather than mPDF's defaults: A4 portrait with the same
	 * 27/25/15/15 mm margins TCPDF was given.
	 *
	 * The size is set here rather than left to the stylesheet. mPDF takes the document's base
	 * size from its own default CSS at construction, and a later `body` rule does not move it,
	 * so a stylesheet is not a control point for it.
	 *
	 * @since 5.3.0
	 *
	 * @param string $font      Resolved font family.
	 * @param float  $font_size Resolved font size in points.
	 *
	 * @return array<string, mixed>
	 */
	private function get_config( string $font, float $font_size ): array {
		$config = array_merge(
			self::PAGE,
			[
				'tempDir'                  => $this->get_temp_dir(),
				'default_font'             => $font,
				'default_font_size'        => $font_size,
				'fontdata'                 => self::FONT_DATA,
				'useFixedNormalLineHeight' => true,
				'normalLineheight'         => self::LINE_HEIGHT,
			],
			( new Safe_Asset_Services() )->get_config()
		);

		return Deprecated_Hooks::forward_params( $config, $this->invoice_id );
	}

	/**
	 * Returns a writable directory for mPDF's temporary files.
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

	/**
	 * Resolves the requested font to one that is actually bundled.
	 *
	 * The build prunes the mPDF catalog, so a site that names a family through
	 * `learndash_purchase_invoice_document_font` may name one that is not there. Checking before the name
	 * reaches mPDF is what turns that into a fallback rather than a half-written document: by the
	 * time mPDF raises on a missing font definition, the output is already truncated.
	 *
	 * @since 5.3.0
	 *
	 * @param string $font Requested font family.
	 *
	 * @return string
	 */
	private function resolve_font( string $font ): string {
		$font = strtolower( trim( $font ) );

		if ( isset( self::FONT_DATA[ $font ] ) ) {
			return $font;
		}

		return self::FALLBACK_FONT;
	}

	/**
	 * Resolves the requested font size to a usable one.
	 *
	 * @since 5.3.0
	 *
	 * @param string $font_size Requested font size in points.
	 *
	 * @return float
	 */
	private function resolve_font_size( string $font_size ): float {
		$size = Cast::to_float( $font_size );

		return $size > 0 ? $size : self::FALLBACK_FONT_SIZE;
	}

	/**
	 * Builds the document stylesheet.
	 *
	 * CSS reaches mPDF through a header block rather than through inline attributes, which is why
	 * the invoice is written as a document with a stylesheet instead of the bare `writeHTMLCell()`
	 * fragment TCPDF was given.
	 *
	 * @since 5.3.0
	 *
	 * @param string $font Resolved font family.
	 *
	 * @return string
	 */
	private function get_stylesheet( string $font ): string {
		/*
		 * The spacing around the rule and inside the table is declared rather than left to mPDF's
		 * defaults, which are tighter and run the fields, the rule and the items together. The
		 * table's own padding is not a lever here: mPDF drops padding declared on a table, so it
		 * sits on the cells.
		 */
		return sprintf(
			'<style>
				body { font-family: %1$s; }
				hr { border: none; border-top: 0.2mm solid #000000; margin-top: 5.5mm; }
				table { width: 100%%; border-collapse: collapse; }
				th { font-style: italic; font-weight: normal; padding-bottom: 3.5mm; }
				th, td { vertical-align: top; padding-top: 7.4mm; width: 50%%; }
				.ld-invoice-logo { position: absolute; top: %2$smm; }
				pre { word-wrap: break-word; color: #406040; background-color: #f1f1f1; border: 1px solid #9f9f9f; }
				blockquote { color: #406040; }
			</style>',
			esc_attr( $font ),
			esc_attr( Cast::to_string( self::LOGO_TOP ) )
		);
	}

	/**
	 * Builds the company logo markup.
	 *
	 * The logo is absolutely positioned in the same band TCPDF used. Only the width is set, so
	 * mPDF keeps the source's aspect ratio.
	 *
	 * @since 5.3.0
	 *
	 * @param array $logo Logo settings.
	 *
	 * @phpstan-param array{url: string, side: string, width: float, ratio: float} $logo
	 *
	 * @return string
	 */
	private function get_logo_html( array $logo ): string {
		$logo = Deprecated_Hooks::forward_logo_params( $logo );

		/**
		 * Filters where the company logo is placed and how large it is drawn.
		 *
		 * @since 5.3.0
		 *
		 * @param array<string, mixed> $logo                Logo placement: url, side, width, ratio.
		 * @param int                  $purchase_invoice_id purchase_invoice post ID.
		 *
		 * @return array<string, mixed>
		 */
		$placement = apply_filters( 'learndash_purchase_invoice_logo_placement', $logo, $this->invoice_id );

		$url   = Cast::to_string( $placement['url'] ?? '' );
		$side  = Cast::to_string( $placement['side'] ?? 'left' );
		$width = Cast::to_float( $placement['width'] ?? 0 );
		$ratio = Cast::to_float( $placement['ratio'] ?? 1 );

		$html = '';

		if ( '' !== $url ) {
			$drawn_width = round( $width * ( $ratio > 0 ? $ratio : 1 ), 2 );
			$side        = 'right' === $side ? 'right' : 'left';
			$offset      = 'right' === $side ? self::PAGE['margin_right'] : self::PAGE['margin_left'];

			$html = sprintf(
				'<div class="ld-invoice-logo" style="%1$s: %2$smm; width: %3$smm;"><img src="%4$s" width="%3$smm" /></div>',
				$side,
				esc_attr( Cast::to_string( $offset ) ),
				esc_attr( Cast::to_string( $drawn_width ) ),
				esc_url( $this->resolve_logo_source( $url ) )
			);
		}

		/**
		 * Filters the company logo markup.
		 *
		 * This is the control point the four retired `_thumbnail_*` actions were reaching for:
		 * there is no image-processing window to bracket any more.
		 *
		 * @since 5.3.0
		 *
		 * @param string               $html                Logo markup, empty when no logo is set.
		 * @param array<string, mixed> $logo                Logo placement: url, side, width, ratio.
		 * @param int                  $purchase_invoice_id purchase_invoice post ID.
		 *
		 * @return string
		 */
		$html = apply_filters( 'learndash_purchase_invoice_logo_html', $html, $placement, $this->invoice_id );

		return Cast::to_string( $html );
	}

	/**
	 * Turns an uploads URL into the local path behind it where it can.
	 *
	 * Given a URL, mPDF fetches it over HTTP, and on a site behind authentication or hotlink
	 * protection that request quietly comes back with no image. Reading the file the attachment
	 * already is avoids the round trip entirely.
	 *
	 * @since 5.3.0
	 *
	 * @param string $url Logo URL.
	 *
	 * @return string A local path when the URL is in the uploads directory, the URL otherwise.
	 */
	private function resolve_logo_source( string $url ): string {
		$uploads = wp_upload_dir();
		$baseurl = Cast::to_string( $uploads['baseurl'] );
		$basedir = Cast::to_string( $uploads['basedir'] );

		if (
			'' === $baseurl
			|| strpos( $url, $baseurl ) !== 0
		) {
			return $url;
		}

		$path = $basedir . substr( $url, strlen( $baseurl ) );

		return file_exists( $path ) ? $path : $url;
	}
}
