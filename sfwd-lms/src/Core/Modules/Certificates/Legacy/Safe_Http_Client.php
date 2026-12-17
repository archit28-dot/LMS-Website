<?php
/**
 * Remote asset client for certificate PDFs.
 *
 * @since 5.3.3
 *
 * @package LearnDash\Core
 */

namespace LearnDash\Core\Modules\Certificates\Legacy;

use LearnDash\Core\Utilities\Cast;
use StellarWP\Learndash\Mpdf\Http\ClientInterface;
use StellarWP\Learndash\Mpdf\PsrHttpMessageShim\Response;
use StellarWP\Learndash\Mpdf\PsrHttpMessageShim\Stream;
use StellarWP\Learndash\Psr\Http\Message\RequestInterface;

/**
 * Fetches the remote images and stylesheets of a certificate without reaching internal hosts.
 *
 * The default mPDF client requests whatever URL the certificate content names, so an author could make the
 * server call loopback, private-network or cloud metadata addresses. This one goes through
 * `wp_safe_remote_get()`, which refuses those, and answers a refused request like a missing file. A site that
 * needs a certificate to load assets from an internal host can allow it with WordPress's own
 * `http_request_host_is_external` filter. Link-local addresses, where cloud providers serve instance metadata, are
 * refused here too, because not every supported WordPress version refuses them.
 *
 * @since 5.3.3
 */
final class Safe_Http_Client implements ClientInterface {
	/**
	 * Requests a URL.
	 *
	 * @since 5.3.3
	 *
	 * @param RequestInterface $request The request mPDF wants to send.
	 *
	 * @return Response
	 */
	public function sendRequest( RequestInterface $request ) {
		$url = $request->getUri()->__toString();

		if ( $this->is_link_local( $url ) ) {
			return ( new Response() )->withStatus( 403 );
		}

		/* No redirects, as mPDF's own client does not follow them: a redirect could point at an address refused above. */
		$response = wp_safe_remote_get( $url, [ 'redirection' => 0 ] );

		if ( is_wp_error( $response ) ) {
			return ( new Response() )->withStatus( 403 );
		}

		return ( new Response() )
			->withStatus( Cast::to_int( wp_remote_retrieve_response_code( $response ) ) )
			->withBody( Stream::create( wp_remote_retrieve_body( $response ) ) );
	}

	/**
	 * Returns whether a URL points at a link-local address, unless the site allows that host.
	 *
	 * @since 5.3.3
	 *
	 * @param string $url URL to check.
	 *
	 * @return bool
	 */
	private function is_link_local( string $url ): bool {
		$host = wp_parse_url( $url, PHP_URL_HOST );

		if (
			! is_string( $host )
			|| '' === $host
		) {
			return false;
		}

		/* The way WordPress reads a host before it checks it. */
		$host = trim( strtolower( trim( $host, '.' ) ), '[]' );

		/* A host that is not an address is resolved; the resolver also reads the decimal, octal and hexadecimal forms of an IPv4 address. */
		$address = filter_var( $host, FILTER_VALIDATE_IP ) ? $host : gethostbyname( $host );

		if ( ! $this->is_link_local_address( $address ) ) {
			return false;
		}

		return ! apply_filters( 'http_request_host_is_external', false, $host, $url ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WordPress core hook.
	}

	/**
	 * Returns whether an IP address is link-local: 169.254.0.0/16 or fe80::/10, also written as an IPv4-mapped IPv6 address.
	 *
	 * An address that cannot be parsed, such as the name of a host that did not resolve, is left to WordPress.
	 *
	 * @since 5.3.3
	 *
	 * @param string $address IP address.
	 *
	 * @return bool
	 */
	private function is_link_local_address( string $address ): bool {
		$packed = inet_pton( $address );

		if ( false === $packed ) {
			return false;
		}

		if ( 4 === strlen( $packed ) ) {
			return 169 === ord( $packed[0] ) && 254 === ord( $packed[1] );
		}

		$top_bits = ord( $packed[1] ) & 0xC0;

		if (
			254 === ord( $packed[0] )
			&& 0x80 === $top_bits
		) {
			return true;
		}

		/* ::ffff:a.b.c.d */
		return str_repeat( "\0", 10 ) . "\xff\xff" === substr( $packed, 0, 12 )
			&& 169 === ord( $packed[12] )
			&& 254 === ord( $packed[13] );
	}
}
