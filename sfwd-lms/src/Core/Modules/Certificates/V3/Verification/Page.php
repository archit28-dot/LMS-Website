<?php
/**
 * Public certificate verification page.
 *
 * @since 5.3.0
 *
 * @package LearnDash\Core
 */

namespace LearnDash\Core\Modules\Certificates\V3\Verification;

use LearnDash\Core\Modules\Certificates\V3\Credentials\Credential_Exception;
use LearnDash\Core\Modules\Certificates\V3\Credentials\Repository;
use LearnDash\Core\Modules\Certificates\V3\Endpoints\Rendering;
use LearnDash\Core\Modules\Certificates\V3\Endpoints\Verification;
use LearnDash\Core\Modules\Certificates\V3\Snapshots\Snapshot_Exception;
use LearnDash\Core\Modules\Certificates\V3\Snapshots\Store;
use LearnDash\Core\Template\Template;
use WP_Post;
use WP_Query;

/**
 * Public certificate verification page.
 *
 * @since 5.3.0
 */
final class Page {
	/**
	 * Verification URL.
	 *
	 * @since 5.3.0
	 *
	 * @var Verification
	 */
	private Verification $endpoint;

	/**
	 * Certificate rendering URL.
	 *
	 * @since 5.3.0
	 *
	 * @var Rendering
	 */
	private Rendering $rendering;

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
	 * Snapshot store.
	 *
	 * @since 5.3.0
	 *
	 * @var Store
	 */
	private Store $store;

	/**
	 * Constructor.
	 *
	 * @since 5.3.0
	 *
	 * @param Verification $endpoint   Verification URL.
	 * @param Rendering    $rendering  Certificate rendering URL.
	 * @param Verifier     $verifier   Credential verifier.
	 * @param Repository   $repository Credential repository.
	 * @param Store        $store      Snapshot store.
	 */
	public function __construct(
		Verification $endpoint,
		Rendering $rendering,
		Verifier $verifier,
		Repository $repository,
		Store $store
	) {
		$this->endpoint   = $endpoint;
		$this->rendering  = $rendering;
		$this->verifier   = $verifier;
		$this->repository = $repository;
		$this->store      = $store;
	}

	/**
	 * Replaces the posts of a verification request with a virtual page, so the theme renders it with its own template.
	 *
	 * @since 5.3.0
	 *
	 * @param mixed $posts Posts the query found.
	 * @param mixed $query Query.
	 *
	 * @return mixed The posts, or the virtual page when the main query is a verification request.
	 */
	public function filter_posts( $posts, $query ) {
		if (
			! $query instanceof WP_Query
			|| ! $query->is_main_query()
			|| ! $this->endpoint->is_request()
		) {
			return $posts;
		}

		status_header( 200 );

		$page = new WP_Post(
			(object) [
				'ID'             => 0,
				'post_title'     => __( 'Certificate verification', 'learndash' ),
				'post_type'      => 'page',
				'comment_status' => 'closed',
				'filter'         => 'raw',
			]
		);

		// The home query found the posts of the site. The theme must pick its page template instead.
		$query->init_query_flags();

		$query->is_page        = true;
		$query->is_singular    = true;
		$query->queried_object = $page;
		$query->found_posts    = 1;
		$query->post_count     = 1;
		$query->max_num_pages  = 1;

		return [ $page ];
	}

	/**
	 * Replaces the content of the virtual page with the view of the state the credential's check returns, and gives the verified view the address of the credential's PDF.
	 *
	 * @since 5.3.0
	 *
	 * @param mixed $content Post content.
	 *
	 * @return mixed The content, or the verification template when the content is the virtual page of a verification request.
	 */
	public function filter_content( $content ) {
		if (
			! in_the_loop()
			|| ! is_main_query()
			|| ! $this->endpoint->is_request()
			|| get_post() !== get_queried_object()
		) {
			return $content;
		}

		$state = $this->verifier->verify( $this->endpoint->get_uuid() );
		$args  = [];

		// Only a credential that passed its check has a PDF to show.
		if ( State::VERIFIED()->equals( $state ) ) {
			$args['pdf_url'] = $this->rendering->get_url( $this->endpoint->get_uuid() );
			$args            = array_merge( $args, $this->get_paper_args( $this->endpoint->get_uuid() ) );
		}

		return Template::get_template( 'modules/certificates/verification/' . $state->getValue(), $args );
	}

	/**
	 * Returns the size of the page the credential's template was issued with, so the view can frame the PDF in its shape.
	 *
	 * @since 5.3.0
	 *
	 * @param string $uuid Public identifier of the credential.
	 *
	 * @return array{paper_width?:float,paper_height?:float} Empty when the snapshot cannot be read, and the view frames the PDF as it does by default.
	 */
	private function get_paper_args( string $uuid ): array {
		try {
			$credential = $this->repository->find_by_uuid( $uuid );

			if ( ! $credential ) {
				return [];
			}

			$page = $this->store->get( $credential->snapshot_id )->document->page;
		} catch ( Credential_Exception | Snapshot_Exception $e ) {
			return [];
		}

		return [
			'paper_width'  => $page->width(),
			'paper_height' => $page->height(),
		];
	}
}
