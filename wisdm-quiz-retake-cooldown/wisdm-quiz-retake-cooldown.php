<?php
/**
 * Plugin Name: WISDM Quiz Retake Cooldown
 * Description: Adds configurable retake cooldowns to LearnDash quizzes.
 * Version: 1.0.0
 * Author: WISDM
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// Load component classes.
require_once plugin_dir_path( __FILE__ ) . 'includes/class-quiz-settings.php';
require_once plugin_dir_path( __FILE__ ) . 'includes/class-failure-detector.php';
require_once plugin_dir_path( __FILE__ ) . 'includes/class-cooldown-manager.php';
require_once plugin_dir_path( __FILE__ ) . 'includes/class-attempt-restriction.php';
require_once plugin_dir_path( __FILE__ ) . 'includes/class-frontend-message.php';

// Initialize components.
add_action( 'plugins_loaded', function() {

    new WISDM_Quiz_Settings();
    new WISDM_Failure_Detector();
    new WISDM_Cooldown_Manager();
    new WISDM_Attempt_Restriction();
    new WISDM_Frontend_Message();

} );