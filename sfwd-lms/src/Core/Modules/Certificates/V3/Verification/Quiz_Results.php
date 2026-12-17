<?php
/**
 * Verification link in the quiz completion response.
 *
 * @since 5.3.0
 *
 * @package LearnDash\Core
 */

namespace LearnDash\Core\Modules\Certificates\V3\Verification;

use LearnDash\Core\Modules\Certificates\V3\Credentials\Entity_Type;
use LearnDash\Core\Modules\Certificates\V3\Endpoints\Verification;
use LearnDash\Core\Utilities\Cast;

/**
 * Adds the submitted attempt's verification URL to the quiz completion response, for the results box to link.
 *
 * @since 5.3.0
 */
final class Quiz_Results {
	/**
	 * Key the verification URL is sent under, in the response's `quiz_result_settings`.
	 *
	 * @since 5.3.0
	 *
	 * @var string
	 */
	public static string $url_key = 'certificate_verification_url';

	/**
	 * Verification endpoint.
	 *
	 * @since 5.3.0
	 *
	 * @var Verification
	 */
	private Verification $endpoint;

	/**
	 * Constructor.
	 *
	 * @since 5.3.0
	 *
	 * @param Verification $endpoint Verification endpoint.
	 */
	public function __construct( Verification $endpoint ) {
		$this->endpoint = $endpoint;
	}

	/**
	 * Adds the verification URL of the attempt the current user just submitted.
	 *
	 * The response is sent after `learndash_quiz_completed`, which issues the attempt's credential, so a passing attempt
	 * already has one. The attempt is identified by its quiz and its `time`, as when it was issued.
	 *
	 * @since 5.3.0
	 *
	 * @param mixed $settings Quiz result settings sent with the response.
	 * @param mixed $quizdata Submitted attempt: `quiz` (quiz post ID) and `time`.
	 *
	 * @return mixed
	 */
	public function add_url( $settings, $quizdata ) {
		if (
			! is_array( $settings )
			|| ! is_array( $quizdata )
		) {
			return $settings;
		}

		$url = $this->endpoint->get_url_for(
			get_current_user_id(),
			Entity_Type::QUIZ(),
			Cast::to_int( $quizdata['quiz'] ?? 0 ),
			Cast::to_int( $quizdata['time'] ?? 0 )
		);

		if ( $url !== '' ) {
			$settings[ self::$url_key ] = $url;
		}

		return $settings;
	}
}
