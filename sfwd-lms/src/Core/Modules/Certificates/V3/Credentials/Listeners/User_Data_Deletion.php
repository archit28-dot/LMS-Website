<?php
/**
 * User data deletion listener.
 *
 * @since 5.3.0
 *
 * @package LearnDash\Core
 */

namespace LearnDash\Core\Modules\Certificates\V3\Credentials\Listeners;

use Exception;
use LearnDash\Core\Modules\Certificates\V3\Credentials\Logger;
use LearnDash\Core\Modules\Certificates\V3\Credentials\Repository;
use LearnDash\Core\Modules\Certificates\V3\Snapshots\Repository as Snapshot_Repository;
use LearnDash\Core\Utilities\Cast;
use Throwable;

/**
 * Deletes a user's credentials when their course data is permanently deleted, and the snapshots no credential uses any more.
 *
 * @since 5.3.0
 */
final class User_Data_Deletion {
	/**
	 * Credential repository.
	 *
	 * @since 5.3.0
	 *
	 * @var Repository
	 */
	private Repository $credentials;

	/**
	 * Snapshot repository.
	 *
	 * @since 5.3.0
	 *
	 * @var Snapshot_Repository
	 */
	private Snapshot_Repository $snapshots;

	/**
	 * Certificates logger.
	 *
	 * @since 5.3.0
	 *
	 * @var Logger
	 */
	private Logger $logger;

	/**
	 * Constructor.
	 *
	 * @since 5.3.0
	 *
	 * @param Repository          $credentials Credential repository.
	 * @param Snapshot_Repository $snapshots   Snapshot repository.
	 * @param Logger              $logger      Certificates logger.
	 */
	public function __construct( Repository $credentials, Snapshot_Repository $snapshots, Logger $logger ) {
		$this->credentials = $credentials;
		$this->snapshots   = $snapshots;
		$this->logger      = $logger;
	}

	/**
	 * Deletes the user's credentials and the snapshots left without one. A failure is logged and never stops the request.
	 *
	 * @since 5.3.0
	 *
	 * @param mixed $user_id User ID.
	 *
	 * @return void
	 */
	public function handle( $user_id ): void {
		$user_id = Cast::to_int( $user_id );

		try {
			$this->snapshots->delete_unreferenced( $this->credentials->delete_for_user( $user_id ) );
		} catch ( Throwable $e ) {
			$message = $e instanceof Exception ? $e->getMessage() : $e->getMessage();

			$this->logger->error(
				sprintf(
					'Credential could not be deleted for user %d. %s',
					$user_id,
					$message
				)
			);
		}
	}
}
