<?php
/**
 * Certificate template endpoint for LearnDash REST API.
 *
 * @since 5.3.0
 *
 * @package LearnDash\Core
 */

namespace LearnDash\Core\Modules\REST\V1\Endpoints\Certificates;

use LearnDash\Core\Models\Certificate;
use LearnDash\Core\Modules\Certificates\V3\Template\Document_Schema;
use LearnDash\Core\Modules\Certificates\V3\Template\DTO\Document;
use LearnDash\Core\Modules\Certificates\V3\Template\Storage\Template_Exception;
use LearnDash\Core\Modules\REST\V1\Contracts\Endpoint;
use LearnDash\Core\Utilities\Cast;
use WP_Error;
use WP_Post;
use WP_REST_Request;
use WP_REST_Response;
use WP_REST_Server;

/**
 * Gets, replaces and deletes the template document of a certificate built in the drag and drop builder.
 *
 * A template has no delete of its own: deleting it moves its certificate to the trash. Each request is checked against the certificate it names, so a user who may edit some certificates cannot reach the
 * others.
 *
 * @since 5.3.0
 */
final class Template extends Endpoint {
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
	 * Constructor.
	 *
	 * @since 5.3.0
	 *
	 * @param Document_Schema $document_schema Template document schema.
	 */
	public function __construct( Document_Schema $document_schema ) {
		$this->document_schema = $document_schema;
	}

	/**
	 * Checks the login, then that the ID is a certificate the user may edit, or delete for `DELETE`.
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

		$certificate = $this->find_certificate( $request );

		if ( ! $certificate ) {
			return $this->certificate_not_found();
		}

		$deleting = $request->get_method() === WP_REST_Server::DELETABLE;

		if ( ! current_user_can( $deleting ? 'delete_post' : 'edit_post', $certificate->get_id() ) ) {
			return new WP_Error(
				'rest_forbidden',
				$deleting
					? __( 'Sorry, you are not allowed to delete this certificate.', 'learndash' )
					: __( 'Sorry, you are not allowed to edit this certificate.', 'learndash' ),
				[ 'status' => 403 ]
			);
		}

		return true;
	}

	/**
	 * Returns the certificate's template document.
	 *
	 * @since 5.3.0
	 *
	 * @param WP_REST_Request $request The REST request object.
	 *
	 * @phpstan-param WP_REST_Request<array<string,mixed>> $request
	 *
	 * @return WP_REST_Response|WP_Error
	 */
	public function get_item( WP_REST_Request $request ) {
		$certificate = $this->find_certificate( $request );

		if ( ! $certificate ) {
			return $this->certificate_not_found();
		}

		return $this->template_response( $certificate );
	}

	/**
	 * Replaces the certificate's template document, then its title and a new certificate's status, and returns the
	 * document as a get would.
	 *
	 * A refusal leaves the post as it was. A failure after the template is saved does not put anything back.
	 *
	 * @since 5.3.0
	 *
	 * @param WP_REST_Request $request The REST request object.
	 *
	 * @phpstan-param WP_REST_Request<array<string,mixed>> $request
	 *
	 * @return WP_REST_Response|WP_Error
	 */
	public function update_item( WP_REST_Request $request ) {
		$certificate = $this->find_certificate( $request );

		if ( ! $certificate ) {
			return $this->certificate_not_found();
		}

		/*
		 * A template stored at a schema version newer than this version of LearnDash supports cannot be read. Saving
		 * would overwrite it, so it is refused instead.
		 */
		try {
			$certificate->get_template();
		} catch ( Template_Exception $e ) {
			return $this->template_unreadable();
		}

		try {
			$certificate->save_template( Document::create( (array) $request->get_param( 'document' ) ) );
		} catch ( Template_Exception $e ) {
			return $this->error_response(
				__( 'The certificate template could not be saved.', 'learndash' ),
				'learndash_rest_certificate_template_not_saved',
				409
			);
		}

		if ( ! $this->update_post( $certificate, $request ) ) {
			return $this->error_response(
				__( 'The certificate template was saved, but the certificate post could not be updated.', 'learndash' ),
				'learndash_rest_certificate_not_updated',
				500
			);
		}

		return $this->template_response( $certificate );
	}

