<?php
/**
 * Certificate token value snapshot.
 *
 * @since 5.3.0
 *
 * @package LearnDash\Core
 */

namespace LearnDash\Core\Modules\Certificates\V3\Tokens;

use LearnDash\Core\Models\Quiz;
use LearnDash\Core\Modules\Certificates\V3\Credentials\DTO\Issuance_Context;
use LearnDash\Core\Modules\Certificates\V3\Credentials\Entity_Type;
use LearnDash\Core\Utilities\Cast;
use StellarWP\Learndash\StellarWP\Arrays\Arr;
use WP_User;

/**
 * Captures the token values a credential stores at issue, so they are never resolved again.
 *
 * The learner's names and the title of what the credential is issued for are stored as text and are not read live when
 * the credential is rendered, so a certificate keeps the name and title it was issued with after either is edited. The
 * other values, such as timestamps and numbers of seconds, are stored raw and are only formatted when the credential is
 * rendered, in the site's date format and language at that time. The certificate and site values are not stored; they
 * are read from the credential and the current site when it is rendered.
 *
 * @since 5.3.0
 */
final class Value_Snapshot {
	/**
	 * Builds a user's full name.
	 *
	 * @since 5.3.0
	 *
	 * @var Full_Name
	 */
	private Full_Name $full_name;

	/**
	 * Token catalog.
	 *
	 * @since 5.3.0
	 *
	 * @var Catalog
	 */
	private Catalog $catalog;

	/**
	 * Builds the learner's token values.
	 *
	 * @since 5.3.2
	 *
	 * @var Learner_Values
	 */
	private Learner_Values $learner_values;

	/**
	 * Constructor.
	 *
	 * @since 5.3.0
	 * @since 5.3.2 Added the `$learner_values` parameter.
	 *
	 * @param Full_Name      $full_name      Builds a user's full name.
	 * @param Catalog        $catalog        Token catalog.
	 * @param Learner_Values $learner_values Builds the learner's token values.
	 */
	public function __construct( Full_Name $full_name, Catalog $catalog, Learner_Values $learner_values ) {
		$this->full_name      = $full_name;
		$this->catalog        = $catalog;
		$this->learner_values = $learner_values;
	}

	/**
	 * Captures the token values for a context. Reads the learner in the context, never the current user.
	 *
	 * @since 5.3.0
	 *
	 * @param Issuance_Context $context What the credential is issued from.
	 *
	 * @return array<string,mixed>
	 */
	public function capture( Issuance_Context $context ): array {
		$values = $this->entity_values( $context );

		/**
		 * Filters the token values a v3 certificate's credential stores when it is issued.
		 *
		 * The values are raw, by token without its braces, such as `learner.full_name`: names and titles as text, dates
		 * as Unix timestamps, durations in seconds, a quiz's points and correct answers as `earned` and `total` numbers,
		 * and its grade as a boolean. Text in place of any of them is printed as it is, with its HTML entities decoded.
		 *
		 * The values are frozen and signed into the credential, so removing a callback leaves the credentials it changed
		 * as they were issued. Only the catalog's tokens are kept, without the certificate and site values, and only
		 * values of the kinds above. The catalog includes the custom tokens added through
		 * `learndash_certificate_v3_custom_tokens`, which take text. A return that is not an array keeps the values as
		 * they were captured.
		 *
		 * @since 5.3.0
		 *
		 * @param array<string,mixed> $values  Token values, by token.
		 * @param Issuance_Context    $context What the credential is issued from: the learner, the course, group or quiz and
		 *                                     its type, the quiz attempt and the completion time.
		 *
		 * @return array<string,mixed> Token values, by token.
		 */
		$filtered = apply_filters( 'learndash_certificate_v3_token_values', $values, $context );

		return $this->storable( $filtered ) ?? $values;
	}

