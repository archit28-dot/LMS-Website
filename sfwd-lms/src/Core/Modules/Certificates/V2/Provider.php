<?php
/**
 * Provider for the block-based certificate builder.
 *
 * @since 5.3.0
 *
 * @package LearnDash\Core
 */

namespace LearnDash\Core\Modules\Certificates\V2;

use StellarWP\Learndash\lucatume\DI52\ContainerException;
use StellarWP\Learndash\lucatume\DI52\ServiceProvider;

/**
 * Provider for the block-based certificate builder.
 *
 * The add-on itself is booted through `Sub_Plugin`. This provider holds what LearnDash adds around it.
 *
 * @since 5.3.0
 */
final class Provider extends ServiceProvider {
	/**
	 * Registers the service provider bindings.
	 *
	 * @since 5.3.0
	 *
	 * @throws ContainerException If the container cannot resolve a service.
	 *
	 * @return void
	 */
	public function register(): void {
		$this->container->singleton( Force_Editor::class );

		$this->hooks();
	}

	/**
	 * Registers WordPress hooks.
	 *
	 * @since 5.3.0
	 *
	 * @throws ContainerException If the container cannot resolve a service.
	 *
	 * @return void
	 */
	protected function hooks(): void {
		add_filter(
			'use_block_editor_for_post',
			$this->container->callback( Force_Editor::class, 'filter_use_block_editor' ),
			10,
			2
		);

		add_filter(
			'block_editor_settings_all',
			$this->container->callback( Force_Editor::class, 'filter_block_editor_settings' ),
			10,
			2
		);

		add_action(
			'enqueue_block_editor_assets',
			$this->container->callback( Force_Editor::class, 'mark_as_block_based' )
		);
	}
}
