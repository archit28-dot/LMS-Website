<?php
/**
 * Course Steps provider.
 *
 * @since 5.3.1
 *
 * @package LearnDash\Core
 */

namespace LearnDash\Core\Modules\Courses\Steps;

use StellarWP\Learndash\lucatume\DI52\ContainerException;
use StellarWP\Learndash\lucatume\DI52\ServiceProvider;

/**
 * Service provider class for Course Steps.
 *
 * @since 5.3.1
 */
class Provider extends ServiceProvider {
	/**
	 * Registers service providers.
	 *
	 * @since 5.3.1
	 *
	 * @throws ContainerException If the container cannot be resolved.
	 *
	 * @return void
	 */
	public function register(): void {
		$this->container->register( Hooks\Provider::class );
	}
}
