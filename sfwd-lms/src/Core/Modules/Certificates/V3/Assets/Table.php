<?php
/**
 * Certificate assets table.
 *
 * @since 5.3.0
 *
 * @package LearnDash\Core
 */

namespace LearnDash\Core\Modules\Certificates\V3\Assets;

use StellarWP\Learndash\StellarWP\Schema\Collections\Column_Collection;
use StellarWP\Learndash\StellarWP\Schema\Collections\Index_Collection;
use StellarWP\Learndash\StellarWP\Schema\Columns\ID;
use StellarWP\Learndash\StellarWP\Schema\Columns\Referenced_ID;
use StellarWP\Learndash\StellarWP\Schema\Columns\String_Column;
use StellarWP\Learndash\StellarWP\Schema\Indexes\Classic_Index;
use StellarWP\Learndash\StellarWP\Schema\Indexes\Unique_Key;
use StellarWP\Learndash\StellarWP\Schema\Tables\Contracts\Table as Schema_Table;
use StellarWP\Learndash\StellarWP\Schema\Tables\Table_Schema;

/**
 * Schema of the table that records which assets each certificate template and each snapshot uses.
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
	protected static $base_table_name = 'learndash_certificate_assets';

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
	protected static $schema_slug = 'learndash_certificate_assets';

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
				// Part of the `owner` key, which the library does not cap.
				$owner_type = new String_Column( 'owner_type' );
				$owner_type->set_length( 32 );

				// The `owner` key starts with the owner type, so this needs no index of its own.
				$owner_id = new Referenced_ID( 'owner_id' );
				$owner_id->set_is_index( false );

				$asset_type = new String_Column( 'asset_type' );
				$asset_type->set_length( 32 );

				// An attachment ID, or a font family. 191 characters, as WordPress caps an indexed utf8mb4 column.
				$asset_key = new String_Column( 'asset_key' );
				$asset_key->set_length( 191 );

				// One row per asset an owner uses.
				$owner = new Unique_Key( 'owner' );
				$owner->set_columns( 'owner_type', 'owner_id', 'asset_type', 'asset_key' );

				// Finds the owners that use an asset.
				$asset = new Classic_Index( 'asset' );
				$asset->set_columns( 'asset_type', 'asset_key' );

				return new Table_Schema(
					$table_name,
					new Column_Collection(
						[
							'id'         => new ID( 'id' ),
							'owner_type' => $owner_type,
							'owner_id'   => $owner_id,
							'asset_type' => $asset_type,
							'asset_key'  => $asset_key,
						]
					),
					new Index_Collection(
						[
							'owner' => $owner,
							'asset' => $asset,
						]
					)
				);
			},
		];
	}
}
