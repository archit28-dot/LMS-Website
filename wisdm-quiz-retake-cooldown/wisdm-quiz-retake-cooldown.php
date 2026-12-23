<?php
/**
 * Plugin Name: WISDM Quiz Retake Cooldown
 * Description: Adds a configurable cooldown after failed LearnDash quizzes.
 * Version: 1.0.0
 * Text Domain: wisdm-quiz-retake-cooldown
 * Domain Path: /languages
 *
 * @package WISDM_Quiz_Retake_Cooldown
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'WISDM_QRC_VERSION', '1.0.0' );
define( 'WISDM_QRC_PATH', plugin_dir_path( __FILE__ ) );
define( 'WISDM_QRC_URL', plugin_dir_url( __FILE__ ) );

require_once WISDM_QRC_PATH . 'includes/class-cooldown-manager.php';
require_once WISDM_QRC_PATH . 'includes/class-quiz-settings.php';
require_once WISDM_QRC_PATH . 'includes/failure-detector.php';
require_once WISDM_QRC_PATH . 'public/frontend-message.php';
require_once WISDM_QRC_PATH . 'admin/class-admin.php';
require_once WISDM_QRC_PATH . 'includes/class-wisdm-quiz-retake-cooldown.php';

add_action( 'plugins_loaded', array( 'WISDM_Quiz_Retake_Cooldown', 'init' ) );
