<?php
/**
 * Stripe gateway transaction meta in the LearnDash export.
 *
 * @since 5.3.3.1
 *
 * @package LearnDash\Core
 */

namespace LearnDash\Core\Modules\Payments\Gateways\Stripe\Exports;

use LearnDash\Core\Models\Transaction;
use LearnDash\Core\Utilities\Cast;

/**
 * Removes the Stripe connection key and the customer's details from orders in the LearnDash Import/Export tool's export.
 *
 * @since 5.3.3.1
 */
final class LearnDash_Export {
	/**
	 * Stripe gateway transaction meta.
	 *
	 * @since 5.3.3.1
	 *
	 * @var Gateway_Transaction
	 */
	private Gateway_Transaction $gateway_transaction;

	/**
	 * Constructor.
	 *
	 * @since 5.3.3.1
	 *
	 * @param Gateway_Transaction $gateway_transaction Stripe gateway transaction meta.
	 */
	public function __construct( Gateway_Transaction $gateway_transaction ) {
		$this->gateway_transaction = $gateway_transaction;
	}

	/**
	 * Removes the key of the Stripe connection and the customer's details from the gateway transactions of an exported post.
	 *
	 * @since 5.3.3.1
	 *
	 * @param mixed $post_data Exported post, with its meta values under `wp_post_meta`.
	 *
	 * @return mixed
	 */
	public function remove_api_key_and_customer_details( $post_data ) {
		$meta_key = Transaction::$meta_key_gateway_transaction;

		if (
			! is_array( $post_data )
			|| ! isset( $post_data['wp_post_meta'] )
			|| ! is_array( $post_data['wp_post_meta'] )
			|| ! isset( $post_data['wp_post_meta'][ $meta_key ] )
			|| ! is_array( $post_data['wp_post_meta'][ $meta_key ] )
		) {
			return $post_data;
		}

		$post_data['wp_post_meta'][ $meta_key ] = array_map(
			[ $this, 'remove_api_key_and_customer_details_from_value' ],
			$post_data['wp_post_meta'][ $meta_key ]
		);

		return $post_data;
	}

	/**
	 * Returns a gateway transaction without the key of the Stripe connection or the customer's details.
	 *
	 * The export holds the unserialized value, so it is serialized again to be checked.
	 * The cleaned value is unserialized with no class allowed: entries other than the event
	 * keep the class names they were stored with, and loading those classes would run their code.
	 * A value that holds no key is returned unchanged.
	 *
	 * @since 5.3.3.1
	 *
	 * @param mixed $value Unserialized gateway transaction.
	 *
	 * @return mixed
	 */
	private function remove_api_key_and_customer_details_from_value( $value ) {
		if (
			! is_array( $value )
			&& ! is_object( $value )
		) {
			return $value;
		}

		$serialized = Cast::to_string( maybe_serialize( $value ) );
		$cleaned    = $this->gateway_transaction->remove_api_key_and_customer_details( $serialized );

		if ( $cleaned === $serialized ) {
			return $value;
		}

		return unserialize( $cleaned, [ 'allowed_classes' => false ] ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.serialize_unserialize -- No class is allowed, so no object is instantiated.
	}
}
