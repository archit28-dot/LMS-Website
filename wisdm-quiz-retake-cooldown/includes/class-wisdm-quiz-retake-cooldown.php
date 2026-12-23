<?php
/**
 * Main plugin loader and shared component registry.
 *
 * @package WISDM_Quiz_Retake_Cooldown
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Initializes the plugin components once and exposes the shared manager.
 */
final class WISDM_Quiz_Retake_Cooldown {

	/** @var WISDM_Quiz_Retake_Cooldown|null */
	private static $instance = null;

	/** @var WISDM_Cooldown_Manager */
	private $cooldown_manager;

	/**
	 * Get or initialize the one plugin instance.
	 *
	 * @return WISDM_Quiz_Retake_Cooldown
	 */
	public static function init() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	/**
	 * Construct shared services and component integrations.
	 */
	private function __construct() {
		$this->cooldown_manager = new WISDM_Cooldown_Manager();

		new WISDM_Quiz_Settings();

		if ( is_admin() ) {
			new WISDM_QRC_Admin();
		}
	}

	/**
	 * Get the shared cooldown manager used by the procedural integrations.
	 *
	 * @return WISDM_Cooldown_Manager
	 */
	public static function get_cooldown_manager() {
		$instance = self::init();
		return $instance->cooldown_manager;
	}
}
