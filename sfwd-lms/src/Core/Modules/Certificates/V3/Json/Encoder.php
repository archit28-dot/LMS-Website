<?php
/**
 * JSON encoder.
 *
 * @since 5.3.0
 *
 * @package LearnDash\Core
 */

namespace LearnDash\Core\Modules\Certificates\V3\Json;

/**
 * Encodes data as JSON, and throws the same exception on every failure.
 *
 * @since 5.3.0
 */
final class Encoder {
	/**
	 * Encodes data as JSON with the given flags.
	 *
	 * @since 5.3.0
	 *
	 * @param array<mixed> $data  Data to encode.
	 * @param int          $flags Flags passed to `wp_json_encode()`.
	 *
	 * @throws Encoding_Exception If the data cannot be encoded.
	 *
	 * @return string
	 */
	public function encode( array $data, int $flags ): string {
		$json = wp_json_encode( $data, $flags );

		if ( false === $json ) {
			throw new Encoding_Exception( 'The data could not be encoded as JSON.' );
		}

		return $json;
	}
}
