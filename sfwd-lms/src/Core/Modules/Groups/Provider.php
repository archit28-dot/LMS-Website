<?php
/**
 * Groups module provider.
 *
 * @since 5.3.3
 *
 * @package LearnDash\Core
 */

namespace LearnDash\Core\Modules\Groups;

use StellarWP\Learndash\lucatume\DI52\ContainerException;
use StellarWP\Learndash\lucatume\DI52\ServiceProvider;

/**
 * Groups module provider.
 *
 * @since 5.3.3
 */
final class Provider extends ServiceProvider {
	/**
	 * Registers the module.
	 *
	 * @since 5.3.3
	 *
	 * @throws ContainerException If the container cannot be resolved.
	 *
	 * @return void
	 */
	public function register(): void {
		$this->container->singleton( Course_Access_Activities::class );

		$this->hooks();
	}

	/**
	 * Registers the module's hooks.
	 *
	 * @since 5.3.3
	 *
	 * @throws ContainerException If the container cannot be resolved.
	 *
	 * @return void
	 */
	protected function hooks(): void {
		add_action(
			'added_user_meta',
			$this->container->callback( Course_Access_Activities::class, 'create_for_added_member' ),
			10,
			3
		);

		add_action(
			'learndash_import_task_handled',
			$this->container->callback( Course_Access_Activities::class, 'create_for_imported_members' )
		);
	}
}
