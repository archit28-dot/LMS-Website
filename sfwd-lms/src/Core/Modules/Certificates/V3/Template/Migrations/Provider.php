<?php
/**
 * Provider for certificate template migrations.
 *
 * @since 5.3.0
 *
 * @package LearnDash\Core
 */

namespace LearnDash\Core\Modules\Certificates\V3\Template\Migrations;

use StellarWP\Learndash\lucatume\DI52\ContainerException;
use StellarWP\Learndash\lucatume\DI52\ServiceProvider;

/**
 * Provider for certificate template migrations.
 *
 * @since 5.3.0
 */
final class Provider extends ServiceProvider {
	/**
	 * Registers the migrator with every migration the plugin ships.
	 *
	 * @since 5.3.0
	 *
	 * @throws ContainerException If there's an issue while trying to bind the implementation.
	 *
	 * @return void
	 */
	public function register(): void {
		// The schema is at version 1, so there is nothing to migrate yet. Each version bump adds its class here, in order:
		// `new Migrator( new V2(), new V3() )`. A stored version 1 document then runs V2 and V3, a version 2 one runs only
		// V3. See `Migration` for the bump recipe.
		$this->container->singleton(
			Migrator::class,
			static function (): Migrator {
				return new Migrator();
			}
		);
	}
}