	/**
	 * Returns the token values of the learner and of what the credential is issued for.
	 *
	 * @since 5.3.0
	 *
	 * @param Issuance_Context $context What the credential is issued from.
	 *
	 * @return array<string,mixed>
	 */
	private function entity_values( Issuance_Context $context ): array {
		$learner     = $context->learner;
		$entity_type = $context->entity_type->getValue();

		$values = array_merge(
			[
				'learner.first_name' => Cast::to_string( $learner->first_name ),
				'learner.last_name'  => Cast::to_string( $learner->last_name ),
			],
			$this->learner_values->values( $learner ),
			[
				$entity_type . '.title'           => $context->entity->post_title,
				$entity_type . '.completion_date' => $context->completed_at,
			]
		);

		if ( $context->entity_type->equals( Entity_Type::COURSE() ) ) {
			return array_merge( $values, $this->course_values( $context ) );
		}

		if ( $context->entity_type->equals( Entity_Type::GROUP() ) ) {
			return array_merge( $values, $this->group_values( $context ) );
		}

		if ( $context->entity_type->equals( Entity_Type::QUIZ() ) ) {
			return array_merge( $values, $this->quiz_values( $context ) );
		}

		return $values;
	}

	/**
	 * Returns what the token values filter returned, kept to the values a credential can store: the catalog's tokens
	 * other than the certificate and site values, each with text, a number or a boolean, or, for a token that prints a
	 * count and a total, an `earned` and a `total` number. A pair keeps only those two keys.
	 *
	 * @since 5.3.0
	 *
	 * @param mixed $values What the token values filter returned.
	 *
	 * @return array<string,mixed>|null Null when it is not an array.
	 */
	private function storable( $values ): ?array {
		if ( ! is_array( $values ) ) {
			return null;
		}

		$fields = $this->catalog->fields();
		$kept   = [];

		foreach ( $values as $key => $value ) {
			if (
				! is_string( $key )
				|| ! isset( $fields[ $key ] )
				|| 0 === strpos( $key, 'certificate.' )
				|| 0 === strpos( $key, 'site.' )
			) {
				continue;
			}

			if (
				is_string( $value )
				|| is_bool( $value )
				|| $this->is_number( $value )
			) {
				$kept[ $key ] = $value;

				continue;
			}

			if (
				$fields[ $key ]->format->equals( Format::OUT_OF() )
				&& is_array( $value )
				&& $this->is_number( $value['earned'] ?? null )
				&& $this->is_number( $value['total'] ?? null )
			) {
				$kept[ $key ] = [
					'earned' => $value['earned'],
					'total'  => $value['total'],
				];
			}
		}

		return $kept;
	}

	/**
	 * Returns whether a value is an integer or a finite float. A credential's values are stored as JSON, which has no
	 * infinity or NaN.
	 *
	 * @since 5.3.0
	 *
	 * @param mixed $value Value.
	 *
	 * @return bool
	 */
	private function is_number( $value ): bool {
		return is_int( $value )
			|| (
				is_float( $value )
				&& is_finite( $value )
			);
	}

	/**
	 * Returns the course values: the full name of the course's author, when the learner's access to the course started,
	 * and the seconds from the start time the learner's course activity records to the completion time. A value whose
	 * source is not recorded is left out.
	 *
	 * @since 5.3.0
	 *
	 * @param Issuance_Context $context What the credential is issued from.
	 *
	 * @return array<string,int|string>
	 */
	private function course_values( Issuance_Context $context ): array {
		$course_id = $context->entity->ID;
		$user_id   = $context->learner->ID;
		$values    = [];

		$author = get_userdata( Cast::to_int( $context->entity->post_author ) );

		if ( $author instanceof WP_User ) {
			$author_name = $this->full_name->from_user( $author );

			if ( '' !== $author_name ) {
				$values['course.author'] = $author_name;
			}
		}

		$enrolled_at = Cast::to_int( ld_course_access_from( $course_id, $user_id ) );

		if ( $enrolled_at > 0 ) {
			$values['course.enrollment_date'] = $enrolled_at;
		}

		$activity = learndash_get_user_activity(
			[
				'user_id'       => $user_id,
				'post_id'       => $course_id,
				'course_id'     => $course_id,
				'activity_type' => 'course',
			]
		);

		$started_at = is_object( $activity ) && property_exists( $activity, 'activity_started' )
			? Cast::to_int( $activity->activity_started )
			: 0;

		if (
			$started_at > 0
			&& $context->completed_at >= $started_at
		) {
			$values['course.time_spent'] = $context->completed_at - $started_at;
		}

		return $values;
	}

