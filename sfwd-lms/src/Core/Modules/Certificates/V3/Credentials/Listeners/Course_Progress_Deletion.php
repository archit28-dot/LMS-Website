<?php
/**
 * Course progress deletion listener.
 *
 * @since 5.3.0
 *
 * @package LearnDash\Core
 */

namespace LearnDash\Core\Modules\Certificates\V3\Credentials\Listeners;

use Exception;
use LearnDash\Core\Modules\Certificates\V3\Credentials\Entity_Type;
use LearnDash\Core\Modules\Certificates\V3\Credentials\Logger;
use LearnDash\Core\Modules\Certificates\V3\Credentials\Repository;
use LearnDash\Core\Modules\Certificates\V3\Snapshots\Repository as Snapshot_Repository;
use LearnDash\Core\Utilities\Cast;
use Throwable;

/**
 * Deletes a learner's credentials for a course and the quizzes taken in it when their progress in the course is deleted,
 * and the snapshots no credential uses any more.
 *
 * @since 5.3.0
 */
final class Course_Progress_Deletion {
	/**
	 * Credential repository.
	 *
	 * @since 5.3.0
	 *
	 * @var Repository
	 */
	private Repository $credentials;

	/**
	 * Snapshot repository.
	 *
	 * @since 5.3.0
	 *
	 * @var Snapshot_Repository
	 */
	private Snapshot_Repository $snapshots;

	/**
	 * Certificates logger.
	 *
	 * @since 5.3.0
	 *
	 * @var Logger
	 */
	private Logger $logger;

	/**
	 * Constructor.
	 *
	 * @since 5.3.0
	 *
	 * @param Repository          $credentials Credential repository.
	 * @param Snapshot_Repository $snapshots   Snapshot repository.
	 * @param Logger              $logger      Certificates logger.
	 */
	public function __construct( Repository $credentials, Snapshot_Repository $snapshots, Logger $logger ) {
		$this->credentials = $credentials;
		$this->snapshots   = $snapshots;
		$this->logger      = $logger;
	}

	/**
	 * Deletes the learner's credentials for the course and for the quizzes whose progress is deleted with it. A failure is
	 * logged and never stops the progress deletion.
	 *
	 * @since 5.3.0
	 *
	 * @param mixed $course_id Course ID.
	 * @param mixed $user_id   User ID.
	 * @param mixed $quiz_ids  IDs of the quizzes whose progress is deleted.
	 *
	 * @return void
	 */
	public function handle( $course_id, $user_id, $quiz_ids ): void {
		$course_id = Cast::to_int( $course_id );
		$user_id   = Cast::to_int( $user_id );

		if (
			$course_id < 1
			|| $user_id < 1
		) {
			return;
		}

		$quiz_ids = is_array( $quiz_ids )
			? array_map( static fn( $quiz_id ): int => Cast::to_int( $quiz_id ), $quiz_ids )
			: [];

		try {
			$snapshot_ids = array_merge(
				$this->credentials->delete_for( $user_id, Entity_Type::COURSE(), [ $course_id ] ),
				$this->credentials->delete_for( $user_id, Entity_Type::QUIZ(), $quiz_ids )
			);

			$this->snapshots->delete_unreferenced( array_values( array_unique( $snapshot_ids ) ) );
		} catch ( Throwable $e ) {
			$message = $e instanceof Exception ? $e->getMessage() : $e->getMessage();

			$this->logger->error(
				sprintf(
					'Credential could not be deleted for user %d and course %d. %s',
					$user_id,
					$course_id,
					$message
				)
			);
		}
	}
}
