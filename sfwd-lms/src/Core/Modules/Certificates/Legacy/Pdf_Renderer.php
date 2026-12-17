<?php
/**
 * Certificate PDF renderer.
 *
 * @since 5.3.0
 *
 * @package LearnDash\Core
 */

// cSpell:ignore Lineheight fonttrans PAGENO nbpg NODEFDTD pagebreak -- mPDF configuration keys, page aliases, a libxml flag and a tag.

namespace LearnDash\Core\Modules\Certificates\Legacy;

use DOMDocument;
use DOMElement;
use LearnDash\Core\Utilities\Cast;
use LearnDash\Core\Utilities\Distance;
use LearnDash\Core\Utilities\Typographic_Points;
use StellarWP\Learndash\Mpdf\HTMLParserMode;
use StellarWP\Learndash\Mpdf\Mpdf;
use StellarWP\Learndash\Mpdf\MpdfException;
use StellarWP\Learndash\Mpdf\Output\Destination;
use StellarWP\Learndash\Mpdf\PageFormat;

/**
 * Writes a v1 or v2 certificate with mPDF.
 *
 * Certificates built with the classic editor (v1) and the Certificate Builder (v2) used to be
 * rendered with TCPDF, and this class lays them out the way TCPDF drew them. It is not meant for
 * v3 templates, which will need their own rendering pipeline.
 *
 * Takes a document that has already been composed — the body markup, the metadata, the page, the
 * background and the header — and is responsible only for turning it into a PDF. Which certificate
 * this is, who earned it and what its content says belongs to
 * `learndash_certificate_post_shortcode()`.
 *
 * @since 5.3.0
 *
 * @phpstan-type Certificate_Document array{
 *     filename: string,
 *     destination: string,
 *     body: string,
 *     font: string,
 *     font_size: string,
 *     monospaced: string,
 *     ratio: float,
 *     background: string,
 *     page: array{format: string, orientation: string},
 *     header: array{enabled: bool, title: string, subtitle: string, logo: string, logo_width: float},
 *     metadata: array{
 *         creator: string,
 *         author: string,
 *         title: string,
 *         subject: string,
 *         keywords: string
 *     }
 * }
 */
final class Pdf_Renderer {
	/**
	 * The font the certificate falls back to when the requested one is not bundled.
	 *
	 * @since 5.3.0
	 *
	 * @var string
	 */
	private const FALLBACK_FONT = 'freesans';

	/**
	 * The attribute that carries the space to leave above a block until the spacers are inserted.
	 *
	 * @since 5.3.1
	 *
	 * @var string
	 */
	private const GAP_ATTRIBUTE = 'ld-cert-gap';

	/**
	 * The attribute that carries extra space a block needs above it until the spacers are inserted.
	 *
	 * @since 5.3.1
	 *
	 * @var string
	 */
	private const EXTRA_ATTRIBUTE = 'ld-cert-extra';

	/**
	 * Points mPDF leaves below a heading that TCPDF did not.
	 *
	 * @since 5.3.1
	 *
	 * @var float
	 */
	private const HEADING_BOTTOM = -7.0;

	/**
	 * Points a heading below a paragraph sits lower under mPDF than under TCPDF.
	 *
	 * @since 5.3.1
	 *
	 * @var float
	 */
	private const HEADING_AFTER_PARAGRAPH = 37.0;

	/**
	 * The size the certificate falls back to when the requested one is not a positive number.
	 *
	 * @since 5.3.0
	 *
	 * @var float
	 */
	private const FALLBACK_FONT_SIZE = 12.0;

	/**
	 * The page format used when the saved one is not a size mPDF knows.
	 *
	 * @since 5.3.0
	 *
	 * @var string
	 */
	private const FALLBACK_FORMAT = 'A4';

	/**
	 * Page margins, in millimeters, matching what the certificate has always used.
	 *
	 * @since 5.3.0
	 *
	 * @var array<string, int>
	 */
	private const MARGINS = [
		'margin_top'    => 27,
		'margin_right'  => 15,
		'margin_bottom' => 25,
		'margin_left'   => 15,
		'margin_header' => 5,
		'margin_footer' => 10,
	];

	/**
	 * The name the header and footer are defined under, for the `@page` rules to refer to.
	 *
	 * @since 5.3.0
	 *
	 * @var string
	 */
	private const BAND_NAME = 'certificate';

	/**
	 * An empty header used on the first page when a background covers the band TCPDF drew.
	 *
	 * @since 5.3.0
	 *
	 * @var string
	 */
	private const EMPTY_BAND_NAME = 'certificate-empty';

	/**
	 * Line height, as a multiple of the font size.
	 *
	 * Declared rather than left to mPDF, which derives `line-height: normal` from the font's own
	 * vertical metrics and so spaces the certificate differently for every family.
	 *
	 * @since 5.3.0
	 *
	 * @var float
	 */
	private const LINE_HEIGHT = 1.25;

	/**
	 * Line-heights TCPDF painted before the first paragraph inside a `div`.
	 *
	 * @since 5.3.0
	 *
	 * @var float
	 */
	private const PARAGRAPH_OPENING_LINES = 2.0;

	/**
	 * Extra line-heights TCPDF left between two sibling `div` elements.
	 *
	 * @since 5.3.0
	 *
	 * @var float
	 */
	private const SIBLING_DIV_GAP_LINES = 0.4;

	/**
	 * Class used to mark a spacer so later rewrites do not treat it as content.
	 *
	 * @since 5.3.0
	 *
	 * @var string
	 */
	private const SPACER_CLASS = 'ld-cert-spacer';

	/**
	 * Breaks appended after an overlapped row so the next row starts where TCPDF's two `Ln()`
	 * calls left the cursor.
	 *
	 * A trailing break inside a cell is collapsed, so the two line-heights need three breaks.
	 *
	 * @since 5.3.0
	 *
	 * @var int
	 */
	private const OVERLAP_ROW_BREAKS = 3;

	/**
	 * Block-level tags whose leftover leading and trailing breaks TCPDF painted as line-heights.
	 *
	 * Paragraphs are not in this list: a break beside one is discarded, which is handled separately.
	 *
	 * @since 5.3.0
	 *
	 * @var string
	 */
	private const SPACED_BLOCK_TAGS = 'div|blockquote|pre|h[1-6]';

	/**
	 * Matches the rest of an opening tag after its name, quoted attributes included.
	 *
	 * @since 5.3.0
	 * @since 5.3.1 Made the repetition possessive, so that a pattern which fails later on cannot go back and
	 *            read the quote that closes one attribute as the one that opens another, which ran a tag
	 *            on into the markup after it.
	 *
	 * @var string
	 */
	private const TAG_REST = '(?:"[^"]*"|\'[^\']*\'|[^>])*+>';

	/**
	 * Matches a tag that opens or closes a block, or an image, none of which a div that holds only text has inside it.
	 *
	 * @since 5.3.3
	 *
	 * @var string
	 */
	private const BLOCK_TAG = '</?(?:div|p|h[1-6]|table|pre|blockquote|ul|ol|section|img)\b';

	/**
	 * The font families the build leaves in the mPDF catalog.
	 *
	 * Matches the invoice renderer's table, because it is the same pruned catalog: the build keeps
	 * only FreeMono, FreeSans and FreeSerif.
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
	 * The bundled family each TCPDF core family is drawn with.
	 *
	 * GNU FreeFont is drawn from the URW clones of the standard PDF families, so a certificate
	 * that names one keeps its metrics and breaks its lines in the same places. `courier` goes to
	 * the sans face rather than to FreeMono, because TCPDF shipped no courier file and drew it
	 * as `helvetica`.
	 *
	 * @since 5.3.0
	 *
	 * @var array<string, string>
	 */
	private const FONT_MAP = [
		'helvetica' => 'freesans',
		'arial'     => 'freesans',
		'times'     => 'freeserif',
		'courier'   => 'freesans',
	];

	/**
	 * The certificate being rendered, which every hook this class fires is passed.
	 *
	 * @since 5.3.0
	 *
	 * @var int
	 */
	private $certificate_id;

	/**
	 * Absolute px line-height, as the millimeters TCPDF read it as.
	 *
	 * Null when the document did not set one.
	 *
	 * @since 5.3.0
	 *
	 * @var float|null
	 */
	private $px_line_height_mm;

	/**
	 * Scale that turns a `px` font-size into the points TCPDF drew it at.
	 *
	 * @since 5.3.0
	 *
	 * @var float
	 */
	private $px_point_scale = 0.0;

	/**
	 * Whether the body has a heading `div` of paragraphs followed by another.
	 *
	 * The first paragraph's opening spacer stays at the default size in that shape, because
	 * shrinking it to the heading's font-size is what pulled a long list onto an extra page.
	 *
	 * @since 5.3.0
	 *
	 * @var bool
	 */
	private $has_following_paragraph_list = false;

	/**
	 * Printable page height in millimeters, used to page-break a leftover px line-height.
	 *
	 * @since 5.3.0
	 *
	 * @var float
	 */
	private $page_content_height_mm = 0.0;

	/**
	 * Constructor.
	 *
	 * @since 5.3.0
	 *
	 * @param int $certificate_id Certificate post ID being rendered.
	 */
	public function __construct( int $certificate_id ) {
		$this->certificate_id = $certificate_id;
	}

	/**
	 * Renders the certificate to the destination the request asked for.
	 *
	 * @since 5.3.0
	 *
	 * @param array $document The composed document.
	 *
	 * @phpstan-param Certificate_Document $document
	 *
	 * @throws MpdfException When mPDF cannot be constructed or written to.
	 *
	 * @return void
	 */
	public function render( array $document ): void {
		$font = $this->resolve_font( $document['font'] );

		/**
		 * Filters the configuration the certificate's `Mpdf` instance is constructed with.
		 *
		 * Applies only to shortcode (v1) certificates, and to block-based (v2) ones printed while the
		 * Certificate Builder is turned off.
		 *
		 * @since 5.3.0
		 *
		 * @param array<string, mixed> $config  mPDF constructor configuration.
		 * @param int                  $cert_id Certificate post ID.
		 *
		 * @return array<string, mixed>
		 */
		$config = apply_filters(
			'learndash_certificate_mpdf_config',
			$this->get_config( $document, $font ),
			$this->certificate_id
		);

		$mpdf = new Mpdf( $config, ( new Safe_Asset_Services() )->get_container() );

		/*
		 * mPDF's own property names, which the naming sniff cannot know about.
		 */
		$mpdf->backupSubsFont = [ self::FALLBACK_FONT ]; // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- Third-party property name.

		$mpdf->setMBencoding( 'UTF-8' );

		/**
		 * Fires once the certificate's `Mpdf` instance has been built and configured.
		 *
		 * Fires only for shortcode (v1) certificates, and for block-based (v2) ones printed while the
		 * Certificate Builder is turned off.
		 *
		 * @since 5.3.0
		 *
		 * @param Mpdf $mpdf    `Mpdf` class instance.
		 * @param int  $cert_id Certificate post ID.
		 */
		do_action( 'learndash_certificate_mpdf_created', $mpdf, $this->certificate_id );

		$mpdf->SetCreator( $document['metadata']['creator'] );
		$mpdf->SetAuthor( $document['metadata']['author'] );
		$mpdf->SetTitle( $document['metadata']['title'] );
		$mpdf->SetSubject( $document['metadata']['subject'] );
		$mpdf->SetKeywords( $document['metadata']['keywords'] );

		$this->set_header_and_footer( $mpdf, $document['header'] );

		/**
		 * Filters the certificate's stylesheet.
		 *
		 * The styles saved in the certificate settings are not this: they travel inside the content
		 * as a `<style>` block.
		 *
		 * Applies only to shortcode (v1) certificates, and to block-based (v2) ones printed while the
		 * Certificate Builder is turned off.
		 *
		 * @since 5.3.0
		 *
		 * @param string $stylesheet Stylesheet, without a `<style>` wrapper.
		 * @param int    $cert_id    Certificate post ID.
		 *
		 * @return string
		 */
		$stylesheet = apply_filters(
			'learndash_certificate_stylesheet',
			$this->get_stylesheet( $font, $document ),
			$this->certificate_id
		);

		$mpdf->WriteHTML( Cast::to_string( $stylesheet ), HTMLParserMode::HEADER_CSS );

		/**
		 * Fires before the certificate content is written to the document.
		 *
		 * Replaces both `learndash_certification_after` and
		 * `learndash_certification_content_write_cell_before`, two TCPDF moments that are one moment
		 * under mPDF.
		 *
		 * Fires only for shortcode (v1) certificates, and for block-based (v2) ones printed while the
		 * Certificate Builder is turned off.
		 *
		 * @since 5.3.0
		 *
		 * @param Mpdf $mpdf    `Mpdf` class instance.
		 * @param int  $cert_id Certificate post ID.
		 */
		do_action( 'learndash_certificate_mpdf_write_before', $mpdf, $this->certificate_id );

		$this->page_content_height_mm = $this->get_page_content_height_mm( $document );

		/*
		 * The default mode rather than body mode, because the settings stylesheet is a `<style>`
		 * block inside the content and only the default mode parses it.
		 */
		$mpdf->WriteHTML( $this->prepare_body( $document['body'], $document['ratio'] ) );

		/**
		 * Fires after the certificate content has been written to the document.
		 *
		 * Fires only for shortcode (v1) certificates, and for block-based (v2) ones printed while the
		 * Certificate Builder is turned off.
		 *
		 * @since 5.3.0
		 *
		 * @param Mpdf $mpdf    `Mpdf` class instance.
		 * @param int  $cert_id Certificate post ID.
		 */
		do_action( 'learndash_certificate_mpdf_write_after', $mpdf, $this->certificate_id );

		$this->output( $mpdf, $document['filename'], $document['destination'] );
	}

