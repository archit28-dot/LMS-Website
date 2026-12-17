<?php
/**
 * Stripe secret key migration provider.
 *
 * @since 5.3.3.1
 *
 * @package LearnDash\Core
 *
 * cspell:ignore Encryptor
 */

namespace LearnDash\Core\Modules\Payments\Gateways\Stripe\Migration\Secret_Keys;

use StellarWP\Learndash\lucatume\DI52\ServiceProvider;

/**
 * Service provider for the Stripe secret key migration.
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
		add_action(
			'init',
			$this->container->callback( Encryptor::class, 'maybe_encrypt' )
		);
	}
}
