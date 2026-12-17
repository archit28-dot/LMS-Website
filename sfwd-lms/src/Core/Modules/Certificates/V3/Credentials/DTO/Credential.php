<?php
/**
 * Credential.
 *
 * @since 5.3.0
 *
 * @package LearnDash\Core
 */

namespace LearnDash\Core\Modules\Certificates\V3\Credentials\DTO;

use LearnDash\Core\Modules\Certificates\Engines\Engine;
use LearnDash\Core\Modules\Certificates\V3\Credentials\Entity_Type;
use Learndash_DTO;

/**
 * One issued certificate, as stored.
 *
 * @since 5.3.0
 */
final class Credential extends Learndash_DTO {
	/**
	 * Properties are being cast to the specified type on construction.
	 *
	 * @since 5.3.0
	 *
	 * @var array<string, string>
	 */
	protected $cast = [
		'id'          => 'int',
		'uuid'        => 'string',
		'user_id'     => 'int',
		'entity_id'   => 'int',
		'attempt'     => 'int',
		'issued_at'   => 'int',
		'tokens'      => 'array',
		'snapshot_id' => 'int',
		'site_url'    => 'string',
		'checksum'    => 'string',
		'stored_row'  => 'array',
	];

	/**
	 * Properties left out of `to_array()`.
	 *
	 * @since 5.3.0
	 *
	 * @var string[]
	 */
	protected $except_keys = [ 'stored_row' ];

	/**
	 * Row ID. Internal, never exposed.
	 *
	 * @since 5.3.0
	 *
	 * @var int
	 */
	public int $id = 0;

	/**
	 * Public identifier.
	 *
	 * @since 5.3.0
	 *
	 * @var string
	 */
	public string $uuid = '';

	/**
	 * Learner's user ID.
	 *
	 * @since 5.3.0
	 *
	 * @var int
	 */
	public int $user_id = 0;

	/**
	 * What the credential was issued for.
	 *
	 * @since 5.3.0
	 *
	 * @var Entity_Type
	 */
	public Entity_Type $entity_type;

	/**
	 * Post ID of the course, quiz or group.
	 *
	 * @since 5.3.0
	 *
	 * @var int
	 */
	public int $entity_id = 0;

	/**
	 * Which attempt the credential was issued for. `0` for a course or a group, the attempt's Unix timestamp for a quiz.
	 *
	 * @since 5.3.0
	 *
	 * @var int
	 */
	public int $attempt = 0;

	/**
	 * When the credential was issued. Unix timestamp.
	 *
	 * @since 5.3.0
	 *
	 * @var int
	 */
	public int $issued_at = 0;

	/**
	 * Raw token values keyed by token, formatted when the credential is rendered.
	 *
	 * @since 5.3.0
	 *
	 * @var array<string, mixed>
	 */
	public array $tokens = [];

	/**
	 * ID of the template snapshot taken at issue.
	 *
	 * @since 5.3.0
	 *
	 * @var int
	 */
	public int $snapshot_id = 0;

	/**
	 * Engine that built the certificate.
	 *
	 * @since 5.3.0
	 *
	 * @var Engine
	 */
	public Engine $engine;

	/**
	 * Home URL of the issuing site.
	 *
	 * @since 5.3.0
	 *
	 * @var string
	 */
	public string $site_url = '';

	/**
	 * SHA-256 of the signed fields, in lowercase hex. Written only when the credential is inserted.
	 *
	 * @since 5.3.0
	 *
	 * @var string
	 */
	public string $checksum = '';

	/**
	 * Row the credential was read from, keyed by column, with each value as the database returns it. Empty for a credential that was not read.
	 *
	 * The checksum is recomputed from it, since decoding the row normalizes some of its values.
	 *
	 * @since 5.3.0
	 *
	 * @var array<string, mixed>
	 */
	public array $stored_row = [];
}
