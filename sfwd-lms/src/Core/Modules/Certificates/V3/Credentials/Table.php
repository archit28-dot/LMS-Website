<?php
/**
 * Certificate credentials table.
 *
 * @since 5.3.0
 *
 * @package LearnDash\Core
 */

namespace LearnDash\Core\Modules\Certificates\V3\Credentials;

use StellarWP\Learndash\StellarWP\Schema\Collections\Column_Collection;
use StellarWP\Learndash\StellarWP\Schema\Collections\Index_Collection;
use StellarWP\Learndash\StellarWP\Schema\Columns\Column_Types;
use StellarWP\Learndash\StellarWP\Schema\Columns\Datetime_Column;
use StellarWP\Learndash\StellarWP\Schema\Columns\ID;
use StellarWP\Learndash\StellarWP\Schema\Columns\Integer_Column;
use StellarWP\Learndash\StellarWP\Schema\Columns\Referenced_ID;
use StellarWP\Learndash\StellarWP\Schema\Columns\String_Column;
use StellarWP\Learndash\StellarWP\Schema\Columns\Text_Column;
use StellarWP\Learndash\StellarWP\Schema\Indexes\Unique_Key;
use StellarWP\Learndash\StellarWP\Schema\Tables\Contracts\Table as Schema_Table;
use StellarWP\Learndash\StellarWP\Schema\Tables\Table_Schema;

/**
 * Schema of the table that holds one row per issued credential.
 *
 * @since 5.3.0
 */
final class Table extends Schema_Table {
	/**
	 * Schema version.
	 *
	 * @since 5.3.0
	 *
	 * @var string
	 */
	public const SCHEMA_VERSION = '1.0.0'; // phpcs:ignore LearnDash.Classes.DisallowNonPrivateConst.PublicConst -- Overrides the schema library's constant.

	/**
	 * Base table name, without the table prefix.
	 *
	 * @since 5.3.0
	 *
	 * @var string
	 */
	protected static $base_table_name = 'learndash_certificate_credentials';

	/**
	 * Table group.
	 *
	 * @since 5.3.0
	 *
	 * @var string
	 */
	protected static $group = 'learndash';

	/**
	 * Schema slug. The library's option keys are shared by every plugin bundling it, so it carries the plugin name.
	 *
	 * @since 5.3.0
	 *
	 * @var string
	 */
	protected static $schema_slug = 'learndash_certificate_credentials';

	/**
	 * Returns the schema history.
	 *
	 * @since 5.3.0
	 *
	 * @return array<string, callable(): Table_Schema>
	 */
	public static function get_schema_history(): array {
		$table_name = self::table_name();

		return [
			self::SCHEMA_VERSION => static function () use ( $table_name ): Table_Schema {
				// Unique, so the library caps it at 191 characters, as WordPress does for an indexed utf8mb4 column.
				$uuid = new String_Column( 'uuid' );
				$uuid->set_is_unique( true );

				// The `subject` key starts with it.
				$user_id = new Referenced_ID( 'user_id' );
				$user_id->set_is_index( false );

				// Part of the `subject` key, which the library does not cap, so it gets the same 191 as an indexed column.
				$entity_type = new String_Column( 'entity_type' );
				$entity_type->set_length( 191 );

				// Part of the `subject` key. `0` for a course or a group, the attempt's timestamp for a quiz. Never null, since a unique key treats NULLs as distinct.
				$attempt = new Integer_Column( 'attempt' );
				$attempt->set_signed( false );
				$attempt->set_default( 0 );

				$issued_at = new Datetime_Column( 'issued_at' );
				$issued_at->set_type( Column_Types::DATETIME );

				$tokens = new Text_Column( 'tokens' );
				$tokens->set_type( Column_Types::LONGTEXT );

				$engine = new String_Column( 'engine' );

				$site_url = new Text_Column( 'site_url' );
				$site_url->set_type( Column_Types::TEXT );

				// A SHA-256 in lowercase hex.
				$checksum = new String_Column( 'checksum' );
				$checksum->set_length( 64 );

				$subject = new Unique_Key( 'subject' );
				$subject->set_columns( 'user_id', 'entity_type', 'entity_id', 'attempt' );

				return new Table_Schema(
					$table_name,
					new Column_Collection(
						[
							'id'          => new ID( 'id' ),
							'uuid'        => $uuid,
							'user_id'     => $user_id,
							'entity_type' => $entity_type,
							'entity_id'   => new Referenced_ID( 'entity_id' ),
							'attempt'     => $attempt,
							'issued_at'   => $issued_at,
							'tokens'      => $tokens,
							'snapshot_id' => new Referenced_ID( 'snapshot_id' ),
							'engine'      => $engine,
							'site_url'    => $site_url,
							'checksum'    => $checksum,
						]
					),
					new Index_Collection( [ 'subject' => $subject ] )
				);
			},
		];
	}
}
