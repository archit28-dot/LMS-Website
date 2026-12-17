<?php
/**
 * Reads a stored certificate template document at any supported version into a document at the current one.
 *
 * @since 5.3.0
 *
 * @package LearnDash\Core
 */

namespace LearnDash\Core\Modules\Certificates\V3\Template\Migrations;

use InvalidArgumentException;
use LearnDash\Core\Modules\Certificates\V3\Template\DTO\Document;
use LearnDash\Core\Modules\Certificates\V3\Template\Migrations\Contracts\Migration;

/**
 * Reads a stored certificate template document at any supported version into a document at the current one.
 *
 * @since 5.3.0
 */
final class Migrator {
	/**
	 * Migrations keyed by the version they produce.
	 *
	 * @since 5.3.0
	 *
	 * @var array<int,Migration>
	 */
	private array $migrations = [];

	/**
	 * Constructor.
	 *
	 * @since 5.3.0
	 *
	 * @param Migration ...$migrations One migration per version after 1, see `Migration`.
	 *
	 * @throws InvalidArgumentException When two migrations produce the same version.
	 */
	public function __construct( Migration ...$migrations ) {
		foreach ( $migrations as $migration ) {
			$version = $migration->version();

			if ( isset( $this->migrations[ $version ] ) ) {
				throw new InvalidArgumentException( sprintf( 'Two migrations produce version %d.', $version ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Developer error, integer only.
			}

			$this->migrations[ $version ] = $migration;
		}
	}

	/**
	 * Migrates a stored document to the current version and builds the document.
	 *
	 * @since 5.3.0
	 *
	 * @param array<string|int,mixed> $stored Raw document as stored.
	 *
	 * @throws Unsupported_Version_Exception When `version` is missing, not a non-negative integer, newer than the current
	 *                                       one, or a version on the way to the current one has no migration.
	 *
	 * @return Document Document at the current version.
	 */
	public function migrate( array $stored ): Document {
		$version  = $this->stored_version( $stored );
		$document = $this->normalize( $stored, $version );
		$latest   = Document::version();

		for ( $target = $version + 1; $target <= $latest; $target++ ) {
			$document = $this->migrate_to( $document, $target, $version );
		}

		return Document::create( $document );
	}

	/**
	 * Returns the stored version, refusing one the plugin cannot read.
	 *
	 * @since 5.3.0
	 *
	 * @param array<string|int,mixed> $stored Raw document as stored.
	 *
	 * @throws Unsupported_Version_Exception When `version` is missing, not a non-negative integer or newer than the
	 *                                       current one.
	 *
	 * @return int
	 */
	private function stored_version( array $stored ): int {
		$version = $stored['version'] ?? null;

		if (
			! is_int( $version )
			|| $version < 0
			|| $version > Document::version()
		) {
			throw new Unsupported_Version_Exception( $version, Document::version() ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- The exception escapes the message it builds.
		}

		return $version;
	}

	/**
	 * Coerces the stored document into the shape every migration can rely on.
	 *
	 * @since 5.3.0
	 *
	 * @param array<string|int,mixed> $stored  Raw document as stored.
	 * @param int                     $version Stored version.
	 *
	 * @return array{version:int,page:array<string|int,mixed>,elements:list<array<string|int,mixed>>}
	 */
	private function normalize( array $stored, int $version ): array {
		$page     = $stored['page'] ?? [];
		$elements = (array) ( $stored['elements'] ?? [] );

		return [
			'version'  => $version,
			'page'     => is_array( $page ) ? $page : [],
			'elements' => array_values( array_filter( $elements, 'is_array' ) ),
		];
	}

	/**
	 * Runs the migration that produces one version.
	 *
	 * @since 5.3.0
	 *
	 * @param array{version:int,page:array<string|int,mixed>,elements:list<array<string|int,mixed>>} $document Raw document at the previous version.
	 * @param int                                                                                    $target   Version to migrate to.
	 * @param int                                                                                    $stored   Version the document was stored at, for the error.
	 *
	 * @throws Unsupported_Version_Exception When the target version has no migration.
	 *
	 * @return array{version:int,page:array<string|int,mixed>,elements:list<array<string|int,mixed>>} Raw document at the target version.
	 */
	private function migrate_to( array $document, int $target, int $stored ): array {
		// Every version bump ships a migration, so a missing one means this version cannot be read correctly.
		if ( ! isset( $this->migrations[ $target ] ) ) {
			throw new Unsupported_Version_Exception( $stored, Document::version() ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- The exception escapes the message it builds.
		}

		$document            = $this->migrations[ $target ]->migrate( $document );
		$document['version'] = $target;

		return $document;
	}
}
