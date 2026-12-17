<?php
/**
 * LearnDash Encryption Utility class.
 *
 * @since 5.3.3.1
 *
 * @package LearnDash\Core
 *
 * cspell:ignore xchacha NPUBBYTES KEYBYTES ciphertext generichash
 */

namespace LearnDash\Core\Utilities;

use SodiumException;

/**
 * A value stored in the database, such as a credential, encrypted or decrypted with XChaCha20-Poly1305.
 *
 * Instances are made from the value and the context it is stored in, then read back encrypted or
 * decrypted:
 *
 *     ( new Encryption( $secret_key, 'secret_key_live' ) )->encrypt();
 *     ( new Encryption( $stored_value, 'secret_key_live' ) )->decrypt();
 *
 * The value and the context never change after construction.
 *
 * The key comes from the first of these that is set:
 *
 * 1. The LEARNDASH_ENCRYPTION_KEY constant.
 * 2. The WP_SECRETS_KEY constant.
 * 3. The site's logged-in key and salt, from wp_salt().
 *
 * Changing the source in use makes the values encrypted with it unreadable. Decryption tries every
 * available key, so defining one of the constants later keeps values encrypted with a key further
 * down the list readable.
 *
 * Each value is bound to its context, so a value copied to another setting does not decrypt.
 *
 * @since 5.3.3.1
 */
final class Encryption {
	/**
	 * Prefix of every encrypted value. The number is the format version.
	 *
	 * @since 5.3.3.1
	 *
	 * @var string
	 */
	private const PREFIX = 'learndash_encrypted_v1:';

	/**
	 * Key of the hash that derives an encryption key from its source, so LearnDash's key differs from
	 * any other key derived from the same source.
	 *
	 * @since 5.3.3.1
	 *
	 * @var string
	 */
	private const KEY_DERIVATION_KEY = 'learndash-encryption-key-v1';

	/**
	 * Names of the constants that can hold the key source, in priority order.
	 *
	 * @since 5.3.3.1
	 *
	 * @var string[]
	 */
	private const KEY_CONSTANTS = [
		'LEARNDASH_ENCRYPTION_KEY',
		'WP_SECRETS_KEY',
	];

	/**
	 * Salt scheme passed to wp_salt() when no constant holds a key source.
	 *
	 * @since 5.3.3.1
	 *
	 * @var string
	 */
	private const SALT_SCHEME = 'logged_in';

	/**
	 * Value to encrypt, or the encrypted value to decrypt.
	 *
	 * @since 5.3.3.1
	 *
	 * @var string
	 */
	private string $value;

	/**
	 * Name of where the value is stored, such as the name of its setting.
	 *
	 * @since 5.3.3.1
	 *
	 * @var string
	 */
	private string $context;

	/**
	 * Constructor.
	 *
	 * @since 5.3.3.1
	 *
	 * @param string $value   Value to encrypt, or the encrypted value to decrypt.
	 * @param string $context Name of where the value is stored. Decrypting needs the context the value was encrypted with.
	 */
	public function __construct( string $value, string $context ) {
		$this->value   = $value;
		$this->context = $context;
	}

	/**
	 * Returns the value encrypted, or null when it cannot be encrypted.
	 *
	 * @since 5.3.3.1
	 *
	 * @return string|null
	 */
	public function encrypt(): ?string {
		$keys = $this->get_keys();

		if ( ! $keys ) {
			return null;
		}

		try {
			$nonce      = random_bytes( SODIUM_CRYPTO_AEAD_XCHACHA20POLY1305_IETF_NPUBBYTES );
			$ciphertext = sodium_crypto_aead_xchacha20poly1305_ietf_encrypt( $this->value, $this->context, $nonce, $keys[0] );
		} catch ( SodiumException | \Exception $exception ) {
			return null;
		}

		return self::PREFIX . base64_encode( $nonce . $ciphertext ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- Stores the binary ciphertext as text.
	}

	/**
	 * Returns the value decrypted, or null when the value is not encrypted, was changed, or was encrypted with a key or context that is not available.
	 *
	 * @since 5.3.3.1
	 *
	 * @return string|null
	 */
	public function decrypt(): ?string {
		if ( ! $this->is_encrypted() ) {
			return null;
		}

		$decoded = base64_decode( substr( $this->value, strlen( self::PREFIX ) ), true ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode -- Reads the ciphertext stored by encrypt().

		if (
			false === $decoded
			|| strlen( $decoded ) <= SODIUM_CRYPTO_AEAD_XCHACHA20POLY1305_IETF_NPUBBYTES
		) {
			return null;
		}

		$nonce      = substr( $decoded, 0, SODIUM_CRYPTO_AEAD_XCHACHA20POLY1305_IETF_NPUBBYTES );
		$ciphertext = substr( $decoded, SODIUM_CRYPTO_AEAD_XCHACHA20POLY1305_IETF_NPUBBYTES );

		foreach ( $this->get_keys() as $key ) {
			try {
				$plaintext = sodium_crypto_aead_xchacha20poly1305_ietf_decrypt( $ciphertext, $this->context, $nonce, $key );
			} catch ( SodiumException $exception ) {
				continue;
			}

			if ( is_string( $plaintext ) ) {
				return $plaintext;
			}
		}

		return null;
	}

	/**
	 * Returns whether the value has the format encrypt() returns.
	 *
	 * It does not check that the value can be decrypted.
	 *
	 * @since 5.3.3.1
	 *
	 * @return bool
	 */
	public function is_encrypted(): bool {
		return str_starts_with( $this->value, self::PREFIX );
	}

	/**
	 * Returns the encryption keys from every available source, in priority order, without duplicates.
	 *
	 * @since 5.3.3.1
	 *
	 * @return string[] Keys of SODIUM_CRYPTO_AEAD_XCHACHA20POLY1305_IETF_KEYBYTES bytes.
	 */
	private function get_keys(): array {
		$sources = [];

		foreach ( self::KEY_CONSTANTS as $constant ) {
			if ( ! defined( $constant ) ) {
				continue;
			}

			$source = constant( $constant );

			if (
				is_string( $source )
				&& '' !== trim( $source )
			) {
				$sources[] = $source;
			}
		}

		$sources[] = wp_salt( self::SALT_SCHEME );

		$keys = [];

		foreach ( array_unique( $sources ) as $source ) {
			try {
				$keys[] = sodium_crypto_generichash( $source, self::KEY_DERIVATION_KEY, SODIUM_CRYPTO_AEAD_XCHACHA20POLY1305_IETF_KEYBYTES );
			} catch ( SodiumException $exception ) {
				continue;
			}
		}

		return $keys;
	}
}