	/**
	 * Moves a certificate that holds a template to the trash, so restoring it brings the template back.
	 *
	 * @since 5.3.0
	 *
	 * @param WP_REST_Request $request The REST request object.
	 *
	 * @phpstan-param WP_REST_Request<array<string,mixed>> $request
	 *
	 * @return WP_REST_Response|WP_Error
	 */
	public function delete_item( WP_REST_Request $request ) {
		$certificate = $this->find_certificate( $request );

		if ( ! $certificate ) {
			return $this->certificate_not_found();
		}

		try {
			$document = $certificate->get_template();
		} catch ( Template_Exception $e ) {
			return $this->template_unreadable();
		}

		if ( ! $document ) {
			return $this->template_not_found();
		}

		if ( $certificate->get_post()->post_status === 'trash' ) {
			return $this->error_response(
				__( 'The certificate is already in the trash.', 'learndash' ),
				'learndash_rest_certificate_already_trashed',
				410
			);
		}

		// With the trash turned off, `wp_trash_post()` deletes the post permanently.
		if (
			defined( 'EMPTY_TRASH_DAYS' )
			&& ! EMPTY_TRASH_DAYS
		) {
			return $this->error_response(
				__( 'The certificate cannot be moved to the trash, because the trash is turned off.', 'learndash' ),
				'learndash_rest_certificate_trash_disabled',
				501
			);
		}

		wp_trash_post( $certificate->get_id() );

		// A `pre_trash_post` filter can stop the trash and still make `wp_trash_post()` return true.
		if ( get_post_status( $certificate->get_id() ) !== 'trash' ) {
			return $this->error_response(
				__( 'The certificate could not be moved to the trash.', 'learndash' ),
				'learndash_rest_certificate_not_trashed',
				500
			);
		}

		return $this->success_response( [ 'trashed' => true ] );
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
	 * Returns the schema for response data.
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
		$data = strtoupper( $method ) === WP_REST_Server::DELETABLE
			? [
				'type'        => 'object',
				'description' => __( 'Result of the delete.', 'learndash' ),
				'properties'  => [
					'trashed' => [
						'type'        => 'boolean',
						'description' => __( 'Whether the certificate was moved to the trash.', 'learndash' ),
					],
				],
			]
			: array_merge(
				[ 'description' => __( 'Certificate template document.', 'learndash' ) ],
				$this->document_schema->get()
			);

		return [
			'type'       => 'object',
			'properties' => [
				'success' => [
					'type'        => 'boolean',
					'description' => __( 'Whether the request was successful.', 'learndash' ),
				],
				'data'    => $data,
			],
			'required'   => [ 'success', 'data' ],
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
			'/(?P<id>[\d]+)/template' => [
				[
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => [ $this, 'get_item' ],
					'args'                => $this->get_endpoint_args(),
					'permission_callback' => [ $this, 'check_certificate_permission' ],
					'summary'             => __( 'Retrieve a certificate template', 'learndash' ),
					'description'         => __( 'Retrieves the template document of a certificate built in the drag and drop builder.', 'learndash' ),
				],
				[
					'methods'             => 'PUT',
					'callback'            => [ $this, 'update_item' ],
					'args'                => array_merge(
						$this->get_endpoint_args(),
						[
							// The arg's `required` is a flag, so the schema with its list of required properties is checked in the callbacks.
							'document' => [
								'type'              => 'object',
								'required'          => true,
								'validate_callback' => static fn( $value, $request, string $param ) => rest_validate_value_from_schema( $value, $document_schema, $param ),
								'sanitize_callback' => static fn( $value, $request, string $param ) => rest_sanitize_value_from_schema( $value, $document_schema, $param ),
								'description'       => __( 'Template document at the current schema version.', 'learndash' ),
							],
							'title'    => [
								'type'        => 'string',
								'description' => __( 'Certificate title. When it is left out, the title is unchanged.', 'learndash' ),
							],
						]
					),
					'permission_callback' => [ $this, 'check_certificate_permission' ],
					'summary'             => __( 'Replace a certificate template', 'learndash' ),
					'description'         => __( 'Replaces the template document of a certificate built in the drag and drop builder, and its title when one is sent. The first save of a new certificate publishes it, or makes it a draft for a user who cannot publish certificates.', 'learndash' ),
				],
				[
					'methods'             => WP_REST_Server::DELETABLE,
					'callback'            => [ $this, 'delete_item' ],
					'args'                => $this->get_endpoint_args(),
					'permission_callback' => [ $this, 'check_certificate_permission' ],
					'summary'             => __( 'Delete a certificate template', 'learndash' ),
					'description'         => __( 'Moves a certificate built in the drag and drop builder to the trash, so restoring it brings its template back.', 'learndash' ),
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
				'title'    => [
					'type'        => 'string',
					'description' => __( 'Certificate title. When it is left out, the title is unchanged.', 'learndash' ),
				],
			],
			'required'   => [ 'document' ],
		];
	}

	/**
	 * Returns the certificate the request names.
	 *
	 * @since 5.3.0
	 *
	 * @param WP_REST_Request $request The REST request object.
	 *
	 * @phpstan-param WP_REST_Request<array<string,mixed>> $request
	 *
	 * @return Certificate|null
	 */
	private function find_certificate( WP_REST_Request $request ): ?Certificate {
		$certificate = Certificate::find( Cast::to_int( $request->get_param( 'id' ) ) );

		return $certificate instanceof Certificate ? $certificate : null;
	}

	/**
	 * Returns the error for an ID that is not a certificate.
	 *
	 * @since 5.3.0
	 *
	 * @return WP_Error
	 */
	private function certificate_not_found(): WP_Error {
		return new WP_Error(
			'learndash_rest_certificate_not_found',
			__( 'Certificate not found.', 'learndash' ),
			[ 'status' => 404 ]
		);
	}

	/**
	 * Writes the title the request sends, and turns an auto-draft into a published certificate, or a draft for a user
	 * who cannot publish certificates.
	 *
	 * @since 5.3.0
	 *
	 * @param Certificate     $certificate Certificate whose template was just saved.
	 * @param WP_REST_Request $request     The REST request object.
	 *
	 * @phpstan-param WP_REST_Request<array<string,mixed>> $request
	 *
	 * @return bool Whether the post was updated, or needed no update.
	 */
	private function update_post( Certificate $certificate, WP_REST_Request $request ): bool {
		$post = get_post( $certificate->get_id() );

		if ( ! $post instanceof WP_Post ) {
			return false;
		}

		$fields = [];

		if ( $request->has_param( 'title' ) ) {
			$fields['post_title'] = Cast::to_string( $request->get_param( 'title' ) );
		}

		if ( $post->post_status === 'auto-draft' ) {
			$fields['post_status'] = current_user_can( 'publish_post', $post->ID ) ? 'publish' : 'draft';
		}

		if ( empty( $fields ) ) {
			return true;
		}

		// `wp_update_post()` strips slashes from what it is given.
		$result = wp_update_post(
			wp_slash( array_merge( [ 'ID' => $post->ID ], $fields ) ),
			true
		);

		return ! is_wp_error( $result );
	}

	/**
	 * Returns the certificate's template document as a response.
	 *
	 * @since 5.3.0
	 *
	 * @param Certificate $certificate Certificate.
	 *
	 * @return WP_REST_Response
	 */
	private function template_response( Certificate $certificate ): WP_REST_Response {
		try {
			$document = $certificate->get_template();
		} catch ( Template_Exception $e ) {
			return $this->template_unreadable();
		}

		if ( ! $document ) {
			return $this->template_not_found();
		}

		return $this->success_response( $document->to_array() );
	}

	/**
	 * Returns the error for a template stored at a schema version this version cannot read.
	 *
	 * @since 5.3.0
	 *
	 * @return WP_REST_Response
	 */
	private function template_unreadable(): WP_REST_Response {
		return $this->error_response(
			__( 'The certificate template is stored at a version this version of LearnDash cannot read.', 'learndash' ),
			'learndash_rest_certificate_template_unreadable',
			409
		);
	}

	/**
	 * Returns the error for a certificate that holds no template.
	 *
	 * @since 5.3.0
	 *
	 * @return WP_REST_Response
	 */
	private function template_not_found(): WP_REST_Response {
		return $this->error_response(
			__( 'The certificate has no template.', 'learndash' ),
			'learndash_rest_certificate_template_not_found',
			404
		);
	}
}
