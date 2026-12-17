<?php
/**
 * Certificate token value formatter.
 *
 * @since 5.3.0
 *
 * @package LearnDash\Core
 */

namespace LearnDash\Core\Modules\Certificates\V3\Tokens;

use LearnDash\Core\Modules\Certificates\V3\Tokens\DTO\Field;
use LearnDash\Core\Utilities\Cast;

/**
 * Turns a token's raw value into the text a certificate shows, by the token's format, in the site's date format and
 * the language active when it runs. It reads nothing but the value and the site's formatting settings.
 *
 * @since 5.3.0
 */
final class Formatter {
	/**
	 * Returns the text for a token's raw value.
	 *
	 * Text where another kind of value is expected is returned as text, which keeps values stored as text before
	 * their format existed readable. Any other value of the wrong kind is empty text.
	 *
	 * The result is untrusted plain text with its HTML entities decoded. The certificate PDF needs no further escaping,
	 * because its text painter escapes the text it prints. Any other code must escape the result where it outputs it as HTML.
	 *
	 * @since 5.3.0
	 *
	 * @param Field $field The token.
	 * @param mixed $value Raw value of the token's format.
	 *
	 * @return string
	 */
	public function format( Field $field, $value ): string {
		$format = $field->format;

		if ( $format->equals( Format::TEXT() ) ) {
			return is_string( $value ) || is_int( $value ) || is_float( $value )
				? $this->text( Cast::to_string( $value ) )
				: '';
		}

		if ( is_string( $value ) ) {
			return $this->text( $value );
		}

		if ( $format->equals( Format::DATE() ) ) {
			return $this->date( $value );
		}

		if ( $format->equals( Format::DURATION() ) ) {
			return $this->duration( $value );
		}

		if ( $format->equals( Format::PERCENTAGE() ) ) {
			return $this->percentage( $value );
		}

		if ( $format->equals( Format::OUT_OF() ) ) {
			return $this->out_of( $value );
		}

		if ( $format->equals( Format::GRADE() ) ) {
			return $this->grade( $value );
		}

		return '';
	}

	/**
	 * Returns text with its HTML entities decoded.
	 *
	 * WordPress can store post titles, user names and the site name with their special characters encoded as HTML
	 * entities. Decoding here covers every value, including the site name, which is read when rendering and is not stored
	 * in the credential.
	 *
	 * @since 5.3.0
	 *
	 * @param string $text Text.
	 *
	 * @return string
	 */
	private function text( string $text ): string {
		return html_entity_decode( $text, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
	}

	/**
	 * Returns a Unix timestamp in the site's date format.
	 *
	 * @since 5.3.0
	 *
	 * @param mixed $value Unix timestamp.
	 *
	 * @return string
	 */
	private function date( $value ): string {
		if (
			! is_int( $value )
			&& ! is_float( $value )
		) {
			return '';
		}

		$date_format = get_option( 'date_format' );

		return Cast::to_string(
			wp_date( is_string( $date_format ) ? $date_format : 'F j, Y', (int) $value )
		);
	}

	/**
	 * Returns a number of seconds as days, hours, minutes and seconds, leaving out each unit that is zero.
	 *
	 * @since 5.3.0
	 *
	 * @param mixed $value Number of seconds.
	 *
	 * @return string
	 */
	private function duration( $value ): string {
		if (
			! is_int( $value )
			&& ! is_float( $value )
		) {
			return '';
		}

		return learndash_seconds_to_time( (int) round( $value ) );
	}

	/**
	 * Returns a number followed by a percent sign.
	 *
	 * @since 5.3.0
	 *
	 * @param mixed $value Percentage, such as `92.5`.
	 *
	 * @return string
	 */
	private function percentage( $value ): string {
		if (
			! is_int( $value )
			&& ! is_float( $value )
		) {
			return '';
		}

		return sprintf(
			// translators: %s: Percentage number.
			__( '%s%%', 'learndash' ),
			$this->number( $value )
		);
	}

	/**
	 * Returns a count and a total, such as `45 of 50`.
	 *
	 * @since 5.3.0
	 *
	 * @param mixed $value Array holding the count as `earned` and the total as `total`.
	 *
	 * @return string
	 */
	private function out_of( $value ): string {
		if (
			! is_array( $value )
			|| ! isset( $value['earned'], $value['total'] )
			|| ! is_numeric( $value['earned'] )
			|| ! is_numeric( $value['total'] )
		) {
			return '';
		}

		return sprintf(
			// translators: %1$s: Count, such as points earned. %2$s: Total.
			__( '%1$s of %2$s', 'learndash' ),
			$this->number( (float) $value['earned'] ),
			$this->number( (float) $value['total'] )
		);
	}

	/**
	 * Returns Pass or Fail.
	 *
	 * @since 5.3.0
	 *
	 * @param mixed $value True for a passing grade.
	 *
	 * @return string
	 */
	private function grade( $value ): string {
		if ( ! is_bool( $value ) ) {
			return '';
		}

		return $value
			? __( 'Pass', 'learndash' )
			: __( 'Fail', 'learndash' );
	}

	/**
	 * Returns a number in the site's number format, with at most two decimal places and no trailing zeros.
	 *
	 * @since 5.3.0
	 *
	 * @param int|float $number The number.
	 *
	 * @return string
	 */
	private function number( $number ): string {
		$rounded = round( (float) $number, 2 );

		if ( round( $rounded ) === $rounded ) {
			$decimals = 0;
		} elseif ( round( $rounded, 1 ) === $rounded ) {
			$decimals = 1;
		} else {
			$decimals = 2;
		}

		return number_format_i18n( $rounded, $decimals );
	}
}
