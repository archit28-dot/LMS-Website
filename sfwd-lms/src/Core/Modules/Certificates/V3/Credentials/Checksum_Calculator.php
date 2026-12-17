<?php
/**
 * Credential checksum calculator.
 *
 * @since 5.3.0
 *
 * @package LearnDash\Core
 */

namespace LearnDash\Core\Modules\Certificates\V3\Credentials;

use LearnDash\Core\Modules\Certificates\V3\Json\Canonical_Encoder;
use LearnDash\Core\Modules\Certificates\V3\Json\Encoding_Exception;
use LearnDash\Core\Modules\Certificates\V3\Snapshots\Repository as Snapshots;
use LearnDash\Core\Modules\Certificates\V3\Snapshots\Snapshot_Exception;
use LearnDash\Core\Utilities\Cast;

/**
 * Computes the SHA-256 of the signed columns of a credential row, serialized as canonical JSON.
 *
 * It takes the row as the table stores it, so the row written and the row read back give the same checksum.
 *
 * @since 5.3.0
 */
final class Checksum_Calculator {
	/**
	 * Columns the checksum covers. Sign a new column when altering it could make an invalid credential look valid.
	 *
	 * `snapshot_id` is not here. `calculate()` signs the hash of the snapshot's stored bytes instead.
	 *
	 * @since 5.3.0
	 *
	 * @var string[]
	 */
	private const SIGNED_COLUMNS = [
		'uuid',
		'user_id',
		'entity_type',
		'entity_id',
		'attempt',
		'issued_at',
		'tokens',
		'engine',
		'site_url',
	];

	/**
	 * Canonical JSON encoder.
	 *
	 * @since 5.3.0
	 *
	 * @var Canonical_Encoder
	 */
	private Canonical_Encoder $canonical_encoder;

	/**
	 * Snapshot repository.
	 *
	 * @since 5.3.0
	 *
	 * @var Snapshots
	 */
	private Snapshots $snapshots;

	/**
	 * Constructor.
	 *
	 * @since 5.3.0
	 *
	 * @param Canonical_Encoder $canonical_encoder Canonical JSON encoder.
	 * @param Snapshots         $snapshots         Snapshot repository.
	 */
	public function __construct( Canonical_Encoder $canonical_encoder, Snapshots $snapshots ) {
		$this->canonical_encoder = $canonical_encoder;
		$this->snapshots         = $snapshots;
	}

	/**
	 * Returns the checksum of a credential row, as lowercase hex.
	 *
	 * @since 5.3.0
	 *
	 * @param array<string, mixed> $row Credential row, with the signed columns and `snapshot_id`. A column the checksum does not cover is ignored.
	 *
	 * @throws Credential_Exception If the row lacks a signed column or `snapshot_id`, or its signed columns cannot be encoded. A `Credential_Unavailable_Exception` if its snapshot does not exist or cannot be read.
	 *
	 * @return string
	 */
	public function calculate( array $row ): string {
		$payload = array_intersect_key( $row, array_flip( self::SIGNED_COLUMNS ) );

		if (
			count( $payload ) !== count( self::SIGNED_COLUMNS )
			|| ! isset( $row['snapshot_id'] )
		) {
			throw new Credential_Exception( 'The credential checksum could not be computed.' );
		}

		// The database returns IDs as strings.
		$payload['user_id']       = Cast::to_int( $payload['user_id'] );
		$payload['entity_id']     = Cast::to_int( $payload['entity_id'] );
		$payload['attempt']       = Cast::to_int( $payload['attempt'] );
		$payload['snapshot_hash'] = hash( 'sha256', $this->snapshot_bytes( Cast::to_int( $row['snapshot_id'] ) ) );

		try {
			return hash( 'sha256', $this->canonical_encoder->encode( $payload ) );
		} catch ( Encoding_Exception $e ) {
			// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- The previous exception is not output.
			throw new Credential_Exception( 'The credential checksum could not be computed.', 0, $e );
		}
	}

	/**
	 * Returns the stored bytes of a snapshot.
	 *
	 * Returns the bytes as stored, since `Store::get()` upgrades the document to the current schema version on read.
	 *
	 * @since 5.3.0
	 *
	 * @param int $id Snapshot ID.
	 *
	 * @throws Credential_Unavailable_Exception If the snapshot does not exist or cannot be read.
	 *
	 * @return string
	 */
	private function snapshot_bytes( int $id ): string {
		try {
			$bytes = $this->snapshots->find( $id );
		} catch ( Snapshot_Exception $e ) {
			// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- The previous exception is not output.
			throw new Credential_Unavailable_Exception( 'The credential checksum could not be computed.', 0, $e );
		}

		if ( null === $bytes ) {
			throw new Credential_Unavailable_Exception( 'The credential checksum could not be computed.' );
		}

		return $bytes;
	}
}
