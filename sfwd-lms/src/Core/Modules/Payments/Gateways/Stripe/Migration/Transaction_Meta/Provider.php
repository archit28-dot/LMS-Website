<?php
/**
 * Stripe transaction meta provider.
 *
 * @since 5.3.3.1
 *
 * @package LearnDash\Core
 */

namespace LearnDash\Core\Modules\Payments\Gateways\Stripe\Migration\Transaction_Meta;

use StellarWP\Learndash\lucatume\DI52\ServiceProvider;

/**
 * Service provider for the Stripe transaction meta migration.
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
		/*
		 * learndash_version_upgraded fires while the providers register, before Action Scheduler can
		 * accept actions. Scheduling once Action Scheduler is ready, until the completion option is
		 * set, also retries a migration that an update started but did not finish.
		 */
		add_action(
			'action_scheduler_init',
			$this->container->callback( Scheduler::class, 'maybe_schedule' )
		);

		add_action(
			Scheduler::$batch_hook,
			$this->container->callback( Processor::class, 'run_batch' ),
			10,
			2
		);
	}
}
