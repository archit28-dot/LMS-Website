<?php
/**
 * Provides helper functions.
 *
 * @since 4.25.1
 *
 * @package LearnDash\Course_Reviews
 *
 * cSpell:ignore LEARNDASHCOURSEREVIEWS
 */

use LearnDash\Core\Utilities\Cast;

if ( ! defined( 'ABSPATH' ) ) {
	die;
}

/**
 * The main function responsible for returning the one true LearnDash_Course_Reviews instance to functions everywhere.
 *
 * @since 4.25.1
 *
 * @return void
 */
function learndash_course_reviews_load(): void {
	LEARNDASHCOURSEREVIEWS();
}

/**
 * Returns the main plugin object.
 *
 * @since 4.25.1
 *
 * @return LearnDash_Course_Reviews
 */
function LEARNDASHCOURSEREVIEWS() { // phpcs:ignore WordPress.NamingConventions.ValidFunctionName.FunctionNameInvalid
	return LearnDash_Course_Reviews::instance();
}

/**
 * Loads a template file from the theme if it exists, otherwise from the plugin.
 *
 * @since 4.25.1
 *
 * @param string               $template_name Template path, relative to the src/views directory.
 * @param array<string, mixed> $args          Array of variables to pass into the template file.
 *
 * @return void
 */
function learndash_course_reviews_locate_template( $template_name, $args = array() ) {
	/**
	 * Filter the template name to be located.
	 *
	 * @since 4.25.1
	 *
	 * @param string               $template_name Template path, relative to the src/views directory.
	 * @param array<string, mixed> $args          Array of variables to pass into the template file.
	 *
	 * @return string Template path, relative to the src/views directory.
	 */
	$template_name = apply_filters(
		'learndash_course_reviews_locate_template_name',
		$template_name,
		$args
	);

	/**
	 * Filter the args to use in the template.
	 *
	 * @since 4.25.1
	 *
	 * @param array<string, mixed> $args          Array of variables to pass into the template file.
	 * @param string               $template_name Template path, relative to the src/views directory.
	 *
	 * @return array<string, mixed> Array of variables to pass into the template file.
	 */
	$args = apply_filters(
		'learndash_course_reviews_locate_template_args',
		$args,
		$template_name
	);

	// phpcs:ignore WordPress.PHP.DontExtract.extract_extract -- TODO: Replace template loading logic to not require extract().
	extract(
		$args,
		EXTR_SKIP
	);

	$template_file = '';
	$theme_file    = locate_template( "/learndash-course-reviews/{$template_name}" );

	if ( $theme_file ) {
		$template_file = $theme_file;
	} else {
		$template_file = LEARNDASH_COURSE_REVIEWS_DIR . "src/views/{$template_name}";
	}

	/**
	 * Filter the template file to be located.
	 *
	 * @since 4.25.1
	 *
	 * @param string               $template_file Absolute template path to be loaded.
	 * @param string               $template_name Template path, relative to the src/views directory.
	 * @param array<string, mixed> $args          Array of variables to pass into the template file.
	 *
	 * @return string Absolute template path to be loaded.
	 */
	$template_file = apply_filters(
		'learndash_course_reviews_locate_template',
		$template_file,
		$template_name,
		$args
	);

	include $template_file;
}

/**
 * Check whether the Student has started the Course.
 *
 * @since 4.25.1
 *
 * @param int $course_id Course ID.
 * @param int $user_id   User ID.
 *
 * @return bool
 */
function learndash_course_reviews_user_has_started_course( int $course_id, int $user_id = 0 ): bool {
	$result = false;

	if ( $user_id <= 0 ) {
		$user_id = get_current_user_id();
	}

	// User is not logged in, they cannot have started the Course.
	if ( $user_id === 0 ) {
		return false;
	}

	// Note: If LearnDash is set up to wipe their Course Progress on expiration, we are unable to know whether they have started the Course or not so this will not find any completed Course Steps.
	$course_progress = learndash_course_progress(
		array(
			'array'     => true,
			'course_id' => $course_id,
			'user_id'   => $user_id,
		)
	);

	$result = ! empty( $course_progress['completed'] );

	// Useful to include in our Filter.
	$has_access = sfwd_lms_has_access( $course_id, $user_id );

	/**
	 * Filters whether the Student has started the Course.
	 *
	 * @since 4.25.1
	 *
	 * @param bool                        $result          Whether the Student has started the Course.
	 * @param int                         $course_id       Course ID.
	 * @param int                         $user_id         User ID.
	 * @param bool                        $has_access      Whether the Student has access to the Course.
	 * @param string|array<string, mixed> $course_progress Course Progress.
	 *
	 * @return bool Whether the Student has started the Course.
	 */
	return apply_filters(
		'learndash_course_reviews_user_has_started_course',
		$result,
		$course_id,
		$user_id,
		$has_access,
		$course_progress
	);
}

/**
 * Output the Stars Input for the Review Form.
 *
 * @since 4.25.1
 *
 * @return void
 */
function learndash_course_reviews_stars_input(): void {
	learndash_course_reviews_locate_template( 'stars-input.php' );
}

/**
 * Outputs the Star Rating for a Review.
 *
 * @since 4.25.1
 *
 * @param float $rating Rating.
 *
 * @return void
 */
function learndash_course_reviews_star_rating( float $rating = 0 ): void {
	if ( ! is_numeric( $rating ) ) {
		$rating = 0;
	}

	learndash_course_reviews_locate_template(
		'star-rating.php',
		array(
			'rating' => $rating,
		)
	);
}

