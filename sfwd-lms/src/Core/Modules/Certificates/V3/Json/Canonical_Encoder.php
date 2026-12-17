<?php
/**
 * Canonical JSON encoder.
 *
 * @since 5.3.0
 *
 * @package LearnDash\Core
 */

namespace LearnDash\Core\Modules\Certificates\V3\Json;

/**
 * Encodes data as JSON whose bytes do not depend on key order.
 *
 * @since 5.3.0
 */
final class Canonical_Encoder {
	/**
	 * Flags passed to `wp_json_encode()`.
	 *
	 * @since 5.3.0
	 *
	 * @var int
	 */
	private const FLAGS = JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE;

	/**
	 * JSON encoder.
	 *
	 * @since 5.3.0
	 *
	 * @var Encoder
	 */
	private Encoder $encoder;

	/**
	 * Constructor.
	 *
	 * @since 5.3.0
	 *
	 * @param Encoder $encoder JSON encoder.
	 */
	public function __construct( Encoder $encoder ) {
		$this->encoder = $encoder;
	}

	/**
	 * Encodes data with the keys of every array that is not a list sorted, at every depth.
	 *
	 * @since 5.3.0
	 *
	 * @param array<mixed> $data Data to encode.
	 *
	 * @throws Encoding_Exception If the data cannot be encoded.
	 *
	 * @return string
	 */
	public function encode( array $data ): string {
		return $this->encoder->encode( $this->sort( $data ), self::FLAGS );
	}

	/**
	 * Sorts the keys of every array that is not a list, at every depth.
	 *
	 * @since 5.3.0
	 *
	 * @param array<mixed> $data Data to sort.
	 *
	 * @return array<mixed>
	 */
	private function sort( array $data ): array {
		// A list keeps its order: sorting its keys as strings would put 10 before 2.
		if ( array_values( $data ) !== $data ) {
			// PHP 7.4 and 8 order numeric and other keys differently unless they are compared as strings.
			ksort( $data, SORT_STRING );
		}

		foreach ( $data as $key => $value ) {
			if ( is_array( $value ) ) {
				$data[ $key ] = $this->sort( $value );
			}
		}

		return $data;
	}
}
