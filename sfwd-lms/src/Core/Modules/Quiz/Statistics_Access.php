<?php
/**
 * Authorizes the current user to view ProQuiz statistics.
 *
 * @since 5.3.1
 *
 * @package LearnDash\Core
 */

namespace LearnDash\Core\Modules\Quiz;

use LearnDash\Core\Utilities\Cast;
use WpProQuiz_Model_StatisticRefMapper;

/**
 * Authorizes the current user to view ProQuiz statistics.
 *
 * @since 5.3.1
 */
final class Statistics_Access {
	/**
	 * The statistic reference mapper.
	 *
	 * @since 5.3.1
	 *
	 * @var WpProQuiz_Model_StatisticRefMapper
	 */
	private WpProQuiz_Model_StatisticRefMapper $statistic_ref_mapper;

	/**
	 * Constructor.
	 *
	 * @since 5.3.1
	 *
	 * @param WpProQuiz_Model_StatisticRefMapper $statistic_ref_mapper The statistic reference mapper.
	 */
	public function __construct( WpProQuiz_Model_StatisticRefMapper $statistic_ref_mapper ) {
		$this->statistic_ref_mapper = $statistic_ref_mapper;
	}

	/**
	 * Determines if the current user can view a user's statistics for a quiz.
	 *
	 * Group Leaders are limited to users in groups they lead, and to quizzes of the courses of those groups.
	 * A user ID of 0 means there is no specific learner (e.g. attempts of logged-out visitors), so only the quiz is checked.
	 *
	 * @since 5.3.1
	 *
	 * @param int $user_id      The user the statistics belong to. 0 when there is no specific learner.
	 * @param int $quiz_post_id The quiz post ID.
	 *
	 * @return bool
	 */
	public function can_view_user_statistics( int $user_id, int $quiz_post_id ): bool {
		if ( $this->is_unrestricted( $user_id ) ) {
			return true;
		}

		foreach ( learndash_get_administrators_group_ids( get_current_user_id() ) as $group_id ) {
			if ( ! is_int( $group_id ) ) {
				continue;
			}

			$has_user = 0 === $user_id || learndash_is_user_in_group( $user_id, $group_id );

			if (
				$has_user
				&& in_array( $quiz_post_id, learndash_get_group_course_quiz_ids( $group_id ), true )
			) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Determines if the current user can view the statistics of a ProQuiz quiz.
	 *
	 * A ProQuiz ID is not unique to a quiz post, so every quiz post that uses it must pass the check,
	 * unless the quiz post the statistics were recorded for is known.
	 *
	 * @since 5.3.1
	 *
	 * @param int $user_id      The user the statistics belong to. 0 when there is no specific learner.
	 * @param int $pro_quiz_id  The ProQuiz ID.
	 * @param int $quiz_post_id Optional. The quiz post ID the statistics were recorded for. Default 0.
	 *
	 * @return bool
	 */
	public function can_view_pro_quiz_statistics( int $user_id, int $pro_quiz_id, int $quiz_post_id = 0 ): bool {
		if ( $this->is_unrestricted( $user_id ) ) {
			return true;
		}

		$quiz_post_ids = $quiz_post_id > 0
			? [ $quiz_post_id ]
			: array_map( static fn( $post_id ): int => Cast::to_int( $post_id ), learndash_get_quiz_post_ids( $pro_quiz_id ) );

		// A Group Leader cannot view the statistics of a ProQuiz that is not used by any quiz post.
		if ( ! $quiz_post_ids ) {
			return false;
		}

		foreach ( $quiz_post_ids as $post_id ) {
			if ( ! $this->can_view_user_statistics( $user_id, $post_id ) ) {
				return false;
			}
		}

		return true;
	}

	/**
	 * Determines if the current user can view the statistics of all the attempts of a user for a ProQuiz.
	 *
	 * Besides the quiz posts currently using the ProQuiz ID, every quiz post stored in the attempts of the user
	 * must pass the check, because the aggregation filters the attempts by user and ProQuiz ID only.
	 *
	 * @since 5.3.1
	 *
	 * @param int $user_id     The user the statistics belong to. 0 when there is no specific learner.
	 * @param int $pro_quiz_id The ProQuiz ID.
	 *
	 * @return bool
	 */
	public function can_view_aggregated_statistics( int $user_id, int $pro_quiz_id ): bool {
		if ( ! $this->can_view_pro_quiz_statistics( $user_id, $pro_quiz_id ) ) {
			return false;
		}

		if ( $this->is_unrestricted( $user_id ) ) {
			return true;
		}

		$stored_quiz_post_ids = $this->statistic_ref_mapper->fetch_quiz_post_ids_by_user( $pro_quiz_id, $user_id );

		// The stored quiz posts cannot be checked when the lookup fails.
		if ( null === $stored_quiz_post_ids ) {
			return false;
		}

		foreach ( $stored_quiz_post_ids as $quiz_post_id ) {
			// References without a stored quiz post are covered by the quiz posts using the ProQuiz ID.
			if ( $quiz_post_id <= 0 ) {
				continue;
			}

			if ( ! $this->can_view_user_statistics( $user_id, $quiz_post_id ) ) {
				return false;
			}
		}

		return true;
	}

	/**
	 * Determines if the current user is limited to the groups they lead when viewing statistics.
	 *
	 * Administrators and users that are not Group Leaders are not limited.
	 *
	 * @since 5.3.1
	 *
	 * @return bool
	 */
	public function is_limited_to_groups(): bool {
		return ! $this->is_unrestricted( 0 );
	}

	/**
	 * Determines if the current user is not restricted when viewing the statistics of a user.
	 *
	 * Administrators, users that are not Group Leaders and the owner of the statistics are not restricted.
	 *
	 * @since 5.3.1
	 *
	 * @param int $user_id The user the statistics belong to. 0 when there is no specific learner.
	 *
	 * @return bool
	 */
	private function is_unrestricted( int $user_id ): bool {
		$current_user_id = get_current_user_id();

		$is_owner = $user_id > 0 && $user_id === $current_user_id;

		return $is_owner
			|| learndash_is_admin_user( $current_user_id )
			|| ! learndash_is_group_leader_user( $current_user_id );
	}
}
