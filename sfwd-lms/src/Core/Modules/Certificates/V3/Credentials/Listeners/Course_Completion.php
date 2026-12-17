<?php
/**
 * Course completion listener for credentials.
 *
 * @since 5.3.0
 *
 * @package LearnDash\Core
 */

namespace LearnDash\Core\Modules\Certificates\V3\Credentials\Listeners;

use LearnDash\Core\Models\Certificate;
use LearnDash\Core\Models\Course;
use LearnDash\Core\Modules\Certificates\V3\Credentials\DTO\Issuance_Context;
use LearnDash\Core\Modules\Certificates\V3\Credentials\Entity_Type;
use WP_Post;
use WP_User;

/**
 * Issues a credential when a course completes.
 *
 * @since 5.3.0
 */
final class Course_Completion extends Completion {
	/**
	 * Returns the action the listener is hooked to.
	 *
	 * @since 5.3.0
	 *
	 * @return string
	 */
	public function hook(): string {
		return 'learndash_course_completed';
	}

	/**
	 * Returns the priority the listener is hooked at. Ahead of `learndash_group_course_completed` at 30, which can complete a group while a page renders.
	 *
	 * @since 5.3.0
	 *
	 * @return int
	 */
	public function priority(): int {
		return 20;
	}

	/**
	 * Builds the issuance context from the `learndash_course_completed` payload.
	 *
	 * @since 5.3.0
	 *
	 * @param array<int,mixed> $args {
	 *     What the hook passes. Anything but a course completion in `$args[0]` is rejected.
	 *
	 *     @type array{
	 *         user: WP_User|false,
	 *         course: WP_Post|null,
	 *         progress: array<int,array<string,mixed>>,
	 *         course_completed: int,
	 *     } $0 The course completion data.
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
		$course  = $data['course'] ?? null;

		if (
			! $learner instanceof WP_User
			|| ! $course instanceof WP_Post
			|| ! isset( $data['course_completed'] )
			|| ! is_numeric( $data['course_completed'] )
		) {
			return null;
		}

		return new Issuance_Context(
			[
				'learner'      => $learner,
				'entity_type'  => Entity_Type::COURSE(),
				'entity'       => $course,
				'completed_at' => (int) $data['course_completed'],
			]
		);
	}

	/**
	 * Finds the course's award certificate.
	 *
	 * @since 5.3.0
	 *
	 * @param Issuance_Context $context What the credential is issued from.
	 *
	 * @return Certificate|null
	 */
	protected function find_certificate( Issuance_Context $context ): ?Certificate {
		$course = Course::find( $context->entity->ID );

		return $course ? $course->get_award_certificate() : null;
	}
}
