<?php
/**
 * Certificate template snapshot repository.
 *
 * @since 5.3.0
 *
 * @package LearnDash\Core
 */

namespace LearnDash\Core\Modules\Certificates\V3\Snapshots;

use LearnDash\Core\Modules\Certificates\V3\Assets\Asset_Exception;
use LearnDash\Core\Modules\Certificates\V3\Assets\Owner_Type;
use LearnDash\Core\Modules\Certificates\V3\Assets\Repository as Asset_Repository;
use LearnDash\Core\Modules\Certificates\V3\Credentials\Table as Credentials_Table;
use LearnDash\Core\Utilities\Cast;
use StellarWP\Learndash\StellarWP\DB\Database\Exceptions\DatabaseQueryException;
use StellarWP\Learndash\StellarWP\DB\DB;

/**
 * Reads and writes snapshot rows.
 *
 * @since 5.3.0
 */
final class Repository {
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
	 * @param Asset_Repository $assets Certificate asset repository.
	 */
	public function __construct( Asset_Repository $assets ) {
		$this->assets = $assets;
	}

	/**
	 * Saves the bytes once per hash and returns the ID of the row that holds them.
	 *
	 * A row another request inserted first under the same hash is reused.
	 *
	 * @since 5.3.0
	 *
	 * @param string $hash  Content hash of the bytes, lowercase hex.
	 * @param string $bytes Stored bytes.
	 *
	 * @throws Snapshot_Exception If the row cannot be saved or read back.
	 *
	 * @return int
	 */
	public function save( string $hash, string $bytes ): int {
		try {
			DB::query(
				Cast::to_string(
					DB::prepare(
						'INSERT IGNORE INTO %i (hash, snapshot, created_at) VALUES (%s, %s, %s)',
						Table::table_name(),
						$hash,
						$bytes,
						gmdate( 'Y-m-d H:i:s' )
					)
				)
			);

			// INSERT IGNORE turns errors other than the duplicate key into warnings, so the row is looked up again.
			$id = Cast::to_int(
				DB::get_var(
					Cast::to_string(
						DB::prepare(
							'SELECT id FROM %i WHERE hash = %s',
							Table::table_name(),
							$hash
						)
					)
				)
			);
		} catch ( DatabaseQueryException $e ) {
			// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- The previous exception is not output.
			throw new Snapshot_Exception( 'The certificate template snapshot could not be stored.', 0, $e );
		}

		if ( $id < 1 ) {
			throw new Snapshot_Exception( 'The certificate template snapshot could not be stored.' );
		}

		return $id;
	}

	/**
	 * Deletes the rows with these IDs that no credential references, in one statement, and then the record of the
	 * attachments each of those IDs named, for each one whose row is gone. The attachments themselves are not touched.
	 *
	 * The snapshots go first. If deleting their record fails, the rows left behind are not counted as usage, because
	 * usage counts credentials, and deleting the same IDs again removes them.
	 *
	 * @since 5.3.0
	 *
	 * @param int[] $ids Row IDs.
	 *
	 * @throws Snapshot_Exception If the rows or their assets cannot be deleted.
	 *
	 * @return void
	 */
	public function delete_unreferenced( array $ids ): void {
		$ids = array_values( array_filter( array_map( 'intval', $ids ), static fn( int $id ): bool => $id > 0 ) );

		if ( [] === $ids ) {
			return;
		}

		try {
			DB::query(
				Cast::to_string(
					DB::prepare(
						'DELETE FROM %i WHERE id IN (' . implode( ', ', array_fill( 0, count( $ids ), '%d' ) ) . ') AND NOT EXISTS ( SELECT 1 FROM %i WHERE %i.snapshot_id = %i.id )',
						...array_merge(
							[ Table::table_name() ],
							$ids,
							[ Credentials_Table::table_name(), Credentials_Table::table_name(), Table::table_name() ]
						)
					)
				)
			);

			// A credential still references these, so they and their assets stay.
			$kept = array_map(
				[ Cast::class, 'to_int' ],
				DB::get_col(
					Cast::to_string(
						DB::prepare(
							'SELECT id FROM %i WHERE id IN (' . implode( ', ', array_fill( 0, count( $ids ), '%d' ) ) . ')',
							Table::table_name(),
							...$ids
						)
					)
				)
			);
		} catch ( DatabaseQueryException $e ) {
			// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- The previous exception is not output.
			throw new Snapshot_Exception( 'The certificate template snapshots could not be deleted.', 0, $e );
		}

		try {
			$this->assets->delete_owners( Owner_Type::SNAPSHOT(), array_diff( $ids, $kept ) );
		} catch ( Asset_Exception $e ) {
			// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- The previous exception is not output.
			throw new Snapshot_Exception( 'The record of the attachments the deleted certificate template snapshots named could not be deleted.', 0, $e );
		}
	}

	/**
	 * Returns the stored bytes of a row, or null when there is no row with that ID.
	 *
	 * @since 5.3.0
	 *
	 * @param int $id Row ID.
	 *
	 * @throws Snapshot_Exception If the row cannot be read.
	 *
	 * @return string|null
	 */
	public function find( int $id ): ?string {
		try {
			$bytes = DB::get_var(
				Cast::to_string(
					DB::prepare(
						'SELECT snapshot FROM %i WHERE id = %d',
						Table::table_name(),
						$id
					)
				)
			);
		} catch ( DatabaseQueryException $e ) {
			// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- The previous exception is not output.
			throw new Snapshot_Exception( 'The certificate template snapshot could not be read.', 0, $e );
		}

		return is_string( $bytes ) ? $bytes : null;
	}
}
