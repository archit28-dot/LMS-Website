<?php
/**
 * Certificate token nickname.
 *
 * @since 5.3.2
 *
 * @package LearnDash\Core
 */

namespace LearnDash\Core\Modules\Certificates\V3\Tokens;

use LearnDash\Core\Modules\Certificates\V3\Tokens\Contracts\Learner_Value;
use LearnDash\Core\Utilities\Cast;
use WP_User;

/**
 * Builds the nickname a certificate shows for a user.
 *
 * @since 5.3.2
 */
final class Nickname implements Learner_Value {
	/**
	 * Returns the user's nickname, or the user's display name when the nickname is empty. Both are trimmed, so a name of
	 * only spaces is empty text.
	 *
	 * The names are read as stored on the user, not through a filter, so a filter added later cannot change a name a
	 * credential already stores.
	 *
	 * @since 5.3.2
	 *
	 * @param WP_User $user User to name.
	 *
	 * @return string
	 */
	public function from_user( WP_User $user ): string {
		$nickname = trim( Cast::to_string( $user->nickname ) );

		return '' !== $nickname
			? $nickname
			: trim( Cast::to_string( $user->display_name ) );
	}
}
