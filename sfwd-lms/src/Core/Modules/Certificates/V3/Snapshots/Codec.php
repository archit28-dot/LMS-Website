<?php
/**
 * Certificate template snapshot codec.
 *
 * @since 5.3.0
 *
 * @package LearnDash\Core
 */

namespace LearnDash\Core\Modules\Certificates\V3\Snapshots;

use LearnDash\Core\Modules\Certificates\V3\Json\Encoder;
use LearnDash\Core\Modules\Certificates\V3\Json\Encoding_Exception;
use LearnDash\Core\Modules\Certificates\V3\Template\DTO\Document;

/**
 * Turns a template document into the bytes a snapshot row stores, and back.
 *
 * @since 5.3.0
 */
final class Codec {
	/**
	 * Format version of the stored bytes, separate from the document's own version.
	 *
	 * @since 5.3.0
	 *
	 * @var int
	 */
	private const VERSION = 1;

	/**
	 * Flags passed to `wp_json_encode()`.
	 *
	 * @since 5.3.0
	 *
	 * @var int
	 */
	private const FLAGS = JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION;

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
	 * Encodes a document.
	 *
	 * The document keeps its canonical key order, so the same document always gives the same bytes.
	 *
	 * @since 5.3.0
	 *
	 * @param Document $document Template document.
	 *
	 * @throws Snapshot_Exception If the document cannot be encoded.
	 *
	 * @return string
	 */
	public function encode( Document $document ): string {
		try {
			return $this->encoder->encode(
				[
					'version'  => self::VERSION,
					'document' => $document->to_array(),
				],
				self::FLAGS
			);
		} catch ( Encoding_Exception $e ) {
			// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- The previous exception is not output.
			throw new Snapshot_Exception( 'The certificate template snapshot could not be encoded.', 0, $e );
		}
	}

	/**
	 * Decodes stored bytes into the document as it was stored, before any migration.
	 *
	 * @since 5.3.0
	 *
	 * @param string $bytes Stored bytes.
	 *
	 * @throws Snapshot_Exception If the bytes are not a snapshot, or the format is newer than this version understands.
	 *
	 * @return array<mixed>
	 */
	public function decode( string $bytes ): array {
		$data = json_decode( $bytes, true );

		if (
			! is_array( $data )
			|| ! is_int( $data['version'] ?? null )
			|| $data['version'] < 1
			|| ! is_array( $data['document'] ?? null )
		) {
			throw new Snapshot_Exception( 'The certificate template snapshot is malformed.' );
		}

		// Format 1 is the only one. A later format converts older rows here, before the document is read.
		if ( $data['version'] > self::VERSION ) {
			throw new Snapshot_Exception( 'The certificate template snapshot was stored by a newer version.' );
		}

		return $data['document'];
	}
}
