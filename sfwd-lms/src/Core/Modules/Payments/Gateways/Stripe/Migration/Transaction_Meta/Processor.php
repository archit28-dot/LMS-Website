<?php
/**
 * Stripe transaction meta migration processor.
 *
 * @since 5.3.3.1
 *
 * @package LearnDash\Core
 */

namespace LearnDash\Core\Modules\Payments\Gateways\Stripe\Migration\Transaction_Meta;

use LDLMS_Post_Types;
use LearnDash\Core\Models\Transaction;
use LearnDash\Core\Modules\Payments\Gateways\Stripe\Exports\Gateway_Transaction;
use LearnDash\Core\Utilities\Cast;
use StellarWP\Learndash\StellarWP\DB\DB;
use StellarWP\Learndash\StellarWP\DB\QueryBuilder\JoinQueryBuilder;

/**
 * Runs one batch of the Stripe transaction meta migration: rebuilds the stored event of Stripe
 * transactions as an array of the Stripe object's values without the customer's details.
 *
 * @since 5.3.3.1
 */
final class Processor {
	/**
	 * Number of transactions processed in one batch.
	 *
	 * @since 5.3.3.1
	 *
	 * @var int
	 */
	private const BATCH_SIZE = 50;

	/**
	 * Stripe gateway transaction meta.
	 *
	 * @since 5.3.3.1
	 *
	 * @var Gateway_Transaction
	 */
	private Gateway_Transaction $gateway_transaction;

	/**
	 * Migration scheduler.
	 *
	 * @since 5.3.3.1
	 *
	 * @var Scheduler
	 */
	private Scheduler $scheduler;

	/**
	 * Constructor.
	 *
	 * @since 5.3.3.1
	 *
	 * @param Gateway_Transaction $gateway_transaction Stripe gateway transaction meta.
	 * @param Scheduler           $scheduler           Migration scheduler.
	 */
	public function __construct( Gateway_Transaction $gateway_transaction, Scheduler $scheduler ) {
		$this->gateway_transaction = $gateway_transaction;
		$this->scheduler           = $scheduler;
	}

	/**
	 * Rebuilds the stored event of the next batch of transactions, then schedules the batch after it.
	 *
	 * After the last batch, the migration is marked completed, or a new pass is scheduled when a write
	 * failed in any batch of this pass.
	 *
	 * @since 5.3.3.1
	 *
	 * @param int  $last_meta_id ID of the last meta row the previous batch processed.
	 * @param bool $has_failed   Whether a write failed in an earlier batch of this pass.
	 *
	 * @return void
	 */
	public function run_batch( int $last_meta_id, bool $has_failed = false ): void {
		$rows = $this->get_batch( $last_meta_id );

		foreach ( $rows as $row ) {
			$last_meta_id = $row['meta_id'];

			if ( ! $this->migrate_row( $row['post_id'], $row['meta_value'] ) ) {
				$has_failed = true;
			}
		}

		if ( count( $rows ) === self::BATCH_SIZE ) {
			$this->scheduler->schedule_batch( $last_meta_id, $has_failed );

			return;
		}

		if ( $has_failed ) {
			$this->scheduler->schedule_retry();

			return;
		}

		$this->scheduler->mark_completed();
	}

	/**
	 * Returns the next batch of gateway transaction meta rows that still hold a Stripe SDK object.
	 *
	 * Rebuilt rows no longer match.
	 *
	 * @since 5.3.3.1
	 *
	 * @param int $last_meta_id ID of the last meta row the previous batch processed.
	 *
	 * @return array<array{meta_id: int, post_id: int, meta_value: string}>
	 */
	private function get_batch( int $last_meta_id ): array {
		$results = DB::table( 'postmeta', 'postmeta' )
			->select( 'postmeta.meta_id', 'postmeta.post_id', 'postmeta.meta_value' )
			->join(
				function ( JoinQueryBuilder $builder ) {
					$builder->innerJoin( 'posts', 'posts' )
						->on( 'posts.ID', 'postmeta.post_id' );
				}
			)
			->where( 'postmeta.meta_key', Transaction::$meta_key_gateway_transaction )
			->where( 'posts.post_type', learndash_get_post_type_slug( LDLMS_Post_Types::TRANSACTION ) )
			->where( 'postmeta.meta_id', $last_meta_id, '>' )
			->whereLike( 'postmeta.meta_value', 's:6:"apiKey"' )
			->orderBy( 'postmeta.meta_id', 'ASC' )
			->limit( self::BATCH_SIZE )
			->getAll( ARRAY_A );

		$rows = [];

		foreach ( is_array( $results ) ? $results : [] as $result ) {
			if ( ! is_array( $result ) ) {
				continue;
			}

			$rows[] = [
				'meta_id'    => Cast::to_int( $result['meta_id'] ?? 0 ),
				'post_id'    => Cast::to_int( $result['post_id'] ?? 0 ),
				'meta_value' => Cast::to_string( $result['meta_value'] ?? '' ),
			];
		}

		return $rows;
	}

	/**
	 * Rebuilds the stored event of one transaction's gateway transaction without the customer's details,
	 * when the event holds a Stripe SDK object with a key.
	 *
	 * @since 5.3.3.1
	 *
	 * @param int    $transaction_id Transaction ID.
	 * @param string $meta_value     Serialized gateway transaction.
	 *
	 * @return bool False when the event held a key and the write failed, true otherwise.
	 */
	private function migrate_row( int $transaction_id, string $meta_value ): bool {
		if ( ! $this->gateway_transaction->has_api_key( $meta_value ) ) {
			return true;
		}

		$gateway_transaction = unserialize( // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.serialize_unserialize -- No class is allowed, so no object is instantiated.
			$this->gateway_transaction->remove_api_key_and_customer_details( $meta_value ),
			[ 'allowed_classes' => false ]
		);

		/*
		 * update_post_meta() runs wp_unslash() on the value it is given, so the value is slashed first
		 * to keep any backslash in the stored Stripe data. It also returns false when the value is
		 * unchanged, but the rebuilt value always differs from one that held a key, so false means the
		 * write failed.
		 */
		return false !== update_post_meta(
			$transaction_id,
			Transaction::$meta_key_gateway_transaction,
			wp_slash( $gateway_transaction )
		);
	}
}
