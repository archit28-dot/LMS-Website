<?php
/**
 * Certificate download.
 *
 * @since 5.3.0
 *
 * @package LearnDash\Core
 */

namespace LearnDash\Core\Modules\Certificates\V3\Pdf;

use LearnDash\Core\Modules\Certificates\V3\Credentials\Credential_Exception;
use LearnDash\Core\Modules\Certificates\V3\Credentials\Entity_Type;
use LearnDash\Core\Modules\Certificates\V3\Credentials\Logger;
use LearnDash\Core\Modules\Certificates\V3\Credentials\Repository;
use LearnDash\Core\Modules\Certificates\V3\Snapshots\Snapshot_Exception;
use LearnDash\Core\Utilities\Cast;
use StellarWP\Learndash\Mpdf\MpdfException;

/**
 * Serves the certificate link of a v3 certificate: the PDF of the credential the learner holds.
 *
 * It runs after `learndash_certificate_display()` has checked the nonce and the completion, so it trusts the learner and
 * the item it is given and reads nothing from the request.
 *
 * @since 5.3.0
 */
final class Download {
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
	 * @param Repository          $repository Credential repository.
	 * @param Credential_Renderer $renderer   Credential PDF renderer.
	 * @param Response            $response   PDF response.
	 * @param Logger              $logger     Certificates logger.
	 */
	public function __construct(
		Repository $repository,
		Credential_Renderer $renderer,
		Response $response,
		Logger $logger
	) {
		$this->repository = $repository;
		$this->renderer   = $renderer;
		$this->response   = $response;
		$this->logger     = $logger;
	}

	/**
	 * Sends the PDF of a learner's credential, or the access-denied response when there is none, and ends the request.
	 *
	 * @since 5.3.0
	 *
	 * @param array<string, int> $cert_args {
	 *     Certificate arguments.
	 *
	 *     @type int $user_id The learner.
	 *     @type int $post_id Course, group or quiz the certificate is awarded for.
	 *     @type int $attempt Optional. The quiz attempt's time. Default 0.
	 * }
	 *
	 * @return void
	 */
	public function serve( array $cert_args ): void {
		if ( ! $this->send( $cert_args ) ) {
			/** This action is documented in includes/ld-certificates.php */
			do_action( 'learndash_certificate_disallowed' );

			esc_html_e( 'Access to certificate page is disallowed.', 'learndash' );
		}

		exit;
	}

	/**
	 * Sends the PDF of a learner's credential.
	 *
	 * @since 5.3.0
	 *
	 * @param array<string, int> $cert_args Certificate arguments, as `serve()` takes them.
	 *
	 * @return bool Whether a PDF was sent. False when the learner holds no credential for the item, or it cannot be rendered.
	 */
	public function send( array $cert_args ): bool {
		$entity_type = $this->get_entity_type( Cast::to_int( $cert_args['post_id'] ?? 0 ) );

		if ( ! $entity_type ) {
			return false;
		}

		try {
			$credential = $this->repository->find_for(
				Cast::to_int( $cert_args['user_id'] ?? 0 ),
				$entity_type,
				Cast::to_int( $cert_args['post_id'] ?? 0 ),
				Cast::to_int( $cert_args['attempt'] ?? 0 )
			);
		} catch ( Credential_Exception $e ) {
			return false;
		}

		if ( ! $credential ) {
			return false;
		}

		try {
			$pdf = $this->renderer->render( $credential );
		} catch ( Snapshot_Exception | MpdfException $e ) {
			$this->logger->error( sprintf( 'Credential %s could not be rendered. %s', $credential->uuid, $e->getMessage() ) );

			return false;
		}

		$this->response->send( $pdf, $credential );

		return true;
	}

	/**
	 * Returns what a credential is issued for, from the post type of the item.
	 *
	 * @since 5.3.0
	 *
	 * @param int $post_id Course, group or quiz post ID.
	 *
	 * @return Entity_Type|null Null when the post is none of them.
	 */
	private function get_entity_type( int $post_id ): ?Entity_Type {
		$post_type = get_post_type( $post_id );

		foreach ( Entity_Type::values() as $entity_type ) {
			if ( $post_type === learndash_get_post_type_slug( $entity_type->getValue() ) ) {
				return $entity_type;
			}
		}

		return null;
	}
}
