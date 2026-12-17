<?php
/**
 * WhoDat server URL resolver.
 *
 * @since 5.3.1
 *
 * @package LearnDash\Core
 */

namespace LearnDash\Core\Modules\Payments\Gateways;

/**
 * WhoDat server URL resolver.
 *
 * @since 5.3.1
 */
class Whodat_Server {
	/**
	 * The production WhoDat server URL.
	 *
	 * @since 5.3.1
	 *
	 * @var string
	 */
	private const DEFAULT_URL = 'https://whodat.stellarwp.com/';

	/**
	 * Returns the WhoDat server URL, with a trailing slash.
	 *
	 * Sites can point the payment gateways at a different WhoDat server, such as a staging one,
	 * by defining the LEARNDASH_WHODAT_SERVER_URL constant.
	 *
	 * @since 5.3.1
	 *
	 * @return string
	 */
	public static function get_url(): string {
		$url = defined( 'LEARNDASH_WHODAT_SERVER_URL' )
			? LEARNDASH_WHODAT_SERVER_URL
			: '';

		$url = is_string( $url ) ? trim( $url ) : '';

		if ( '' === $url ) {
			$url = self::DEFAULT_URL;
		}

		return trailingslashit( $url );
	}
}
