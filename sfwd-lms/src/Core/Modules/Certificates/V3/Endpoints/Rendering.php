<?php
/**
 * Public certificate rendering URL.
 *
 * @since 5.3.0
 *
 * @package LearnDash\Core
 */

namespace LearnDash\Core\Modules\Certificates\V3\Endpoints;

/**
 * Public certificate rendering URL.
 *
 * Resolves `/?learndash_certificate_pdf=<uuid>`.
 *
 * @since 5.3.0
 */
final class Rendering extends Endpoint {
	/**
	 * Query var that carries the UUID of the credential whose certificate PDF is requested.
	 *
	 * @since 5.3.0
	 *
	 * @var string
	 */
	public static string $query_var = 'learndash_certificate_pdf';

	/**
	 * Returns the name of the query var that carries the credential UUID.
	 *
	 * @since 5.3.0
	 *
	 * @return string
	 */
	public function get_query_var_name(): string {
		return self::$query_var;
	}
}
