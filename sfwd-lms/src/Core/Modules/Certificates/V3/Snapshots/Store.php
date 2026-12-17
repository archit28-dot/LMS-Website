<?php
/**
 * Certificate template snapshot store.
 *
 * @since 5.3.0
 *
 * @package LearnDash\Core
 */

namespace LearnDash\Core\Modules\Certificates\V3\Snapshots;

use LearnDash\Core\Modules\Certificates\V3\Assets\Asset_Exception;
use LearnDash\Core\Modules\Certificates\V3\Assets\Asset_Type;
use LearnDash\Core\Modules\Certificates\V3\Assets\Owner_Type;
use LearnDash\Core\Modules\Certificates\V3\Assets\Repository as Asset_Repository;
use LearnDash\Core\Modules\Certificates\V3\Snapshots\DTO\Snapshot;
use LearnDash\Core\Modules\Certificates\V3\Template\Attachments;
use LearnDash\Core\Modules\Certificates\V3\Template\DTO\Document;
use LearnDash\Core\Modules\Certificates\V3\Template\Fonts;
use LearnDash\Core\Modules\Certificates\V3\Template\Migrations\Migrator;
use LearnDash\Core\Modules\Certificates\V3\Template\Migrations\Unsupported_Version_Exception;

/**
 * Stores a template document at issue and reads it back in the current shape.
 *
 * @since 5.3.0
 */
final class Store {
	/**
	 * Snapshot codec.
	 *
	 * @since 5.3.0
	 *
	 * @var Codec
	 */
	private Codec $codec;

	/**
	 * Snapshot repository.
	 *
	 * @since 5.3.0
	 *
	 * @var Repository
	 */
	private Repository $repository;

	/**
	 * Template document migrator.
	 *
	 * @since 5.3.0
	 *
	 * @var Migrator
	 */
	private Migrator $migrator;

	/**
	 * Reads the attachments a document names.
	 *
	 * @since 5.3.0
	 *
	 * @var Attachments
	 */
	private Attachments $attachments;

	/**
	 * Reads the font families a document names.
	 *
	 * @since 5.3.0
	 *
	 * @var Fonts
	 */
	private Fonts $fonts;

	/**
	 * Certificate asset repository.
	 *
	 * @since 5.3.0
	 *
	 * @var Asset_Repository
	 */
	private Asset_Repository $assets;

	/**
	 * Constructor.
	 *
	 * @since 5.3.0
	 *
	 * @param Codec            $codec       Snapshot codec.
	 * @param Repository       $repository  Snapshot repository.
	 * @param Migrator         $migrator    Template document migrator.
	 * @param Attachments      $attachments Reads the attachments a document names.
	 * @param Fonts            $fonts       Reads the font families a document names.
	 * @param Asset_Repository $assets      Certificate asset repository.
	 */
	public function __construct( Codec $codec, Repository $repository, Migrator $migrator, Attachments $attachments, Fonts $fonts, Asset_Repository $assets ) {
		$this->codec       = $codec;
		$this->repository  = $repository;
		$this->migrator    = $migrator;
		$this->attachments = $attachments;
		$this->fonts       = $fonts;
		$this->assets      = $assets;
	}

	/**
	 * Stores a snapshot of a document once per content hash, records the attachments and font families it names, and
	 * returns the ID of the row that holds it.
	 *
	 * The attachments and font families are recorded on every call, including when the row already existed, so a snapshot
	 * whose earlier record failed, or that another request inserted first, still ends up with a complete record.
	 *
	 * @since 5.3.0
	 *
	 * @param Document $document Template document as read at issue.
	 *
	 * @throws Snapshot_Exception If the snapshot cannot be encoded or stored, or its attachments or font families cannot
	 *                            be recorded.
	 *
	 * @return int
	 */
	public function store( Document $document ): int {
		$bytes = $this->codec->encode( $document );
		$id    = $this->repository->save( hash( 'sha256', $bytes ), $bytes );

		try {
			$this->assets->replace( Owner_Type::SNAPSHOT(), $id, Asset_Type::ATTACHMENT(), $this->attachments->named_by( $document ) );
		} catch ( Asset_Exception $e ) {
			// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- The previous exception is not output.
			throw new Snapshot_Exception( 'The attachments of the certificate template snapshot could not be recorded.', 0, $e );
		}

		try {
			$this->assets->replace( Owner_Type::SNAPSHOT(), $id, Asset_Type::FONT(), $this->fonts->named_by( $document ) );
		} catch ( Asset_Exception $e ) {
			// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- The previous exception is not output.
			throw new Snapshot_Exception( 'The font families of the certificate template snapshot could not be recorded.', 0, $e );
		}

		return $id;
	}

	/**
	 * Reads a snapshot by ID, with its document in the current shape.
	 *
	 * @since 5.3.0
	 *
	 * @param int $id Snapshot ID.
	 *
	 * @throws Snapshot_Exception If there is no such snapshot, or it cannot be read.
	 *
	 * @return Snapshot
	 */
	public function get( int $id ): Snapshot {
		$bytes = $id > 0 ? $this->repository->find( $id ) : null;

		if ( null === $bytes ) {
			throw new Snapshot_Exception( 'No certificate template snapshot is stored under this ID.' );
		}

		try {
			$document = $this->migrator->migrate( $this->codec->decode( $bytes ) );
		} catch ( Unsupported_Version_Exception $e ) {
			// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- The previous exception is not output.
			throw new Snapshot_Exception( 'The certificate template snapshot holds a document newer than this version reads.', 0, $e );
		}

		return new Snapshot(
			[
				'id'       => $id,
				'document' => $document,
			]
		);
	}
}
