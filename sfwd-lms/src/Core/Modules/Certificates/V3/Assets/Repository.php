<?php
/**
 * Certificate asset repository.
 *
 * @since 5.3.0
 *
 * @package LearnDash\Core
 */

namespace LearnDash\Core\Modules\Certificates\V3\Assets;

use LearnDash\Core\Modules\Certificates\V3\Credentials\Table as Credentials_Table;
use LearnDash\Core\Utilities\Cast;
use StellarWP\Learndash\StellarWP\DB\Database\Exceptions\DatabaseQueryException;
use StellarWP\Learndash\StellarWP\DB\DB;
use WP_Upgrader;

/**
 * Reads and writes the rows that record which assets each owner uses.
 *
 * @since 5.3.0
 */
final class Repository {
	/**
	 * Seconds after which a template owner's lock is taken over, in case the request holding it died.
	 *
	 * @since 5.3.0
	 *
	 * @var int
	 */
	private const LOCK_TTL = 10;

	/**
	 * Times `replace()` tries to take a template owner's lock before it gives up.
	 *
	 * @since 5.3.0
	 *
	 * @var int
	 */
	private const LOCK_ATTEMPTS = 10;

	/**
	 * Microseconds between two tries to take a template owner's lock.
	 *
	 * @since 5.3.0
	 *
	 * @var int
	 */
	private const LOCK_WAIT = 100000;

	/**
	 * Replaces the assets of one type that an owner uses.
	 *
	 * One row is inserted per distinct key, and then the owner's rows of that asset type for any other key are deleted.
	 * Rows of other owners and of other asset types are left alone. With no keys, the owner is left with no rows of that
	 * type.
	 *
	 * The insert runs first, so a statement that fails never leaves the owner with fewer rows than both its old keys and
	 * its new ones: a failed insert keeps the old rows, and a failed delete keeps the old rows beside the new ones. A
	 * transaction is not used, because one started here would commit a transaction the caller already has open.
	 *
	 * Two calls for the same template owner run one after the other under WP Core's upgrader lock, a row in the options
	 * table. Without it, two saves of one certificate could each delete the key the other inserted. Snapshot owners take
	 * no lock, because their keys come from a document that never changes. `replace_types()` writes several types of one
	 * owner under one lock.
	 *
	 * @since 5.3.0
	 *
	 * @param Owner_Type        $owner_type Owner type.
	 * @param int               $owner_id   Owner ID: a snapshot row's ID or a certificate post's ID.
	 * @param Asset_Type        $asset_type Asset type.
	 * @param array<int|string> $keys       Asset keys, such as attachment IDs.
	 *
	 * @throws Asset_Exception If a template owner's lock cannot be taken within a second, or the rows cannot be replaced.
	 *
	 * @return void
	 */
	public function replace( Owner_Type $owner_type, int $owner_id, Asset_Type $asset_type, array $keys ): void {
		$this->replace_types(
			$owner_type,
			$owner_id,
			[
				[
					'type' => $asset_type,
					'keys' => $keys,
				],
			]
		);
	}

	/**
	 * Replaces the keys of several asset types for one owner, each type as `replace()` replaces one.
	 *
	 * A template owner's types are all written under one lock, so two saves of one certificate cannot leave the rows of
	 * one type from one save beside the rows of another type from the other. A type that fails does not stop the types
	 * after it: every type that can be written is, and then the failure is thrown.
	 *
	 * @since 5.3.0
	 *
	 * @param Owner_Type                                                   $owner_type Owner type.
	 * @param int                                                          $owner_id   Owner ID: a snapshot row's ID or a
	 *                                                                                 certificate post's ID.
	 * @param array<int, array{type: Asset_Type, keys: array<int|string>}> $assets     Each asset type with its keys.
	 *
	 * @throws Asset_Exception If a template owner's lock cannot be taken within a second, or the rows of one or more types
	 *                         cannot be replaced. The rows of the other types are written.
	 *
	 * @return void
	 */
	public function replace_types( Owner_Type $owner_type, int $owner_id, array $assets ): void {
		$lock = $owner_type->equals( Owner_Type::TEMPLATE() ) ? $this->lock_name( $owner_id ) : null;

		if (
			null !== $lock
			&& ! $this->acquire_lock( $lock )
		) {
			throw new Asset_Exception( 'The record of the certificate assets is being written by another request.' );
		}

		$failed   = [];
		$previous = null;

		try {
			foreach ( $assets as $asset ) {
				try {
					$this->write_keys( $owner_type, $owner_id, $asset['type'], $asset['keys'] );
				} catch ( DatabaseQueryException $e ) {
					$failed[] = $asset['type']->getValue();
					$previous = $previous ?? $e;
				}
			}
		} finally {
			if ( null !== $lock ) {
				WP_Upgrader::release_lock( $lock );
			}
		}

		if ( [] !== $failed ) {
			$message = sprintf( 'The record of the certificate assets could not be written for these asset types: %s.', implode( ', ', $failed ) );

			// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- The message and the previous exception are not output.
			throw new Asset_Exception( $message, 0, $previous );
		}
	}

