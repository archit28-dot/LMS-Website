<?php
/**
 * Provider for the font parts of v3 certificates.
 *
 * @since 5.3.0
 *
 * @package LearnDash\Core
 */

namespace LearnDash\Core\Modules\Certificates\V3\Fonts;

use StellarWP\Learndash\lucatume\DI52\ContainerException;
use StellarWP\Learndash\lucatume\DI52\ServiceProvider;

/**
 * Provider for the font parts of v3 certificates.
 *
 * @since 5.3.0
 */
final class Provider extends ServiceProvider {
	/**
	 * Registers the hooks.
	 *
	 * @since 5.3.0
	 *
	 * @throws ContainerException If a binding cannot be resolved.
	 *
	 * @return void
	 */
	public function register(): void {
		add_action(
			'init',
			$this->container->callback( Remove_Warning_Assets::class, 'register_assets' )
		);
	}
}
