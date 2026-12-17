<?php
/**
 * Credential repository.
 *
 * @since 5.3.0
 *
 * @package LearnDash\Core
 */

namespace LearnDash\Core\Modules\Certificates\V3\Credentials;

use DateTimeImmutable;
use DateTimeZone;
use LearnDash\Core\Modules\Certificates\Engines\Engine;
use LearnDash\Core\Modules\Certificates\V3\Credentials\DTO\Credential;
use LearnDash\Core\Utilities\Cast;
use StellarWP\Learndash\StellarWP\Arrays\Arr;
use StellarWP\Learndash\StellarWP\DB\Database\Exceptions\DatabaseQueryException;
use StellarWP\Learndash\StellarWP\DB\DB;
use UnexpectedValueException;

/**
 * Inserts credentials and reads them back. A stored row is never changed.
 *
 * @since 5.3.0
 */
final class Repository {
	/**
	 * Datetime format of the table.
	 *
	 * @since 5.3.0
	 *
	 * @var string
	 */
	private const DATETIME_FORMAT = 'Y-m-d H:i:s';

	/**
	 * Unix timestamp of the last second a `datetime` column holds, 9999-12-31 23:59:59 GMT.
	 *
	 * @since 5.3.0
	 *
	 * @var int
	 */
	private const LAST_DATETIME = 253402300799;

	/**
	 * Most bytes a `text` column holds.
	 *
	 * @since 5.3.0
	 *
	 * @var int
	 */
	private const TEXT_BYTES = 65535;

	/**
	 * Lowercase version 4 UUID.
	 *
	 * @since 5.3.0
	 *
	 * @var string
	 */
	private const UUID_PATTERN = '/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/';

	/**
	 * Credential checksum calculator.
	 *
	 * @since 5.3.0
	 *
	 * @var Checksum_Calculator
	 */
	private Checksum_Calculator $checksum_calculator;

	/**
	 * Constructor.
	 *
	 * @since 5.3.0
	 *
	 * @param Checksum_Calculator $checksum_calculator Credential checksum calculator.
	 */
	public function __construct( Checksum_Calculator $checksum_calculator ) {
		$this->checksum_calculator = $checksum_calculator;
	}

	/**
	 * Inserts a credential and returns the ID of the row that holds it.
	 *
	 * When the learner already has a credential for the entity and attempt, nothing is written and that row's ID is returned.
	 *
	 * @since 5.3.0
	 *
	 * @param Credential $credential Credential to insert. Its ID and checksum are ignored: the checksum stored is computed from the row written.
	 *
	 * @throws Credential_Exception If a value would not be stored as given, its checksum cannot be computed, the UUID is another credential's, or the row cannot be written.
	 *
	 * @return int
	 */
	public function insert( Credential $credential ): int {
		$this->assert_storable( $credential );

		$values = [
			'uuid'        => $credential->uuid,
			'user_id'     => $credential->user_id,
			'entity_type' => $credential->entity_type->getValue(),
			'entity_id'   => $credential->entity_id,
			'attempt'     => $credential->attempt,
			'issued_at'   => gmdate( self::DATETIME_FORMAT, $credential->issued_at ),
			'tokens'      => $this->encode_tokens( $credential->tokens ),
			'snapshot_id' => $credential->snapshot_id,
			'engine'      => $credential->engine->getValue(),
			'site_url'    => $credential->site_url,
		];

		$values['checksum'] = $this->checksum_calculator->calculate( $values );

		$placeholders = array_map(
			static function ( $value ): string {
				return is_int( $value ) ? '%d' : '%s';
			},
			$values
		);

		$query = 'INSERT IGNORE INTO %i ('
			. implode( ', ', array_fill( 0, count( $values ), '%i' ) )
			. ') VALUES ('
			. implode( ', ', $placeholders )
			. ')';

		try {
			$written = Cast::to_int(
				DB::query(
					Cast::to_string(
						DB::prepare( $query, Table::table_name(), ...array_keys( $values ), ...array_values( $values ) )
					)
				)
			);

			// The ID the insert generated, read from the connection, so nothing can fail after the row is written.
			if ( 1 === $written ) {
				return Cast::to_int( DB::last_insert_id() );
			}

			// A duplicate key ignored the insert: the learner's existing credential for the attempt, or a UUID another credential holds.
			$id = Cast::to_int(
				DB::get_var(
					Cast::to_string(
						DB::prepare(
							'SELECT id FROM %i WHERE user_id = %d AND entity_type = %s AND entity_id = %d AND attempt = %d',
							Table::table_name(),
							$credential->user_id,
							$credential->entity_type->getValue(),
							$credential->entity_id,
							$credential->attempt
						)
					)
				)
			);
		} catch ( DatabaseQueryException $e ) {
			// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- The previous exception is not output.
			throw new Credential_Exception( 'The credential could not be stored.', 0, $e );
		}

		if ( $id < 1 ) {
			throw new Credential_Exception( 'The credential could not be stored.' );
		}

		return $id;
	}

