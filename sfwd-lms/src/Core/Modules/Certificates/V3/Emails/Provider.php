<?php
/**
 * Provider for the certificate emails.
 *
 * @since 5.3.3
 *
 * @package LearnDash\Core
 */

namespace LearnDash\Core\Modules\Certificates\V3\Emails;

use StellarWP\Learndash\lucatume\DI52\ContainerException;
use StellarWP\Learndash\lucatume\DI52\ServiceProvider;

/**
 * Provider for the certificate emails.
 *
 * @since 5.3.3
 */
final class Provider extends ServiceProvider {
	/**
	 * Registers the Certificate Earned email.
	 *
	 * @since 5.3.3
	 *
	 * @throws ContainerException If a binding cannot be resolved.
	 *
	 * @return void
	 */
	public function register(): void {
		$this->container->singleton( Certificate_Earned::class );

		$this->container->singleton(
			Settings\Certificate_Earned::class,
			function () {
				Settings\Certificate_Earned::add_section_instance();

				return Settings\Certificate_Earned::get_section_instance( Settings\Certificate_Earned::class );
			}
		);

		$this->hooks();
	}

	/**
	 * Adds the Certificate Earned section to Settings → Emails.
	 *
	 * @since 5.3.3
	 *
	 * @throws ContainerException If the container cannot resolve the section.
	 *
	 * @return void
	 */
	public function add_settings_section(): void {
		$this->container->get( Settings\Certificate_Earned::class );
	}

	/**
	 * Registers the hooks.
	 *
	 * @since 5.3.3
	 *
	 * @throws ContainerException If a binding cannot be resolved.
	 *
	 * @return void
	 */
	protected function hooks(): void {
		add_action(
			'learndash_certificate_v3_credential_issued',
			$this->container->callback( Certificate_Earned::class, 'handle' ),
			10,
			2
		);

		add_action(
			'learndash_settings_sections_init',
			$this->container->callback( self::class, 'add_settings_section' )
		);
	}
}
