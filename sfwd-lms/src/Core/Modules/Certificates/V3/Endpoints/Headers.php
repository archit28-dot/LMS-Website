<?php
/**
 * Robots and cache headers of the public certificate endpoints.
 *
 * @since 5.3.0
 *
 * @package LearnDash\Core
 *
 * cspell:ignore DONOTCACHEPAGE
 */

namespace LearnDash\Core\Modules\Certificates\V3\Endpoints;

/**
 * Robots and cache headers of the public certificate endpoints.
 *
 * @since 5.3.0
 */
final class Headers {
	/**
	 * Endpoints.
	 *
	 * @since 5.3.0
	 *
	 * @var Endpoint[]
	 */
	private array $endpoints;

	/**
	 * Constructor.
	 *
	 * @since 5.3.0
	 *
	 * @param Endpoint[] $endpoints Endpoints whose requests get the headers.
	 */
	public function __construct( array $endpoints ) {
		$this->endpoints = $endpoints;
	}

	/**
	 * Tells search engines not to index a request for an endpoint or follow its links.
	 *
	 * @since 5.3.0
	 *
	 * @param mixed $robots Robots directives.
	 *
	 * @return mixed The directives, with `noindex` and `nofollow` in place of `index` and `follow` on a request for an endpoint.
	 */
	public function filter_robots( $robots ) {
		if (
			! is_array( $robots )
			|| ! $this->is_endpoint_request()
		) {
			return $robots;
		}

		unset( $robots['index'], $robots['follow'] );

		$robots['noindex']  = true;
		$robots['nofollow'] = true;

		return $robots;
	}

	/**
	 * Sends the headers that keep a request for an endpoint out of search results and caches.
	 *
	 * @since 5.3.0
	 *
	 * @return void
	 */
	public function send(): void {
		if ( ! $this->is_endpoint_request() ) {
			return;
		}

		// Page-cache plugins check this constant before they store a page.
		if ( ! defined( 'DONOTCACHEPAGE' ) ) {
			define( 'DONOTCACHEPAGE', true ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound -- The page-cache plugins' constant.
		}

		if ( headers_sent() ) {
			return;
		}

		nocache_headers();

		// WordPress before 6.8 sends `no-store` and `private` to logged-in users only.
		header( 'Cache-Control: no-cache, must-revalidate, max-age=0, no-store, private' );

		header( 'X-Robots-Tag: noindex, nofollow' );
	}

	/**
	 * Returns whether the request is for any of the endpoints.
	 *
	 * @since 5.3.0
	 *
	 * @return bool
	 */
	private function is_endpoint_request(): bool {
		foreach ( $this->endpoints as $endpoint ) {
			if ( $endpoint->is_request() ) {
				return true;
			}
		}

		return false;
	}
}
