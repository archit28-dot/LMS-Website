<?php
/**
 * Component 5: Frontend Message Handler
 *
 * Hides a quiz during an active cooldown and displays
 * the remaining waiting time to the student.
 */


// /**
//  * Check cooldown before displaying the quiz.
//  *
//  * @param int $attempts_left    Number of attempts left.
//  * @param int $attempts_count   Total number of allowed quiz attempts.
//  * @param int $user_id          WordPress user ID.
//  * @param int $quiz_id          LearnDash quiz post ID.
//  *
//  * @return int
//  */
// function wisdm_qrc_filter_quiz_attempts($attempts_left, $attempts_count, $user_id, $quiz_id) {

//     // Check whether the student's cooldown is active.
//     if ($GLOBALS['wisdm_qrc_cooldown_manager']->is_cooldown_active($user_id, $quiz_id)) {

//         // Tell LearnDash that no attempts are available.
//         return 0;
//     }

//     // Preserve LearnDash's original result.
//     return $attempts_left;
// }

// add_filter(
//     'learndash_quiz_attempts',
//     'wisdm_qrc_filter_quiz_attempts',
//     10,
//     4
// );

/**
 * Display a custom cooldown message instead of quiz content.
 *
 * @param string $content Existing quiz content.
 * @param WP_Post $post   Current quiz post.
 *
 * @return string
 */
function wisdm_qrc_display_cooldown_message( $content, $post ) {

    // Apply only to logged-in students.
    if ( ! is_user_logged_in() ) {
        return $content;
    }

    // Validate quiz post.
    if (!( $post instanceof WP_Post ) || 'sfwd-quiz' !== $post->post_type) {
        return $content;
    }

    $user_id = get_current_user_id();
    $quiz_id = absint( $post->ID );

    // Check whether cooldown is active.
    if (!$GLOBALS['wisdm_qrc_cooldown_manager']->is_cooldown_active($user_id, $quiz_id)) {
        return $content;
    }

    // Get remaining cooldown time in seconds.
    $remaining_seconds = $GLOBALS['wisdm_qrc_cooldown_manager']->get_remaining_time($user_id, $quiz_id);

    if ( $remaining_seconds <= 0 ) {
        return $content;
    }

    // Convert seconds into hours, minutes and seconds.
    $hours = floor( $remaining_seconds / HOUR_IN_SECONDS );

    $minutes = floor(( $remaining_seconds % HOUR_IN_SECONDS ) / MINUTE_IN_SECONDS);

    $seconds = $remaining_seconds % MINUTE_IN_SECONDS;

    // Build the message.
    $message = sprintf(
        'You have failed this quiz. You can attempt it again in %d hours, %d minutes and %d seconds.',
        $hours,
        $minutes,
        $seconds
    );

    // Return custom message instead of quiz content.
    return '<div class="wisdm-qrc-cooldown-message">' .
        esc_html( $message ) .
        '</div>';
}

add_filter(
    'learndash_quiz_content',
    'wisdm_qrc_display_cooldown_message',
    10,
    2
);