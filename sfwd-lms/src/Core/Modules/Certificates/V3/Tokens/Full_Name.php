<?php
/**
 * Certificate token full name.
 *
 * @since 5.3.0
 *
 * @package LearnDash\Core
 */

namespace LearnDash\Core\Modules\Certificates\V3\Tokens;

use LearnDash\Core\Modules\Certificates\V3\Tokens\Contracts\Learner_Value;
use LearnDash\Core\Utilities\Cast;
use WP_User;

/**
 * Builds the full name a certificate shows for a user, such as the learner or the course author.
 *
 * @since 5.3.0
 */
final class Full_Name implements Learner_Value {
	/**
	 * Returns the user's first and last name joined by a space, or the user's display name when both are empty. The
	 * result is trimmed, so a name of only spaces is empty text.
	 *
	 * The names are read as stored on the user, not through a filter, so a filter added later cannot change a name a
	 * credential already stores.
	 *
	 * @since 5.3.0
	 *
	 * @param WP_User $user User to name.
	 *
	 * @return string
	 */
	public function from_user( WP_User $user ): string {
		$full_name = trim( Cast::to_string( $user->first_name ) . ' ' . Cast::to_string( $user->last_name ) );

		return '' !== $full_name
			? $full_name
			: trim( Cast::to_string( $user->display_name ) );
	}
}
