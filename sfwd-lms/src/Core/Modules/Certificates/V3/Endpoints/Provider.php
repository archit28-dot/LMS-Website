<?php
/**
 * Provider for the public certificate endpoints.
 *
 * @since 5.3.0
 *
 * @package LearnDash\Core
 */

namespace LearnDash\Core\Modules\Certificates\V3\Endpoints;

use StellarWP\Learndash\lucatume\DI52\ContainerException;
use StellarWP\Learndash\lucatume\DI52\ServiceProvider;

/**
 * Provider for the public certificate endpoints.
 *
 * @since 5.3.0
 */
final class Provider extends ServiceProvider {
	/**
	 * Endpoints. To add one, add its class here.
	 *
	 * @since 5.3.0
	 *
	 * @var array<class-string<Endpoint>>
	 */
	private const ENDPOINTS = [
		Verification::class,
		Rendering::class,
	];

	/**
	 * Registers the endpoints and their headers.
	 *
	 * @since 5.3.0
	 *
	 * @throws ContainerException If a binding cannot be resolved.
	 *
	 * @return void
	 */
	public function register(): void {
		foreach ( self::ENDPOINTS as $endpoint ) {
			$this->container->singleton( $endpoint );
		}

		$this->container->singleton( Headers::class );

		$this->container->when( Headers::class )
						->needs( '$endpoints' )
						->give( fn(): array => array_map( [ $this->container, 'get' ], self::ENDPOINTS ) );

		$this->hooks();
	}

	/**
	 * Registers the hooks.
	 *
	 * @since 5.3.0
	 *
	 * @throws ContainerException If a binding cannot be resolved.
	 *
	 * @return void
	 */
	protected function hooks(): void {
		foreach ( self::ENDPOINTS as $endpoint ) {
			add_filter(
				'query_vars',
				$this->container->callback( $endpoint, 'add_query_var' )
			);

			add_filter(
				'request',
				$this->container->callback( $endpoint, 'remove_empty_query_var' )
			);
		}

		add_filter(
			'wp_robots',
			$this->container->callback( Headers::class, 'filter_robots' )
		);

		// Runs after the main query, so the query var is set, and before any output.
		add_action(
			'template_redirect',
			$this->container->callback( Headers::class, 'send' )
		);
	}
}
