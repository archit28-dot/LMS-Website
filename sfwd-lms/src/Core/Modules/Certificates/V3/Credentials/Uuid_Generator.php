<?php
/**
 * Credential UUID generator.
 *
 * @since 5.3.0
 *
 * @package LearnDash\Core
 */

namespace LearnDash\Core\Modules\Certificates\V3\Credentials;

use Exception;

/**
 * Generates the public identifier of a credential.
 *
 * @since 5.3.0
 */
final class Uuid_Generator {
	/**
	 * Returns a lowercase version 4 UUID from a cryptographically secure source.
	 *
	 * `wp_generate_uuid4()` draws from `mt_rand()` before WordPress 7.0.
	 *
	 * @since 5.3.0
	 *
	 * @throws Exception If no secure source of randomness is available.
	 *
	 * @return string
	 */
	public function generate(): string {
		$bytes = random_bytes( 16 );

		// Version 4, and the RFC 4122 variant.
		$bytes[6] = chr( ( ord( $bytes[6] ) & 0x0f ) | 0x40 );
		$bytes[8] = chr( ( ord( $bytes[8] ) & 0x3f ) | 0x80 );

		return vsprintf( '%s%s-%s-%s-%s-%s%s%s', str_split( bin2hex( $bytes ), 4 ) );
	}
}