	/**
	 * Builds the mPDF constructor configuration.
	 *
	 * TCPDF scaled every HTML px by the image scale ratio. The mPDF equivalent is `dpi`, and it has
	 * to be given at construction because the size converter reads it once.
	 *
	 * @since 5.3.0
	 *
	 * @phpstan-param Certificate_Document $document
	 *
	 * @param array<string, mixed> $document The composed document.
	 * @param string               $font     Resolved font family.
	 *
	 * @return array<string, mixed>
	 */
	private function get_config( array $document, string $font ): array {
		$ratio = $document['ratio'] > 0 ? $document['ratio'] : 1.0;

		// mPDF reads `dpi` as pixels per inch, to interpret `px` in the HTML and CSS. The ratio is pixels per point.
		$dpi = $ratio * Typographic_Points::from_distance( Distance::from_inches( 1.0 ) )->to_points();

		$config = array_merge(
			self::MARGINS,
			[
				'mode'                     => '',
				'format'                   => $this->resolve_format( $document['page']['format'] ),
				'orientation'              => 'L' === strtoupper( $document['page']['orientation'] ) ? 'L' : 'P',
				'tempDir'                  => $this->get_temp_dir(),
				'default_font'             => $font,
				'default_font_size'        => $this->resolve_font_size( $document['font_size'] ),
				'fontdata'                 => self::FONT_DATA,
				'fonttrans'                => self::FONT_MAP,
				'dpi'                      => $dpi,
				'img_dpi'                  => $dpi,
				'useFixedNormalLineHeight' => true,
				'normalLineheight'         => self::LINE_HEIGHT,
			],
			( new Safe_Asset_Services() )->get_config()
		);

		return Deprecated_Hooks::forward_params( $config, $this->certificate_id );
	}

	/**
	 * Resolves the saved page format to one mPDF knows.
	 *
	 * TCPDF fell back to a default for a format it did not know, where mPDF throws. The saved value
	 * is post meta and the offered list is filterable, so a format mPDF lacks falls back too.
	 *
	 * @since 5.3.0
	 *
	 * @param string $format Saved page format.
	 *
	 * @return string
	 */
	private function resolve_format( string $format ): string {
		$format = strtoupper( trim( $format ) );

		try {
			PageFormat::getSizeFromName( $format );
		} catch ( MpdfException $exception ) {
			return self::FALLBACK_FORMAT;
		}

		return $format;
	}

