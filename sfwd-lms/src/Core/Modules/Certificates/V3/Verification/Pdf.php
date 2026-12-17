<?php
/**
 * Public certificate PDF.
 *
 * @since 5.3.0
 *
 * @package LearnDash\Core
 */

namespace LearnDash\Core\Modules\Certificates\V3\Verification;

use LearnDash\Core\Modules\Certificates\V3\Credentials\Credential_Exception;
use LearnDash\Core\Modules\Certificates\V3\Credentials\Credential_Unavailable_Exception;
use LearnDash\Core\Modules\Certificates\V3\Credentials\Logger;
use LearnDash\Core\Modules\Certificates\V3\Credentials\Repository;
use LearnDash\Core\Modules\Certificates\V3\Endpoints\Rendering;
use LearnDash\Core\Modules\Certificates\V3\Pdf\Credential_Renderer;
use LearnDash\Core\Modules\Certificates\V3\Pdf\Response;
use LearnDash\Core\Modules\Certificates\V3\Snapshots\Snapshot_Exception;
use StellarWP\Learndash\Mpdf\MpdfException;

/**
 * Serves the certificate PDF of a credential that passes the verification check.
 *
 * Resolves `/?learndash_certificate_pdf=<uuid>`. Every request runs the license gate and the checksum check again, and a credential that does not return `verified` gets no PDF. The PDF is rendered from the credential's snapshot on the request and never stored.
 *
 * @since 5.3.0
 */
final class Pdf {
	/**
	 * Certificate PDF URL.
	 *
	 * @since 5.3.0
	 *
	 * @var Rendering
	 */
	private Rendering $endpoint;

	/**
	 * Credential verifier.
	 *
	 * @since 5.3.0
	 *
	 * @var Verifier
	 */
	private Verifier $verifier;

	/**
	 * Credential repository.
	 *
	 * @since 5.3.0
	 *
	 * @var Repository
	 */
	private Repository $repository;

	/**
	 * Credential PDF renderer.
	 *
	 * @since 5.3.0
	 *
	 * @var Credential_Renderer
	 */
	private Credential_Renderer $renderer;

	/**
	 * PDF response.
	 *
	 * @since 5.3.0
	 *
	 * @var Response
	 */
	private Response $response;

	/**
	 * Certificates logger.
	 *
	 * @since 5.3.0
	 *
	 * @var Logger
	 */
	private Logger $logger;

	/**
	 * Constructor.
	 *
	 * @since 5.3.0
	 *
	 * @param Rendering           $endpoint   Certificate PDF URL.
	 * @param Verifier            $verifier   Credential verifier.
	 * @param Repository          $repository Credential repository.
	 * @param Credential_Renderer $renderer   Credential PDF renderer.
	 * @param Response            $response   PDF response.
	 * @param Logger              $logger     Certificates logger.
	 */
	public function __construct(
		Rendering $endpoint,
		Verifier $verifier,
		Repository $repository,
		Credential_Renderer $renderer,
		Response $response,
		Logger $logger
	) {
		$this->endpoint   = $endpoint;
		$this->verifier   = $verifier;
		$this->repository = $repository;
		$this->renderer   = $renderer;
		$this->response   = $response;
		$this->logger     = $logger;
	}

	/**
	 * Answers a PDF request, and ends the request.
	 *
	 * Runs after `Headers::send()`, so a response with no PDF already carries its protections.
	 *
	 * @since 5.3.0
	 *
	 * @return void
	 */
	public function serve(): void {
		if ( ! $this->endpoint->is_request() ) {
			return;
		}

		$status = $this->respond( $this->endpoint->get_uuid() );

		if ( 200 !== $status ) {
			status_header( $status );
		}

		exit;
	}

	/**
	 * Renders the PDF of a requested credential, or says why there is none.
	 *
	 * @since 5.3.0
	 *
	 * @param string $uuid Requested value, as given.
	 *
	 * @return int HTTP status: 200 when the PDF was sent, 404 when there is no PDF for the value, 503 when the credential could not be checked or rendered.
	 */
	public function respond( string $uuid ): int {
		$state = $this->verifier->verify( $uuid );

		if ( State::UNAVAILABLE()->equals( $state ) ) {
			return 503;
		}

		if ( ! State::VERIFIED()->equals( $state ) ) {
			return 404;
		}

		try {
			$credential = $this->repository->find_by_uuid( $uuid );
		} catch ( Credential_Unavailable_Exception $e ) {
			return 503;
		} catch ( Credential_Exception $e ) {
			return 404;
		}

		if ( $credential === null ) {
			return 404;
		}

		try {
			$pdf = $this->renderer->render( $credential );
		} catch ( Snapshot_Exception | MpdfException $e ) {
			$this->logger->error( sprintf( 'Credential %s could not be rendered. %s', $credential->uuid, $e->getMessage() ) );

			return 503;
		}

		$this->response->send( $pdf, $credential );

		return 200;
	}
}
