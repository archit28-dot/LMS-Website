<?php
/**
 * Stripe gateway transaction meta for storage and exports.
 *
 * @since 5.3.3.1
 *
 * @package LearnDash\Core
 */

namespace LearnDash\Core\Modules\Payments\Gateways\Stripe\Exports;

use LearnDash\Core\Utilities\Cast;

/**
 * Finds and removes the Stripe connection key and the customer's details in a Stripe gateway transaction.
 *
 * @since 5.3.3.1
 */
final class Gateway_Transaction {
	/**
	 * Prefix PHP adds to a protected property's name when an object is cast to an array.
	 *
	 * @since 5.3.3.1
	 *
	 * @var string
	 */
	private const PROTECTED_PROPERTY_PREFIX = "\0*\0";

	/**
	 * Serialized property name that every Stripe SDK object stores its request options under.
	 *
	 * @since 5.3.3.1
	 *
	 * @var string
	 */
	private const API_KEY_PROPERTY = 's:6:"apiKey"';

	/**
	 * Checkout Session fields that hold the customer's details, such as name, email, phone and address.
	 *
	 * @since 5.3.3.1
	 *
	 * @var string[]
	 */
	private const CUSTOMER_DETAIL_FIELDS = [
		'collected_information',
		'custom_fields',
		'customer_details',
		'customer_email',
		'shipping_details',
	];

	/**
	 * Returns whether a stored gateway transaction holds the key of the Stripe connection.
	 *
	 * @since 5.3.3.1
	 *
	 * @param string $meta_value Stored gateway transaction, as saved in the database.
	 *
	 * @return bool
	 */
	public function has_api_key( string $meta_value ): bool {
		return null !== $this->get_with_api_key( $meta_value );
	}

	/**
	 * Returns a stored gateway transaction with its event rebuilt as an array of the Stripe object's values, without the customer's details.
	 *
	 * A value that holds no key of the Stripe connection is returned unchanged.
	 *
	 * @since 5.3.3.1
	 *
	 * @param string $meta_value Stored gateway transaction, as saved in the database.
	 *
	 * @return string
	 */
	public function remove_api_key_and_customer_details( string $meta_value ): string {
		$gateway_transaction = $this->get_with_api_key( $meta_value );

		if ( null === $gateway_transaction ) {
			return $meta_value;
		}

		$event = $this->to_api_values( $gateway_transaction['event'] ?? null );

		$gateway_transaction['event'] = is_array( $event ) ? $this->remove_customer_details( $event ) : $event;

		return Cast::to_string( maybe_serialize( $gateway_transaction ) );
	}

	/**
	 * Returns the values of a Checkout Session without the fields that hold the customer's details.
	 *
	 * @since 5.3.3.1
	 *
	 * @param array<mixed> $event Values of a Stripe Checkout Session.
	 *
	 * @return array<mixed>
	 */
	public function remove_customer_details( array $event ): array {
		return array_diff_key( $event, array_flip( self::CUSTOMER_DETAIL_FIELDS ) );
	}

	/**
	 * Returns the stored gateway transaction when it holds the key of the Stripe connection, or null.
	 *
	 * Without allowed classes, unserialize() returns every stored object as __PHP_Incomplete_Class,
	 * whether or not its Stripe SDK class is loaded, so no class is instantiated from the stored value.
	 *
	 * @since 5.3.3.1
	 *
	 * @param string $meta_value Stored gateway transaction, as saved in the database.
	 *
	 * @return array<mixed>|null
	 */
	private function get_with_api_key( string $meta_value ): ?array {
		if ( ! str_contains( $meta_value, self::API_KEY_PROPERTY ) ) {
			return null;
		}

		$gateway_transaction = unserialize( $meta_value, [ 'allowed_classes' => false ] ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.serialize_unserialize -- No class is allowed, so no object is instantiated.

		if (
			! is_array( $gateway_transaction )
			|| ! $this->contains_api_key( $gateway_transaction )
		) {
			return null;
		}

		return $gateway_transaction;
	}

	/**
	 * Returns whether a value holds a Stripe object with the key of the Stripe connection.
	 *
	 * @since 5.3.3.1
	 *
	 * @param mixed $value Stored value.
	 *
	 * @return bool
	 */
	private function contains_api_key( $value ): bool {
		$value = $this->to_property_array( $value );

		if ( ! is_array( $value ) ) {
			return false;
		}

		$options_key = self::PROTECTED_PROPERTY_PREFIX . '_opts';

		if ( array_key_exists( $options_key, $value ) ) {
			$options = $this->to_property_array( $value[ $options_key ] );

			if (
				is_array( $options )
				&& isset( $options['apiKey'] )
				&& is_string( $options['apiKey'] )
				&& '' !== $options['apiKey']
			) {
				return true;
			}
		}

		foreach ( $value as $item ) {
			if ( $this->contains_api_key( $item ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Replaces each Stripe object in a value with an array of its values.
	 *
	 * @since 5.3.3.1
	 *
	 * @param mixed $value Stored value.
	 *
	 * @return mixed
	 */
	private function to_api_values( $value ) {
		$value = $this->to_property_array( $value );

		if ( ! is_array( $value ) ) {
			return $value;
		}

		$values_key = self::PROTECTED_PROPERTY_PREFIX . '_values';

		if ( array_key_exists( $values_key, $value ) ) {
			return $this->to_api_values( $value[ $values_key ] );
		}

		return array_map(
			function ( $item ) {
				return $this->to_api_values( $item );
			},
			$value
		);
	}

	/**
	 * Returns an object's properties as an array, including protected and private ones, and any other value unchanged.
	 *
	 * Protected properties keep the prefix PHP gives them, including on the __PHP_Incomplete_Class
	 * objects that unserialize() returns for stored Stripe objects.
	 *
	 * @since 5.3.3.1
	 *
	 * @param mixed $value Stored value.
	 *
	 * @return mixed
	 */
	private function to_property_array( $value ) {
		return is_object( $value ) ? get_mangled_object_vars( $value ) : $value;
	}
}
