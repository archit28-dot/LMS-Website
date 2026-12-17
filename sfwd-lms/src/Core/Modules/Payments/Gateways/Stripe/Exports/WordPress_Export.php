<?php
/**
 * Stripe gateway transaction meta in the WordPress export.
 *
 * @since 5.3.3.1
 *
 * @package LearnDash\Core
 */

namespace LearnDash\Core\Modules\Payments\Gateways\Stripe\Exports;

use LearnDash\Core\Models\Transaction;
use LearnDash\Core\Utilities\Cast;

/**
 * Leaves the Stripe connection key out of the WordPress export (Tools > Export).
 *
 * @since 5.3.3.1
 */
final class WordPress_Export {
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
	 * Skips the gateway transaction meta of an order when it holds the key of the Stripe connection.
	 *
	 * The export reads post meta from the database directly and offers no way to change a value, so the whole meta is left out.
	 *
	 * @since 5.3.3.1
	 *
	 * @param mixed  $skip     Whether to skip the meta.
	 * @param string $meta_key Meta key.
	 * @param mixed  $meta     Meta row.
	 *
	 * @return bool
	 */
	public function skip_gateway_transaction( $skip, $meta_key, $meta ): bool {
		$skip = Cast::to_bool( $skip );

		if (
			$skip
			|| Transaction::$meta_key_gateway_transaction !== $meta_key
			|| ! is_object( $meta )
			|| ! isset( $meta->meta_value )
			|| ! is_string( $meta->meta_value )
		) {
			return $skip;
		}

		return $this->gateway_transaction->has_api_key( $meta->meta_value );
	}
}
