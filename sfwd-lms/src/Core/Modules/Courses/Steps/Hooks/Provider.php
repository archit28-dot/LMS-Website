<?php
/**
 * Course Steps hooks provider.
 *
 * @since 5.3.1
 *
 * @package LearnDash\Core
 */

namespace LearnDash\Core\Modules\Courses\Steps\Hooks;

use StellarWP\Learndash\lucatume\DI52\ContainerException;
use StellarWP\Learndash\lucatume\DI52\ServiceProvider;

/**
 * Service provider class for Course Steps hooks.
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
		$this->hooks();
	}

	/**
	 * Registers WordPress hooks.
	 *
	 * @since 5.3.1
	 *
	 * @throws ContainerException If the container cannot be resolved.
	 *
	 * @return void
	 */
	protected function hooks(): void {
		add_action(
			'before_delete_post',
			$this->container->callback(
				Delete::class,
				'permanently_delete'
			),
			10,
			2
		);
	}
}
