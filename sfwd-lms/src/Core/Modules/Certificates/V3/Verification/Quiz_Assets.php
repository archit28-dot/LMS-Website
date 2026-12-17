<?php
/**
 * Script that puts the verification link in the quiz results box.
 *
 * @since 5.3.0
 *
 * @package LearnDash\Core
 */

namespace LearnDash\Core\Modules\Certificates\V3\Verification;

use StellarWP\Learndash\StellarWP\Assets\Asset;

/**
 * Loads the script that puts the verification link in the quiz results box, on pages that show a quiz.
 *
 * @since 5.3.0
 */
final class Quiz_Assets {
	/**
	 * Script handle.
	 *
	 * @since 5.3.0
	 *
	 * @var string
	 */
	private const HANDLE = 'learndash-certificate-quiz-verification-link';

	/**
	 * Handle of the quiz script, which the quiz enqueues while it renders.
	 *
	 * @since 5.3.0
	 *
	 * @var string
	 */
	private const QUIZ_HANDLE = 'wpProQuiz_front_javascript';

	/**
	 * Enqueues the script for a logged-in user when the page shows a quiz.
	 *
	 * Runs on `wp_footer`, before footer scripts print, since the quiz enqueues its script while its content renders. The
	 * results box shows a certificate only to a logged-in user.
	 *
	 * @since 5.3.0
	 *
	 * @return void
	 */
	public function enqueue(): void {
		if (
			! is_user_logged_in()
			|| ! wp_script_is( self::QUIZ_HANDLE, 'enqueued' )
		) {
			return;
		}

		$script = Asset::add( self::HANDLE, 'js/modules/certificates/quiz-verification-link.js' );

		if ( ! $script instanceof Asset ) {
			return;
		}

		$script
			->set_dependencies( 'jquery' )
			->in_footer()
			->add_localize_script(
				'learndashCertificateQuizVerificationLink',
				[
					'label' => __( 'Verification page', 'learndash' ),
				]
			)
			->register();

		$script->enqueue();
	}
}
