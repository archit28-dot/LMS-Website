<?php
/**
 * Admin assets and editor-specific behavior.
 *
 * @package WISDM_Quiz_Retake_Cooldown
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Loads the validation response handler on LearnDash quiz edit screens.
 */
class WISDM_QRC_Admin {

	/**
	 * Register admin hooks.
	 */
	public function __construct() {
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_quiz_settings_script' ) );
	}

	/**
	 * Enqueue the response handler only on a quiz editor screen.
	 *
	 * @return void
	 */
	public function enqueue_quiz_settings_script() {
		$screen = get_current_screen();
		if ( ! $screen || 'sfwd-quiz' !== $screen->post_type || 'post' !== $screen->base ) {
			return;
		}

		$relative_path = 'assets/admin/js/quiz-settings.js';
		$file_path     = WISDM_QRC_PATH . $relative_path;
		$version       = file_exists( $file_path ) ? (string) filemtime( $file_path ) : WISDM_QRC_VERSION;

		wp_enqueue_script(
			'wisdm-qrc-quiz-settings',
			WISDM_QRC_URL . $relative_path,
			array( 'wp-data' ),
			$version,
			true
		);

		wp_localize_script(
			'wisdm-qrc-quiz-settings',
			'WISDM_QRC_Admin',
			array(
				'cooldownValidationMessage' => esc_html__( 'Passing percentage must be greater than zero when retake cooldown is enabled.', 'wisdm-quiz-retake-cooldown' ),
			)
		);
	}
}