	/**
	 * Writes an owner's keys of one asset type: inserts the new keys, then deletes the owner's rows of that type for
	 * any other key.
	 *
	 * @since 5.3.0
	 *
	 * @param Owner_Type        $owner_type Owner type.
	 * @param int               $owner_id   Owner ID.
	 * @param Asset_Type        $asset_type Asset type.
	 * @param array<int|string> $keys       Asset keys.
	 *
	 * @throws DatabaseQueryException If a statement fails.
	 *
	 * @return void
	 */
	private function write_keys( Owner_Type $owner_type, int $owner_id, Asset_Type $asset_type, array $keys ): void {
		$keys = array_values(
			array_unique(
				array_filter(
					array_map( 'strval', $keys ),
					static fn( string $key ): bool => $key !== ''
				)
			)
		);

		if ( [] !== $keys ) {
			$values = [];

			foreach ( $keys as $key ) {
				$values[] = $owner_type->getValue();
				$values[] = $owner_id;
				$values[] = $asset_type->getValue();
				$values[] = $key;
			}

			// IGNORE, so a row the owner already has, or another request inserted, is kept rather than failing this one.
			DB::query(
				Cast::to_string(
					DB::prepare(
						'INSERT IGNORE INTO %i (owner_type, owner_id, asset_type, asset_key) VALUES ' . implode( ', ', array_fill( 0, count( $keys ), '(%s, %d, %s, %s)' ) ),
						Table::table_name(),
						...$values
					)
				)
			);
		}

		$query = 'DELETE FROM %i WHERE owner_type = %s AND owner_id = %d AND asset_type = %s';
		$args  = [ Table::table_name(), $owner_type->getValue(), $owner_id, $asset_type->getValue() ];

		if ( [] !== $keys ) {
			$query .= ' AND asset_key NOT IN (' . implode( ', ', array_fill( 0, count( $keys ), '%s' ) ) . ')';
			$args   = array_merge( $args, $keys );
		}

		DB::query( Cast::to_string( DB::prepare( $query, ...$args ) ) );
	}

	/**
	 * Returns the certificates whose template is recorded as using these assets, one row per asset and certificate.
	 *
	 * @since 5.3.0
	 *
	 * @param Asset_Type $asset_type Asset type.
	 * @param string[]   $keys       Asset keys.
	 *
	 * @throws Asset_Exception If the rows cannot be read.
	 *
	 * @return array<int, array{asset_key: string, id: int, title: string, status: string}>
	 */
	public function templates_using( Asset_Type $asset_type, array $keys ): array {
		if ( [] === $keys ) {
			return [];
		}

		try {
			$rows = DB::get_results(
				Cast::to_string(
					DB::prepare(
						'SELECT a.asset_key, p.ID AS id, p.post_title AS title, p.post_status AS status FROM %i a INNER JOIN %i p ON p.ID = a.owner_id WHERE a.owner_type = %s AND a.asset_type = %s AND a.asset_key IN (' . implode( ', ', array_fill( 0, count( $keys ), '%s' ) ) . ') ORDER BY p.ID',
						Table::table_name(),
						DB::prefix( 'posts' ),
						Owner_Type::TEMPLATE()->getValue(),
						$asset_type->getValue(),
						...$keys
					)
				),
				ARRAY_A
			);
		} catch ( DatabaseQueryException $e ) {
			// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- The previous exception is not output.
			throw new Asset_Exception( 'The certificates that use the assets could not be read.', 0, $e );
		}

		return array_map(
			static fn( $row ): array => [
				'asset_key' => Cast::to_string( $row['asset_key'] ?? '' ),
				'id'        => Cast::to_int( $row['id'] ?? 0 ),
				'title'     => Cast::to_string( $row['title'] ?? '' ),
				'status'    => Cast::to_string( $row['status'] ?? '' ),
			],
			is_array( $rows ) ? array_values( array_filter( $rows, 'is_array' ) ) : []
		);
	}

