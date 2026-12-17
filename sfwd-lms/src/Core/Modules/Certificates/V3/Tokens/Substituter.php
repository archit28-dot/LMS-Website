<?php
/**
 * Certificate token substituter.
 *
 * @since 5.3.0
 *
 * @package LearnDash\Core
 */

namespace LearnDash\Core\Modules\Certificates\V3\Tokens;

/**
 * Fills in the tokens in a certificate's text with their values.
 *
 * @since 5.3.0
 */
final class Substituter {
	/**
	 * Returns text with each token that has a value replaced by it. A token with an empty value becomes empty text, and
	 * a token with no value is left as typed.
	 *
	 * @since 5.3.0
	 *
	 * @param string               $text   Text holding tokens.
	 * @param array<string,string> $values Token values, keyed by token without its braces.
	 *
	 * @return string
	 */
	public function replace( string $text, array $values ): string {
		$replaced = preg_replace_callback(
			Token::pattern(),
			static function ( array $matches ) use ( $values ): string {
				return $values[ $matches[1] ] ?? $matches[0];
			},
			$text
		);

		return $replaced ?? $text;
	}
}
