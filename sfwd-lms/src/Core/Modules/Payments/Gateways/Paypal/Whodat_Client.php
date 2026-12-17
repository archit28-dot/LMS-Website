<?php
/**
 * Whodat client class.
 *
 * @since 4.25.0
 *
 * @package LearnDash\Core
 */

namespace LearnDash\Core\Modules\Payments\Gateways\Paypal;

use StellarWP\Learndash\StellarWP\Arrays\Arr;
use LearnDash\Core\Modules\Payments\Gateways\Whodat_Server;
use LearnDash\Core\Utilities\Cast;
use StellarWP\Learndash\StellarWP\DB\DB;
use WP_Error;

/**
 * Whodat client class.
 *
 * @since 4.25.0
 */
class Whodat_Client {
	/**
	 * The PayPal path on the WhoDat server.
	 *
	 * @since 5.3.1
	 *
	 * @var string
	 */
	private const BASE_PATH = 'ld/commerce/v1/paypal';

	/**
	 * The transient hash key.
	 *
	 * @since 4.25.0
	 *
	 * @var string
	 */
	private const TRANSIENT_HASH_KEY = 'learndash_paypal_checkout_unique_signup_hash';

	/**
	 * The signup data transient key.
	 *
	 * @since 4.25.0
	 *
	 * @var string
	 */
	private const SIGNUP_DATA_TRANSIENT_KEY = 'learndash_paypal_checkout_signup_data';

	/**
	 * The signup URL transient key.
	 *
	 * @since 4.25.0
	 *
	 * @var string
	 */
	private const SIGNUP_URL_TRANSIENT_KEY = 'learndash_paypal_checkout_signup_url';

	/**
	 * The option that holds the signup URL generation.
	 *
	 * The signup URL transient names vary by country, mode, context, and WhoDat server, so
	 * delete_all_transients() can only find them by querying the options table. On a site with
	 * a persistent object cache, such as Redis or Memcached, set_transient() stores transients
	 * in that cache instead of the options table, and the query finds nothing.
	 *
	 * The generation is a random value that is part of every signup URL transient name.
	 * delete_all_transients() replaces it, so every signup URL cached before that call has a
	 * name that is never read again, wherever it is stored. Those entries expire on their own.
	 *
	 * get_seller_signup_data() also replaces it. Each signup request overwrites the one stored
	 * hash and the one stored referral data link that the PayPal return flow checks, so a signup
	 * URL cached before that request would fail on return with an invalid hash.
	 *
	 * The generation is stored in an option, not a transient, because a persistent object cache
	 * can evict a transient at any time. It is random, not a counter, so an option that was
	 * deleted cannot come back with a value that an old transient name already uses.
	 *
	 * @since 5.3.1
	 *
	 * @var string
	 */
	private const SIGNUP_URL_GENERATION_OPTION = 'learndash_paypal_checkout_signup_url_generation';

	/**
	 * Returns the transient hash.
	 *
	 * @since 4.25.0
	 *
	 * @return string
	 */
	public static function get_transient_hash(): string {
		return Cast::to_string(
			get_transient( self::TRANSIENT_HASH_KEY )
		);
	}

	/**
	 * Deletes all transients.
	 *
	 * @since 4.25.0
	 * @since 5.3.1 Replaces the signup URL generation, so cached signup URLs are not read again.
	 *
	 * @return void
	 */
	public static function delete_all_transients(): void {
		delete_transient( self::TRANSIENT_HASH_KEY );
		delete_transient( self::SIGNUP_DATA_TRANSIENT_KEY );

		/**
		 * Stop every cached signup URL from being read, including ones in a persistent object cache,
		 * which the options table query below cannot find. See SIGNUP_URL_GENERATION_OPTION.
		 */
		self::regenerate_signup_url_generation();

		/**
		 * Delete all transients for the signup URL that are stored in the options table.
		 * Without a persistent object cache, this removes the rows right away instead of
		 * leaving them until they expire.
		 *
		 * @var array<int,array<string,string>> $transients The transients to delete.
		 */
		$transients = DB::table( 'options' )
			->whereLike( 'option_name', '_transient_' . self::SIGNUP_URL_TRANSIENT_KEY )
			->getAll( ARRAY_A );

		foreach ( $transients as $transient ) {
			// Remove _transient_ prefix before calling delete_transient().
			delete_transient(
				str_replace(
					'_transient_',
					'',
					Cast::to_string( Arr::get( $transient, 'option_name', '' ) )
				)
			);
		}
	}