/**
 * Creates a Review based on passed Args.
 *
 * @since 4.25.1
 * @since 5.3.1.1 Hardened the handling of the submitted review data.
 *
 * @param array<mixed> $args Review args: `comment_post_ID`, `comment_content`, `rating`, `review_title` and optionally `comment_parent`. Expects unslashed data. The author is always the current user.
 *
 * @return int|false|WP_Error Integer on success, False on not logged in, WP_Error on failure or when the review is rejected as spam.
 */
function learndash_course_reviews_add_review( array $args ) {
	if ( ! is_user_logged_in() ) {
		return false;
	}

	$user = wp_get_current_user();

	$comment_author_ip = '';

	if ( isset( $_SERVER['REMOTE_ADDR'] ) ) {
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Sanitized with the regular expression below, the same way WP Core does in wp_new_comment().
		$comment_author_ip = Cast::to_string( preg_replace( '/[^0-9a-fA-F:., ]/', '', wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) );
	}

	$rating       = max( 1, min( 5, Cast::to_int( $args['rating'] ?? 0 ) ) );
	$review_title = sanitize_text_field( Cast::to_string( $args['review_title'] ?? '' ) );

	/*
	 * wp_new_comment() runs the same flood, duplicate, disallowed keys and moderation checks as a regular
	 * comment, and notifies the moderators. It expects slashed data and does not filter the content of users
	 * who are allowed to post unfiltered HTML, which is why the content goes through kses here.
	 */
	$comment_data = [
		'comment_post_ID'      => Cast::to_int( $args['comment_post_ID'] ?? 0 ),
		'comment_type'         => 'ld_review',
		'comment_parent'       => Cast::to_int( $args['comment_parent'] ?? 0 ),
		'comment_content'      => wp_slash( wp_kses_post( Cast::to_string( $args['comment_content'] ?? '' ) ) ),
		'user_id'              => $user->ID,
		'comment_author'       => wp_slash( $user->display_name ),
		'comment_author_email' => wp_slash( $user->user_email ),
		'comment_author_url'   => wp_slash( $user->user_url ),
		'comment_author_IP'    => $comment_author_ip,
	];

	$review_id = wp_new_comment( $comment_data, true );

	if (
		is_wp_error( $review_id )
		|| ! $review_id
	) {
		return $review_id;
	}

	add_comment_meta(
		$review_id,
		'rating',
		$rating
	);

	add_comment_meta(
		$review_id,
		'review_title',
		wp_slash( $review_title )
	);

	if ( in_array( wp_get_comment_status( $review_id ), [ 'spam', 'trash' ], true ) ) {
		return new WP_Error(
			'learndash_course_reviews_rejected',
			__( 'Your review could not be submitted.', 'learndash' ),
			[ 'status' => 400 ]
		);
	}

	return $review_id;
}

/**
 * Checks if the given Email Address has submitted a Review before for a given Course.
 *
 * If no Email Address is defined, then the currently logged in User will be used.
 *
 * @since 4.25.1
 *
 * @param int    $course_id     Course ID.
 * @param string $email_address Email Address.
 *
 * @return int|false            Comment ID or false if not found.
 */
function learndash_course_reviews_get_user_review( int $course_id, string $email_address = '' ) {
	$args = array(
		'type'    => 'ld_review',
		'post_id' => $course_id,
		'parent'  => 0,
		'number'  => 1,
	);

	if ( empty( $email_address ) ) {
		if ( ! is_user_logged_in() ) {
			return false;
		}

		$args['user_id'] = get_current_user_id();
	} else {
		$args['author_email'] = $email_address;
	}

	$comments = get_comments( $args );

	if ( ! is_array( $comments ) ) {
		return false;
	}

	$comments = array_values(
		array_filter(
			$comments,
			function ( $comment ) {
				return $comment instanceof WP_Comment;
			}
		)
	);

	if ( empty( $comments ) ) {
		return false;
	}

	return Cast::to_int( $comments[0]->comment_ID );
}

/**
 * Gets an Average Review Score for a given Course.
 *
 * @param int          $course_id Course ID.
 * @param array<mixed> $args      get_comments() args.
 *
 * @since 4.25.1
 * @return float|false            Average Review Score, false if no reviews found.
 */
function learndash_course_reviews_get_average_review_score( int $course_id, array $args = array() ) {
	$reviews = get_comments(
		wp_parse_args(
			$args,
			array(
				'post_id' => $course_id,
				'type'    => 'ld_review',
				'status'  => 'approve',
				'fields'  => 'ids',
			)
		)
	);

	if ( ! is_array( $reviews ) ) {
		return false;
	}

	$reviews = array_filter(
		$reviews,
		'is_int'
	);

	if ( empty( $reviews ) ) {
		return false;
	}

	$sum = 0;

	foreach ( $reviews as $comment_id ) {
		$rating = get_comment_meta( $comment_id, 'rating', true );

		if ( ! is_numeric( $rating ) ) {
			$rating = 0;
		}

		$sum = $sum + $rating;
	}

	return $sum / count( $reviews );
}

/**
 * Checks if reviews are enabled for a given course.
 *
 * @since 4.25.1
 *
 * @param int $course_id Course ID.
 *
 * @return bool Whether reviews are enabled for the course.
 */
function learndash_course_reviews_is_review_enabled( int $course_id ): bool {
	$settings = learndash_get_setting( $course_id );

	if (
		is_array( $settings )
		&& isset( $settings['show_reviews'] )
	) {
		return $settings['show_reviews'] === 'yes';
	} else {
		// Check the legacy meta field for backwards compatibility.
		$legacy_show_reviews = get_post_meta( $course_id, 'rbm_ld_reviews_show_reviews', true );

		return $legacy_show_reviews === 'y';
	}
}
