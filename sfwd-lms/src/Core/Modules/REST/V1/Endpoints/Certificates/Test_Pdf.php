<?php
/**
 * Certificate test PDF endpoint for LearnDash REST API.
 *
 * @since 5.3.0
 *
 * @package LearnDash\Core
 */

namespace LearnDash\Core\Modules\REST\V1\Endpoints\Certificates;

use LearnDash\Core\Models\Certificate;
use LearnDash\Core\Modules\Certificates\V3\Credentials\Logger;
use LearnDash\Core\Modules\Certificates\V3\Pdf\Preview_Renderer;
use LearnDash\Core\Modules\Certificates\V3\Template\Document_Schema;
use LearnDash\Core\Modules\Certificates\V3\Template\DTO\Document;
use LearnDash\Core\Modules\REST\V1\Contracts\Endpoint;
use LearnDash\Core\Utilities\Cast;
use StellarWP\Learndash\Mpdf\MpdfException;
use WP_Error;
use WP_HTTP_Response;
use WP_REST_Request;
use WP_REST_Response;
use WP_REST_Server;

/**
 * Renders the template document in the request to a test PDF, filled with the catalog's samples.
 *
 * It renders the document it is sent and not the certificate's stored template, so edits the author has not saved are
 * in the PDF. The certificate is only what the request is checked against. Nothing is stored.
 *
 * @since 5.3.0
 */
final class Test_Pdf extends Endpoint {
	/**
	 * The base route for this endpoint.
	 *
	 * @since 5.3.0
	 *
	 * @var string
	 */
	protected string $base_route = '/certificates';

	/**
	 * The permission required to access this endpoint. The certificate's own capability is checked after it.
	 *
	 * @since 5.3.0
	 *
	 * @var string
	 */
	protected string $permission_required = 'read';

	/**
	 * Whether the endpoint is experimental.
	 *
	 * @since 5.3.0
	 *
	 * @var bool
	 */
	protected bool $experimental = false;

	/**
	 * Template document schema.
	 *
	 * @since 5.3.0
	 *
	 * @var Document_Schema
	 */
	private Document_Schema $document_schema;

	/**
	 * Preview PDF renderer.
	 *
	 * @since 5.3.0
	 *
	 * @var Preview_Renderer
	 */
	private Preview_Renderer $renderer;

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
	 * @param Document_Schema  $document_schema Template document schema.
	 * @param Preview_Renderer $renderer        Preview PDF renderer.
	 * @param Logger           $logger          Certificates logger.
	 */
	public function __construct( Document_Schema $document_schema, Preview_Renderer $renderer, Logger $logger ) {
		$this->document_schema = $document_schema;
		$this->renderer        = $renderer;
		$this->logger          = $logger;
	}

	/**
	 * Registers the route, and the filter that keeps its responses out of caches.
	 *
	 * @since 5.3.0
	 *
	 * @return void
	 */
	public function register_routes(): void {
		parent::register_routes();

		add_filter( 'rest_post_dispatch', [ $this, 'add_cache_headers' ], 10, 3 );
	}

	/**
	 * Checks the login, then that the ID is a certificate the user may edit, then that no envelope is asked for.
	 *
	 * @since 5.3.0
	 *
	 * @param WP_REST_Request $request The REST request object.
	 *
	 * @phpstan-param WP_REST_Request<array<string,mixed>> $request
	 *
	 * @return bool|WP_Error
	 */
	public function check_certificate_permission( WP_REST_Request $request ) {
		$permission = $this->check_permission( $request );

		if ( $permission !== true ) {
			return $permission;
		}

		$certificate = Certificate::find( Cast::to_int( $request->get_param( 'id' ) ) );

		if ( ! $certificate instanceof Certificate ) {
			return new WP_Error(
				'learndash_rest_certificate_not_found',
				__( 'Certificate not found.', 'learndash' ),
				[ 'status' => 404 ]
			);
		}

		if ( ! current_user_can( 'edit_post', $certificate->get_id() ) ) {
			return new WP_Error(
				'rest_forbidden',
				__( 'Sorry, you are not allowed to edit this certificate.', 'learndash' ),
				[ 'status' => 403 ]
			);
		}

		// WordPress wraps an enveloped response before it is served, so a PDF cannot be served in one.
		if ( $request->has_param( '_envelope' ) ) {
			return new WP_Error(
				'learndash_rest_certificate_test_pdf_envelope',
				__( 'The test PDF cannot be returned in an envelope.', 'learndash' ),
				[ 'status' => 400 ]
			);
		}

		return true;
	}

	/**
	 * Returns the PDF of the document in the request.
	 *
	 * @since 5.3.0
	 *
	 * @param WP_REST_Request $request The REST request object.
	 *
	 * @phpstan-param WP_REST_Request<array<string,mixed>> $request
	 *
	 * @return WP_REST_Response
	 */
	public function create_item( WP_REST_Request $request ): WP_REST_Response {
		try {
			$pdf = $this->renderer->render( Document::create( (array) $request->get_param( 'document' ) ) );
		} catch ( MpdfException $e ) {
			$this->logger->error(
				sprintf(
					'The test PDF of certificate %d could not be rendered. %s',
					Cast::to_int( $request->get_param( 'id' ) ),
					$e->getMessage()
				)
			);

			return $this->error_response(
				__( 'The test PDF could not be made.', 'learndash' ),
				'learndash_rest_certificate_test_pdf_failed',
				500
			);
		}

		$response = new WP_REST_Response( null, 200 );

		$response->header( 'Content-Type', 'application/pdf' );
		$response->header( 'Content-Disposition', 'inline; filename="certificate-test.pdf"' );
		$response->header( 'Content-Length', (string) strlen( $pdf ) );

		// The REST server JSON-encodes a response, so this response is served as the PDF's bytes instead.
		$serve = null;
		$serve = function ( $served, $result ) use ( $response, $pdf, &$serve ) {
			if ( $result !== $response ) {
				return $served;
			}

			remove_filter( 'rest_pre_serve_request', $serve, 10 );

			echo $pdf; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- The bytes of a PDF.

			return true;
		};

		add_filter( 'rest_pre_serve_request', $serve, 10, 2 );

		return $response;
	}