	/**
	 * Returns the credential with a UUID, or null when there is none.
	 *
	 * Credentials only hold version 4 UUIDs, the random kind `Uuid_Generator` makes, so any other value is not looked up.
	 *
	 * @since 5.3.0
	 *
	 * @param string $uuid Public identifier.
	 *
	 * @throws Credential_Exception If the row is not a credential. A `Credential_Unavailable_Exception` if it cannot be read.
	 *
	 * @return Credential|null
	 */
	public function find_by_uuid( string $uuid ): ?Credential {
		if ( preg_match( self::UUID_PATTERN, $uuid ) !== 1 ) {
			return null;
		}

		$row = $this->find_row(
			Cast::to_string(
				DB::prepare(
					'SELECT * FROM %i WHERE uuid = %s',
					Table::table_name(),
					$uuid
				)
			)
		);

		return $row !== null ? $this->from_row( $row ) : $row;
	}

	/**
	 * Returns a learner's credential for a course, quiz or group and an attempt, or null when there is none.
	 *
	 * @since 5.3.0
	 *
	 * @param int         $user_id     Learner's user ID.
	 * @param Entity_Type $entity_type What the credential was issued for.
	 * @param int         $entity_id   Post ID of the course, quiz or group.
	 * @param int         $attempt     Which attempt. `0` for a course or a group.
	 *
	 * @throws Credential_Exception If the row is not a credential. A `Credential_Unavailable_Exception` if it cannot be read.
	 *
	 * @return Credential|null
	 */
	public function find_for( int $user_id, Entity_Type $entity_type, int $entity_id, int $attempt = 0 ): ?Credential {
		$row = $this->find_row(
			Cast::to_string(
				DB::prepare(
					'SELECT * FROM %i WHERE user_id = %d AND entity_type = %s AND entity_id = %d AND attempt = %d',
					Table::table_name(),
					$user_id,
					$entity_type->getValue(),
					$entity_id,
					$attempt
				)
			)
		);

		return $row !== null ? $this->from_row( $row ) : $row;
	}

	/**
	 * Deletes every credential of a learner and returns the IDs of the snapshots they referenced.
	 *
	 * @since 5.3.0
	 *
	 * @param int $user_id Learner's user ID.
	 *
	 * @throws Credential_Exception If the rows cannot be deleted.
	 *
	 * @return int[]
	 */
	public function delete_for_user( int $user_id ): array {
		if ( $user_id < 1 ) {
			return [];
		}

		try {
			$snapshot_ids = DB::get_col(
				Cast::to_string(
					DB::prepare(
						'SELECT DISTINCT snapshot_id FROM %i WHERE user_id = %d',
						Table::table_name(),
						$user_id
					)
				)
			);

			DB::query(
				Cast::to_string(
					DB::prepare(
						'DELETE FROM %i WHERE user_id = %d',
						Table::table_name(),
						$user_id
					)
				)
			);
		} catch ( DatabaseQueryException $e ) {
			// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- The previous exception is not output.
			throw new Credential_Exception( 'The credentials could not be deleted.', 0, $e );
		}

		return array_map(
			static function ( $snapshot_id ): int {
				return Cast::to_int( $snapshot_id );
			},
			$snapshot_ids
		);
	}

	/**
	 * Deletes a learner's credentials for some courses, quizzes or groups, every attempt, and returns the IDs of the snapshots they referenced.
	 *
	 * @since 5.3.0
	 *
	 * @param int         $user_id     Learner's user ID.
	 * @param Entity_Type $entity_type What the credentials were issued for.
	 * @param int[]       $entity_ids  Post IDs of the courses, quizzes or groups.
	 *
	 * @throws Credential_Exception If the rows cannot be deleted.
	 *
	 * @return int[]
	 */
	public function delete_for( int $user_id, Entity_Type $entity_type, array $entity_ids ): array {
		$entity_ids = array_values(
			array_unique(
				array_filter(
					$entity_ids,
					static function ( int $entity_id ): bool {
						return $entity_id > 0;
					}
				)
			)
		);

		if (
			$user_id < 1
			|| $entity_ids === []
		) {
			return [];
		}

		$where = 'WHERE user_id = %d AND entity_type = %s AND entity_id IN (' . implode( ', ', array_fill( 0, count( $entity_ids ), '%d' ) ) . ')';
		$args  = array_merge( [ Table::table_name(), $user_id, $entity_type->getValue() ], $entity_ids );

		try {
			$snapshot_ids = DB::get_col(
				Cast::to_string( DB::prepare( 'SELECT DISTINCT snapshot_id FROM %i ' . $where, ...$args ) )
			);

			DB::query(
				Cast::to_string( DB::prepare( 'DELETE FROM %i ' . $where, ...$args ) )
			);
		} catch ( DatabaseQueryException $e ) {
			// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- The previous exception is not output.
			throw new Credential_Exception( 'The credentials could not be deleted.', 0, $e );
		}

		return array_map(
			static function ( $snapshot_id ): int {
				return Cast::to_int( $snapshot_id );
			},
			$snapshot_ids
		);
	}

