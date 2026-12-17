<?php
/**
 * Group completion listener for credentials.
 *
 * @since 5.3.0
 *
 * @package LearnDash\Core
 */

namespace LearnDash\Core\Modules\Certificates\V3\Credentials\Listeners;

use LearnDash\Core\Models\Certificate;
use LearnDash\Core\Models\Group;
use LearnDash\Core\Modules\Certificates\V3\Credentials\DTO\Issuance_Context;
use LearnDash\Core\Modules\Certificates\V3\Credentials\Entity_Type;
use WP_Post;
use WP_User;

/**
 * Issues a credential when a group completes. The group can complete while a page renders, because reading a learner's group progress recalculates it.
 *
 * @since 5.3.0
 */
final class Group_Completion extends Completion {
	/**
	 * Returns the action the listener is hooked to.
	 *
	 * @since 5.3.0
	 *
	 * @return string
	 */
	public function hook(): string {
		return 'learndash_group_completed';
	}

	/**
	 * Returns the priority the listener is hooked at.
	 *
	 * @since 5.3.0
	 *
	 * @return int
	 */
	public function priority(): int {
		return 20;
	}

	/**
	 * Builds the issuance context from the `learndash_group_completed` payload.
	 *
	 * @since 5.3.0
	 *
	 * @param array<int,mixed> $args {
	 *     What the hook passes. Anything but a group completion in `$args[0]` is rejected.
	 *
	 *     @type array{
	 *         user: WP_User|false,
	 *         group: WP_Post|null,
	 *         progress: array<string,mixed>,
	 *         group_completed: int,
	 *     } $0 The group completion data.
	 * }
	 *
	 * @return Issuance_Context|null
	 */
	protected function build_context( array $args ): ?Issuance_Context {
		$data = $args[0] ?? null;

		if ( ! is_array( $data ) ) {
			return null;
		}

		$learner = $data['user'] ?? null;
		$group   = $data['group'] ?? null;

		if (
			! $learner instanceof WP_User
			|| ! $group instanceof WP_Post
			|| ! isset( $data['group_completed'] )
			|| ! is_numeric( $data['group_completed'] )
		) {
			return null;
		}

		return new Issuance_Context(
			[
				'learner'      => $learner,
				'entity_type'  => Entity_Type::GROUP(),
				'entity'       => $group,
				'completed_at' => (int) $data['group_completed'],
			]
		);
	}

	/**
	 * Finds the group's award certificate.
	 *
	 * @since 5.3.0
	 *
	 * @param Issuance_Context $context What the credential is issued from.
	 *
	 * @return Certificate|null
	 */
	protected function find_certificate( Issuance_Context $context ): ?Certificate {
		$group = Group::find( $context->entity->ID );

		return $group ? $group->get_award_certificate() : null;
	}
}
