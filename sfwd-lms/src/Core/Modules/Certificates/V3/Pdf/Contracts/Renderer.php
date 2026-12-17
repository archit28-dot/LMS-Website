<?php
/**
 * Certificate template PDF renderer contract.
 *
 * @since 5.3.0
 *
 * @package LearnDash\Core
 */

namespace LearnDash\Core\Modules\Certificates\V3\Pdf\Contracts;

use LearnDash\Core\Modules\Certificates\V3\Credentials\DTO\Credential;
use LearnDash\Core\Modules\Certificates\V3\Template\DTO\Document;

/**
 * Renders a v3 template document to a PDF.
 *
 * Callers depend on this and not on the engine that draws the PDF.
 *
 * @since 5.3.0
 */
interface Renderer {
	/**
	 * Renders a document.
	 *
	 * @since 5.3.0
	 *
	 * @param Document             $document   Template document.
	 * @param array<string,string> $values     Token values, by `group.name`.
	 * @param Credential|null      $credential Credential the PDF is printed for, which only the render hooks receive.
	 *                                         Default null, for a document printed without one.
	 *
	 * @return string PDF.
	 */
	public function render( Document $document, array $values, ?Credential $credential = null ): string;
}
