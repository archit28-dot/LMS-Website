<?php
/**
 * Certificate token value read from a user.
 *
 * @since 5.3.2
 *
 * @package LearnDash\Core
 */

namespace LearnDash\Core\Modules\Certificates\V3\Tokens\Contracts;

use WP_User;

/**
 * Builds one token's value from a user, such as the learner a credential is issued to.
 *
 * @since 5.3.2
 */
interface Learner_Value {
	/**
	 * Returns the token's value for a user.
	 *
	 * @since 5.3.2
	 *
	 * @param WP_User $user User to read the value from.
	 *
	 * @return string
	 */
	public function from_user( WP_User $user ): string;
}
