<?php
/**
 * Stripe secret key migration.
 *
 * @since 5.3.3.1
 *
 * @package LearnDash\Core
 *
 * cspell:ignore Encryptor
 */

namespace LearnDash\Core\Modules\Payments\Gateways\Stripe\Migration\Secret_Keys;

use LearnDash\Core\Modules\Payments\Gateways\Stripe\Secret_Keys\Storage;
use LearnDash_Settings_Section;
use LearnDash_Settings_Section_Stripe_Connect;

/**
 * Encrypts the Stripe secret keys that are stored without encryption.
 *
 * @since 5.3.3.1
 */
final class Encryptor {
	/**
	 * Secret key storage.
	 *
	 * @since 5.3.3.1
	 *
	 * @var Storage
	 */
	private Storage $storage;

	/**
	 * Constructor.
	 *
	 * @since 5.3.3.1
	 *
	 * @param Storage $storage Secret key storage.
	 */
	public function __construct( Storage $storage ) {
		$this->storage = $storage;
	}

	/**
	 * Saves the Stripe settings with the secret keys encrypted when any key is stored without encryption.
	 *
	 * The check reads only the autoloaded option, so it runs on every request until no key is left
	 * without encryption. That also covers a key written by code that skipped update_option().
	 *
	 * The settings are saved through the settings section, which refuses an update_option() call
	 * that does not come from its own form or from its own save.
	 *
	 * @since 5.3.3.1
	 *
	 * @return void
	 */
	public function maybe_encrypt(): void {
		$settings = get_option( Storage::$option );

		if (
			! is_array( $settings )
			|| ! $this->storage->has_plaintext( $settings )
		) {
			return;
		}

		$encrypted = $this->storage->encrypt( $settings );

		if ( ! is_array( $encrypted ) ) {
			return;
		}

		LearnDash_Settings_Section::set_section_settings_all( LearnDash_Settings_Section_Stripe_Connect::class, $encrypted );
	}
}
