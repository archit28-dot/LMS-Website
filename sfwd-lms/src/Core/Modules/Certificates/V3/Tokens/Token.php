<?php
/**
 * Certificate token pattern.
 *
 * @since 5.3.0
 *
 * @package LearnDash\Core
 */

namespace LearnDash\Core\Modules\Certificates\V3\Tokens;

/**
 * The pattern of a token, `{group.name}`, for every class that reads tokens. The editor matches tokens with the same
 * pattern.
 *
 * @since 5.3.0
 */
final class Token {
	/**
	 * A token without its braces: lowercase letters and underscores, a dot, then lowercase letters and underscores.
	 *
	 * @since 5.3.0
	 *
	 * @var string
	 */
	private const KEY = '[a-z_]+\.[a-z_]+';

	/**
	 * Returns whether text is a whole token without its braces.
	 *
	 * @since 5.3.0
	 *
	 * @param string $key Text to check.
	 *
	 * @return bool
	 */
	public static function is_key( string $key ): bool {
		return 1 === preg_match( '/^' . self::KEY . '$/D', $key );
	}

	/**
	 * Returns the expression that matches a token in text, capturing it without its braces.
	 *
	 * @since 5.3.0
	 *
	 * @return string
	 */
	public static function pattern(): string {
		return '/\{(' . self::KEY . ')\}/';
	}
}
