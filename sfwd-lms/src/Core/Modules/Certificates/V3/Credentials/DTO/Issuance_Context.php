<?php
/**
 * Credential issuance context.
 *
 * @since 5.3.0
 *
 * @package LearnDash\Core
 */

namespace LearnDash\Core\Modules\Certificates\V3\Credentials\DTO;

use LearnDash\Core\Modules\Certificates\V3\Credentials\Entity_Type;
use Learndash_DTO;
use WP_Post;
use WP_User;

/**
 * What one credential is issued from. Read by the issuer and the token resolver, so a new input is a new property here.
 *
 * @since 5.3.0
 */
final class Issuance_Context extends Learndash_DTO {
	/**
	 * Properties are being cast to the specified type on construction.
	 *
	 * @since 5.3.0
	 *
	 * @var array<string, string>
	 */
	protected $cast = [
		'attempt'      => 'int',
		'completed_at' => 'int',
	];

	/**
	 * Learner who completed the course, quiz or group.
	 *
	 * @since 5.3.0
	 *
	 * @var WP_User
	 */
	public WP_User $learner;

	/**
	 * What the credential is issued for.
	 *
	 * @since 5.3.0
	 *
	 * @var Entity_Type
	 */
	public Entity_Type $entity_type;

	/**
	 * Post of the course, quiz or group.
	 *
	 * @since 5.3.0
	 *
	 * @var WP_Post
	 */
	public WP_Post $entity;

	/**
	 * Which attempt the credential is issued for. `0` for a course or a group, the attempt's Unix timestamp for a quiz.
	 *
	 * @since 5.3.0
	 *
	 * @var int
	 */
	public int $attempt = 0;

	/**
	 * When the course, quiz or group was completed. Unix timestamp.
	 *
	 * @since 5.3.0
	 *
	 * @var int
	 */
	public int $completed_at = 0;
}
