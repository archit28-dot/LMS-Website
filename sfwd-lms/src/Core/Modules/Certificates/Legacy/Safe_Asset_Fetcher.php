<?php
/**
 * Asset fetcher for certificate PDFs.
 *
 * @since 5.3.3
 *
 * @package LearnDash\Core
 */

namespace LearnDash\Core\Modules\Certificates\Legacy;

use InvalidArgumentException;
use LearnDash\Core\Utilities\Cast;
use StellarWP\Learndash\Mpdf\AssetFetcher;
use StellarWP\Learndash\Mpdf\File\LocalContentLoaderInterface;
use StellarWP\Learndash\Mpdf\Http\ClientInterface;
use StellarWP\Learndash\Mpdf\PsrHttpMessageShim\Request;
use StellarWP\Learndash\Psr\Http\Message\ResponseInterface;

/**
 * Fetches a certificate's images and stylesheets, remote ones only through the HTTP client and local ones only through the loader.
 *
 * The default mPDF fetcher resolves a path against the request's base URL and, for a source that looks local such
 * as `//host/image.png`, opens the resolved URL with PHP's own stream wrapper. That request never reaches the HTTP
 * client, so an author could make the server call an internal address. This fetcher resolves nothing: a source
 * with a scheme is requested through the client when the scheme is `http` or `https`, a source starting with `//`
 * is refused, and any other source is read as a local path through the loader.
 *
 * @since 5.3.3
 */
final class Safe_Asset_Fetcher extends AssetFetcher {
	/**
	 * HTTP client remote sources are requested with.
	 *
	 * @since 5.3.3
	 *
	 * @var ClientInterface
	 */
	private $http;

	/**
	 * Loader local sources are read with.
	 *
	 * @since 5.3.3
	 *
	 * @var LocalContentLoaderInterface
	 */
	private $loader;

	/**
	 * Constructor.
	 *
	 * @since 5.3.3
	 *
	 * @param ClientInterface             $http   HTTP client remote sources are requested with.
	 * @param LocalContentLoaderInterface $loader Loader local sources are read with.
	 */
	public function __construct( ClientInterface $http, LocalContentLoaderInterface $loader ) { // phpcs:ignore Generic.CodeAnalysis.UselessOverridingMethod,PEAR.WhiteSpace.ScopeIndent -- The parent constructor needs an `Mpdf` instance, which does not exist yet when the services are built, and nothing of the parent is used.
		$this->http   = $http;
		$this->loader = $loader;
	}

	/**
	 * Fetches the data of a source.
	 *
	 * @since 5.3.3
	 *
	 * @param string      $path         Source to fetch.
	 * @param string|null $original_src  Source as written in the content. Not used: only the source being fetched decides.
	 *
	 * @return string The data, or an empty string when the source is refused or unavailable.
	 */
	public function fetchDataFromPath( $path, $original_src = null ) {
		if ( 0 === strpos( $path, '//' ) ) {
			return '';
		}

		$separator = strpos( $path, '://' );

		if ( false === $separator ) {
			return $this->fetchLocalContent( $path, $original_src );
		}

		if ( ! in_array( strtolower( substr( $path, 0, $separator ) ), [ 'http', 'https' ], true ) ) {
			return '';
		}

		return $this->fetchRemoteContent( $path );
	}

	/**
	 * Reads a local source through the loader.
	 *
	 * @since 5.3.3
	 *
	 * @param string      $path         Local path.
	 * @param string|null $original_src Source as written in the content, with spaces decoded. Read first when set.
	 *
	 * @return string The contents, or an empty string when the loader refuses the path.
	 */
	public function fetchLocalContent( $path, $original_src ) {
		$contents = $original_src ? $this->loader->load( $original_src ) : null;

		return Cast::to_string( $contents ?? $this->loader->load( $path ) );
	}

	/**
	 * Requests a remote source through the HTTP client.
	 *
	 * @since 5.3.3
	 *
	 * @param string $path URL.
	 *
	 * @return string The body, or an empty string when the response is not a success.
	 */
	public function fetchRemoteContent( $path ) {
		try {
			$response = $this->http->sendRequest( new Request( 'GET', $path ) );
		} catch ( InvalidArgumentException $exception ) {
			/* The shim throws for a URL it cannot parse, such as one with an out-of-range port. */
			return '';
		}

		if (
			! $response instanceof ResponseInterface
			|| 200 !== $response->getStatusCode()
		) {
			return '';
		}

		return $response->getBody()->getContents();
	}
}
