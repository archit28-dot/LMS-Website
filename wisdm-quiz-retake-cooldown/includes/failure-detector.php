
<?php
/**
 * Component 2: Failed Attempt Detector
 *
 * Detects normal LearnDash quiz submissions and:
 * - Saves a cooldown when a student fails.
 * - Clears an existing cooldown when a student passes.
 *
 * Scope:
 * - Logged-in students.
 * - Ordinary automatically graded quizzes.
 */

// Listen for LearnDash quiz submissions.
add_action(
    'learndash_quiz_submitted',
    'wisdm_qrc_detect_failed_attempt',
    10,
    2
);


/**
 * Detect whether a submitted quiz attempt was passed or failed.
 *
 * @param array   $quizdata LearnDash quiz attempt data.
 * @param WP_User $user     User who submitted the quiz.
 *
 * @return void
 */
function wisdm_qrc_detect_failed_attempt( $quizdata, $user ) {

    // --------------------------------------------------
    // STEP 1: Validate the submitted data.
    // --------------------------------------------------

    if ( ! is_array( $quizdata ) ) {
        return;
    }

    // Only process valid logged-in WordPress users.
    if ( ! ( $user instanceof WP_User ) || ! $user->exists() ) {
        return;
    }

    // Check whether the LearnDash quiz ID exists.
    if (
        ! isset( $quizdata['quiz'] ) ||
        ! is_numeric( $quizdata['quiz'] )
    ) {
        return;
    }

    $quiz_id = absint( $quizdata['quiz'] );
    $user_id = absint( $user->ID );

    if ( ! $quiz_id || ! $user_id ) {
        return;
    }

    // Confirm that the ID belongs to a LearnDash quiz.
    if ( 'sfwd-quiz' !== get_post_type( $quiz_id ) ) {
        return;
    }

    // A normal submission should contain an attempt identifier.
    if (
        ! isset( $quizdata['quiz_key'] ) ||
        ! is_scalar( $quizdata['quiz_key'] ) ||
        '' === (string) $quizdata['quiz_key']
    ) {
        return;
    }

    // The pass field must be available.
    if ( ! array_key_exists( 'pass', $quizdata ) ) {
        return;
    }


    // --------------------------------------------------
    // STEP 2: Determine whether the student passed.
    // --------------------------------------------------

    $passed = in_array(
        $quizdata['pass'],
        array( 1, '1', true ),
        true
    );

    // If the student passed, remove any existing cooldown.
    if ( $passed ) {

        WISDM_Quiz_Retake_Cooldown::get_cooldown_manager()->clear_cooldown( $user_id, $quiz_id );

        return;
    }


    // --------------------------------------------------
    // STEP 3: Process a failed attempt.
    // --------------------------------------------------

    $failed = in_array(
        $quizdata['pass'],
        array( 0, '0', false ),
        true
    );

    // Ignore unexpected pass values.
    if ( ! $failed ) {
        return;
    }


    // --------------------------------------------------
    // STEP 4: Check whether cooldown is enabled.
    // --------------------------------------------------

    $cooldown_hours = get_post_meta(
        $quiz_id,
        '_retake_cooldown_hours',
        true
    );

    $cooldown_hours = absint( $cooldown_hours );

    // Zero means cooldown is disabled for this quiz.
    if ( 0 === $cooldown_hours ) {
        return;
    }


    // --------------------------------------------------
    // STEP 5: Get the failed attempt timestamp.
    // --------------------------------------------------

    if (! isset( $quizdata['time'] ) || ! is_numeric( $quizdata['time'] )) {
        return;
    }

    $failed_at = absint( $quizdata['time'] );

    if ( ! $failed_at ) {
        return;
    }


    // --------------------------------------------------
    // STEP 6: Save the cooldown using Component 3.
    // --------------------------------------------------

    WISDM_Quiz_Retake_Cooldown::get_cooldown_manager()->save_cooldown( $user_id, $quiz_id, $failed_at );
}