	/**
	 * Returns the signup URL generation, creating it when it is missing.
	 *
	 * @since 5.3.1
	 *
	 * @return string
	 */
	private static function get_signup_url_generation(): string {
		$generation = get_option( self::SIGNUP_URL_GENERATION_OPTION, '' );

		if (
			! is_string( $generation )
			|| '' === $generation
		) {
			$generation = self::regenerate_signup_url_generation();
		}

		return $generation;
	}

	/**
	 * Replaces the signup URL generation with a new random value.
	 *
	 * @since 5.3.1
	 *
	 * @return string The new generation.
	 */
	private static function regenerate_signup_url_generation(): string {
		$generation = wp_generate_password( 8, false );

		// Not autoloaded: only get_signup_url() reads it, on the PayPal settings screens.
		update_option( self::SIGNUP_URL_GENERATION_OPTION, $generation, false );

		return $generation;
	}

	/**
	 * Returns the referral data link.
	 *
	 * @since 4.25.0
	 *
	 * @return string
	 */
	public function get_referral_data_link(): string {
		$links = Arr::wrap( get_transient( self::SIGNUP_DATA_TRANSIENT_KEY ) );

		return Cast::to_string( Arr::get( $links, 'links.0.href', '' ) );
	}

	/**
	 * Returns the signup link that redirects the seller to PayPal.
	 *
	 * @since 4.25.0
	 * @since 5.3.1 Caches the signup link separately for each WhoDat server and signup URL generation.
	 *
	 * @param string $country         Which country code we are generating the URL for.
	 * @param bool   $is_sandbox      Whether we are using the sandbox mode. Defaults to false.
	 * @param bool   $is_setup_wizard Whether we are using the setup wizard. Defaults to false.
	 *
	 * @return string|WP_Error
	 */
	public function get_signup_url(
		string $country = 'US',
		bool $is_sandbox = false,
		bool $is_setup_wizard = false
	) {
		$url = Cast::to_string(
			get_transient(
				$this->get_signup_url_transient_name( $country, $is_sandbox, $is_setup_wizard )
			)
		);

		if ( ! empty( $url ) ) {
			return $url;
		}

		$signup_data = $this->get_seller_signup_data(
			$country,
			$is_sandbox,
			$is_setup_wizard
		);

		if ( is_wp_error( $signup_data ) ) {
			return $signup_data;
		}

		$signup_url = Cast::to_string( Arr::get( $signup_data, 'links.1.href', '' ) );

		// The signup request replaced the generation, so build the name again to cache the new URL under it.
		set_transient(
			$this->get_signup_url_transient_name( $country, $is_sandbox, $is_setup_wizard ),
			$signup_url,
			DAY_IN_SECONDS
		);

		return $signup_url;
	}

	/**
	 * Fetches the referral data from WhoDat/PayPal.
	 *
	 * @since 4.25.0
	 *
	 * @param string $url        The URL to fetch the referral data for.
	 * @param bool   $is_sandbox Whether we are using the sandbox mode. Defaults to false.
	 *
	 * @return array<string,mixed>|WP_Error
	 */
	public function get_seller_referral_data(
		string $url,
		bool $is_sandbox = false
	) {
		return $this->client_get(
			'seller/referral-data',
			[
				'is_sandbox' => $is_sandbox,
				'url'        => $url,
			]
		);
	}

	/**
	 * Fetches the seller credentials from PayPal.
	 *
	 * @since 4.25.0
	 *
	 * @param string $access_token The access token to use.
	 * @param bool   $is_sandbox   Whether we are using the sandbox mode. Defaults to false.
	 *
	 * @return array<string,array<int,array<string,string>>>|WP_Error
	 */
	public function get_seller_credentials(
		string $access_token,
		bool $is_sandbox = false
	) {
		return $this->client_post(
			'seller/credentials',
			[
				'is_sandbox'   => $is_sandbox,
				'access_token' => $access_token,
			]
		);
	}

