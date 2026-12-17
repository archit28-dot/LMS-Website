<?php
/**
 * Plugin Name: WISDM LearnDash Access Messages
 * Description: Customizes LearnDash course listing messages based on user course access.
 * Version: 1.0.0
 * Author: WISDM
 */

add_filter(
    'learndash_template_content_on_listing_is_hidden',
    'wisdm_register_course_access_text_filter',
    10,
    2
);

function wisdm_register_course_access_text_filter( $is_hidden, $post_id ) {

    // Preserve LearnDash's original visibility decision.
    if ( ! $is_hidden ) {
        return $is_hidden;
    }

    // Only target the LearnDash Courses archive.
    if ( ! is_post_type_archive( 'sfwd-courses' ) ) {
        return $is_hidden;
    }

    // Ensure the current listing item is a course.
    if ( 'sfwd-courses' !== get_post_type( $post_id ) ) {
        return $is_hidden;
    }

    $user_id = get_current_user_id();

    // Check whether the logged-in user has access to this course.
    $has_access = false;

    if ( $user_id && function_exists( 'sfwd_lms_has_access' ) ) {
        $has_access = sfwd_lms_has_access( $post_id, $user_id );
    }

    // Store the appropriate message for this course.
    $GLOBALS['wisdm_course_access_message'] = $has_access
        ? 'You already have access to this course.'
        : 'Purchase this course to unlock the content';

    // Register the translation filter just before LearnDash
    // generates its default hidden-content message.
    add_filter(
        'gettext_learndash',
        'wisdm_replace_course_access_text_once',
        10,
        3
    );

    return $is_hidden;
}

/**
 * Replace the original LearnDash message once.
 */
function wisdm_replace_course_access_text_once(
    $translation,
    $text,
    $domain
) {

    if ( 'Open to access this content' !== $text ) {
        return $translation;
    }

    // Remove this filter after processing the target message.
    remove_filter(
        'gettext_learndash',
        __FUNCTION__,
        10
    );

    $message = $GLOBALS['wisdm_course_access_message'] ?? $translation;

    unset( $GLOBALS['wisdm_course_access_message'] );

    return $message;
}