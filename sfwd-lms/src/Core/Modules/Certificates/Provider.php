<?php
/**
 * Provider for certificates.
 *
 * @since 5.3.0
 *
 * @package LearnDash\Core
 */

namespace LearnDash\Core\Modules\Certificates;

use StellarWP\Learndash\lucatume\DI52\ContainerException;
use StellarWP\Learndash\lucatume\DI52\ServiceProvider;
use StellarWP\Learndash\Nexcess\PluginAbsorber\Exceptions\Config_Exception;

/**
 * Provider for certificates.
 *
 * @since 5.3.0
 */
final class Provider extends ServiceProvider {
	/**
	 * Registers the service providers.
	 *
	 * Runs during `learndash_files_included` (`plugins_loaded` priority 0), ahead of the library boot at priority 1.
	 * `Absorber::register()` is buffered and does not need the library booted.
	 *
	 * @since 5.3.0
	 *
	 * @throws ContainerException If the container cannot register a provider.
	 * @throws Config_Exception   If the sub-plugin configuration is unusable.
	 *
	 * @return void
	 */
	public function register(): void {
		$this->container->get( V2\Sub_Plugin::class )->boot();

		$this->container->register( Engines\Provider::class );
		$this->container->register( V2\Provider::class );
		$this->container->register( V3\Provider::class );
	}
}
