
<?php
/**
 * Plugin Name: WISDM Quiz Retake Cooldown
 * Description: Adds a configurable cooldown after failed LearnDash quizzes.
 * Version: 1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

define( 'WISDM_QRC_PATH', plugin_dir_path( __FILE__ ) );

// Load component files.
require_once WISDM_QRC_PATH . 'includes/class-quiz-settings.php';
require_once WISDM_QRC_PATH . 'includes/class-cooldown-manager.php';
require_once WISDM_QRC_PATH . 'includes/failure-detector.php';
require_once WISDM_QRC_PATH . 'includes/frontend-message.php';


/**
 * Initialize plugin components.
 */
function wisdm_qrc_initialize() {

    // Component 1: Quiz Settings Manager.
    new WISDM_Quiz_Settings();

    // Component 3: Cooldown Manager.
    $GLOBALS['wisdm_qrc_cooldown_manager'] =
        new WISDM_Cooldown_Manager();

}

add_action( 'plugins_loaded', 'wisdm_qrc_initialize' );
