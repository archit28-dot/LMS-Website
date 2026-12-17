<?php
/**
 * Preview PDF renderer.
 *
 * @since 5.3.0
 *
 * @package LearnDash\Core
 */

namespace LearnDash\Core\Modules\Certificates\V3\Pdf;

use LearnDash\Core\Modules\Certificates\V3\Pdf\Contracts\Renderer;
use LearnDash\Core\Modules\Certificates\V3\Template\DTO\Document;
use LearnDash\Core\Modules\Certificates\V3\Tokens\Contracts\Token_Values;
use StellarWP\Learndash\Mpdf\MpdfException;

/**
 * Renders the PDF of a template document with the catalog's samples, for the builder's test PDF.
 *
 * It ends where `Credential_Renderer` ends, in the template document renderer, and differs only in its values: the
 * samples, never a learner's. It reads no credential, snapshot, request or user.
 *
 * @since 5.3.0
 */
final class Preview_Renderer {
	/**
	 * Template document renderer.
	 *
	 * @since 5.3.0
	 *
	 * @var Renderer
	 */
	private Renderer $renderer;

	/**
	 * Token values a preview is rendered with.
	 *
	 * @since 5.3.0
	 *
	 * @var Token_Values
	 */
	private Token_Values $values;

	/**
	 * Constructor.
	 *
	 * @since 5.3.0
	 *
	 * @param Renderer     $renderer Template document renderer.
	 * @param Token_Values $values   Token values a preview is rendered with.
	 */
	public function __construct( Renderer $renderer, Token_Values $values ) {
		$this->renderer = $renderer;
		$this->values   = $values;
	}

	/**
	 * Renders a document.
	 *
	 * @since 5.3.0
	 *
	 * @param Document $document Template document.
	 *
	 * @throws MpdfException If the PDF cannot be made.
	 *
	 * @return string PDF.
	 */
	public function render( Document $document ): string {
		return $this->renderer->render( $document, $this->values->values( null ) );
	}
}
