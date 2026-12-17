<?php
/**
 * Certificate PDF text painter.
 *
 * @since 5.3.0
 *
 * @package LearnDash\Core
 *
 * cspell:ignore Thaana
 */

namespace LearnDash\Core\Modules\Certificates\V3\Pdf\Mpdf\Painters;

use LearnDash\Core\Modules\Certificates\V3\Pdf\Mpdf\Line_Breaks;
use LearnDash\Core\Modules\Certificates\V3\Pdf\Mpdf\Painters\Contracts\Painter;
use LearnDash\Core\Modules\Certificates\V3\Template\DTO\Elements\Element;
use LearnDash\Core\Modules\Certificates\V3\Template\DTO\Elements\Text as Text_Element;
use LearnDash\Core\Utilities\Cast;
use StellarWP\Learndash\Mpdf\Mpdf;

/**
 * Prints a text element: its content with the tokens replaced, in its stored style, wrapped within its width.
 *
 * The text is given to mPDF as one styled block at the element's own position. mPDF lays the block out the way CSS does,
 * so its first baseline sits where the canvas's does for the same font.
 *
 * The element's font family arrives resolved by the renderer to the key of a family mPDF has, and its weight and italic
 * setting to a face that family has, so they are printed as they are. Italic is asked of mPDF only for a face the family
 * has, so mPDF never slants another face to imitate it.
 *
 * Where a line may break is given to mPDF as a zero-width space, in a span with no letter spacing so it takes no room,
 * wherever the canvas may break and mPDF would not.
 *
 * @since 5.3.0
 */
final class Text implements Painter {
	/**
	 * Weight from which text is printed bold. The element reads its weight as 400 (Regular) or 700 (Bold).
	 *
	 * @since 5.3.0
	 *
	 * @var int
	 */
	private const BOLD_FROM = 700;

	/**
	 * Runs of a right-to-left script. The default font has no glyphs for them, so a run is set in the font that does, and
	 * upright, since that font's italic faces have no Arabic glyphs.
	 *
	 * @since 5.3.0
	 *
	 * @var string
	 */
	private const RTL_RUN = '/[\p{Arabic}\p{Hebrew}\p{Syriac}\p{Thaana}][\p{Arabic}\p{Hebrew}\p{Syriac}\p{Thaana}\p{Mn} ]*/u';

	/**
	 * Font that has the glyphs of a right-to-left script.
	 *
	 * @since 5.3.0
	 *
	 * @var string
	 */
	private const RTL_FONT = 'freeserif';

	/**
	 * Color of text whose stored color is not one a stylesheet can read.
	 *
	 * @since 5.3.0
	 *
	 * @var string
	 */
	private const FALLBACK_COLOR = '#000000';

	/**
	 * A zero-width space, which mPDF reads as a place a line may break.
	 *
	 * @since 5.3.0
	 *
	 * @var string
	 */
	private const BREAK = "\u{200B}";

	/**
	 * Markup that tells mPDF a line may break here. mPDF gives a character the element's letter spacing, so the space's own
	 * letter spacing is none.
	 *
	 * @since 5.3.0
	 *
	 * @var string
	 */
	private const BREAK_MARKUP = '<span style="letter-spacing:0">&#8203;</span>';

	/**
	 * Break opportunities.
	 *
	 * @since 5.3.0
	 *
	 * @var Line_Breaks
	 */
	private Line_Breaks $line_breaks;

	/**
	 * Constructor.
	 *
	 * @since 5.3.0
	 *
	 * @param Line_Breaks $line_breaks Break opportunities.
	 */
	public function __construct( Line_Breaks $line_breaks ) {
		$this->line_breaks = $line_breaks;
	}