	/**
	 * Returns a page of a learner's credentials, oldest row first.
	 *
	 * @since 5.3.2
	 *
	 * @param int $user_id Learner's user ID.
	 * @param int $limit   Number of credentials to return.
	 * @param int $offset  Number of credentials to skip.
	 *
	 * @throws Credential_Unavailable_Exception If the rows cannot be read. A `Credential_Exception` if a row is not a credential.
	 *
	 * @return Credential[]
	 */
	public function find_for_user( int $user_id, int $limit, int $offset = 0 ): array {
		if (
			$user_id < 1
			|| $limit < 1
		) {
			return [];
		}

		try {
			$rows = DB::get_results(
				Cast::to_string(
					DB::prepare(
						'SELECT * FROM %i WHERE user_id = %d ORDER BY id ASC LIMIT %d OFFSET %d',
						Table::table_name(),
						$user_id,
						$limit,
						max( 0, $offset )
					)
				),
				ARRAY_A
			);
		} catch ( DatabaseQueryException $e ) {
			// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- The previous exception is not output.
			throw new Credential_Unavailable_Exception( 'The credentials could not be read.', 0, $e );
		}

		if ( ! is_array( $rows ) ) {
			return [];
		}

		$credentials = [];

		foreach ( $rows as $row ) {
			if ( ! is_array( $row ) ) {
				continue;
			}

			$credentials[] = $this->from_row( array_filter( $row, 'is_string', ARRAY_FILTER_USE_KEY ) );
		}

		return $credentials;
	}

	/**
	 * Returns how many credentials a learner holds.
	 *
	 * @since 5.3.2
	 *
	 * @param int $user_id Learner's user ID.
	 *
	 * @throws Credential_Unavailable_Exception If the rows cannot be counted.
	 *
	 * @return int
	 */
	public function count_for_user( int $user_id ): int {
		if ( $user_id < 1 ) {
			return 0;
		}

		try {
			return Cast::to_int(
				DB::get_var(
					Cast::to_string(
						DB::prepare(
							'SELECT COUNT(*) FROM %i WHERE user_id = %d',
							Table::table_name(),
							$user_id
						)
					)
				)
			);
		} catch ( DatabaseQueryException $e ) {
			// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- The previous exception is not output.
			throw new Credential_Unavailable_Exception( 'The credentials could not be counted.', 0, $e );
		}
	}

	/**
	 * Runs a query for one row and returns it as stored.
	 *
	 * @since 5.3.0
	 *
	 * @param string $query Prepared query.
	 *
	 * @throws Credential_Unavailable_Exception If the row cannot be read.
	 *
	 * @return array<string, mixed>|null
	 */
	private function find_row( string $query ): ?array {
		try {
			$row = DB::get_row( $query, ARRAY_A );
		} catch ( DatabaseQueryException $e ) {
			// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- The previous exception is not output.
			throw new Credential_Unavailable_Exception( 'The credential could not be read.', 0, $e );
		}

		return is_array( $row ) ? array_filter( $row, 'is_string', ARRAY_FILTER_USE_KEY ) : null;
	}

