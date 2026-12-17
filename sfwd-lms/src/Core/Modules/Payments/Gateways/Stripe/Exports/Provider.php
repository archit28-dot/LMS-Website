<?php
/**
 * Stripe exports provider.
 *
 * @since 5.3.3.1
 *
 * @package LearnDash\Core
 */

namespace LearnDash\Core\Modules\Payments\Gateways\Stripe\Exports;

use StellarWP\Learndash\lucatume\DI52\ServiceProvider;

/**
 * Keeps the Stripe connection key out of exported orders.
 *
 * @since 5.3.3.1
 */
class Provider extends ServiceProvider {
	/**
	 * Registers the hooks.
	 *
	 * @since 5.3.3.1
	 *
	 * @return void
	 */
	public function register(): void {
		add_filter(
			'wxr_export_skip_postmeta',
			$this->container->callback( WordPress_Export::class, 'skip_gateway_transaction' ),
			10,
			3
		);

		add_filter(
			'learndash_transaction_export_data',
			$this->container->callback( Orders_Export::class, 'remove_api_key_and_customer_details' )
		);

		add_filter(
			'learndash_export_post_object',
			$this->container->callback( LearnDash_Export::class, 'remove_api_key_and_customer_details' )
		);
	}
}