	/**
	 * Returns how many credentials were issued on snapshots that use each of these assets.
	 *
	 * @since 5.3.0
	 *
	 * @param Asset_Type $asset_type Asset type.
	 * @param string[]   $keys       Asset keys.
	 *
	 * @throws Asset_Exception If the counts cannot be read.
	 *
	 * @return array<string, int> Counts by asset key. A key no credential uses is left out.
	 */
	public function credentials_using( Asset_Type $asset_type, array $keys ): array {
		if ( [] === $keys ) {
			return [];
		}

		try {
			$rows = DB::get_results(
				Cast::to_string(
					DB::prepare(
						'SELECT a.asset_key, COUNT(c.id) AS issued FROM %i a INNER JOIN %i c ON c.snapshot_id = a.owner_id WHERE a.owner_type = %s AND a.asset_type = %s AND a.asset_key IN (' . implode( ', ', array_fill( 0, count( $keys ), '%s' ) ) . ') GROUP BY a.asset_key',
						Table::table_name(),
						Credentials_Table::table_name(),
						Owner_Type::SNAPSHOT()->getValue(),
						$asset_type->getValue(),
						...$keys
					)
				),
				ARRAY_A
			);
		} catch ( DatabaseQueryException $e ) {
			// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- The previous exception is not output.
			throw new Asset_Exception( 'The credentials that use the assets could not be counted.', 0, $e );
		}

		$counts = [];

		foreach ( is_array( $rows ) ? $rows : [] as $row ) {
			if ( is_array( $row ) ) {
				$counts[ Cast::to_string( $row['asset_key'] ?? '' ) ] = Cast::to_int( $row['issued'] ?? 0 );
			}
		}

		return $counts;
	}

	/**
	 * Deletes every row of these owners, in one statement.
	 *
	 * @since 5.3.0
	 *
	 * @param Owner_Type $owner_type Owner type.
	 * @param int[]      $owner_ids  Owner IDs.
	 *
	 * @throws Asset_Exception If the rows cannot be deleted.
	 *
	 * @return void
	 */
	public function delete_owners( Owner_Type $owner_type, array $owner_ids ): void {
		$owner_ids = array_values( array_filter( array_map( 'intval', $owner_ids ), static fn( int $id ): bool => $id > 0 ) );

		if ( [] === $owner_ids ) {
			return;
		}

		try {
			DB::query(
				Cast::to_string(
					DB::prepare(
						'DELETE FROM %i WHERE owner_type = %s AND owner_id IN (' . implode( ', ', array_fill( 0, count( $owner_ids ), '%d' ) ) . ')',
						Table::table_name(),
						$owner_type->getValue(),
						...$owner_ids
					)
				)
			);
		} catch ( DatabaseQueryException $e ) {
			// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- The previous exception is not output.
			throw new Asset_Exception( 'The record of the certificate assets could not be deleted.', 0, $e );
		}
	}

	/**
	 * Takes a lock, trying again until it is free or the tries run out.
	 *
	 * `WP_Upgrader::create_lock()` does not wait for a lock another request holds, so this does.
	 *
	 * @since 5.3.0
	 *
	 * @param string $lock Lock name.
	 *
	 * @return bool Whether the lock was taken.
	 */
	private function acquire_lock( string $lock ): bool {
		if ( ! class_exists( 'WP_Upgrader' ) ) {
			require_once ABSPATH . 'wp-admin/includes/class-wp-upgrader.php';
		}

		for ( $attempt = 1; $attempt <= self::LOCK_ATTEMPTS; $attempt++ ) {
			if ( WP_Upgrader::create_lock( $lock, self::LOCK_TTL ) ) {
				return true;
			}

			if ( $attempt < self::LOCK_ATTEMPTS ) {
				usleep( self::LOCK_WAIT );
			}
		}

		return false;
	}

	/**
	 * Returns the name of the lock a certificate's template rows are written under.
	 *
	 * @since 5.3.0
	 *
	 * @param int $certificate_id Certificate post ID.
	 *
	 * @return string
	 */
	private function lock_name( int $certificate_id ): string {
		return 'learndash_certificate_assets_template_' . $certificate_id;
	}
}
