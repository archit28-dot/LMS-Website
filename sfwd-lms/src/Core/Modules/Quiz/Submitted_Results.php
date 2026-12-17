<?php
/**
 * Matches the quiz results a browser submits to the questions of the quiz.
 *
 * @since 5.3.3
 *
 * @package LearnDash\Core
 */

namespace LearnDash\Core\Modules\Quiz;

use LearnDash\Core\Utilities\Cast;
use WpProQuiz_Model_QuestionMapper;
use WpProQuiz_Model_Quiz;
use WpProQuiz_Model_QuizMapper;

/**
 * Matches the quiz results a browser submits to the questions of the quiz.
 *
 * @since 5.3.3
 */
final class Submitted_Results {
	/**
	 * The ProQuiz quiz mapper.
	 *
	 * @since 5.3.3
	 *
	 * @var WpProQuiz_Model_QuizMapper
	 */
	private WpProQuiz_Model_QuizMapper $quiz_mapper;

	/**
	 * The ProQuiz question mapper.
	 *
	 * @since 5.3.3
	 *
	 * @var WpProQuiz_Model_QuestionMapper
	 */
	private WpProQuiz_Model_QuestionMapper $question_mapper;

	/**
	 * Constructor.
	 *
	 * @since 5.3.3
	 *
	 * @param WpProQuiz_Model_QuizMapper     $quiz_mapper     The ProQuiz quiz mapper.
	 * @param WpProQuiz_Model_QuestionMapper $question_mapper The ProQuiz question mapper.
	 */
	public function __construct( WpProQuiz_Model_QuizMapper $quiz_mapper, WpProQuiz_Model_QuestionMapper $question_mapper ) {
		$this->quiz_mapper     = $quiz_mapper;
		$this->question_mapper = $question_mapper;
	}

	/**
	 * Matches the submitted results to the questions of the quiz.
	 *
	 * The results are keyed by question ID, plus a 'comp' key for the quiz totals.
	 * The browser sends an entry for every question it showed, answered or not.
	 * The returned results:
	 * - drop the entries of questions that are not in the quiz;
	 * - keep at most as many entries as the quiz shows;
	 * - add an unanswered entry for each quiz question that is missing, up to the number of questions the quiz shows.
	 *
	 * The added entries have no points nonce, so grading counts them as unanswered with their full possible points,
	 * the same as a question the student did not answer.
	 *
	 * When the quiz shows a subset of its questions, the questions that were shown are not stored, so the missing
	 * ones are not known. The entries are added for the missing questions with the most points, so a result that
	 * leaves out a question can never score higher than the same result with that question unanswered.
	 *
	 * @since 5.3.3
	 *
	 * @param int                     $quiz_post_id The quiz post ID.
	 * @param array<int|string,mixed> $results      The submitted results.
	 *
	 * @return array<int|string,mixed>
	 */
	public function match_quiz( int $quiz_post_id, array $results ): array {
		$question_points = [];
		$shown_count     = 0;

		$quiz = $this->quiz_mapper->fetch( Cast::to_int( learndash_get_setting( $quiz_post_id, 'quiz_pro' ) ) );

		if ( $quiz instanceof WpProQuiz_Model_Quiz ) {
			$quiz->setPostId( $quiz_post_id );

			foreach ( $this->question_mapper->fetchAll( $quiz ) as $question ) {
				$question_points[ Cast::to_int( $question->getId() ) ] = Cast::to_float( $question->getPoints() );
			}

			$shown_count = $this->get_shown_count( $quiz, count( $question_points ) );
		}

		$question_ids = array_keys( $question_points );

		$matched = [];

		foreach ( $results as $question_id => $result ) {
			if (
				count( $matched ) < $shown_count
				&& is_int( $question_id )
				&& in_array( $question_id, $question_ids, true )
			) {
				$matched[ $question_id ] = $result;
			}
		}

		foreach ( $this->sort_by_points( array_diff( $question_ids, array_keys( $matched ) ), $question_points ) as $question_id ) {
			if ( count( $matched ) >= $shown_count ) {
				break;
			}

			$matched[ $question_id ] = [ 'time' => 0 ];
		}

		return [ 'comp' => $results['comp'] ?? [] ] + $matched;
	}

	/**
	 * Sorts question IDs by their points, most points first. Questions with the same points keep their quiz order.
	 *
	 * @since 5.3.3
	 *
	 * @param int[]             $question_ids    The question IDs, in quiz order.
	 * @param array<int, float> $question_points The points of each question, keyed by question ID.
	 *
	 * @return int[]
	 */
	private function sort_by_points( array $question_ids, array $question_points ): array {
		$question_ids = array_values( $question_ids );
		$quiz_order   = array_flip( $question_ids );

		usort(
			$question_ids,
			static function ( int $a, int $b ) use ( $question_points, $quiz_order ): int {
				return [ $question_points[ $b ], $quiz_order[ $a ] ] <=> [ $question_points[ $a ], $quiz_order[ $b ] ];
			}
		);

		return $question_ids;
	}

	/**
	 * Returns the number of questions the quiz shows in one attempt.
	 *
	 * Uses the same calculation as the quiz load in WpProQuiz_Controller_Front.
	 *
	 * @since 5.3.3
	 *
	 * @param WpProQuiz_Model_Quiz $quiz           The quiz.
	 * @param int                  $question_count The number of questions in the quiz.
	 *
	 * @return int
	 */
	private function get_shown_count( WpProQuiz_Model_Quiz $quiz, int $question_count ): int {
		$max_value = Cast::to_int( $quiz->getShowMaxQuestionValue() );

		if (
			! $quiz->isShowMaxQuestion()
			|| $max_value <= 0
		) {
			return $question_count;
		}

		if ( $quiz->isShowMaxQuestionPercent() ) {
			$max_value = Cast::to_int(
				ceil( Cast::to_int( $this->question_mapper->count( $quiz->getId() ) ) * $max_value / 100 )
			);
		}

		return min( $max_value, $question_count );
	}
}