	/**
	 * Resolves the requested font to one that is actually bundled.
	 *
	 * @since 5.3.0
	 *
	 * @param string $font Requested font family.
	 *
	 * @return string
	 */
	private function resolve_font( string $font ): string {
		$font = strtolower( trim( $font ) );
		$font = self::FONT_MAP[ $font ] ?? $font;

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
	 * Defines the header and footer TCPDF drew when the header was enabled.
	 *
	 * The footer follows the header setting rather than its own, because that is what TCPDF's
	 * footer was guarded by. They are defined by name because the stylesheet's `@page` rules are
	 * what place them: once a document has one, mPDF draws only the bands those rules name.
	 *
	 * @since 5.3.0
	 *
	 * @phpstan-param array{enabled: bool, title: string, subtitle: string, logo: string, logo_width: float} $header
	 *
	 * @param Mpdf                 $mpdf   `Mpdf` class instance.
	 * @param array<string, mixed> $header Header settings.
	 *
	 * @return void
	 */
	private function set_header_and_footer( Mpdf $mpdf, array $header ): void {
		if ( ! $header['enabled'] ) {
			return;
		}

		$logo = '';

		if ( '' !== $header['logo'] ) {
			$logo = sprintf(
				'<img src="%1$s" style="width: %2$smm; vertical-align: middle;" /> ',
				esc_url( $header['logo'] ),
				esc_attr( Cast::to_string( $header['logo_width'] ) )
			);
		}

		$mpdf->DefHTMLHeaderByName( self::EMPTY_BAND_NAME, '' );

		$mpdf->DefHTMLHeaderByName(
			self::BAND_NAME,
			sprintf(
				'<div style="border-bottom: 0.2mm solid #000000; padding-bottom: 1mm; letter-spacing: 0; font-size: 10pt;">%1$s<span style="font-weight: bold;">%2$s</span><br /><span style="font-size: 8pt; font-weight: normal;">%3$s</span></div>',
				$logo,
				esc_html( $header['title'] ),
				esc_html( $header['subtitle'] )
			)
		);

		$mpdf->DefHTMLFooterByName(
			self::BAND_NAME,
			'<div style="border-top: 0.2mm solid #000000; padding-top: 1mm; text-align: right; font-size: 8pt;">{PAGENO}/{nbpg}</div>'
		);
	}

	/**
	 * Builds the certificate stylesheet.
	 *
	 * The background belongs to the first page only, as the image TCPDF drew with `Image()` did.
	 * `background-image-resize: 6` stretches it to the page box the way that call did. The header
	 * is omitted on that page when a background is set, because TCPDF painted the image over it.
	 *
	 * Preformatted text stays in the body font unless a monospaced one was asked for, because
	 * TCPDF's default monospaced font was never set.
	 *
	 * Common ligatures are off because TCPDF applied no OpenType substitution. With them on,
	 * `letter-spacing` spaces a ligature as one glyph, so "fi" in a spaced title sits tight.
	 *
	 * @since 5.3.0
	 *
	 * @phpstan-param Certificate_Document $document
	 *
	 * @param string               $font     Resolved font family.
	 * @param array<string, mixed> $document The composed document.
	 *
	 * @return string
	 */
	private function get_stylesheet( string $font, array $document ): string {
		/**
		 * Filters the certificate's background image.
		 *
		 * The control point the four retired `_thumbnail_*` actions were reaching for: the
		 * background is a page property now, not an image drawn into the flow.
		 *
		 * Applies only to shortcode (v1) certificates, and to block-based (v2) ones printed while the
		 * Certificate Builder is turned off.
		 *
		 * @since 5.3.0
		 *
		 * @param string $background Background image path or URL, or an empty string for none.
		 * @param int    $cert_id    Certificate post ID.
		 *
		 * @return string
		 */
		$background = apply_filters( 'learndash_certificate_background', $document['background'], $this->certificate_id );
		$background = Cast::to_string( $background );

		$stylesheet = sprintf(
			'body { font-family: %1$s; font-variant-ligatures: no-common-ligatures; }
			p, pre, blockquote, h1, h2, h3, h4, h5, h6 { margin: 0; }
			p { padding-bottom: %3$s; }
			pre, code { font-family: %2$s; }
			table { margin: 0; border-collapse: collapse; border-spacing: 0; }
			td, th { vertical-align: top; line-height: 1; }',
			esc_attr( $font ),
			esc_attr( '' !== $document['monospaced'] ? $this->resolve_font( $document['monospaced'] ) : $font ),
			esc_attr( Cast::to_string( self::LINE_HEIGHT ) . 'em' )
		);

		$bands = $document['header']['enabled']
			? sprintf( 'header: html_%1$s; footer: html_%1$s;', self::BAND_NAME )
			: '';

		if ( '' !== $bands ) {
			$stylesheet .= ' @page { ' . $bands . ' }';
		}

		$first_bands = $bands;

		if (
			'' !== $bands
			&& '' !== $background
		) {
			/*
			 * TCPDF drew the header and then painted the background over it. The first page
			 * keeps the footer (it sat below the image) and drops the header.
			 */
			$first_bands = sprintf( 'header: html_%1$s; footer: html_%2$s;', self::EMPTY_BAND_NAME, self::BAND_NAME );
		}

		if (
			'' !== $first_bands
			|| '' !== $background
		) {
			$stylesheet .= sprintf(
				' @page :first { %1$s %2$s }',
				$first_bands,
				'' !== $background
					? sprintf( 'background-image: url(%s); background-image-resize: 6;', esc_attr( $background ) )
					: ''
			);
		}

		return $stylesheet;
	}

	/**
	 * Adapts the body to what mPDF needs to lay it out the way TCPDF did.
	 *
	 * @since 5.3.0
	 *
	 * @param string $body  Certificate body markup.
	 * @param float  $ratio Image scale ratio TCPDF was given.
	 *
	 * @return string
	 */
	private function prepare_body( string $body, float $ratio ): string {
		/*
		 * mPDF refuses a document with a byte that is not valid UTF-8, where TCPDF drew the
		 * mangled glyph and carried on.
		 */
		$body = wp_check_invalid_utf8( $body, true );

		/*
		 * mPDF's break handler raises a notice on a break at the top of a table cell, which the
		 * newline conversion leaves after the author's indentation.
		 */
		$body = self::replace(
			'~(<(?:table|thead|tbody|tfoot|tr|td|th)\b' . self::TAG_REST . ')(?:\s*<br\b[^>]*>)+~i',
			'$1',
			$body
		);

		/*
		 * TCPDF stored a table's CSS margin and never painted it, and a break left between two
		 * cells reset the drawing cursor to the left of the row so the cells stacked on top of
		 * each other. mPDF honours both, which moves a table-based certificate off the layout it
		 * was authored against.
		 */
		$body = $this->adapt_tables( $body );

		/*
		 * TCPDF parsed margin-top and margin-bottom on a block and never added them to the
		 * cursor. mPDF paints them, which pushes a positioned certificate off the layout it
		 * was authored against.
		 */
		$body = $this->strip_vertical_css_margins( $body );

		/*
		 * The first tag in the document is a no-op under TCPDF. The content pipeline prepends
		 * two breaks, so dropping the first one leaves the second to take the space TCPDF kept.
		 */
		$body = $this->strip_first_leading_break( $body );

		if ( $ratio <= 0 ) {
			return $body;
		}

		$this->px_point_scale = $ratio * Typographic_Points::from_distance( Distance::from_millimeters( 1.0 ) )->to_points();

		$body = $this->strip_unread_line_heights( $body );
		$body = $this->inline_paragraph_line_heights( $body );
		$body = $this->inline_container_line_heights( $body );

		$this->px_line_height_mm = $this->read_px_line_height( $body );

		$body = $this->convert_table_cellpadding( $body );
		$body = $this->preserve_pre_spaces( $body );
		$body = $this->strip_paragraph_breaks( $body );
		$body = $this->paint_breaks_after_comments( $body );
		$body = $this->insert_opening_block_spacers( $body );
		$body = $this->insert_opening_paragraph_spacers( $body );
		$body = $this->insert_sibling_div_gaps( $body );
		$body = $this->paint_block_breaks( $body );
		$body = $this->collapse_paragraph_div_gaps( $body );
		$body = $this->strip_trailing_document_spacers( $body );
		$body = $this->insert_line_height_pages( $body );

		/*
		 * The size gaps go first: they look for a paragraph right after another, and a spacer
		 * in between would hide it.
		 */
		$body = $this->insert_paragraph_size_gaps( $body );
		$body = $this->insert_container_gaps( $body );
		$body = $this->insert_paragraph_line_height_spacers( $body );
		$body = $this->insert_div_line_height_spacers( $body );
		$body = $this->convert_text_indents( $body );

		return $this->convert_px_units( $body );
	}

	/**
	 * Rewrites px font sizes and line heights to what TCPDF drew.
	 *
	 * The patched TCPDF skipped its scale factor for a length it converted to points, which is the
	 * path a `font-size` takes, so `font-size: 20px` has always rendered at about a third of its
	 * size. An absolute `line-height` went through the other patched branch, which read the number
	 * as a multiple of the font size on a block and as millimeters on a container. A block's
	 * multiple is written back as the value, so its lines are spaced as they were, and its
	 * px or pt unit is converted the way TCPDF read it. A container's value is spaced by page
	 * breaks and gaps in `insert_line_height_pages()`, and the CSS value is reset so mPDF does
	 * not also grow each line box to N millimeters.
	 *
	 * @since 5.3.0
	 * @since 5.3.1 A line-height on a block is converted to the multiple of the font size TCPDF drew.
	 *
	 * @param string $body Certificate body markup.
	 *
	 * @return string
	 */
	private function convert_px_units( string $body ): string {
		$point_scale = $this->px_point_scale;

		/*
		 * A spacer is left alone: it is already as tall as it is meant to be.
		 *
		 * TCPDF turned the number into a multiple of the font size, by the same factor a font size
		 * gets, so a paragraph of several lines is spaced by it. A line-height a container hands
		 * down is spaced by `insert_line_height_pages()` instead, and keeps mPDF's own value here.
		 */
		$line_height_scale = null === $this->px_line_height_mm ? $point_scale : 0.0;

		$body = self::replace_callback(
			'/(?<!font-size: 1pt; )line-height\s*:\s*([\d.]+)\s*(px|pt)/i',
			/**
			 * Converts one px or pt line height to the multiple of the font size TCPDF drew.
			 *
			 * @param string[] $matches The match, the value, then its unit.
			 *
			 * @return string
			 */
			function ( array $matches ) use ( $line_height_scale ): string {
				$unit = strtolower( $matches[2] );

				if ( 0.0 === $line_height_scale ) {
					return 'px' === $unit ? 'line-height:' . Cast::to_string( self::LINE_HEIGHT ) : $matches[0];
				}

				return 'line-height:' . round( $this->get_line_height_ratio( Cast::to_float( $matches[1] ), $unit ) ?? self::LINE_HEIGHT, 4 );
			},
			$body
		);

		return self::replace_callback(
			'/font-size\s*:\s*([\d.]+)\s*px/i',
			/**
			 * Converts one px font size to the points TCPDF drew it at.
			 *
			 * @param string[] $matches The match, then the px value.
			 *
			 * @return string
			 */
			static function ( array $matches ) use ( $point_scale ): string {
				return 'font-size:' . round( Cast::to_float( $matches[1] ) / $point_scale, 4 ) . 'pt';
			},
			$body
		);
	}

	/**
	 * Inserts the line-height of the next paragraph when that size is written on the tag.
	 *
	 * `p { padding-bottom: 1.25em }` already spaces same-size lists. TCPDF also opened the next
	 * paragraph with that paragraph's line-height, so a 72px line followed by a 120px line sat
	 * too close. The current paragraph drops its padding so the spacer is the only gap.
	 *
	 * @since 5.3.0
	 *
	 * @param string $body Certificate body markup.
	 *
	 * @return string
	 */
	private function insert_paragraph_size_gaps( string $body ): string {
		if ( null !== $this->px_line_height_mm ) {
			return $body;
		}

		return self::replace_callback(
			'~(<p\b' . self::TAG_REST . '(?:(?!</p>).)*</p>)(\s*)(?=(<p\b' . self::TAG_REST . '))~is',
			/**
			 * Inserts a spacer sized to the paragraph that follows.
			 *
			 * @param string[] $matches The match, the current paragraph, the gap, the next tag.
			 *
			 * @return string
			 */
			function ( array $matches ): string {
				$next_size    = $this->read_paragraph_font_size( $matches[3] );
				$current_size = $this->read_paragraph_font_size( $matches[1] );

				if (
					null === $next_size
					|| null === $current_size
					|| $next_size <= $current_size
				) {
					return $matches[0];
				}

				return $this->zero_paragraph_padding( $matches[1] )
					. $this->format_break_spacer( $next_size * self::LINE_HEIGHT )
					. $matches[2];
			},
			$body
		);
	}

	/**
	 * Clears the stylesheet padding on a paragraph so a sized spacer is the only gap.
	 *
	 * @since 5.3.0
	 *
	 * @param string $paragraph Paragraph markup.
	 *
	 * @return string
	 */
	private function zero_paragraph_padding( string $paragraph ): string {
		if ( preg_match( '/\sstyle=([\'"])/i', $paragraph ) ) {
			return self::replace(
				'/\sstyle=([\'"])(.*?)\1/i',
				' style=$1$2; padding-bottom: 0$1',
				$paragraph,
				1
			);
		}

		return self::replace( '/<p\b/i', '<p style="padding-bottom: 0"', $paragraph, 1 );
	}

	/**
	 * Reads an explicit font-size from a paragraph tag.
	 *
	 * @since 5.3.0
	 *
	 * @param string $tag Paragraph markup that may carry a font-size.
	 *
	 * @return float|null
	 */
	private function read_paragraph_font_size( string $tag ): ?float {
		if ( preg_match( '/font-size:\s*([\d.]+)pt/i', $tag, $matches ) ) {
			return Cast::to_float( $matches[1] );
		}

		if (
			$this->px_point_scale <= 0
			|| ! preg_match( '/font-size:\s*([\d.]+)px/i', $tag, $matches )
		) {
			return null;
		}

		return Cast::to_float( $matches[1] ) / $this->px_point_scale;
	}

	/**
	 * Reads the first absolute px line-height as the millimeters TCPDF read it as.
	 *
	 * @since 5.3.0
	 * @since 5.3.1 A line-height declared on a paragraph itself is no longer read.
	 * @since 5.3.3 A line-height declared on a div that holds only text is no longer read.
	 *
	 * @param string $body Certificate body markup.
	 *
	 * @return float|null Null when the body sets no positive px line-height.
	 */
	private function read_px_line_height( string $body ): ?float {
		/*
		 * A line-height on a paragraph itself spaces that paragraph alone, which
		 * `insert_paragraph_line_height_spacers()` reproduces. Only a line-height that a container
		 * hands down to its paragraphs spaces every pair of them.
		 */
		$body = self::replace( '~<(?:p|h[1-6]|span)\b' . self::TAG_REST . '~i', '', $body );

		/*
		 * Nor does a div that holds only text: `insert_div_line_height_spacers()` spaces it alone.
		 */
		$body = self::replace( '~<div\b' . self::TAG_REST . '(?=(?:(?!' . self::BLOCK_TAG . ').)*</div>)~is', '', $body );

		if ( ! preg_match( '/line-height\s*:\s*([\d.]+)\s*px/i', $body, $matches ) ) {
			return null;
		}

		$millimeters = Cast::to_float( $matches[1] );

		return $millimeters > 0 ? $millimeters : null;
	}

	/**
	 * Rewrites a unitless `cellpadding` to millimeters, which is how the patched engine read it.
	 *
	 * @since 5.3.0
	 *
	 * @param string $body Certificate body markup.
	 *
	 * @return string
	 */
	private function convert_table_cellpadding( string $body ): string {
		return self::replace_callback(
			'/\bcellpadding\s*=\s*(["\']?)(\d+(?:\.\d+)?)\1/i',
			/**
			 * Adds a millimeter unit to one cellpadding attribute.
			 *
			 * @param string[] $matches The match, the quote, the number.
			 *
			 * @return string
			 */
			static function ( array $matches ): string {
				$millimeters = Cast::to_float( $matches[2] );

				/*
				 * mPDF adds the cell's line-box on top of cellpadding. TCPDF's row height
				 * was two paddings plus the text, so three quarters of a millimeter comes off.
				 */
				if ( $millimeters > 0 ) {
					$millimeters -= 0.75;
				}

				return 'cellpadding="' . Cast::to_string( $millimeters ) . 'mm"';
			},
			$body
		);
	}

	/**
	 * Keeps runs of spaces inside `pre` so they still place text the way TCPDF did.
	 *
	 * @since 5.3.0
	 *
	 * @param string $body Certificate body markup.
	 *
	 * @return string
	 */
	private function preserve_pre_spaces( string $body ): string {
		return self::replace_callback(
			'~(<pre\b' . self::TAG_REST . ')(.*?)(</pre>)~is',
			/**
			 * Replaces every space in one `pre` with a non-breaking space.
			 *
			 * @param string[] $matches The match, the opening tag, the inner text, the closing tag.
			 *
			 * @return string
			 */
			static function ( array $matches ): string {
				return $matches[1] . str_replace( ' ', '&nbsp;', $matches[2] ) . $matches[3];
			},
			$body
		);
	}

	/**
	 * Zeros the vertical CSS margins TCPDF stored and never painted.
	 *
	 * @since 5.3.0
	 *
	 * @param string $body Certificate body markup.
	 *
	 * @return string
	 */
	private function strip_vertical_css_margins( string $body ): string {
		$body = self::replace( '/(?<!-)margin-top\s*:\s*[^;}]+/i', 'margin-top: 0', $body );

		return self::replace( '/(?<!-)margin-bottom\s*:\s*[^;}]+/i', 'margin-bottom: 0', $body );
	}

	/**
	 * Drops the first leading break, which TCPDF treated as the no-op first tag.
	 *
	 * A leading `<style>` block is skipped so the same first break is dropped when the
	 * certificate styles setting is prepended to the content.
	 *
	 * @since 5.3.0
	 *
	 * @param string $body Certificate body markup.
	 *
	 * @return string
	 */
	private function strip_first_leading_break( string $body ): string {
		return self::replace(
			'/^(\s*(?:<style\b[^>]*>.*?<\/style>\s*)*)<br\s*\/?>/is',
			'$1',
			$body,
			1
		);
	}

	/**
	 * Drops the breaks the newline conversion leaves around paragraphs.
	 *
	 * TCPDF discarded a break between two paragraphs and a leading or trailing break inside one.
	 * A break between two `div` elements is left alone: that is a line TCPDF painted.
	 *
	 * @since 5.3.0
	 *
	 * @param string $body Certificate body markup.
	 *
	 * @return string
	 */
	private function strip_paragraph_breaks( string $body ): string {
		$body = self::replace_callback(
			'~(</p>)((?:\s|<br\s*/?>|<!--.*?-->)*)(<p\b)~i',
			/**
			 * Removes every break from one gap between two paragraphs.
			 *
			 * @param string[] $matches The match, the closing tag, the gap, the opening tag.
			 *
			 * @return string
			 */
			static function ( array $matches ): string {
				return $matches[1] . self::replace( '~<br\s*/?>~i', '', $matches[2] ) . $matches[3];
			},
			$body
		);

		$body = self::replace(
			'~(<p\b' . self::TAG_REST . ')(?:\s*<br\s*/?>)+~i',
			'$1',
			$body
		);

		return self::replace(
			'~(?:<br\s*/?>\s*)+(</p>)~i',
			'$1',
			$body
		);
	}

	/**
	 * Rewrites leftover breaks that sit beside a block-editor comment in front of a paragraph.
	 *
	 * A break after `<!-- wp:paragraph -->` is a line TCPDF painted. A comment is not content,
	 * so mPDF ignores that break and the certificate starts a line higher than it used to.
	 *
	 * @since 5.3.0
	 *
	 * @param string $body Certificate body markup.
	 *
	 * @return string
	 */
	private function paint_breaks_after_comments( string $body ): string {
		return self::replace_callback(
			[
				'/^(\s*)((?:<br\s*\/?>\s*)+)((?:<!--.*?-->\s*)+)/i',
				'~(-->)((?:\s|<br\s*/?>)+)(<p\b)~i',
			],
			/**
			 * Replaces every break in the gap with a spacer.
			 *
			 * @param string[] $matches The match, what precedes the gap, the gap, what follows.
			 *
			 * @return string
			 */
			function ( array $matches ): string {
				return $matches[1] . $this->breaks_to_spacers( $matches[2] ) . $matches[3];
			},
			$body
		);
	}

	/**
	 * Inserts one spacer after each block that TCPDF gave an opening line of vertical space.
	 *
	 * A later `div` that opens with a paragraph already receives the leftover break between
	 * siblings. Another opening line there is what pushed a long list onto an extra page.
	 * Consecutive `pre` blocks keep only the leftover break, which is the line TCPDF painted.
	 *
	 * @since 5.3.0
	 * @since 5.3.3 A block with a `text-indent` gets the spacer before it, so the indent stays on its text.
	 *
	 * @param string $body Certificate body markup.
	 *
	 * @return string
	 */
	private function insert_opening_block_spacers( string $body ): string {
		$block              = self::SPACED_BLOCK_TAGS;
		$spacer             = $this->get_break_spacer();
		$seen_paragraph_div = false;
		$seen_pre           = false;

		$this->has_following_paragraph_list = 1 === preg_match(
			'~<div\b' . self::TAG_REST . '\s*(?:<br\s*/?>\s*)*<p\b.*?</div>.*?<div\b' . self::TAG_REST . '\s*(?:<br\s*/?>\s*)*<p\b~is',
			$body
		);

		return self::replace_callback(
			'~(<(?:' . $block . ')\b' . self::TAG_REST . ')(?=((?:\s|<br\s*/?>)*<p\b))?~i',
			/**
			 * Appends an opening spacer unless this `div` opens with a paragraph in a list.
			 *
			 * @param string[] $matches The opening tag, then a peek when a paragraph follows.
			 *
			 * @return string
			 */
			function ( array $matches ) use ( $spacer, &$seen_paragraph_div, &$seen_pre ): string {
				if ( 0 === stripos( $matches[1], '<pre' ) ) {
					if ( $seen_pre ) {
						return $matches[1];
					}

					$seen_pre = true;
				}

				if ( isset( $matches[2] ) ) {
					$opens_list         = $seen_paragraph_div || $this->has_following_paragraph_list;
					$seen_paragraph_div = true;

					if ( $opens_list ) {
						return $matches[1];
					}
				}

				if ( 1 === preg_match( '/(?<![\w-])text-indent\s*:/i', $matches[1] ) ) {
					/*
					 * An indent belongs to the first line of its block, and a spacer inside the block
					 * would take that line and leave the text without it.
					 */
					return $spacer . $matches[1];
				}

				return $matches[1] . $spacer;
			},
			$body
		);
	}

	/**
	 * Inserts the opening space TCPDF painted before the first paragraph inside a `div`.
	 *
	 * A break beside a paragraph is discarded, so the paragraph never received the opening spacer
	 * the other blocks get. TCPDF still opened that first paragraph with one leftover line plus
	 * that paragraph's own line-height. Only the first such `div` gets it: a later list would
	 * inherit the same opening and overflow the page.
	 *
	 * @since 5.3.0
	 *
	 * @param string $body Certificate body markup.
	 *
	 * @return string
	 */
	private function insert_opening_paragraph_spacers( string $body ): string {
		$body = $this->insert_leading_paragraph_spacer( $body );

		return self::replace_callback(
			'~(<div\b(?![^>]*' . self::SPACER_CLASS . ')' . self::TAG_REST . ')((?:\s|<br\s*/?>|(?&nested))*+)(<p\b' . self::TAG_REST . ')(?(DEFINE)(?<nested><div\b' . self::TAG_REST . '(?:(?!</?div\b).|(?&nested))*+</div>))~is',
			/**
			 * Inserts one default line plus the first paragraph's own line-height.
			 *
			 * @param string[] $matches The match, the opening div, the leading gap, the first p.
			 *
			 * @return string
			 */
			function ( array $matches ): string {
				return $matches[1]
					. $matches[2]
					. $this->format_break_spacer( $this->get_opening_paragraph_height( $matches[3], $matches[1] ) )
					. $matches[3];
			},
			$body,
			1
		);
	}

	/**
	 * Inserts the opening space TCPDF painted when the document starts with a bare `p`.
	 *
	 * Those paragraphs are not inside a `div`, so the wrapper-based opener never sees them.
	 *
	 * @since 5.3.0
	 *
	 * @param string $body Certificate body markup.
	 *
	 * @return string
	 */
	private function insert_leading_paragraph_spacer( string $body ): string {
		return self::replace_callback(
			'/^((?:\s|<br\s*\/?>|<!--.*?-->|<style\b[^>]*>.*?<\/style>)*)(<p\b' . self::TAG_REST . ')/is',
			/**
			 * Prepends the opening spacer to the first paragraph.
			 *
			 * @param string[] $matches The match, the leading junk, the first p.
			 *
			 * @return string
			 */
			function ( array $matches ): string {
				return $matches[1]
					. $this->format_break_spacer( $this->get_opening_paragraph_height( $matches[2], '' ) )
					. $matches[2];
			},
			$body,
			1
		);
	}

	/**
	 * Returns the opening spacer height for the first paragraph in a block.
	 *
	 * An explicit size on the paragraph uses one leftover default line plus that size. A size
	 * only on the parent `div` uses two of those lines, unless a following list of paragraphs
	 * is present — that shape keeps the default so the list does not overflow.
	 *
	 * @since 5.3.0
	 *
	 * @param string $paragraph_tag Opening `p` tag.
	 * @param string $parent_tag    Opening parent tag, or empty when the `p` is at the root.
	 *
	 * @return float
	 */
	private function get_opening_paragraph_height( string $paragraph_tag, string $parent_tag ): float {
		$first_size = $this->read_paragraph_font_size( $paragraph_tag );

		if ( null !== $first_size ) {
			return ( self::FALLBACK_FONT_SIZE + $first_size ) * self::LINE_HEIGHT;
		}

		$parent_size = $this->read_paragraph_font_size( $parent_tag );

		if (
			null !== $parent_size
			&& ! $this->has_following_paragraph_list
		) {
			return self::PARAGRAPH_OPENING_LINES * $parent_size * self::LINE_HEIGHT;
		}

		return self::PARAGRAPH_OPENING_LINES * self::FALLBACK_FONT_SIZE * self::LINE_HEIGHT;
	}

	/**
	 * Inserts the extra gap TCPDF left between two sibling `div` elements.
	 *
	 * Each `div` already opens with one line-height. The leftover break between them is
	 * another. The two together still sit short of the space TCPDF painted, so a fraction
	 * of a line-height is added between the closing tag and the next `div`. A following
	 * `div` that opens with a paragraph already has that leftover break as its gap.
	 *
	 * @since 5.3.0
	 * @since 5.3.3 A following div that holds only text no longer gets the gap.
	 *
	 * @param string $body Certificate body markup.
	 *
	 * @return string
	 */
	private function insert_sibling_div_gaps( string $body ): string {
		$gap = $this->get_break_spacer( self::SIBLING_DIV_GAP_LINES );

		/*
		 * A div whose text is set by the div itself is spaced by its own line, so only a div with
		 * a span or a block inside it needs the extra gap.
		 */
		$text_only = '(?!(?:<div\b[^>]*' . $this->get_spacer_class_pattern() . '[^>]*>(?:&nbsp;|\s)*</div>|(?!' . self::BLOCK_TAG . '|<span\b).)*+</div>)';

		return self::replace(
			'~(</div>)(\s*<br\s*/?>\s*)(?=<div\b(?![^>]*' . self::SPACER_CLASS . ')' . self::TAG_REST . $text_only . '(?:\s|<br\s*/?>)*(?!<p\b))~is',
			'$1' . $gap . '$2',
			$body
		);
	}

	/**
	 * Collapses the stacked leftover breaks between two paragraph `div`s to one line-height.
	 *
	 * The opening spacers, the sibling gap and the leftover breaks each add a line. Together they
	 * are the space that pushed a long list onto an extra page. One line-height is the leftover
	 * break TCPDF kept between a heading block and the list that follows it.
	 *
	 * @since 5.3.0
	 *
	 * @param string $body Certificate body markup.
	 *
	 * @return string
	 */
	private function collapse_paragraph_div_gaps( string $body ): string {
		$class  = $this->get_spacer_class_pattern();
		$junk   = '(?:\s|<br\s*/?>|<div\b[^>]*' . $class . '[^>]*>.*?</div>)*';
		$spacer = $this->get_break_spacer();

		return self::replace(
			'~(</p>)' . $junk . '(</div>)' . $junk . '(<div\b(?![^>]*' . $class . ')' . self::TAG_REST . ')' . $junk . '(<p\b)~is',
			'$1$2' . $spacer . '$3$4',
			$body
		);
	}

	/**
	 * Drops leftover spacers after the last paragraph so they cannot open an empty last page.
	 *
	 * @since 5.3.0
	 *
	 * @param string $body Certificate body markup.
	 *
	 * @return string
	 */
	private function strip_trailing_document_spacers( string $body ): string {
		$class = $this->get_spacer_class_pattern();

		return self::replace(
			'~(</p>)(?:\s|<div\b[^>]*' . $class . '[^>]*>.*?</div>)+(</div>\s*)$~is',
			'$1$2',
			$body
		);
	}

	/**
	 * Spaces a paragraph or heading that carries a line-height the way TCPDF did.
	 *
	 * TCPDF read the value as a multiple of the font size, which `convert_px_units()` hands to
	 * mPDF, so the lines of the block are spaced as they were. What mPDF does not do is the move
	 * TCPDF made before the first line, so that is added here. The distances were measured against
	 * the TCPDF renderer and grow linearly with the multiple and the font size, which is why they
	 * are formulas rather than a lookup. The first block of the document gets more than a later
	 * one, and an empty paragraph, the common spacer, is measured apart from one with text. Each
	 * distance is what mPDF has to add to its own layout, and none goes below zero.
	 *
	 * A line-height on a span only changed the space below, and a spacer right after another
	 * spacer was left at the paragraph padding.
	 *
	 * A line-height a container hands down to its paragraphs is handled by
	 * `inline_container_line_heights()` or `insert_line_height_pages()` instead, and this does
	 * nothing when the second applies.
	 *
	 * @since 5.3.1
	 *
	 * @param string $body Certificate body markup.
	 *
	 * @return string
	 */
	private function insert_paragraph_line_height_spacers( string $body ): string {
		if ( null !== $this->px_line_height_mm ) {
			return $body;
		}

		$found = preg_match_all(
			'~(<(p|h[1-6])\b' . self::TAG_REST . ')(.*?)(</\2>)~is',
			$body,
			$paragraphs,
			PREG_SET_ORDER | PREG_OFFSET_CAPTURE
		);

		if ( ! $found ) {
			return $body;
		}

		// Last first, so the offsets of the paragraphs still to do stay valid.
		foreach ( array_reverse( $paragraphs ) as $paragraph ) {
			$tag        = $paragraph[1][0];
			$content    = $paragraph[3][0];
			$is_heading = 'p' !== strtolower( $paragraph[2][0] );
			$extra      = 0.0;
			$opening    = 0.0;

			if ( preg_match( '/\sdata-' . preg_quote( self::EXTRA_ATTRIBUTE, '/' ) . '="(-?[\d.]+)"/', $tag, $found ) ) {
				$extra = Cast::to_float( $found[1] );
				$tag   = self::replace( '/' . preg_quote( $found[0], '/' ) . '/', '', $tag, 1 );
			}

			if (
				$is_heading
				&& preg_match( '~^\s*<div\b[^>]*' . $this->get_spacer_class_pattern() . '[^>]*height:\s*([\d.]+)pt[^>]*>(?:&nbsp;|\s)*</div>~i', $content, $spacer )
			) {
				/*
				 * The opening line a heading was given sits inside it, where it stretches the
				 * heading itself. It becomes the heading's own top margin, with the rest.
				 */
				$opening = Cast::to_float( $spacer[1] );
				$content = substr( $content, strlen( $spacer[0] ) );
			}

			$is_empty  = $this->has_no_text( $content );
			$ratio     = $this->read_own_line_height_ratio( $tag );
			$span      = null === $ratio ? $this->read_span_line_height_ratio( $content ) : null;
			$offset    = Cast::to_int( $paragraph[0][1] );
			$preceding = substr( $body, 0, $offset );
			$font_size = $this->read_paragraph_font_size( $tag ) ?? self::FALLBACK_FONT_SIZE;
			$is_first  = $this->is_first_paragraph( $preceding );
			$before    = 0.0;
			$after     = 0.0;
			$bottom    = 0.0;

			if ( null !== $span ) {
				/*
				 * A line-height on a span inside the paragraph made TCPDF space what follows as
				 * a paragraph with that line-height would, and moved the first line only once the
				 * value was large. mPDF ignores it on a span, so both distances are added.
				 */
				$after  = max( 0.0, 0.5 * ( $span - self::LINE_HEIGHT ) * $font_size );
				$before = $is_first
					? max( 0.0, ( $font_size * ( ( 0.5 * $span ) - 1.65 ) ) - 14.0 )
					: max( 0.0, $after - ( 0.5 * ( $font_size - 6.0 ) ) );
			} elseif (
				null === $ratio
				&& ! $is_heading
			) {
				continue;
			} elseif ( null === $ratio ) {
				$before = 0.0;
			} elseif ( $is_empty ) {
				if ( ! $this->follows_line_height_spacer( $preceding ) ) {
					$before = $is_first
						? ( 24.0 * $ratio ) - 28.5
						: ( 12.0 * $ratio ) - 15.0 + $this->get_missing_padding( $preceding );
				}

				if ( false !== stripos( $content, '<img' ) ) {
					/*
					 * An image is a line of its own to TCPDF, which spaced it by the line-height
					 * whatever the size of the image.
					 */
					$before += max( 0.0, ( 8.7 * $ratio ) - 10.5 );
				}
			} else {
				/*
				 * The line itself is the multiple convert_px_units() writes, so the lines of a
				 * paragraph are spaced as TCPDF spaced them. TCPDF also moved the first line down
				 * by that multiple of the font size, and the first paragraph by a little more.
				 */
				$before = ( ( $ratio - 1.0 ) * $font_size )
					+ ( $is_first ? ( 12.0 * $ratio ) - 16.0 : 0.0 );

				if ( false !== stripos( $content, '<img' ) ) {
					/*
					 * With an image on the line TCPDF moved the text less than it would a line of
					 * text alone, by a share of the multiple.
					 */
					$before -= max( 0.0, ( 3.3 * $ratio ) - 4.0 - ( $is_first ? 0.0 : 7.0 ) );
				}

				if ( $is_heading ) {
					/*
					 * A heading's line grows by less than a paragraph's does, by a share of the
					 * multiple and the size of the font.
					 */
					$before -= ( 0.37 * $ratio * $font_size ) - 2.0;

					if (
						! $is_first
						&& 1 === preg_match( '~</p>(?:\s|<br\s*/?>)*$~i', $preceding )
					) {
						/*
						 * Below a paragraph that already has a full line of padding, a heading with a
						 * line-height sits a little lower than it does below a small one.
						 */
						$before -= 9.0 * max( 0.0, 1.0 - ( $this->get_missing_padding( $preceding ) / 8.0 ) );
					}
				}

				if (
					$font_size < self::FALLBACK_FONT_SIZE
					&& 1 === preg_match( '~^\s*(<p\b' . self::TAG_REST . ')~i', substr( $body, $offset + strlen( $paragraph[0][0] ) ), $next )
					&& null === $this->read_paragraph_font_size( $next[1] )
				) {
					/*
					 * TCPDF left a default line below a small paragraph when the next one is set in
					 * the default size, where mPDF pads it by its own, smaller, font size.
					 */
					$after = ( self::FALLBACK_FONT_SIZE - $font_size ) * self::LINE_HEIGHT;
				}
			}

			if ( $is_heading ) {
				$before = $this->get_heading_before( $before, $opening, $font_size, $is_first );

				/*
				 * The space below a heading is what mPDF leaves less a little, and a tall line
				 * under a line-height takes less of it back.
				 */
				$bottom = self::HEADING_BOTTOM + ( 5.0 * min( 1.0, max( 0.0, ( ( $ratio ?? 0.0 ) * $font_size - 40.0 ) / 30.0 ) ) );
			}

			$before += $extra;
			$block   = $tag . $content . $paragraph[4][0];

			if (
				$is_empty
				&& ! $is_heading
			) {
				/*
				 * The margin of an empty paragraph collapses through it, so its distance is a spacer.
				 */
				$block = $this->format_gap( $before ) . $block;
			} elseif (
				0.0 !== $before
				|| 0.0 !== $bottom
			) {
				/*
				 * A margin is dropped at the top of a page, as TCPDF dropped the distance when a
				 * block began a page, where a spacer would be kept. A negative one is how a
				 * multiple below one lifts the line, as it did in TCPDF.
				 */
				$margins = ( 0.0 !== $before ? 'margin-top: ' . round( $before, 2 ) . 'pt; ' : '' )
					. ( 0.0 !== $bottom ? 'margin-bottom: ' . round( $bottom, 2 ) . 'pt; ' : '' );
				$block   = $this->prepend_style_declaration( $tag, trim( $margins ) ) . $content . $paragraph[4][0];
			}

			$body = substr_replace(
				$body,
				$block . $this->format_gap( $after ),
				$offset,
				strlen( $paragraph[0][0] )
			);
		}

		return $body;
	}

	/**
	 * Spaces a div that holds only text and carries a line-height the way TCPDF did.
	 *
	 * TCPDF spaced the break in front of such a div by the multiple of a default line instead of the
	 * default, and sat its text in a line of that multiple of its font size. The second is what
	 * `convert_px_units()` hands to mPDF, which leaves the first to add here. The distances were
	 * measured against the TCPDF renderer, and a negative value spaces the same way: it lifts the
	 * line. A line box cannot be negative, so the declaration is dropped and the lift that the
	 * multiple gave the text within its line comes off the margin instead.
	 *
	 * @since 5.3.3
	 *
	 * @param string $body Certificate body markup.
	 *
	 * @return string
	 */
	private function insert_div_line_height_spacers( string $body ): string {
		if ( null !== $this->px_line_height_mm ) {
			return $body;
		}

		$found = preg_match_all(
			'~(<div\b' . self::TAG_REST . ')((?:<div\b[^>]*' . $this->get_spacer_class_pattern() . '[^>]*>(?:&nbsp;|\s)*</div>|(?!' . self::BLOCK_TAG . ').)*+)(</div>)~is',
			$body,
			$text_blocks,
			PREG_SET_ORDER | PREG_OFFSET_CAPTURE
		);

		if ( ! $found ) {
			return $body;
		}

		// Last first, so the offsets of the blocks still to do stay valid.
		foreach ( array_reverse( $text_blocks ) as $div ) {
			$tag = $div[1][0];

			if ( false !== strpos( $tag, self::SPACER_CLASS ) ) {
				continue;
			}

			$ratio = $this->read_own_line_height_ratio( $tag );

			if (
				null === $ratio
				&& 1 === preg_match( '/(?<![\w-])line-height\s*:\s*-\s*([\d.]+)\s*px/i', $tag, $negative )
			) {
				$ratio = -Cast::to_float( $negative[1] ) / $this->px_point_scale;
				$tag   = self::replace( '/(?<![\w-])line-height\s*:\s*-\s*[\d.]+\s*px\s*;?/i', '', $tag, 1 );
			}

			if ( null === $ratio ) {
				continue;
			}

			$font_size = $this->read_paragraph_font_size( $tag ) ?? self::FALLBACK_FONT_SIZE;
			$before    = ( 12.0 * $ratio ) - 15.0;

			if ( $ratio < 0 ) {
				$before += 0.5 * ( $ratio - self::LINE_HEIGHT ) * $font_size;
			}

			if ( 0.0 !== $before ) {
				/*
				 * An authored margin-top was zeroed before this ran, and mPDF keeps the last value of a
				 * repeated property, so the zero is taken out for the distance below to apply.
				 */
				$tag = self::replace( '/(?<![\w-])margin-top\s*:\s*0(?:pt|px)?\s*;?\s*/i', '', $tag );
				$tag = $this->prepend_style_declaration( $tag, 'margin-top: ' . round( $before, 2 ) . 'pt;' );
			}

			$body = substr_replace(
				$body,
				$tag . $div[2][0] . $div[3][0],
				Cast::to_int( $div[0][1] ),
				strlen( $div[0][0] )
			);
		}

		return $body;
	}

	/**
	 * Starts an indented line where TCPDF started it.
	 *
	 * TCPDF began the text of a block 1mm in from the margin, which it kept when it indented a line,
	 * and it kept the space an author left in front of the first word. mPDF starts at the margin and
	 * drops that space, so a certificate that places a line over its background by a `text-indent`
	 * lands a few points to the left of where it did.
	 *
	 * @since 5.3.3
	 *
	 * @param string $body Certificate body markup.
	 *
	 * @return string
	 */
	private function convert_text_indents( string $body ): string {
		$padding = Typographic_Points::from_distance( Distance::from_millimeters( 1.0 ) )->to_points();

		return self::replace_callback(
			'~(<(?:div|p|h[1-6]|blockquote|pre)\b' . self::TAG_REST . ')(?:(\s+)(?=[^\s<]))?~i',
			/**
			 * Converts one block's px indent and keeps the space in front of its text.
			 *
			 * @param string[] $matches The match, the opening tag, then the whitespace before the text, if any.
			 *
			 * @return string
			 */
			function ( array $matches ) use ( $padding ): string {
				$tag = $matches[1];

				if ( 1 !== preg_match( '/(?<![\w-])text-indent\s*:\s*([\d.]+)\s*px/i', $tag, $indent ) ) {
					return $matches[0];
				}

				$points = Typographic_Points::from_distance(
					Distance::from_millimeters( Cast::to_float( $indent[1] ) / $this->px_point_scale )
				)->to_points();

				$tag = self::replace(
					'/(?<![\w-])text-indent\s*:\s*[\d.]+\s*px/i',
					'text-indent: ' . round( $points + $padding, 2 ) . 'pt',
					$tag,
					1
				);

				return $tag . ( isset( $matches[2] ) ? '&nbsp;' : '' );
			},
			$body
		);
	}

	/**
	 * Returns the top margin a heading needs.
	 *
	 * Where TCPDF opened a heading with a line that grew with its font size, mPDF opens it with a
	 * fixed one, and below a paragraph it adds the paragraph's padding on top. The distances were
	 * measured against TCPDF for 20 to 66px headings.
	 *
	 * @since 5.3.1
	 *
	 * @param float $line_height Distance a line-height adds, zero when the heading declares none.
	 * @param float $opening     The opening line the heading was given.
	 * @param float $font_size   The heading's font size in points.
	 * @param bool  $is_first    Whether nothing takes room ahead of the heading.
	 *
	 * @return float Points.
	 */
	private function get_heading_before( float $line_height, float $opening, float $font_size, bool $is_first ): float {
		return $line_height + $opening + $font_size - ( $is_first ? 0.0 : self::HEADING_AFTER_PARAGRAPH );
	}

	/**
	 * Reads the largest line-height a span inside a paragraph declares.
	 *
	 * @since 5.3.1
	 *
	 * @param string $content What sits between a paragraph's tags.
	 *
	 * @return float|null Null when no span declares one.
	 */
	private function read_span_line_height_ratio( string $content ): ?float {
		if ( ! preg_match_all( '~<span\b' . self::TAG_REST . '~i', $content, $spans ) ) {
			return null;
		}

		$ratios = array_filter(
			array_map(
				function ( string $span ): ?float {
					return $this->read_own_line_height_ratio( $span );
				},
				$spans[0]
			)
		);

		return $ratios ? max( $ratios ) : null;
	}

	/**
	 * Returns what a paragraph ahead of a spacer lacks of the line TCPDF left below it.
	 *
	 * TCPDF left one default line below a paragraph whatever its font size, where mPDF pads a
	 * paragraph by a multiple of its own font size, which is less for a small one.
	 *
	 * @since 5.3.1
	 *
	 * @param string $before The markup ahead of the spacer.
	 *
	 * @return float Points, never below zero.
	 */
	private function get_missing_padding( string $before ): float {
		if ( ! preg_match( '~(<p\b' . self::TAG_REST . ')((?:(?!</p>).)*)</p>(?:\s|<br\s*/?>)*$~is', $before, $matches ) ) {
			return 0.0;
		}

		if ( $this->has_no_text( $matches[2] ) ) {
			return 0.0;
		}

		$font_size = $this->read_paragraph_font_size( $matches[1] ) ?? self::FALLBACK_FONT_SIZE;

		return max( 0.0, ( self::FALLBACK_FONT_SIZE - $font_size ) * self::LINE_HEIGHT );
	}

	/**
	 * Returns the space a paragraph ahead of a div leaves below it, and the opening line the div would add.
	 *
	 * TCPDF opened a div that carried a line-height without either, so they are taken back.
	 *
	 * @since 5.3.1
	 *
	 * @param string $before The markup ahead of the div.
	 *
	 * @return float Points, zero when no paragraph comes right before the div.
	 */
	private function get_padding_below_paragraph( string $before ): float {
		if ( ! preg_match( '~(<p\b' . self::TAG_REST . ')((?:(?!</p>).)*)</p>(?:\s|<br\s*/?>)*$~is', $before, $matches ) ) {
			return 0.0;
		}

		$font_size = $this->read_paragraph_font_size( $matches[1] ) ?? self::FALLBACK_FONT_SIZE;

		return ( $font_size + self::FALLBACK_FONT_SIZE ) * self::LINE_HEIGHT;
	}

	/**
	 * Says whether the markup ahead of a point ends with an empty paragraph that has a line-height.
	 *
	 * TCPDF spaced the first of a run of such spacers by its line-height and each one after it by
	 * the paragraph padding alone.
	 *
	 * @since 5.3.1
	 *
	 * @param string $before The markup ahead of the point.
	 *
	 * @return bool
	 */
	private function follows_line_height_spacer( string $before ): bool {
		return 1 === preg_match( '~(<p\b' . self::TAG_REST . ')\s*</p>\s*$~i', $before, $matches )
			&& null !== $this->read_own_line_height_ratio( $matches[1] );
	}

	/**
	 * Hands a div's px line-height to the paragraphs inside it, when they stay on the first page.
	 *
	 * Only a px value counts, as it always did for a container: the table adaptation writes a div
	 * with a unitless one of its own to hold the breaks in a cell.
	 *
	 * TCPDF gave every paragraph in the div that line-height, and moved the first line down by two
	 * lines of it, and a little more for a small first line, when the div opened the document. A value large enough to push that first line
	 * off the page made TCPDF start a new page for it, which `insert_line_height_pages()` models,
	 * so such a div is left alone.
	 *
	 * @since 5.3.1
	 * @since 5.3.3 A div that holds only text is left to `insert_div_line_height_spacers()`.
	 *
	 * @param string $body Certificate body markup.
	 *
	 * @return string
	 */
	private function inline_container_line_heights( string $body ): string {
		/*
		 * A div nested inside the container is matched as a whole, so the container closes at its
		 * own end tag and not at the one that closes the div inside it.
		 */
		$found = preg_match_all(
			'~(<div\b' . self::TAG_REST . ')((?:(?!</?div\b).|(?<nested><div\b' . self::TAG_REST . '(?:(?!</?div\b).|(?&nested))*</div>))*)(</div>)~is',
			$body,
			$containers,
			PREG_SET_ORDER | PREG_OFFSET_CAPTURE
		);

		if ( ! $found ) {
			return $body;
		}

		foreach ( array_reverse( $containers ) as $container ) {
			$tag   = $container[1][0];
			$ratio = $this->read_own_line_height_ratio( $tag );

			if (
				null === $ratio
				|| false !== strpos( $tag, self::SPACER_CLASS )
				|| $this->holds_only_text( $container[2][0] )
				|| ! preg_match( '/(?<![\w-])line-height\s*:\s*([\d.]+\s*px)\s*;?/i', $tag, $declaration )
			) {
				continue;
			}

			$offset   = Cast::to_int( $container[0][1] );
			$is_first = $this->is_first_paragraph( substr( $body, 0, $offset ) );
			$size     = $this->read_paragraph_font_size( $tag ) ?? self::FALLBACK_FONT_SIZE;

			if ( preg_match( '~<(?:p|h[1-6])\b' . self::TAG_REST . '~i', $container[2][0], $first ) ) {
				$size = $this->read_paragraph_font_size( $first[0] ) ?? $size;
			}

			$first_line = ( $is_first ? 24.0 * $ratio : 0.0 ) + ( $ratio * ( 12.0 + ( 1.475 * $size ) ) );
			$page_end   = Typographic_Points::from_distance(
				Distance::from_millimeters( $this->page_content_height_mm + self::MARGINS['margin_top'] )
			)->to_points();

			if (
				$this->page_content_height_mm <= 0
				|| 88.0 + $first_line + $size * self::LINE_HEIGHT > $page_end
			) {
				continue;
			}

			$gap      = $is_first ? ( 24.0 * $ratio ) + $size + 2.6 : -$this->get_padding_below_paragraph( substr( $body, 0, $offset ) );
			$previous = null;
			$inner    = self::replace_callback(
				'~<(?:p|h[1-6])\b' . self::TAG_REST . '~i',
				/**
				 * Gives a paragraph the line-height of its div when it declares none.
				 *
				 * @param string[] $matches The paragraph's opening tag.
				 *
				 * @return string
				 */
				function ( array $matches ) use ( $declaration, $ratio, $size, $gap, &$previous ): string {
					$tag       = $matches[0];
					$font_size = $this->read_paragraph_font_size( $tag ) ?? $size;
					$extra     = null !== $previous && $previous > $font_size
						? ( $previous - $font_size ) * max( 0.0, ( 0.87 * $ratio ) - 1.2 )
						: 0.0;

					if (
						null === $previous
						&& $gap < 0
					) {
						/*
						 * A margin on the div itself is not honoured by mPDF, so the paragraph
						 * that opens it takes the distance.
						 */
						$extra = $gap;
					}

					$previous = $font_size;

					if ( 0.0 !== $extra ) {
						/*
						 * A paragraph smaller than the one before it, under a line-height it
						 * inherits, was moved down by TCPDF for the difference between the two.
						 */
						$tag = self::replace( '/^(<\w+)/', '$1 data-' . self::EXTRA_ATTRIBUTE . '="' . round( $extra, 2 ) . '"', $tag, 1 );
					}

					if ( null !== $this->read_own_line_height_ratio( $tag ) ) {
						return $tag;
					}

					return $this->prepend_style_declaration( $tag, 'line-height: ' . trim( $declaration[1] ) . ';' );
				},
				$container[2][0]
			);

			/*
			 * The opening lines the other `div` blocks get are what TCPDF gave a div without a line-height.
			 * A `section` is the same block to mPDF and is not one of them.
			 */
			$opening = self::replace(
				array( '/^<div\b/i', '/(?<![\w-])line-height\s*:\s*[\d.]+\s*(?:px|pt|em|%)?\s*;?/i' ),
				array( '<section' . ( $gap > 0 ? ' data-' . self::GAP_ATTRIBUTE . '="' . round( $gap, 2 ) . '"' : '' ), '' ),
				$tag
			);
			$length  = strlen( $container[0][0] );
			$body    = substr_replace(
				$body,
				$opening . $inner . '</section>',
				$offset,
				$length
			);
		}

		return $body;
	}

	/**
	 * Turns the gap a div's line-height left on its block into the spacer above it.
	 *
	 * @since 5.3.1
	 *
	 * @param string $body Certificate body markup.
	 *
	 * @return string
	 */
	private function insert_container_gaps( string $body ): string {
		$attribute = preg_quote( self::GAP_ATTRIBUTE, '~' );

		return self::replace_callback(
			'~<section\b((?:"[^"]*"|\'[^\']*\'|[^>])*?)\s*data-' . $attribute . '="(-?[\d.]+)"((?:"[^"]*"|\'[^\']*\'|[^>])*>)~i',
			/**
			 * Moves the gap in front of the block.
			 *
			 * @param string[] $matches The match, what comes before the attribute, the gap, then the rest.
			 *
			 * @return string
			 */
			function ( array $matches ): string {
				$gap = Cast::to_float( $matches[2] );

				if ( $gap < 0 ) {
					return $this->prepend_style_declaration( '<section' . $matches[1] . $matches[3], 'margin-top: ' . $gap . 'pt;' );
				}

				return $this->format_gap( $gap ) . '<section' . $matches[1] . $matches[3];
			},
			$body
		);
	}

	/**
	 * Puts a declaration at the start of a tag's `style` attribute, adding the attribute when there is none.
	 *
	 * @since 5.3.1
	 *
	 * @param string $tag         Opening tag markup.
	 * @param string $declaration Declaration to add, ending in a semicolon.
	 *
	 * @return string
	 */
	private function prepend_style_declaration( string $tag, string $declaration ): string {
		if ( preg_match( '/\bstyle\s*=\s*(["\'])/i', $tag ) ) {
			return self::replace( '/(\bstyle\s*=\s*["\'])/i', '$1' . $declaration . ' ', $tag, 1 );
		}

		return self::replace( '/^(<\w+)/', '$1 style="' . $declaration . '"', $tag, 1 );
	}

	/**
	 * Drops the line-height from a `style` attribute written in single quotes or without quotes.
	 *
	 * TCPDF only read a double-quoted `style`, so a line-height in any other form spaced nothing,
	 * where mPDF would apply it. The attributes are read tag by tag, so text that looks like a
	 * `style` inside another attribute's value is left alone.
	 *
	 * @since 5.3.1
	 *
	 * @param string $body Certificate body markup.
	 *
	 * @return string
	 */
	private function strip_unread_line_heights( string $body ): string {
		return self::replace_callback(
			'~<\w+\b' . self::TAG_REST . '~i',
			/**
			 * Removes the line-height from the unread `style` attributes of one opening tag.
			 *
			 * @param string[] $tag The match, the opening tag.
			 *
			 * @return string
			 */
			static function ( array $tag ): string {
				return self::replace_callback(
					'~(?<name>[^\s"\'<>/=]+)(?<equals>\s*=\s*)(?:"[^"]*"|\'[^\']*\'|[^\s"\'=<>`]+)~',
					/**
					 * Removes the line-height from one attribute when it is a `style` TCPDF did not read.
					 *
					 * @param string[] $attribute The match, the name, then what sits between the name and the value.
					 *
					 * @return string
					 */
					static function ( array $attribute ): string {
						$value = substr( $attribute[0], strlen( $attribute['name'] . $attribute['equals'] ) );
						$quote = $value[0];

						if (
							0 !== strcasecmp( $attribute['name'], 'style' )
							|| '"' === $quote
						) {
							return $attribute[0];
						}

						$declarations = "'" === $quote ? substr( $value, 1, -1 ) : $value;
						$declarations = self::replace( '/(?<![\w-])line-height\s*:[^;]*;?/i', '', $declarations );

						return $attribute['name'] . $attribute['equals'] . ( "'" === $quote ? "'" . $declarations . "'" : '"' . $declarations . '"' );
					},
					$tag[0]
				);
			},
			$body
		);
	}

	/**
	 * Writes a line-height that a style rule gives a paragraph, a div, a heading or a span onto the tag itself.
	 *
	 * TCPDF applied a `p` or `.class` rule from the certificate styles to the paragraph it matched,
	 * and a `.class` rule to a div, a heading or a span, so the tag is spaced like one that
	 * declares the value. The rule's line-height is taken
	 * out of the style block, so it is not mistaken for one a container hands down.
	 *
	 * @since 5.3.1
	 *
	 * @param string $body Certificate body markup.
	 *
	 * @return string
	 */
	private function inline_paragraph_line_heights( string $body ): string {
		$rules = array();

		$body = self::replace_callback(
			'~(<style\b[^>]*>)(.*?)(</style>)~is',
			/**
			 * Collects the paragraph rules of one style block and drops their line-height.
			 *
			 * @param string[] $matches The match, the opening tag, the CSS, the closing tag.
			 *
			 * @return string
			 */
			static function ( array $matches ) use ( &$rules ): string {
				$css = self::replace_callback(
					'~(?<lead>(?:^|(?<=\}))\s*)(?<selector>(?:p)?(?:\.[\w-]+)?)\s*\{(?<declarations>[^}]*)\}~',
					/**
					 * Records one rule's px line-height and removes it from the rule.
					 *
					 * @param string[] $rule The match, the selector, the declarations.
					 *
					 * @return string
					 */
					static function ( array $rule ) use ( &$rules ): string {
						if (
							'' === $rule['selector']
							|| ! preg_match( '/(?<![\w-])line-height\s*:\s*([\d.]+\s*(?:px|pt|em|%)?)\s*;?/i', $rule['declarations'], $found )
						) {
							return $rule[0];
						}

						$rules[ $rule['selector'] ] = $found[1];

						return $rule['lead'] . $rule['selector'] . ' {' . str_replace( $found[0], '', $rule['declarations'] ) . '}';
					},
					$matches[2]
				);

				return $matches[1] . $css . $matches[3];
			},
			$body
		);

		if ( ! $rules ) {
			return $body;
		}

		return self::replace_callback(
			'~<(?:p|div|h[1-6]|span)\b' . self::TAG_REST . '~i',
			/**
			 * Adds the line-height a rule gives to a tag that declares none.
			 *
			 * @param string[] $matches The opening tag.
			 *
			 * @return string
			 */
			function ( array $matches ) use ( $rules ): string {
				$tag          = $matches[0];
				$is_paragraph = 0 === stripos( $tag, '<p' );

				if ( null !== $this->read_own_line_height_ratio( $tag ) ) {
					return $tag;
				}

				$px = null;

				if ( preg_match( '/\bclass\s*=\s*(?:"([^"]*)"|\'([^\']*)\')/i', $tag, $class ) ) {
					$names = preg_split( '/\s+/', trim( $class[1] . ( $class[2] ?? '' ) ) );

					foreach ( false !== $names ? $names : array() as $name ) {
						$px = $rules[ '.' . $name ] ?? ( $is_paragraph ? $rules[ 'p.' . $name ] ?? null : null ) ?? $px;
					}
				}

				$px = $px ?? ( $is_paragraph ? $rules['p'] ?? null : null );

				if ( null === $px ) {
					return $tag;
				}

				return $this->prepend_style_declaration( $tag, 'line-height: ' . $px . ';' );
			},
			$body
		);
	}

	/**
	 * Reads the line-height a tag declares in its own `style` attribute, as TCPDF's multiple of the font size.
	 *
	 * Another attribute that happens to hold the same text, or a property whose name ends in
	 * `line-height`, does not count. A `style` in single quotes does not either, because TCPDF
	 * never read it.
	 *
	 * @since 5.3.1
	 *
	 * @param string $tag Opening tag markup.
	 *
	 * @return float|null Null when the style sets no line-height this can read.
	 */
	private function read_own_line_height_ratio( string $tag ): ?float {
		/*
		 * Walk the attributes the way the parser does, so text inside another attribute's quotes
		 * is never taken for the style attribute, and an unquoted value is read too.
		 */
		$attributes = self::replace( '~^<\w+|/?>$~i', '', $tag );

		preg_match_all(
			'~([^\s"\'<>/=]+)(?:\s*=\s*(?:"([^"]*)"|\'([^\']*)\'|([^\s"\'=<>`]+)))?~',
			$attributes,
			$found,
			PREG_SET_ORDER
		);

		foreach ( $found as $attribute ) {
			if ( 0 !== strcasecmp( $attribute[1], 'style' ) ) {
				continue;
			}

			$declarations = ( $attribute[2] ?? '' ) . ( $attribute[4] ?? '' );

			if ( ! preg_match( '/(?<![\w-])line-height\s*:\s*([\d.]+)\s*(px|pt|em|%)?\s*(?:;|$|!)/i', $declarations, $line_height ) ) {
				return null;
			}

			return $this->get_line_height_ratio( Cast::to_float( $line_height[1] ), strtolower( $line_height[2] ?? '' ) );
		}

		return null;
	}

	/**
	 * Turns a line-height into the multiple of the font size TCPDF spaced a line by.
	 *
	 * A number, an em and a percentage are the multiple. A pt value was used as the multiple
	 * itself, and a px value went through the same scale a px font size does.
	 *
	 * @since 5.3.1
	 *
	 * @param float  $value The number written.
	 * @param string $unit  Its unit, lowercase, or an empty string for none.
	 *
	 * @return float|null Null when the result is not positive.
	 */
	private function get_line_height_ratio( float $value, string $unit ): ?float {
		switch ( $unit ) {
			case 'px':
				$ratio = $this->px_point_scale > 0 ? $value / $this->px_point_scale : 0.0;
				break;
			case '%':
				$ratio = $value / 100;
				break;
			default:
				$ratio = $value;
		}

		return $ratio > 0 ? $ratio : null;
	}

	/**
	 * Says whether nothing that takes room in the page comes before a point in the body.
	 *
	 * @since 5.3.1
	 *
	 * @param string $before The markup ahead of the point.
	 *
	 * @return bool
	 */
	private function is_first_paragraph( string $before ): bool {
		return false === stripos( $before, '<p' )
			&& 1 !== preg_match( '~<h[1-6]\b~i', $before )
			&& false === stripos( $before, '<table' )
			&& false === stripos( $before, '<img' )
			&& '' === trim(
				str_replace(
					'&nbsp;',
					' ',
					wp_strip_all_tags(
						self::replace( '~<div\b[^>]*' . $this->get_spacer_class_pattern() . '[^>]*>.*?</div>~is', '', $before )
					)
				)
			);
	}

	/**
	 * Replaces every match of a pattern, returning an empty string when the pattern fails.
	 *
	 * @since 5.3.1
	 *
	 * @param string|string[] $pattern     Pattern, or patterns, to look for.
	 * @param string|string[] $replacement What to put in its place.
	 * @param string          $subject     Markup to search.
	 * @param int             $limit       How many replacements to make, or -1 for all of them.
	 *
	 * @return string
	 */
	private static function replace( $pattern, $replacement, string $subject, int $limit = -1 ): string {
		return Cast::to_string( preg_replace( $pattern, $replacement, $subject, $limit ) );
	}

	/**
	 * Replaces every match of a pattern with what a callback returns, returning an empty string when the pattern fails.
	 *
	 * @since 5.3.1
	 *
	 * @phpstan-param callable(string[]):string $callback
	 *
	 * @param string|string[] $pattern  Pattern, or patterns, to look for.
	 * @param callable        $callback Builds the replacement from a match.
	 * @param string          $subject  Markup to search.
	 * @param int             $limit    How many replacements to make, or -1 for all of them.
	 *
	 * @return string
	 */
	private static function replace_callback( $pattern, callable $callback, string $subject, int $limit = -1 ): string {
		return Cast::to_string( preg_replace_callback( $pattern, $callback, $subject, $limit ) );
	}

	/**
	 * Returns the spacer class, quoted for use inside a `~` delimited pattern.
	 *
	 * @since 5.3.1
	 *
	 * @return string
	 */
	private function get_spacer_class_pattern(): string {
		return preg_quote( self::SPACER_CLASS, '~' );
	}

	/**
	 * Says whether markup holds nothing a reader would see once its tags are stripped.
	 *
	 * @since 5.3.1
	 *
	 * @param string $markup Markup to look in.
	 *
	 * @return bool
	 */
	private function has_no_text( string $markup ): bool {
		return '' === trim( wp_strip_all_tags( $markup ) );
	}

	/**
	 * Says whether markup holds text and inline tags only, with no block and no image inside it.
	 *
	 * @since 5.3.3
	 *
	 * @param string $markup Markup between a block's tags.
	 *
	 * @return bool
	 */
	private function holds_only_text( string $markup ): bool {
		return 1 !== preg_match( '~' . self::BLOCK_TAG . '~i', $markup );
	}

	/**
	 * Returns a spacer of the given height, or nothing when there is no height to add.
	 *
	 * @since 5.3.1
	 *
	 * @param float $height Height in points.
	 *
	 * @return string
	 */
	private function format_gap( float $height ): string {
		return $height > 0 ? $this->format_break_spacer( round( $height, 2 ) ) : '';
	}

	/**
	 * Restores the pages TCPDF created when an absolute px line-height was read as millimeters.
	 *
	 * A tall spacer will not split across a page under mPDF, so a 60mm gap that overflows jumps
	 * in full. A page break plus the leftover on the next page is the cursor move TCPDF made.
	 *
	 * @since 5.3.0
	 *
	 * @param string $body Certificate body markup.
	 *
	 * @return string
	 */
	private function insert_line_height_pages( string $body ): string {
		if (
			null === $this->px_line_height_mm
			|| $this->page_content_height_mm <= 0
		) {
			return $body;
		}

		$line_pt = self::FALLBACK_FONT_SIZE * self::LINE_HEIGHT;

		/*
		 * The opening block line, the two opening paragraph lines, and the leftover break those
		 * spacers leave behind.
		 */
		$opening_mm  = Typographic_Points::of( $line_pt * ( 1.0 + self::PARAGRAPH_OPENING_LINES + 1.0 ) )->to_millimeters();
		$gap_mm      = $this->px_line_height_mm * self::LINE_HEIGHT;
		$gap_html    = $this->get_spacer( Distance::from_millimeters( $gap_mm ) );
		$offset_html = $this->get_spacer( Distance::from_millimeters( $opening_mm ) );
		$cursor_mm   = $opening_mm;
		$page_mm     = $this->page_content_height_mm;

		/*
		 * The leftover leading break is the line TCPDF kept before the first block. A page break
		 * already starts the next page at the top, so that break would add an extra line.
		 */
		$body = self::replace( '/^\s*<br\s*\/?>/i', '', $body, 1 );
		$body = '<pagebreak />' . $body;

		return self::replace_callback(
			'~(</p>)(\s*)(<p\b)~i',
			/**
			 * Inserts a gap or a page break between two paragraphs.
			 *
			 * @param string[] $matches The match, the closing tag, the gap, the opening tag.
			 *
			 * @return string
			 */
			function ( array $matches ) use ( &$cursor_mm, $gap_mm, $gap_html, $offset_html, $opening_mm, $page_mm ): string {
				if ( ( $cursor_mm + $gap_mm ) > $page_mm ) {
					$cursor_mm = $opening_mm;

					return $matches[1] . '<pagebreak />' . $offset_html . $matches[2] . $matches[3];
				}

				$cursor_mm += $gap_mm;

				return $matches[1] . $gap_html . $matches[2] . $matches[3];
			},
			$body
		);
	}

	/**
	 * Rewrites leftover leading and trailing breaks inside a block so mPDF paints the line TCPDF did.
	 *
	 * A break at the start or end of a block is ignored. A spacer is the line TCPDF's
	 * `addHTMLVertSpace()` added for that break.
	 *
	 * @since 5.3.0
	 *
	 * @param string $body Certificate body markup.
	 *
	 * @return string
	 */
	private function paint_block_breaks( string $body ): string {
		$block = self::SPACED_BLOCK_TAGS;

		$body = self::replace_callback(
			'~(<(?:' . $block . ')\b' . self::TAG_REST . ')((?:\s*<br\s*/?>)+)~i',
			/**
			 * Replaces every leading break inside one block with a spacer.
			 *
			 * @param string[] $matches The match, the opening tag, the leading breaks.
			 *
			 * @return string
			 */
			function ( array $matches ): string {
				return $matches[1] . $this->breaks_to_spacers( $matches[2] );
			},
			$body
		);

		return self::replace_callback(
			'~((?:<br\s*/?>\s*)+)(</(?:' . $block . ')>)~i',
			/**
			 * Replaces every trailing break inside one block with a spacer.
			 *
			 * @param string[] $matches The match, the trailing breaks, the closing tag.
			 *
			 * @return string
			 */
			function ( array $matches ): string {
				return $this->breaks_to_spacers( $matches[1] ) . $matches[2];
			},
			$body
		);
	}

	/**
	 * Replaces each break in a run with one spacer line.
	 *
	 * @since 5.3.0
	 *
	 * @param string $breaks Markup holding one or more breaks.
	 *
	 * @return string
	 */
	private function breaks_to_spacers( string $breaks ): string {
		$count = Cast::to_int( preg_match_all( '~<br\s*/?>~i', $breaks ) );

		return $count > 0 ? str_repeat( $this->get_break_spacer(), $count ) : $breaks;
	}

	/**
	 * Returns the spacer that stands in for leftover breaks TCPDF painted.
	 *
	 * @since 5.3.0
	 *
	 * @param float $lines How many line-heights the spacer should occupy.
	 *
	 * @return string
	 */
	private function get_break_spacer( float $lines = 1.0 ): string {
		$height = self::FALLBACK_FONT_SIZE * self::LINE_HEIGHT * $lines;

		return $this->format_break_spacer( $height );
	}

	/**
	 * Returns a spacer of the given height.
	 *
	 * @since 5.3.0
	 *
	 * @param Distance $distance Height of the spacer.
	 *
	 * @return string
	 */
	private function get_spacer( Distance $distance ): string {
		return $this->format_break_spacer( Typographic_Points::from_distance( $distance )->to_points() );
	}

	/**
	 * Returns one spacer `div` of the given height.
	 *
	 * @since 5.3.0
	 *
	 * @param float $height Height in points.
	 *
	 * @return string
	 */
	private function format_break_spacer( float $height ): string {
		return sprintf(
			'<div class="%2$s" style="margin: 0; padding: 0; font-size: 1pt; line-height: %1$spt; height: %1$spt;">&nbsp;</div>',
			esc_attr( Cast::to_string( $height ) ),
			esc_attr( self::SPACER_CLASS )
		);
	}

	/**
	 * Returns the printable page height in millimeters.
	 *
	 * @since 5.3.0
	 *
	 * @phpstan-param Certificate_Document $document
	 *
	 * @param array<string, mixed> $document The composed document.
	 *
	 * @return float
	 */
	private function get_page_content_height_mm( array $document ): float {
		$size   = PageFormat::getSizeFromName( $this->resolve_format( $document['page']['format'] ) );
		$width  = Cast::to_float( $size[0] );
		$height = Cast::to_float( $size[1] );

		$page_height = 'L' === strtoupper( $document['page']['orientation'] )
			? $width
			: $height;

		return Typographic_Points::of( $page_height )->to_millimeters()
			- self::MARGINS['margin_top']
			- self::MARGINS['margin_bottom'];
	}

	/**
	 * Rewrites tables so mPDF draws them the way TCPDF did.
	 *
	 * Innermost tables are adapted first and parked behind a placeholder so a nested table is not
	 * mistaken for the end of the one that contains it.
	 *
	 * @since 5.3.0
	 *
	 * @param string $body Certificate body markup.
	 *
	 * @return string
	 */
	private function adapt_tables( string $body ): string {
		if ( false === stripos( $body, '<table' ) ) {
			return $body;
		}

		$stack = [];

		while (
			preg_match( '~<table\b[^>]*>(?:(?!<table\b).)*?</table>~is', $body, $matches, PREG_OFFSET_CAPTURE )
		) {
			$index       = count( $stack );
			$stack[]     = $this->adapt_one_table( $matches[0][0] );
			$placeholder = '<!--ld-cert-table-' . $index . '-->';
			$body        = substr_replace( $body, $placeholder, Cast::to_int( $matches[0][1] ), strlen( $matches[0][0] ) );
		}

		for ( $index = count( $stack ) - 1; $index >= 0; $index-- ) {
			$body = str_replace( '<!--ld-cert-table-' . $index . '-->', $stack[ $index ], $body );
		}

		return $body;
	}

	/**
	 * Adapts one table: drops the margin TCPDF never painted, and restacks cells that a break
	 * between them would have drawn on top of each other.
	 *
	 * @since 5.3.0
	 *
	 * @param string $table Table markup.
	 *
	 * @return string
	 */
	private function adapt_one_table( string $table ): string {
		$table = $this->strip_table_margins( $table );

		if ( ! preg_match( '~</t[dh]>\s*<br\b~i', $table ) ) {
			return $table;
		}

		return $this->overlap_table_cells( $table );
	}

	/**
	 * Removes CSS margin declarations from a table's style attribute.
	 *
	 * @since 5.3.0
	 *
	 * @param string $table Table markup.
	 *
	 * @return string
	 */
	private function strip_table_margins( string $table ): string {
		return self::replace_callback(
			'~(<table\b[^>]*\sstyle\s*=\s*)(["\'])(.*?)\2~is',
			/**
			 * Drops margin properties from one style attribute.
			 *
			 * @param string[] $matches The match, the attribute prefix, the quote, the style.
			 *
			 * @return string
			 */
			static function ( array $matches ): string {
				$style = self::replace(
					'/(?:^|;)\s*margin(?:-(?:top|right|bottom|left))?\s*:[^;]*/i',
					'',
					$matches[3]
				);
				$style = trim( $style, " \t\n\r;" );

				if ( '' === $style ) {
					return $matches[1] . $matches[2] . $matches[2];
				}

				return $matches[1] . $matches[2] . $style . $matches[2];
			},
			$table
		);
	}

	/**
	 * Restacks cells that TCPDF would have drawn from the left of the row after a break.
	 *
	 * @since 5.3.0
	 *
	 * @param string $table Table markup.
	 *
	 * @return string
	 */
	private function overlap_table_cells( string $table ): string {
		// phpcs:disable WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- DOMDocument property names.
		$previous_libxml = libxml_use_internal_errors( true );
		$document        = new DOMDocument();
		$loaded          = $document->loadHTML(
			'<html><body><div id="ld-cert-table-root">' . $table . '</div></body></html>',
			LIBXML_HTML_NODEFDTD
		);

		libxml_clear_errors();
		libxml_use_internal_errors( $previous_libxml );

		if ( ! $loaded ) {
			return $table;
		}

		$root = $document->getElementById( 'ld-cert-table-root' );

		if ( ! $root instanceof DOMElement ) {
			return $table;
		}

		$table_node = null;

		foreach ( $root->childNodes as $child ) {
			if (
				$child instanceof DOMElement
				&& 'table' === strtolower( $child->tagName )
			) {
				$table_node = $child;
				break;
			}
		}

		if ( ! $table_node instanceof DOMElement ) {
			return $table;
		}

		$this->remove_breaks_outside_cells( $table_node );
		$this->restack_row_cells( $table_node );

		$output = '';

		foreach ( $root->childNodes as $child ) {
			$output .= Cast::to_string( $document->saveHTML( $child ) );
		}

		return $output;
	}

	/**
	 * Drops breaks that sit between cells or rows rather than inside a cell.
	 *
	 * @since 5.3.0
	 *
	 * @param DOMElement $table Table element.
	 *
	 * @return void
	 */
	private function remove_breaks_outside_cells( DOMElement $table ): void {
		$breaks = [];

		foreach ( $table->getElementsByTagName( 'br' ) as $break ) {
			if ( $this->owning_table( $break ) !== $table ) {
				continue;
			}

			if ( $this->is_inside_cell( $break ) ) {
				continue;
			}

			$breaks[] = $break;
		}

		foreach ( $breaks as $break ) {
			if ( $break->parentNode ) {
				$break->parentNode->removeChild( $break );
			}
		}
	}

	/**
	 * Rebuilds each row so it paints the way TCPDF did after a break reset the cursor.
	 *
	 * Two cells drawn from the left of the row — the first right-aligned, the second not — land
	 * as value on the left and label ending at the first cell's right edge. mPDF will not honor
	 * a negative offset inside a table cell, so the table is narrowed to that first-cell width
	 * and the cells are swapped, keeping the label right-aligned.
	 *
	 * @since 5.3.0
	 *
	 * @param DOMElement $table Table element.
	 *
	 * @return void
	 */
	private function restack_row_cells( DOMElement $table ): void {
		$rows = [];

		foreach ( $table->getElementsByTagName( 'tr' ) as $row ) {
			if ( $this->owning_table( $row ) !== $table ) {
				continue;
			}

			$rows[] = $row;
		}

		$narrowed = false;

		foreach ( $rows as $row ) {
			$cells = $this->row_cells( $row );

			if ( 2 === count( $cells ) ) {
				if ( ! $narrowed ) {
					$this->narrow_overlapped_table( $table, $cells[0] );
					$narrowed = true;
				}

				$this->swap_overlapped_pair( $cells[0], $cells[1] );
			}

			$this->add_row_gap( $cells );
		}
	}

	/**
	 * Narrows an overlapped table to the first cell's width so a right-aligned label still
	 * ends where TCPDF painted it.
	 *
	 * @since 5.3.0
	 *
	 * @param DOMElement $table      Table element.
	 * @param DOMElement $first_cell First cell of the first overlapped row.
	 *
	 * @return void
	 */
	private function narrow_overlapped_table( DOMElement $table, DOMElement $first_cell ): void {
		$width = $this->cell_width_percent( $first_cell );

		$table->setAttribute( 'width', $width );

		$style = self::replace( '/(?:^|;)\s*width\s*:[^;]*/i', '', $table->getAttribute( 'style' ) );
		$style = trim( $style, " \t\n\r;" );
		$style = ( '' === $style ? '' : $style . '; ' ) . 'width: ' . $width;

		$table->setAttribute( 'style', $style );
	}

	/**
	 * Returns a cell's percentage width, or half the row when none was set.
	 *
	 * @since 5.3.0
	 *
	 * @param DOMElement $cell Cell element.
	 *
	 * @return string
	 */
	private function cell_width_percent( DOMElement $cell ): string {
		if ( preg_match( '/width\s*:\s*([\d.]+%)/i', $cell->getAttribute( 'style' ), $matches ) ) {
			return $matches[1];
		}

		$width = $cell->getAttribute( 'width' );

		if ( false !== strpos( $width, '%' ) ) {
			return $width;
		}

		return '50%';
	}

	/**
	 * Returns the cells of a row in document order.
	 *
	 * @since 5.3.0
	 *
	 * @param DOMElement $row Row element.
	 *
	 * @return DOMElement[]
	 */
	private function row_cells( DOMElement $row ): array {
		$cells = [];

		foreach ( $row->childNodes as $child ) {
			if (
				! $child instanceof DOMElement
				|| ! in_array( strtolower( $child->tagName ), [ 'td', 'th' ], true )
			) {
				continue;
			}

			$cells[] = $child;
		}

		return $cells;
	}

	/**
	 * Swaps two cells so they read as TCPDF's overlapped pair.
	 *
	 * @since 5.3.0
	 *
	 * @param DOMElement $first  First cell, which TCPDF right-aligned at the left of the row.
	 * @param DOMElement $second Second cell, which TCPDF then drew over the same origin.
	 *
	 * @return void
	 */
	private function swap_overlapped_pair( DOMElement $first, DOMElement $second ): void {
		$first_style  = $first->getAttribute( 'style' );
		$second_style = $second->getAttribute( 'style' );

		$first->setAttribute( 'style', $second_style );
		$second->setAttribute( 'style', $first_style );

		$moved = [];

		while ( $first->firstChild ) {
			$moved[] = $first->removeChild( $first->firstChild );
		}

		while ( $second->firstChild ) {
			$first->appendChild( $second->firstChild );
		}

		foreach ( $moved as $node ) {
			$second->appendChild( $node );
		}
	}

	/**
	 * Adds the line-heights a break after the last cell and a break after the row produced.
	 *
	 * CSS padding on table cells is dropped and a trailing break is collapsed, so the gap is
	 * extra breaks after the cell text.
	 *
	 * @since 5.3.0
	 *
	 * @param DOMElement[] $cells Cells of the row.
	 *
	 * @return void
	 */
	private function add_row_gap( array $cells ): void {
		foreach ( $cells as $cell ) {
			$document = $cell->ownerDocument;

			if ( ! $document ) {
				continue;
			}

			$spacer = $document->createElement( 'div' );
			$spacer->setAttribute(
				'style',
				'font-size: ' . self::FALLBACK_FONT_SIZE . 'pt; line-height: ' . self::LINE_HEIGHT
			);

			for ( $index = 0; $index < self::OVERLAP_ROW_BREAKS; $index++ ) {
				$spacer->appendChild( $document->createElement( 'br' ) );
			}

			$cell->appendChild( $spacer );
		}
	}

	/**
	 * Returns the table a node is drawn in, when there is one.
	 *
	 * @since 5.3.0
	 *
	 * @param DOMElement $node Node inside a table.
	 *
	 * @return DOMElement|null
	 */
	private function owning_table( DOMElement $node ): ?DOMElement {
		$parent = $node->parentNode;

		while ( $parent ) {
			if (
				$parent instanceof DOMElement
				&& 'table' === strtolower( $parent->tagName )
			) {
				return $parent;
			}

			$parent = $parent->parentNode;
		}

		return null;
	}

	/**
	 * Says whether a node sits inside a table cell.
	 *
	 * @since 5.3.0
	 *
	 * @param DOMElement $node Node that may be inside a cell.
	 *
	 * @return bool
	 */
	private function is_inside_cell( DOMElement $node ): bool {
		$parent = $node->parentNode;

		while ( $parent ) {
			if ( ! $parent instanceof DOMElement ) {
				$parent = $parent->parentNode;
				continue;
			}

			$tag = strtolower( $parent->tagName );

			if (
				'td' === $tag
				|| 'th' === $tag
			) {
				return true;
			}

			if ( 'table' === $tag ) {
				return false;
			}

			$parent = $parent->parentNode;
		}

		return false;
	}

	// phpcs:enable WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase

	/**
	 * Sends the document where the request asked for it.
	 *
	 * Under CLI the bytes go straight to standard output, as TCPDF's did: mPDF refuses to stream
	 * once anything has been printed, which in a CLI process is always.
	 *
	 * @since 5.3.0
	 *
	 * @param Mpdf   $mpdf        `Mpdf` class instance.
	 * @param string $filename    Name or path to write.
	 * @param string $destination One of mPDF's destinations, which are TCPDF's letters.
	 *
	 * @throws MpdfException When the document cannot be written.
	 *
	 * @return void
	 */
	private function output( Mpdf $mpdf, string $filename, string $destination ): void {
		if (
			'cli' === PHP_SAPI
			&& in_array( $destination, [ Destination::INLINE, Destination::DOWNLOAD ], true )
		) {
			echo Cast::to_string( $mpdf->Output( '', Destination::STRING_RETURN ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- The document's own bytes.

			return;
		}

		$mpdf->Output( $filename, $destination );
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
}
