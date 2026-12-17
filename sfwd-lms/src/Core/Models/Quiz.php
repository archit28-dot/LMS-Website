<?php
/**
 * This class provides the easy way to operate a quiz.
 *
 * @since 4.6.0
 *
 * @package LearnDash\Core
 */

namespace LearnDash\Core\Models;

use LDLMS_Post_Types;
use LearnDash\Core\Utilities\Cast;

/**
 * Quiz model class.
 *
 * @since 4.6.0
 */
class Quiz extends Step {
	use Traits\Has_Materials;

	/**
	 * Returns allowed post types.
	 *
	 * @since 4.6.0
	 *
	 * @return string[]
	 */
	public static function get_allowed_post_types(): array {
		return [
			LDLMS_Post_Types::get_post_type_slug( LDLMS_Post_Types::QUIZ ),
		];
	}

	/**
	 * Returns the percentage, from 0 to 100, a quiz needs to be passed when it sets none. The quiz settings screen uses it too.
	 *
	 * @since 5.3.1
	 *
	 * @return float
	 */
	public static function get_default_passing_percentage(): float {
		$default = 80.0;

		/**
		 * Filters the default passing percentage of a quiz, as a percentage from 0 to 100.
		 *
		 * @since 5.3.1
		 *
		 * @param float $percentage Default passing percentage.
		 *
		 * @return float Default passing percentage.
		 */
		$percentage = apply_filters(
			'learndash_model_quiz_default_passing_percentage',
			$default
		);

		if ( self::is_passing_percentage( $percentage ) ) {
			return Cast::to_float( $percentage );
		}

		return $default;
	}

	/**
	 * Returns the percentage, from 0 to 100, an attempt needs to pass the quiz. The default when the quiz does not set one or sets one outside 0 to 100.
	 *
	 * @since 5.3.1
	 *
	 * @return float
	 */
	public function get_passing_percentage(): float {
		$percentage = $this->get_setting( 'passingpercentage' );

		if ( self::is_passing_percentage( $percentage ) ) {
			return Cast::to_float( $percentage );
		}

		return self::get_default_passing_percentage();
	}

	/**
	 * Whether a value is a possible passing percentage: a number from 0 to 100 inclusive.
	 *
	 * @since 5.3.1
	 *
	 * @param mixed $percentage The value to check.
	 *
	 * @return bool
	 */
	private static function is_passing_percentage( $percentage ): bool {
		return is_numeric( $percentage )
			&& Cast::to_float( $percentage ) >= 0
			&& Cast::to_float( $percentage ) <= 100;
	}

	/**
	 * Returns a certificate award or null if not set.
	 *
	 * @since 5.3.0
	 *
	 * @return Certificate|null
	 */
	public function get_award_certificate(): ?Certificate {
		return Certificate::find(
			Cast::to_int( $this->get_setting( 'certificate' ) )
		);
	}

	/**
	 * Returns the score, as a fraction of 1, a quiz awards its certificate at when it sets none. The quiz settings screen and the legacy certificate link use it too.
	 *
	 * @since 5.3.0
	 *
	 * @return float
	 */
	public static function get_default_certificate_threshold(): float {
		/**
		 * Filters the default certificate threshold of a quiz, as a fraction of 1.
		 *
		 * @since 5.3.0
		 *
		 * @param float $threshold Default certificate threshold.
		 *
		 * @return float Default certificate threshold.
		 */
		$default   = 0.8;
		$threshold = Cast::to_float(
			apply_filters(
				'learndash_model_quiz_default_certificate_threshold',
				$default
			)
		);

		return self::is_certificate_threshold( $threshold ) ? $threshold : $default;
	}

	/**
	 * Returns the score an attempt needs to earn the certificate, as a fraction of 1. The default when the quiz does not set one or sets one outside 0 to 1.
	 *
	 * @since 5.3.0
	 *
	 * @return float
	 */
	public function get_certificate_threshold(): float {
		$threshold = $this->get_setting( 'threshold' );

		if (
			is_numeric( $threshold )
			&& self::is_certificate_threshold( (float) $threshold )
		) {
			return (float) $threshold;
		}

		return self::get_default_certificate_threshold();
	}

	/**
	 * Whether a value is a possible certificate threshold: a fraction of 1, from 0 to 1 inclusive.
	 *
	 * @since 5.3.0
	 *
	 * @param float $threshold The value to check.
	 *
	 * @return bool
	 */
	private static function is_certificate_threshold( float $threshold ): bool {
		return $threshold >= 0 && $threshold <= 1;
	}
}