	/**
	 * Returns the group values: when the learner's access to the group started. It is left out when no start is recorded.
	 *
	 * @since 5.3.0
	 *
	 * @param Issuance_Context $context What the credential is issued from.
	 *
	 * @return array<string,int>
	 */
	private function group_values( Issuance_Context $context ): array {
		$started_at = Cast::to_int( learndash_get_user_group_started_timestamp( $context->entity->ID, $context->learner->ID ) );

		return $started_at > 0
			? [ 'group.enrollment_date' => $started_at ]
			: [];
	}

	/**
	 * Returns the quiz values, read from the learner's recorded attempt the credential is issued for: its percentage, its
	 * points, its correct answers, whether it reached the quiz's passing percentage at issue, and the time it took. None
	 * of them is returned when the attempt's record cannot be found.
	 *
	 * @since 5.3.0
	 *
	 * @param Issuance_Context $context What the credential is issued from.
	 *
	 * @return array<string,mixed>
	 */
	private function quiz_values( Issuance_Context $context ): array {
		$attempt = $this->find_attempt( $context );

		if ( null === $attempt ) {
			return [];
		}

		$percentage = $this->number( Arr::get( $attempt, 'percentage' ) );
		$quiz       = Quiz::find( $context->entity->ID );

		// LearnDash treats a quiz with no passing percentage as passing every attempt, as it does when it records `pass`.
		$passing_percentage = $quiz
			? Cast::to_float( $quiz->get_setting( 'passingpercentage' ) )
			: 0.0;

		return [
			'quiz.percentage' => $percentage,
			'quiz.points'     => [
				'earned' => $this->number( Arr::get( $attempt, 'points' ) ),
				'total'  => $this->number( Arr::get( $attempt, 'total_points' ) ),
			],
			'quiz.correct'    => [
				'earned' => $this->number( Arr::get( $attempt, 'score' ) ),
				'total'  => $this->number( Arr::get( $attempt, 'count' ) ),
			],
			'quiz.grade'      => $percentage >= $passing_percentage,
			'quiz.time_spent' => (int) round( Cast::to_float( Arr::get( $attempt, 'timespent' ) ) ),
		];
	}

	/**
	 * Returns the learner's recorded attempt the credential is issued for: the quiz's entry in the learner's quiz attempts
	 * whose time is the context's attempt.
	 *
	 * @since 5.3.0
	 *
	 * @param Issuance_Context $context What the credential is issued from.
	 *
	 * @return array<mixed>|null Null when no recorded attempt matches.
	 */
	private function find_attempt( Issuance_Context $context ): ?array {
		$attempts = get_user_meta( $context->learner->ID, '_sfwd-quizzes', true );

		if ( ! is_array( $attempts ) ) {
			return null;
		}

		foreach ( $attempts as $attempt ) {
			if (
				is_array( $attempt )
				&& Cast::to_int( Arr::get( $attempt, 'quiz' ) ) === $context->entity->ID
				&& Cast::to_int( Arr::get( $attempt, 'time' ) ) === $context->attempt
			) {
				return $attempt;
			}
		}

		return null;
	}

	/**
	 * Returns a recorded number as an integer when it is whole, and as a float otherwise.
	 *
	 * @since 5.3.0
	 *
	 * @param mixed $value Recorded number.
	 *
	 * @return int|float
	 */
	private function number( $value ) {
		$number = Cast::to_float( $value );

		return floor( $number ) === $number
			? (int) $number
			: $number;
	}
}
