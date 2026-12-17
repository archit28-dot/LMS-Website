<?php
/**
 * Provider for the certificate builder editor.
 *
 * @since 5.3.0
 *
 * @package LearnDash\Core
 */

namespace LearnDash\Core\Modules\Certificates\V3\Builder;

use LearnDash\Core\Modules\Certificates\V3\Tokens\Contracts\Token_Values;
use LearnDash\Core\Modules\Certificates\V3\Tokens\Sample_Values;
use StellarWP\Learndash\lucatume\DI52\ContainerException;
use StellarWP\Learndash\lucatume\DI52\ServiceProvider;

/**
 * Provider for the certificate builder editor.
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
		$this->container->singleton( Editor_Screen::class );
		$this->container->singleton( Assets::class );
		$this->container->singleton( Engine_Notice::class );

		// The builder previews tokens with the samples, never a real learner's values.
		$this->container->when( Tokens::class )->needs( Token_Values::class )->give( Sample_Values::class );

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
		add_action(
			'init',
			$this->container->callback( Assets::class, 'register_assets' )
		);

		add_filter(
			'replace_editor',
			$this->container->callback( Editor_Screen::class, 'replace_editor' ),
			10,
			2
		);

		add_filter(
			'submenu_file',
			$this->container->callback( Editor_Screen::class, 'filter_submenu_file' )
		);

		add_filter(
			'admin_body_class',
			$this->container->callback( Editor_Screen::class, 'filter_admin_body_class' )
		);

		add_filter(
			'learndash_show_telemetry_modal',
			$this->container->callback( Editor_Screen::class, 'filter_show_telemetry_modal' )
		);

		add_filter(
			'learndash_header_variant',
			$this->container->callback( Editor_Screen::class, 'filter_header_variant' )
		);

		add_action(
			'admin_notices',
			$this->container->callback( Engine_Notice::class, 'print_notice' )
		);

		add_action(
			'enqueue_block_editor_assets',
			$this->container->callback( Engine_Notice::class, 'add_block_editor_notice' )
		);

		add_action(
			'admin_notices',
			$this->container->callback( WordPress_Notice::class, 'print_notice' )
		);

		add_action(
			'enqueue_block_editor_assets',
			$this->container->callback( WordPress_Notice::class, 'add_block_editor_notice' )
		);

		// LearnDash adds its pointers at the default priority.
		add_filter(
			'learndash_screen_pointers',
			$this->container->callback( Editor_Screen::class, 'filter_screen_pointers' ),
			20
		);
	}
}