	/**
	 * Prints a text element.
	 *
	 * @since 5.3.0
	 *
	 * @param Mpdf    $mpdf    Document, with its page added. Its directionality is the page's.
	 * @param Element $element Element to print.
	 *
	 * @return void
	 */
	public function paint( Mpdf $mpdf, Element $element ): void {
		if ( ! $element instanceof Text_Element ) {
			return;
		}

		$text = $element->content;

		if ( '' === $text ) {
			return;
		}

		$block = sprintf(
			'<div style="%s">%s</div>',
			$this->get_style( $element, 'rtl' === $mpdf->directionality ),
			// The text is text: markup in the content or in a token's value is printed as typed.
			$this->get_markup( $text )
		);

		// Text is not clipped by its box, and an element near the bottom runs off the page rather than onto another.
		$mpdf->WriteFixedPosHTML( $block, $element->x, $element->y, $element->w, Cast::to_float( $mpdf->h ) - $element->y, 'visible' );
	}

	/**
	 * Returns the text as markup: escaped, with its line breaks kept, the places a line may break marked and its right-to-left
	 * runs set in a font that covers them.
	 *
	 * @since 5.3.0
	 *
	 * @param string $text Text to print.
	 *
	 * @return string
	 */
	private function get_markup( string $text ): string {
		$escaped = htmlspecialchars( $this->line_breaks->allow_breaks( $text, self::BREAK ), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8' );
		$runs    = preg_replace( self::RTL_RUN, '<span style="font-family:' . self::RTL_FONT . ';font-style:normal">$0</span>', $escaped );

		// The spaces are marked last, so the markup is not escaped and is not part of a right-to-left run.
		return nl2br( str_replace( self::BREAK, self::BREAK_MARKUP, is_string( $runs ) ? $runs : $escaped ) );
	}

	/**
	 * Returns the style of the block that holds the text.
	 *
	 * @since 5.3.0
	 *
	 * @param Text_Element $element Text element.
	 * @param bool         $rtl     Whether the page's text direction is right to left.
	 *
	 * @return string
	 */
	private function get_style( Text_Element $element, bool $rtl ): string {
		$style = [
			sprintf( 'width:%.3Fmm', $element->w ),
			sprintf( 'font-size:%.3Fpt', $element->size ),
			sprintf( 'line-height:%.3F', $element->line_height ),
			sprintf( 'letter-spacing:%.3Fpt', $element->letter_spacing ),
			'font-weight:' . ( $element->weight >= self::BOLD_FROM ? 'bold' : 'normal' ),
			'font-style:' . ( $element->italic ? 'italic' : 'normal' ),
			'color:' . $this->get_color( $element->color ),
			'text-align:' . $this->get_alignment( $element->align, $rtl ),
			'text-transform:' . $this->get_transform( $element->transform ),
		];

		if ( '' !== $element->font_family ) {
			$style[] = 'font-family:' . $element->font_family;
		}

		return implode( ';', $style );
	}

	/**
	 * Returns a color a stylesheet can read.
	 *
	 * @since 5.3.0
	 *
	 * @param string $color Stored color.
	 *
	 * @return string
	 */
	private function get_color( string $color ): string {
		return 1 === preg_match( '/^#(?:[0-9a-f]{3}|[0-9a-f]{6})$/i', $color )
			? $color
			: self::FALLBACK_COLOR;
	}

	/**
	 * Returns the `text-transform` of a transform: one of the stored transforms, and `none` for anything else.
	 *
	 * @since 5.3.0
	 *
	 * @param string $transform Stored transform.
	 *
	 * @return string
	 */
	private function get_transform( string $transform ): string {
		return in_array( $transform, [ 'uppercase', 'lowercase', 'capitalize' ], true )
			? $transform
			: 'none';
	}

	/**
	 * Returns the `text-align` of an alignment, where `start` is the side a line begins on.
	 *
	 * @since 5.3.0
	 *
	 * @param string $align Stored alignment: `start`, `center`, `end` or `justify`.
	 * @param bool   $rtl   Whether the page's text direction is right to left.
	 *
	 * @return string
	 */
	private function get_alignment( string $align, bool $rtl ): string {
		switch ( $align ) {
			case 'center':
				return 'center';
			case 'justify':
				return 'justify';
			case 'end':
				return $rtl ? 'left' : 'right';
			default:
				return $rtl ? 'right' : 'left';
		}
	}
}