	/**
	 * Returns the base URL.
	 *
	 * @since 4.25.0
	 * @since 5.3.1 Uses the WhoDat server set by the LEARNDASH_WHODAT_SERVER_URL constant, if defined.
	 *
	 * @return string
	 */
	protected function get_base_url(): string {
		return Whodat_Server::get_url() . self::BASE_PATH;
	}

	/**
	 * Returns the connect URL.
	 *
	 * @since 4.25.0
	 *
	 * @param string              $endpoint The endpoint to connect to.
	 * @param array<string,mixed> $args     The arguments to pass to the endpoint.
	 *
	 * @return string
	 */
	protected function get_api_url( string $endpoint, array $args = [] ): string {
		$url = trailingslashit( $this->get_base_url() ) . $endpoint;

		if ( ! empty( $args ) ) {
			$url = add_query_arg( $args, $url );
		}

		return $url;
	}

	/**
	 * Returns the name of the transient that caches the signup URL.
	 *
	 * @since 5.3.1
	 *
	 * @param string $country         Which country code the signup URL is for.
	 * @param bool   $is_sandbox      Whether the signup URL is for the sandbox mode.
	 * @param bool   $is_setup_wizard Whether the signup URL is for the setup wizard.
	 *
	 * @return string
	 */
	private function get_signup_url_transient_name(
		string $country,
		bool $is_sandbox,
		bool $is_setup_wizard
	): string {
		return sprintf(
			'%1$s_%2$s_%3$s_%4$s_%5$s_%6$s',
			self::SIGNUP_URL_TRANSIENT_KEY,
			strtolower( $country ),
			$is_sandbox ? 'sandbox' : 'live',
			$is_setup_wizard ? 'setup_wizard' : 'settings',
			/**
			 * Changes when LEARNDASH_WHODAT_SERVER_URL changes, so a signup URL from one WhoDat
			 * server is not returned after the site switches to another, such as from
			 * production to staging.
			 */
			substr( md5( $this->get_base_url() ), 0, 8 ),
			/**
			 * Changes when a new signup URL is requested and when delete_all_transients() runs
			 * on disconnect, never when the WhoDat server changes, so the server hash above is
			 * still needed. See SIGNUP_URL_GENERATION_OPTION.
			 */
			self::get_signup_url_generation()
		);
	}

	/**
	 * Fetches data from the WhoDat API.
	 *
	 * @since 4.25.0
	 *
	 * @param string              $endpoint The endpoint to connect to.
	 * @param array<string,mixed> $args     The arguments to pass to the endpoint.
	 *
	 * @return array<string,string|array<int,array<string,string>>>|WP_Error
	 */
	protected function client_get( string $endpoint, array $args = [] ) {
		$url = $this->get_api_url( $endpoint, $args );

		$request = wp_remote_get(
			$url,
			[
				'timeout' => MINUTE_IN_SECONDS / 2, // 30 seconds.
			]
		);

		if ( is_wp_error( $request ) ) {
			return $request;
		}

		$body = wp_remote_retrieve_body( $request );
		$body = json_decode( $body, true );

		if ( ! is_array( $body ) ) {
			return new WP_Error(
				'whodat_client_error',
				esc_html__( 'We encountered an unexpected error with the response. Please try again later or contact support if the issue persists.', 'learndash' ),
				[
					'status'        => 502,
					'endpoint'      => $endpoint,
					'response_body' => $body,
				]
			);
		}

		return $body;
	}

	/**
	 * Posts data to the WhoDat API.
	 *
	 * @since 4.25.0
	 *
	 * @param string              $endpoint The endpoint to connect to.
	 * @param array<string,mixed> $args     The arguments to pass to the endpoint.
	 *
	 * @return array<string,array<int,array<string,string>>>|WP_Error
	 */
	protected function client_post( string $endpoint, array $args = [] ) {
		$url = $this->get_api_url( $endpoint );

		$request = wp_remote_post(
			$url,
			[
				'body'    => $args,
				'timeout' => MINUTE_IN_SECONDS / 2, // 30 seconds.
			]
		);

		if ( is_wp_error( $request ) ) {
			return $request;
		}

		$body = wp_remote_retrieve_body( $request );
		$body = json_decode( $body, true );

		if ( ! is_array( $body ) ) {
			return new WP_Error(
				'whodat_client_error',
				esc_html__( 'We encountered an unexpected error with the response. Please try again later or contact support if the issue persists.', 'learndash' ),
				[
					'status'        => 502,
					'endpoint'      => $endpoint,
					'response_body' => $body,
				]
			);
		}

		return $body;
	}

