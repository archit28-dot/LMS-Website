<?php
/**
 * Certificate PDF line break opportunities.
 *
 * @since 5.3.0
 *
 * @package LearnDash\Core
 */

namespace LearnDash\Core\Modules\Certificates\V3\Pdf\Mpdf;

/**
 * Gives mPDF the places a line may break that the canvas has and mPDF lacks.
 *
 * The mPDF library breaks a line at a space, a zero-width space and a hyphen that is not before a digit or inside a web address. The
 * canvas also breaks after a hyphen before a digit or inside a web address, after an en dash, an em dash, a question mark
 * or an ellipsis, before an em dash, and after a thin space or an em space. A zero-width space is mPDF's way to be told of a place to break,
 * so one follows each of those characters, unless the next character cannot start a line.
 *
 * @since 5.3.0
 */
final class Line_Breaks {
	/**
	 * A character after which the canvas may break and mPDF does not: a hyphen between a letter or digit and a letter or
	 * digit, an en dash, an em dash, a question mark, an ellipsis, a thin space or an em space, with a next character that can
	 * start a line, and the place before an em dash that follows a letter or digit.
	 *
	 * The next character cannot be a space, a non-breaking space or hyphen, a zero-width space, closing punctuation, a
	 * closing bracket or quotation mark, or a dash (hyphen, en dash or em dash), so a closing mark stays with its word.
	 *
	 * @since 5.3.0
	 *
	 * @var string
	 */
	private const GAP = '/(?:(?<=[\p{L}\p{N}])-(?=[\p{L}\p{N}])|(?<=[\p{L}\p{N}])(?=\x{2014})|[\x{2013}\x{2014}?\x{2026}\x{2009}\x{2003}](?=[^\s\x{00A0}\x{202F}\x{2011}\x{200B}\x{2009}\x{2003}.,;:!?\x{2026}\-\x{2013}\x{2014})\]}\x{00BB}\x{2019}\x{201D}"\']))/u';

	/**
	 * Returns text with a mark at each place the canvas may break a line and mPDF would not.
	 *
	 * The mark is after the character the break follows, or before it for an em dash. It should be a zero-width space, or
	 * something that is replaced by one later, so the text is not given a character a reader sees.
	 *
	 * @since 5.3.0
	 *
	 * @param string $text Plain text.
	 * @param string $mark What to insert.
	 *
	 * @return string
	 */
	public function allow_breaks( string $text, string $mark ): string {
		$allowed = preg_replace( self::GAP, '$0' . addcslashes( $mark, '\\$' ), $text );

		return is_string( $allowed ) ? $allowed : $text;
	}
}
