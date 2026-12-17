<?php
/**
 * Stripe secret key storage.
 *
 * @since 5.3.3.1
 *
 * @package LearnDash\Core
 */

namespace LearnDash\Core\Modules\Payments\Gateways\Stripe\Secret_Keys;

use LearnDash\Core\Utilities\Encryption;

/**
 * Encrypts the Stripe Connect secret keys in the Stripe settings and decrypts them for use.
 *
 * @since 5.3.3.1
 */
final class Storage {
	/**
	 * Option that holds the Stripe settings.
	 *
	 * @since 5.3.3.1
	 *
	 * @var string
	 */
	public static string $option = 'learndash_stripe_connection_settings';

	/**
	 * Stripe setting that holds the live secret key.
	 *
	 * @since 5.3.3.1
	 *
	 * @var string
	 */
	private const SECRET_KEY_LIVE = 'secret_key_live';

	/**
	 * Stripe setting that holds the test secret key.
	 *
	 * @since 5.3.3.1
	 *
	 * @var string
	 */
	private const SECRET_KEY_TEST = 'secret_key_test';

	/**
	 * Stripe settings that hold a secret key.
	 *
	 * @since 5.3.3.1
	 *
	 * @var string[]
	 */
	private const FIELDS = [
		self::SECRET_KEY_LIVE,
		self::SECRET_KEY_TEST,
	];

	/**
	 * Returns the Stripe settings with each secret key encrypted.
	 *
	 * A key that is empty or already encrypted is left as it is. A key that cannot be encrypted is
	 * left as it is too, so Stripe keeps working.
	 *
	 * @since 5.3.3.1
	 *
	 * @param mixed $settings Stripe settings.
	 *
	 * @return mixed
	 */
	public function encrypt( $settings ) {
		if ( ! is_array( $settings ) ) {
			return $settings;
		}

		foreach ( self::FIELDS as $field ) {
			if ( ! $this->is_plaintext( $settings[ $field ] ?? null, $field ) ) {
				continue;
			}

			$encrypted = ( new Encryption( $settings[ $field ], $field ) )->encrypt();

			if ( null !== $encrypted ) {
				$settings[ $field ] = $encrypted;
			}
		}

		return $settings;
	}

	/**
	 * Returns whether any secret key in the Stripe settings is stored without encryption.
	 *
	 * @since 5.3.3.1
	 *
	 * @param mixed $settings Stripe settings.
	 *
	 * @return bool
	 */
	public function has_plaintext( $settings ): bool {
		if ( ! is_array( $settings ) ) {
			return false;
		}

		foreach ( self::FIELDS as $field ) {
			if ( $this->is_plaintext( $settings[ $field ] ?? null, $field ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Returns the secret key of a Stripe setting, decrypted.
	 *
	 * A key stored without encryption is returned as it is. A key that cannot be decrypted is returned
	 * as an empty string, so Stripe reads as not set up.
	 *
	 * @since 5.3.3.1
	 *
	 * @param string $value Stored value of the setting.
	 * @param string $field Name of the setting, such as secret_key_live.
	 *
	 * @return string
	 */
	public function decrypt( string $value, string $field ): string {
		$encryption = new Encryption( $value, $field );

		if ( ! $encryption->is_encrypted() ) {
			return $value;
		}

		return $encryption->decrypt() ?? '';
	}

	/**
	 * Returns whether the secret key for the active Stripe mode is encrypted but cannot be decrypted.
	 *
	 * @since 5.3.3.1
	 *
	 * @param mixed $settings Stripe settings.
	 *
	 * @return bool
	 */
	public function has_unreadable( $settings ): bool {
		if ( ! is_array( $settings ) ) {
			return false;
		}

		$field = empty( $settings['test_mode'] ) ? self::SECRET_KEY_LIVE : self::SECRET_KEY_TEST;
		$value = $settings[ $field ] ?? null;

		if ( ! is_string( $value ) ) {
			return false;
		}

		$encryption = new Encryption( $value, $field );

		return $encryption->is_encrypted()
			&& null === $encryption->decrypt();
	}

	/**
	 * Returns whether a stored value is a secret key without encryption.
	 *
	 * @since 5.3.3.1
	 *
	 * @param mixed  $value Stored value.
	 * @param string $field Name of the setting the value is stored in.
	 *
	 * @phpstan-assert-if-true non-empty-string $value
	 *
	 * @return bool
	 */
	private function is_plaintext( $value, string $field ): bool {
		return is_string( $value )
			&& '' !== $value
			&& ! ( new Encryption( $value, $field ) )->is_encrypted();
	}
}
