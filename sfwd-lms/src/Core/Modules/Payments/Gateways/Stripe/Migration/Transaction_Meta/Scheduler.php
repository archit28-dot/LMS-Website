<?php
/**
 * Stripe transaction meta migration scheduler.
 *
 * @since 5.3.3.1
 *
 * @package LearnDash\Core
 */

namespace LearnDash\Core\Modules\Payments\Gateways\Stripe\Migration\Transaction_Meta;

use LearnDash\Core\Utilities\Cast;

/**
 * Schedules the batches of the Stripe transaction meta migration with Action Scheduler.
 *
 * @since 5.3.3.1
 */
final class Scheduler {
	/**
	 * Action Scheduler hook that runs one batch.
	 *
	 * @since 5.3.3.1
	 *
	 * @var string
	 */
	public static string $batch_hook = 'learndash_stripe_transaction_meta_migration';

	/**
	 * Option that is set once every batch has run.
	 *
	 * @since 5.3.3.1
	 *
	 * @var string
	 */
	private const COMPLETED_OPTION = 'learndash_stripe_transaction_meta_migrated';

	/**
	 * Seconds to wait before a new pass after a pass in which a write failed.
	 *
	 * @since 5.3.3.1
	 *
	 * @var int
	 */
	private const RETRY_DELAY = HOUR_IN_SECONDS;

	/**
	 * Schedules the first batch unless the migration has completed or a batch is already scheduled.
	 *
	 * @since 5.3.3.1
	 *
	 * @return void
	 */
	public function maybe_schedule(): void {
		if (
			Cast::to_bool( get_option( self::COMPLETED_OPTION ) )
			|| as_has_scheduled_action( self::$batch_hook )
		) {
			return;
		}

		$this->schedule_batch( 0, false );
	}

	/**
	 * Schedules the batch that starts after the given meta row.
	 *
	 * @since 5.3.3.1
	 *
	 * @param int  $last_meta_id ID of the last meta row the previous batch processed.
	 * @param bool $has_failed   Whether a write failed in an earlier batch of this pass.
	 *
	 * @return void
	 */
	public function schedule_batch( int $last_meta_id, bool $has_failed ): void {
		as_enqueue_async_action( self::$batch_hook, $this->get_batch_args( $last_meta_id, $has_failed ) );
	}

	/**
	 * Schedules a new pass from the first meta row, after the retry delay.
	 *
	 * Rows that were rebuilt no longer match the batch query, so the new pass reads only the rows whose
	 * write failed. Passes repeat until one has no failed write, so the migration is never marked
	 * completed while a row still holds a Stripe SDK object.
	 *
	 * @since 5.3.3.1
	 *
	 * @return void
	 */
	public function schedule_retry(): void {
		as_schedule_single_action( time() + self::RETRY_DELAY, self::$batch_hook, $this->get_batch_args( 0, false ) );
	}

	/**
	 * Marks the migration completed, so no batch is scheduled again.
	 *
	 * @since 5.3.3.1
	 *
	 * @return void
	 */
	public function mark_completed(): void {
		update_option( self::COMPLETED_OPTION, true );
	}

	/**
	 * Returns the arguments Action Scheduler passes to the batch hook, in the order of the callback's parameters.
	 *
	 * @since 5.3.3.1
	 *
	 * @param int  $last_meta_id ID of the last meta row the previous batch processed.
	 * @param bool $has_failed   Whether a write failed in an earlier batch of this pass.
	 *
	 * @return array{last_meta_id: int, has_failed: bool}
	 */
	private function get_batch_args( int $last_meta_id, bool $has_failed ): array {
		return [
			'last_meta_id' => $last_meta_id,
			'has_failed'   => $has_failed,
		];
	}
}
