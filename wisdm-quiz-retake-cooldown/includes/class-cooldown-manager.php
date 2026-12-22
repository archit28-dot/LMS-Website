<?php
/**
 * Component 3: Cooldown Manager
 *
 * Handles storing, retrieving, calculating and clearing
 * student-specific quiz cooldowns.
 *
 * @package WISDM_Quiz_Retake_Cooldown
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class WISDM_Cooldown_Manager {

    /**
     * Generate the user meta key for a particular quiz.
     *
     * @param int $quiz_id LearnDash quiz ID.
     * @return string
     */
    private function get_meta_key( $quiz_id ) {

        return '_retake_cooldown_' . absint( $quiz_id );
    }


    /**
     * Save the failed attempt timestamp.
     *
     * @param int $user_id   Student's WordPress user ID.
     * @param int $quiz_id   LearnDash quiz post ID.
     * @param int $failed_at Unix timestamp of failure.
     *
     * @return bool
     */
    public function save_cooldown( $user_id, $quiz_id, $failed_at ) {

        $user_id   = absint( $user_id );
        $quiz_id   = absint( $quiz_id );
        $failed_at = absint( $failed_at );

        if ( ! $user_id || ! $quiz_id || ! $failed_at ) {
            return false;
        }

        $meta_key = $this->get_meta_key( $quiz_id );

        update_user_meta(
            $user_id,
            $meta_key,
            $failed_at
        );

        return true;
    }


    /**
     * Calculate cooldown expiry timestamp.
     *
     * @param int $user_id Student's WordPress user ID.
     * @param int $quiz_id LearnDash quiz post ID.
     *
     * @return int|false Expiry timestamp or false.
     */
    public function get_cooldown_expiry( $user_id, $quiz_id ) {

        $user_id = absint( $user_id );
        $quiz_id = absint( $quiz_id );

        if ( ! $user_id || ! $quiz_id ) {
            return false;
        }

        $meta_key = $this->get_meta_key( $quiz_id );

        $failed_at = get_user_meta(
            $user_id,
            $meta_key,
            true
        );

        if ( ! is_numeric( $failed_at ) || (int) $failed_at <= 0 ) {
            return false;
        }

        // Read quiz-level cooldown duration.
        $cooldown_hours = get_post_meta(
            $quiz_id,
            '_retake_cooldown_hours',
            true
        );

        $cooldown_hours = absint( $cooldown_hours );

        // Zero means cooldown is disabled.
        if ( 0 === $cooldown_hours ) {
            return false;
        }

        // Calculate expiry using the original failure timestamp.
        return (int) $failed_at +
            ( $cooldown_hours * HOUR_IN_SECONDS );
    }


    /**
     * Check whether cooldown is active.
     *
     * @param int $user_id Student's WordPress user ID.
     * @param int $quiz_id LearnDash quiz post ID.
     *
     * @return bool
     */
    public function is_cooldown_active( $user_id, $quiz_id ) {

        $expiry_time = $this->get_cooldown_expiry(
            $user_id,
            $quiz_id
        );

        if ( false === $expiry_time ) {
            return false;
        }

        if ( time() < $expiry_time ) {
            return true;
        }

        // Remove expired cooldown record.
        $this->clear_cooldown(
            $user_id,
            $quiz_id
        );

        return false;
    }


    /**
     * Get remaining cooldown time in seconds.
     *
     * @param int $user_id Student's WordPress user ID.
     * @param int $quiz_id LearnDash quiz post ID.
     *
     * @return int
     */
    public function get_remaining_time( $user_id, $quiz_id ) {

        $expiry_time = $this->get_cooldown_expiry(
            $user_id,
            $quiz_id
        );

        if ( false === $expiry_time ) {
            return 0;
        }

        $remaining_seconds = $expiry_time - time();

        if ( $remaining_seconds <= 0 ) {

            $this->clear_cooldown(
                $user_id,
                $quiz_id
            );

            return 0;
        }

        return $remaining_seconds;
    }


    /**
     * Clear a student's cooldown record.
     *
     * @param int $user_id Student's WordPress user ID.
     * @param int $quiz_id LearnDash quiz post ID.
     *
     * @return bool
     */
    public function clear_cooldown( $user_id, $quiz_id ) {

        $user_id = absint( $user_id );
        $quiz_id = absint( $quiz_id );

        if ( ! $user_id || ! $quiz_id ) {
            return false;
        }

        $meta_key = $this->get_meta_key( $quiz_id );

        delete_user_meta(
            $user_id,
            $meta_key
        );

        return true;
    }

}