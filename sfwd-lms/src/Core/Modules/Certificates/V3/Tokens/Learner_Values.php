<?php
/**
 * Certificate token learner values.
 *
 * @since 5.3.2
 *
 * @package LearnDash\Core
 */

namespace LearnDash\Core\Modules\Certificates\V3\Tokens;

use LearnDash\Core\Modules\Certificates\V3\Tokens\Contracts\Learner_Value;
use WP_User;

/**
 * Builds the learner token values a credential stores at issue. Each token's value comes from the `Learner_Value` the
 * container passes for it, so a new learner token adds an entry where the container builds this class.
 *
 * @since 5.3.2
 */
final class Learner_Values {
	/**
	 * Builds each learner token's value, by token, in the order the values are returned.
	 *
	 * @since 5.3.2
	 *
	 * @var array<string,Learner_Value>
	 */
	private array $tokens;

	/**
	 * Constructor.
	 *
	 * @since 5.3.2
	 *
	 * @param array<string,Learner_Value> $tokens Builds each learner token's value, by token, in the order the values are
	 *                                            returned.
	 */
	public function __construct( array $tokens ) {
		$this->tokens = $tokens;
	}

	/**
	 * Returns the learner's token values, by token.
	 *
	 * @since 5.3.2
	 *
	 * @param WP_User $learner Learner the credential is issued to.
	 *
	 * @return array<string,string>
	 */
	public function values( WP_User $learner ): array {
		return array_map(
			static function ( Learner_Value $value ) use ( $learner ): string {
				return $value->from_user( $learner );
			},
			$this->tokens
		);
	}
}
