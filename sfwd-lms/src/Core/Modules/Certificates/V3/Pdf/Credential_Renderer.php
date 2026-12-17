<?php
/**
 * Credential PDF renderer.
 *
 * @since 5.3.0
 *
 * @package LearnDash\Core
 */

namespace LearnDash\Core\Modules\Certificates\V3\Pdf;

use LearnDash\Core\Modules\Certificates\V3\Credentials\DTO\Credential;
use LearnDash\Core\Modules\Certificates\V3\Pdf\Contracts\Renderer;
use LearnDash\Core\Modules\Certificates\V3\Snapshots\Snapshot_Exception;
use LearnDash\Core\Modules\Certificates\V3\Snapshots\Store;
use LearnDash\Core\Modules\Certificates\V3\Tokens\Contracts\Token_Values;
use StellarWP\Learndash\Mpdf\MpdfException;

/**
 * Renders the PDF of a credential from the template snapshot and the token values it froze at issue.
 *
 * It reads the credential and nothing else: not the certificate, the course, group or quiz, the learner, the request,
 * the current user or the main query. So the same credential gives the same PDF wherever it is rendered.
 *
 * @since 5.3.0
 */
final class Credential_Renderer {
	/**
	 * Snapshot store.
	 *
	 * @since 5.3.0
	 *
	 * @var Store
	 */
	private Store $store;

	/**
	 * Credential token values.
	 *
	 * @since 5.3.0
	 *
	 * @var Token_Values
	 */
	private Token_Values $values;

	/**
	 * Template document renderer.
	 *
	 * @since 5.3.0
	 *
	 * @var Renderer
	 */
	private Renderer $renderer;

	/**
	 * Constructor.
	 *
	 * @since 5.3.0
	 *
	 * @param Store        $store    Snapshot store.
	 * @param Token_Values $values   Credential token values.
	 * @param Renderer     $renderer Template document renderer.
	 */
	public function __construct( Store $store, Token_Values $values, Renderer $renderer ) {
		$this->store    = $store;
		$this->values   = $values;
		$this->renderer = $renderer;
	}

	/**
	 * Renders a credential.
	 *
	 * @since 5.3.0
	 *
	 * @param Credential $credential Credential to render.
	 *
	 * @throws Snapshot_Exception If the credential's snapshot cannot be read.
	 * @throws MpdfException      If the PDF cannot be made.
	 *
	 * @return string PDF.
	 */
	public function render( Credential $credential ): string {
		return $this->renderer->render(
			$this->store->get( $credential->snapshot_id )->document,
			$this->values->values( $credential ),
			$credential
		);
	}
}
