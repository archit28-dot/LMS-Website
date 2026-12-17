<?php
/**
 * Provider for the drag and drop certificate builder.
 *
 * @since 5.3.0
 *
 * @package LearnDash\Core
 */

namespace LearnDash\Core\Modules\Certificates\V3;

use StellarWP\Learndash\lucatume\DI52\ContainerException;
use StellarWP\Learndash\lucatume\DI52\ServiceProvider;

/**
 * Provider for the drag and drop certificate builder.
 *
 * The certificates module registers this provider rather than the providers below it, so what is under `V3` stays the
 * concern of `V3`.
 *
 * @since 5.3.0
 */
final class Provider extends ServiceProvider {
	/**
	 * Registers the service providers.
	 *
	 * @since 5.3.0
	 *
	 * @throws ContainerException If the container cannot register a provider.
	 *
	 * @return void
	 */
	public function register(): void {
		$this->container->register( Template\Migrations\Provider::class );
		$this->container->register( Builder\Provider::class );
		$this->container->register( Assets\Provider::class );
		$this->container->register( Snapshots\Provider::class );
		$this->container->register( Pdf\Provider::class );
		$this->container->register( Credentials\Provider::class );
		$this->container->register( Emails\Provider::class );
		$this->container->register( Endpoints\Provider::class );
		$this->container->register( Verification\Provider::class );
		$this->container->register( Media\Provider::class );
		$this->container->register( Fonts\Provider::class );
	}
}
