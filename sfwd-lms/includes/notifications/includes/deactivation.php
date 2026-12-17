<?php
/**
 * Deactivation functions.
 *
 * @since 5.2.0
 *
 * @package LearnDash\Notifications
 *
 * cspell:ignore leanrdash
 */

// Exit if accessed directly
defined( 'ABSPATH' ) || exit;

/**
 * Removes the add-on's scheduled cron events.
 *
 * @since 5.2.0
 *
 * @return void
 */
function learndash_notifications_deactivate() {
	wp_unschedule_hook( 'learndash_notifications_cron' );
	wp_unschedule_hook( 'learndash_notifications_cron_hourly' );
	wp_unschedule_hook( 'learndash_notifications_drip_lesson' );
	wp_unschedule_hook( 'learndash_notifications_drips_check' );
	wp_unschedule_hook( 'leanrdash_notifications_send_delayed_email' );
}