	/**
	 * Generates a Tracking ID for this website.
	 *
	 * The Tracking ID is a site-specific identifier that links the client and platform accounts in the Payment Gateway
	 * without exposing sensitive data. By default, the identifier generated is a URL in the format:
	 *
	 * {SITE_URL}?v={GATEWAY_VERSION}-{RANDOM_6_CHAR_HASH}
	 *
	 * @since 4.25.0
	 *
	 * @return string
	 */
	protected function generate_unique_tracking_id(): string {
		$id        = wp_generate_password( 6, false, false );
		$url_frags = wp_parse_url( home_url() );
		$scheme    = Arr::get( $url_frags, 'scheme', 'http' );
		$host      = Arr::get( $url_frags, 'host', 'localhost' );
		$url       = $scheme . '://' . $host;
		$url       = add_query_arg(
			[
				'v' => LEARNDASH_VERSION . '-' . $id,
			],
			$url
		);

		// Always limit it to 127 chars.
		return substr( $url, 0, 127 );
	}

	/**
	 * Generates a Unique Hash for signup. It will always be 20 characters long.
	 *
	 * @since 4.25.0
	 *
	 * @return string
	 */
	protected function generate_unique_signup_hash(): string {
		$nonce_key  = defined( 'NONCE_KEY' ) ? NONCE_KEY : uniqid( '', true );
		$nonce_salt = defined( 'NONCE_SALT' ) ? NONCE_SALT : uniqid( '', true );

		$unique = uniqid( '', true );

		$keys = [ $nonce_key, $nonce_salt, $unique ];
		$keys = array_map( 'md5', $keys );

		return substr( str_shuffle( implode( '-', $keys ) ), 0, 45 );
	}

	/**
	 * Fetches the signup link from PayPal.
	 *
	 * @since 4.25.0
	 * @since 5.3.1 Replaces the signup URL generation, so signup URLs cached before this request are not returned.
	 *
	 * @param string $country         Which country code we are using.
	 * @param bool   $is_sandbox      Whether we are using the sandbox mode. Defaults to false.
	 * @param bool   $is_setup_wizard Whether we are using the setup wizard. Defaults to false.
	 *
	 * @return array<string,string|array<int,array<string,string>>>|WP_Error
	 */
	protected function get_seller_signup_data(
		string $country = 'US',
		bool $is_sandbox = false,
		bool $is_setup_wizard = false
	) {
		// Generate a unique hash and store it in the transient.
		$hash = $this->generate_unique_signup_hash();
		set_transient( self::TRANSIENT_HASH_KEY, $hash, DAY_IN_SECONDS );

		/**
		 * The hash and referral data link stored by this request replace the ones that every
		 * earlier signup URL depends on, so stop those URLs from being returned.
		 * See SIGNUP_URL_GENERATION_OPTION.
		 */
		self::regenerate_signup_url_generation();

		$query_args = [
			'is_sandbox'  => $is_sandbox,
			'nonce'       => $hash,
			'tracking_id' => rawurlencode( $this->generate_unique_tracking_id() ),
			'return_url'  => rawurlencode(
				add_query_arg(
					[
						'page'            => 'learndash_lms_payments',
						'section-payment' => 'settings_paypal_checkout',
						'signup_return'   => '1',
						'is_setup_wizard' => $is_setup_wizard ? '1' : '0',
					],
					admin_url( 'admin.php' )
				)
			),
			'country'     => $country,
			'vaulting'    => true,
		];

		$request = $this->client_get( 'seller/signup', $query_args );

		if ( is_wp_error( $request ) ) {
			return $request;
		}

		if ( empty( $request['links'] ) ) {
			return new WP_Error(
				'whodat_client_error',
				sprintf(
					// translators: %1$s is the error message.
					esc_html__( 'PayPal signup failed: %1$s', 'learndash' ),
					Cast::to_string( Arr::get( $request, 'message', '' ) )
				),
				[
					'status' => 502,
				]
			);
		}

		// Store the signup data in the transient for one day.
		set_transient( self::SIGNUP_DATA_TRANSIENT_KEY, $request, DAY_IN_SECONDS );

		return $request;
	}
}
