<?php
/**
 * Certificate custom tokens.
 *
 * @since 5.3.0
 *
 * @package LearnDash\Core
 */

namespace LearnDash\Core\Modules\Certificates\V3\Tokens;

use LearnDash\Core\Modules\Certificates\V3\Tokens\DTO\Field;

/**
 * Returns the text tokens a developer adds to the catalog through a filter.
 *
 * @since 5.3.0
 */
final class Custom_Tokens {
	/**
	 * Returns the custom tokens as text fields, in the order the filter returns them.
	 *
	 * @since 5.3.0
	 *
	 * @param string                                                 $group           Translated label of the group the tokens are listed under.
	 * @param array<int,array{label:string,fields:array<int,Field>}> $built_in_groups The catalog's built-in groups, whose names a custom
	 *                                                                                token's key may not start with.
	 *
	 * @return array<int,Field>
	 */
	public function fields( string $group, array $built_in_groups ): array {
		/**
		 * Filters the custom tokens a v3 certificate can hold, added to the builder's Live data in a Custom group.
		 *
		 * Each entry is keyed by its token without the braces, such as `acme.initials`, and holds a `label` and a
		 * `sample`, both text. The key is lowercase letters and underscores on each side of one dot, and its part before
		 * the dot may not be `learner`, `certificate`, `course`, `group`, `quiz` or `site`. An entry that breaks a rule is
		 * left out.
		 *
		 * Custom tokens are text. A credential gets a custom token's value from `learndash_certificate_v3_token_values`
		 * when it is issued, and keeps printing it after the callback that added the token is removed.
		 *
		 * The filter runs each time the token catalog is read, so return the same tokens throughout a request.
		 *
		 * @since 5.3.0
		 *
		 * @param array<string,array{label:string,sample:string}> $tokens Custom tokens, by token.
		 *
		 * @return array<string,array{label:string,sample:string}> Custom tokens, by token.
		 */
		$tokens = apply_filters( 'learndash_certificate_v3_custom_tokens', [] );

		return $this->kept( $tokens, $group, $this->names( $built_in_groups ) );
	}

	/**
	 * Returns the entries the custom tokens filter returned that follow its rules, as text fields of a group.
	 *
	 * @since 5.3.0
	 *
	 * @param mixed    $tokens         What the custom tokens filter returned.
	 * @param string   $group          Translated label of the group the tokens are listed under.
	 * @param string[] $built_in_names Names of the catalog's built-in groups.
	 *
	 * @return array<int,Field>
	 */
	private function kept( $tokens, string $group, array $built_in_names ): array {
		if ( ! is_array( $tokens ) ) {
			return [];
		}

		$fields = [];

		foreach ( $tokens as $key => $token ) {
			if (
				! is_string( $key )
				|| ! $this->is_custom_key( $key, $built_in_names )
				|| ! is_array( $token )
				|| ! isset( $token['label'], $token['sample'] )
				|| ! is_string( $token['label'] )
				|| '' === $token['label']
				|| ! is_string( $token['sample'] )
			) {
				continue;
			}

			$fields[] = new Field(
				[
					'key'    => $key,
					'group'  => $group,
					'label'  => $token['label'],
					'format' => Format::TEXT(),
					'sample' => $token['sample'],
				]
			);
		}

		return $fields;
	}

	/**
	 * Returns whether a key is a whole token outside the built-in groups.
	 *
	 * @since 5.3.0
	 *
	 * @param string   $key            Token without its braces.
	 * @param string[] $built_in_names Names of the catalog's built-in groups.
	 *
	 * @return bool
	 */
	private function is_custom_key( string $key, array $built_in_names ): bool {
		return Token::is_key( $key )
			&& ! in_array( explode( '.', $key, 2 )[0], $built_in_names, true );
	}

	/**
	 * Returns the names of token groups, each the part of its keys before the dot.
	 *
	 * @since 5.3.0
	 *
	 * @param array<int,array{label:string,fields:array<int,Field>}> $groups Token groups.
	 *
	 * @return string[]
	 */
	private function names( array $groups ): array {
		$names = [];

		foreach ( $groups as $group ) {
			foreach ( $group['fields'] as $field ) {
				$names[] = explode( '.', $field->key, 2 )[0];
			}
		}

		return array_values( array_unique( $names ) );
	}
}
