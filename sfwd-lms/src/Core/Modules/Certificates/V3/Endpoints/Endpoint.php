<?php
/**
 * Public certificate endpoint.
 *
 * @since 5.3.0
 *
 * @package LearnDash\Core
 */

namespace LearnDash\Core\Modules\Certificates\V3\Endpoints;

/**
 * A public URL that carries the UUID of a credential in a query var.
 *
 * The URLs are shared and printed, so the query vars cannot change.
 *
 * @since 5.3.0
 */
abstract class Endpoint {
	/**
	 * Returns the name of the query var that carries the credential UUID.
	 *
	 * @since 5.3.0
	 *
	 * @return string
	 */
	abstract public function get_query_var_name(): string;

	/**
	 * Adds the query var to the public query vars.
	 *
	 * @since 5.3.0
	 *
	 * @param mixed $vars Public query vars.
	 *
	 * @return mixed
	 */
	public function add_query_var( $vars ) {
		if ( ! is_array( $vars ) ) {
			return $vars;
		}

		$vars[] = $this->get_query_var_name();

		return $vars;
	}

	/**
	 * Removes an empty value of the query var, so the request resolves as the one without it.
	 *
	 * WordPress keeps a registered query var that is present and empty, and then no longer takes `/?<query var>=` for the static front page.
	 *
	 * @since 5.3.0
	 *
	 * @param mixed $query_vars Query vars of the request.
	 *
	 * @return mixed
	 */
	public function remove_empty_query_var( $query_vars ) {
		if ( ! is_array( $query_vars ) ) {
			return $query_vars;
		}

		$query_var = $this->get_query_var_name();

		if (
			isset( $query_vars[ $query_var ] )
			&& '' === $query_vars[ $query_var ]
		) {
			unset( $query_vars[ $query_var ] );
		}

		return $query_vars;
	}

	/**
	 * Returns whether the request is for this endpoint, whatever its value is.
	 *
	 * A value that is not a string, as in `?<query var>[]=x`, is a request with a malformed value.
	 *
	 * @since 5.3.0
	 *
	 * @return bool
	 */
	public function is_request(): bool {
		$value = get_query_var( $this->get_query_var_name() );

		return is_array( $value ) || ( is_string( $value ) && '' !== $value );
	}

	/**
	 * Returns the UUID the request asks for.
	 *
	 * @since 5.3.0
	 *
	 * @return string The requested value, as given, or an empty string when the request is not for this endpoint.
	 */
	public function get_uuid(): string {
		$uuid = get_query_var( $this->get_query_var_name() );

		if ( ! is_string( $uuid ) ) {
			return '';
		}

		return $uuid;
	}

	/**
	 * Returns the URL of a credential at this endpoint.
	 *
	 * @since 5.3.0
	 *
	 * @param string $uuid Public identifier of the credential.
	 *
	 * @return string
	 */
	public function get_url( string $uuid ): string {
		return add_query_arg( $this->get_query_var_name(), $uuid, home_url( '/' ) );
	}
}
