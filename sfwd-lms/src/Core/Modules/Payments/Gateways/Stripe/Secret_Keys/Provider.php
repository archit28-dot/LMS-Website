<?php
/**
 * Stripe secret keys provider.
 *
 * @since 5.3.3.1
 *
 * @package LearnDash\Core
 */

namespace LearnDash\Core\Modules\Payments\Gateways\Stripe\Secret_Keys;

use StellarWP\Learndash\lucatume\DI52\ServiceProvider;

/**
 * Service provider for the encryption of the Stripe secret keys.
 *
 * @since 5.3.3.1
 */
class Provider extends ServiceProvider {
	/**
	 * Registers the service provider.
	 *
	 * @since 5.3.3.1
	 *
	 * @return void
	 */
	public function register(): void {
		$this->container->singleton( Storage::class );

		$this->hooks();
	}

	/**
	 * Registers WordPress hooks.
	 *
	 * @since 5.3.3.1
	 *
	 * @return void
	 */
	private function hooks(): void {
		/*
		 * update_option() runs this filter before it adds a missing option too, so every save of the
		 * Stripe settings stores the keys encrypted: connecting, the settings form, and the migration.
		 */
		add_filter(
			'pre_update_option_' . Storage::$option,
			$this->container->callback( Storage::class, 'encrypt' )
		);

		add_action(
			'admin_init',
			$this->container->callback( Unreadable_Notice::class, 'register_admin_notices' )
		);
	}
}
