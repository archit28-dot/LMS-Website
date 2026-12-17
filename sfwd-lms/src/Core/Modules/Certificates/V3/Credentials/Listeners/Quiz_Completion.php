<?php
/**
 * Quiz completion listener for credentials.
 *
 * @since 5.3.0
 *
 * @package LearnDash\Core
 */

namespace LearnDash\Core\Modules\Certificates\V3\Credentials\Listeners;

use LearnDash\Core\Models\Certificate;
use LearnDash\Core\Models\Quiz;
use LearnDash\Core\Modules\Certificates\V3\Credentials\DTO\Issuance_Context;
use LearnDash\Core\Modules\Certificates\V3\Credentials\Entity_Type;
use LearnDash\Core\Utilities\Cast;
use WP_User;

/**
 * Issues a credential when a learner's quiz attempt reaches the quiz's certificate threshold. The hook also fires for failing attempts, for an administrator marking a quiz complete and again for the same attempt after an essay is graded.
 *
 * @since 5.3.0
 */
final class Quiz_Completion extends Completion {
	/**
	 * Returns the action the listener is hooked to.
	 *
	 * @since 5.3.0
	 *
	 * @return string
	 */
	public function hook(): string {
		return 'learndash_quiz_completed';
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
	 * Returns how many arguments the hook passes to the listener.
	 *
	 * @since 5.3.0
	 *
	 * @return int
	 */
	public function accepted_args(): int {
		return 2;
	}

	/**
	 * Builds the issuance context from the `learndash_quiz_completed` payload.
	 * An attempt passes when its `percentage` reaches the quiz's certificate threshold, as the legacy certificate link decides. The `pass` flag, which follows the quiz's separate passing percentage, is not read, so a manual completion (no score) issues only when the threshold is zero. See docs/quiz.md.
	 *
	 * @since 5.3.0
	 *
	 * @param array<int,mixed> $args {
	 *     What the hook passes. Anything but a quiz attempt and its learner is rejected.
	 *
	 *     @type array<string,mixed> $0 The attempt: `quiz` (quiz post ID), `time` (when it was recorded, which identifies it), `percentage` and optionally `completed`.
	 *     @type WP_User|false       $1 The learner.
	 * }
	 *
	 * @return Issuance_Context|null Null when the attempt did not reach the quiz's certificate threshold.
	 */
	protected function build_context( array $args ): ?Issuance_Context {
		$data    = $args[0] ?? null;
		$learner = $args[1] ?? null;

		if (
			! is_array( $data )
			|| ! $learner instanceof WP_User
			|| ! isset( $data['quiz'], $data['time'], $data['percentage'] )
			|| ! is_numeric( $data['quiz'] )
			|| ! is_numeric( $data['time'] )
			|| ! is_numeric( $data['percentage'] )
		) {
			return null;
		}

		$time = (int) $data['time'];
		$quiz = Quiz::find( (int) $data['quiz'] );

		if (
			$time < 1
			|| ! $quiz
			// A fraction, as `learndash_certificate_details()` compares: `threshold * 100` misses 0.57 by float error.
			|| (float) $data['percentage'] / 100 < $quiz->get_certificate_threshold()
		) {
			return null;
		}

		$completed = Cast::to_int( $data['completed'] ?? 0 );

		return new Issuance_Context(
			[
				'learner'      => $learner,
				'entity_type'  => Entity_Type::QUIZ(),
				'entity'       => $quiz->get_post(),
				'attempt'      => $time,
				'completed_at' => $completed > 0 ? $completed : $time,
			]
		);
	}

	/**
	 * Finds the quiz's award certificate.
	 *
	 * @since 5.3.0
	 *
	 * @param Issuance_Context $context What the credential is issued from.
	 *
	 * @return Certificate|null
	 */
	protected function find_certificate( Issuance_Context $context ): ?Certificate {
		$quiz = Quiz::find( $context->entity->ID );

		return $quiz ? $quiz->get_award_certificate() : null;
	}
}