	/**
	 * Turns a row as stored into a credential that keeps the row.
	 *
	 * @since 5.3.0
	 *
	 * @param array<string, mixed> $row Row keyed by column.
	 *
	 * @throws Credential_Exception If the row is not a credential.
	 *
	 * @return Credential
	 */
	private function from_row( array $row ): Credential {
		$tokens = json_decode( Cast::to_string( Arr::get( $row, 'tokens' ) ), true );

		try {
			$entity_type = Entity_Type::from( Cast::to_string( Arr::get( $row, 'entity_type' ) ) );
			$engine      = Engine::from( Cast::to_string( Arr::get( $row, 'engine' ) ) );
		} catch ( UnexpectedValueException $e ) {
			// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- The previous exception is not output.
			throw new Credential_Exception( 'The credential could not be read.', 0, $e );
		}

		if ( ! is_array( $tokens ) ) {
			throw new Credential_Exception( 'The credential could not be read.' );
		}

		return new Credential(
			[
				'id'          => Arr::get( $row, 'id' ),
				'uuid'        => Arr::get( $row, 'uuid' ),
				'user_id'     => Arr::get( $row, 'user_id' ),
				'entity_type' => $entity_type,
				'entity_id'   => Arr::get( $row, 'entity_id' ),
				'attempt'     => Arr::get( $row, 'attempt' ),
				'issued_at'   => $this->to_timestamp( Arr::get( $row, 'issued_at' ) ),
				'tokens'      => $tokens,
				'snapshot_id' => Arr::get( $row, 'snapshot_id' ),
				'engine'      => $engine,
				'site_url'    => Arr::get( $row, 'site_url' ),
				'checksum'    => Arr::get( $row, 'checksum' ),
				'stored_row'  => $row,
			]
		);
	}

	/**
	 * Throws when a value would not be stored exactly as given.
	 *
	 * WordPress turns off strict SQL mode, so MySQL would truncate or adjust such a value with only a warning.
	 *
	 * @since 5.3.0
	 *
	 * @param Credential $credential Credential to insert.
	 *
	 * @throws Credential_Exception If a value would not be stored as given.
	 *
	 * @return void
	 */
	private function assert_storable( Credential $credential ): void {
		$storable = 1 === preg_match( self::UUID_PATTERN, $credential->uuid )
			&& $credential->user_id > 0
			&& $credential->entity_id > 0
			&& $this->is_attempt( $credential )
			&& $credential->snapshot_id > 0
			&& $this->is_datetime( $credential->issued_at )
			&& $this->is_text( $credential->site_url, self::TEXT_BYTES );

		if ( ! $storable ) {
			throw new Credential_Exception( 'The credential holds a value its table cannot store as given.' );
		}
	}

	/**
	 * Whether a credential's attempt fits its entity type: `0` for a course or a group, a timestamp for a quiz.
	 *
	 * @since 5.3.0
	 *
	 * @param Credential $credential Credential to insert.
	 *
	 * @return bool
	 */
	private function is_attempt( Credential $credential ): bool {
		if ( $credential->entity_type->equals( Entity_Type::QUIZ() ) ) {
			return $credential->attempt > 0 && $this->is_datetime( $credential->attempt );
		}

		return 0 === $credential->attempt;
	}

	/**
	 * Whether a Unix timestamp fits a `datetime` column.
	 *
	 * @since 5.3.0
	 *
	 * @param int $timestamp Unix timestamp.
	 *
	 * @return bool
	 */
	private function is_datetime( int $timestamp ): bool {
		return $timestamp >= 0 && $timestamp <= self::LAST_DATETIME;
	}

	/**
	 * Whether a string is UTF-8 and fits in the bytes given.
	 *
	 * @since 5.3.0
	 *
	 * @param string $value String.
	 * @param int    $bytes Most bytes the column holds.
	 *
	 * @return bool
	 */
	private function is_text( string $value, int $bytes ): bool {
		return strlen( $value ) <= $bytes && 1 === preg_match( '//u', $value );
	}

	/**
	 * Encodes token values as a JSON object.
	 *
	 * @since 5.3.0
	 *
	 * @param array<string, mixed> $tokens Raw token values keyed by token.
	 *
	 * @throws Credential_Exception If the values cannot be encoded.
	 *
	 * @return string
	 */
	private function encode_tokens( array $tokens ): string {
		// `wp_json_encode()` would retry a failed encoding with invalid UTF-8 blanked, and store a value other than the one given.
		// phpcs:ignore WordPress.WP.AlternativeFunctions.json_encode_json_encode
		$json = json_encode( (object) $tokens, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );

		if ( false === $json ) {
			throw new Credential_Exception( 'The credential could not be stored.' );
		}

		return $json;
	}

	/**
	 * Turns a GMT datetime column into a Unix timestamp.
	 *
	 * @since 5.3.0
	 *
	 * @param mixed $value Column value.
	 *
	 * @throws Credential_Exception If the value is not a datetime.
	 *
	 * @return int
	 */
	private function to_timestamp( $value ): int {
		$datetime = DateTimeImmutable::createFromFormat(
			self::DATETIME_FORMAT,
			Cast::to_string( $value ),
			new DateTimeZone( 'UTC' )
		);

		if ( false === $datetime ) {
			throw new Credential_Exception( 'The credential could not be read.' );
		}

		return $datetime->getTimestamp();
	}
}
