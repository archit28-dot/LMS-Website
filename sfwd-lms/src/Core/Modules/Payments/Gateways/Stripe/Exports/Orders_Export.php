<?php
/**
 * Stripe gateway transaction meta in the orders CSV export.
 *
 * @since 5.3.3.1
 *
 * @package LearnDash\Core
 */

namespace LearnDash\Core\Modules\Payments\Gateways\Stripe\Exports;

use LearnDash\Core\Models\Transaction;

/**
 * Removes the Stripe connection key and the customer's details from the LearnDash orders CSV export.
 *
 * @since 5.3.3.1
 */
final class Orders_Export {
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
	 * Removes the key of the Stripe connection and the customer's details from an order's gateway transaction.
	 *
	 * @since 5.3.3.1
	 *
	 * @param mixed $order_data Order meta values, keyed by meta key.
	 *
	 * @return mixed
	 */
	public function remove_api_key_and_customer_details( $order_data ) {
		$meta_key = Transaction::$meta_key_gateway_transaction;

		if (
			! is_array( $order_data )
			|| ! isset( $order_data[ $meta_key ] )
			|| ! is_string( $order_data[ $meta_key ] )
		) {
			return $order_data;
		}

		$order_data[ $meta_key ] = $this->gateway_transaction->remove_api_key_and_customer_details( $order_data[ $meta_key ] );

		return $order_data;
	}
}
