<?php
/**
 * Certificate token values a certificate is rendered with.
 *
 * @since 5.3.0
 *
 * @package LearnDash\Core
 */

namespace LearnDash\Core\Modules\Certificates\V3\Tokens\Contracts;

use LearnDash\Core\Modules\Certificates\V3\Credentials\DTO\Credential;

/**
 * Returns the token values a certificate is rendered with: a credential's, or the samples for a preview.
 *
 * @since 5.3.0
 */
interface Token_Values {
	/**
	 * Returns a value for every catalog token, keyed by token. A credential's values also hold the values it stored for
	 * tokens outside the catalog.
	 *
	 * @since 5.3.0
	 *
	 * @param Credential|null $credential Credential to render, or null when there is none.
	 *
	 * @return array<string,string>
	 */
	public function values( ?Credential $credential ): array;
}