	/**
	 * Adds the header that keeps a response of this route, success or error, out of caches.
	 *
	 * WordPress sends its no-cache headers to a logged-in request only, so a visitor's 401 would have none.
	 *
	 * @since 5.3.0
	 *
	 * @param mixed           $result  Response.
	 * @param mixed           $server  Server.
	 * @param WP_REST_Request $request The REST request object.
	 *
	 * @phpstan-param WP_REST_Request<array<string,mixed>> $request
	 *
	 * @return mixed
	 */
	public function add_cache_headers( $result, $server, $request ) {
		if (
			$result instanceof WP_HTTP_Response
			&& preg_match( '#^/' . preg_quote( $this->get_namespace(), '#' ) . '/certificates/\d+/test-pdf$#', $request->get_route() )
		) {
			$result->header( 'Cache-Control', 'no-store, private' );
		}

		return $result;
	}

	/**
	 * Returns the schema for request parameters.
	 *
	 * @since 5.3.0
	 *
	 * @param string $path   The path of the route.
	 * @param string $method The HTTP method.
	 *
	 * @return array<string,array<string,array<string,mixed>>>
	 */
	public function get_request_schema( string $path, string $method ): array {
		return [
			'properties' => [
				'id' => [
					'in'          => 'path',
					'type'        => 'integer',
					'required'    => true,
					'description' => __( 'Certificate ID.', 'learndash' ),
				],
			],
		];
	}

	/**
	 * Returns the schema for response data. The success response is a PDF and has no data.
	 *
	 * @since 5.3.0
	 *
	 * @param string $path   The path of the route.
	 * @param string $method The HTTP method.
	 *
	 * @return array{
	 *     type: string,
	 *     properties: array<string,array<string,mixed>>,
	 *     required: string[],
	 * }
	 */
	public function get_response_schema( string $path, string $method ): array {
		return [
			'type'       => 'object',
			'properties' => [],
			'required'   => [],
		];
	}

	/**
	 * Returns the routes configuration for this endpoint.
	 *
	 * @since 5.3.0
	 *
	 * @return array<string,array<int,array<string,mixed>>>
	 */
	protected function get_routes(): array {
		$document_schema = $this->document_schema->get();

		return [
			'/(?P<id>[\d]+)/test-pdf' => [
				[
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => [ $this, 'create_item' ],
					'args'                => array_merge(
						$this->get_endpoint_args(),
						[
							// The arg's `required` is a flag, so the schema with its list of required properties is checked here.
							'document' => [
								'type'              => 'object',
								'required'          => true,
								'validate_callback' => static fn( $value, $request, string $param ) => rest_validate_value_from_schema( $value, $document_schema, $param ),
								'sanitize_callback' => static fn( $value, $request, string $param ) => rest_sanitize_value_from_schema( $value, $document_schema, $param ),
								'description'       => __( 'Template document at the current schema version.', 'learndash' ),
							],
						]
					),
					'permission_callback' => [ $this, 'check_certificate_permission' ],
					'summary'             => __( 'Render a certificate test PDF', 'learndash' ),
					'description'         => __( 'Renders a template document to a PDF filled with sample values, as the builder previews it. The document is the one sent, not the certificate\'s stored template, and nothing is stored.', 'learndash' ),
				],
			],
		];
	}

	/**
	 * Returns the endpoint arguments.
	 *
	 * @since 5.3.0
	 *
	 * @return array<string,array<string,mixed>>
	 */
	protected function get_endpoint_args(): array {
		return [
			'id' => [
				'type'        => 'integer',
				'required'    => true,
				'description' => __( 'Certificate ID.', 'learndash' ),
			],
		];
	}

	/**
	 * Builds the OpenAPI request body schema.
	 *
	 * @since 5.3.0
	 *
	 * @param string $path   The path of the route.
	 * @param string $method The HTTP method.
	 *
	 * @return array{type:string, properties:array<string, array<string, mixed>>|object, required?:string[]}
	 */
	protected function build_openapi_request_body( string $path, string $method ): array {
		return [
			'type'       => 'object',
			'properties' => [
				'document' => array_merge(
					[ 'description' => __( 'Template document at the current schema version.', 'learndash' ) ],
					$this->document_schema->get()
				),
			],
			'required'   => [ 'document' ],
		];
	}

	/**
	 * Builds the OpenAPI responses. A success is a PDF, and an error is JSON.
	 *
	 * @since 5.3.0
	 *
	 * @param string $path   The path of the route.
	 * @param string $method The HTTP method.
	 *
	 * @return array<int, array<string, array<string, array<string, array<string, array<string, mixed>|string>|string>>|string>>
	 */
	protected function build_openapi_responses( string $path, string $method ): array {
		$responses = parent::build_openapi_responses( $path, $method );

		$responses[200] = [
			'description' => 'The test PDF',
			'content'     => [
				'application/pdf' => [
					'schema' => [
						'type'   => 'string',
						'format' => 'binary',
					],
				],
			],
		];

		return $responses;
	}
}
