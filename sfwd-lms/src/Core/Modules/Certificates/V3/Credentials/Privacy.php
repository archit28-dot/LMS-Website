<?php
/**
 * Credentials personal data exporter and eraser.
 *
 * @since 5.3.2
 *
 * @package LearnDash\Core
 */

namespace LearnDash\Core\Modules\Certificates\V3\Credentials;

use Exception;
use LearnDash\Core\Modules\Certificates\V3\Credentials\DTO\Credential;
use LearnDash\Core\Modules\Certificates\V3\Snapshots\Repository as Snapshot_Repository;
use LearnDash\Core\Utilities\Cast;
use WP_Error;

/**
 * Exports and erases a learner's credentials for the WordPress personal data tools.
 *
 * @since 5.3.2
 */
final class Privacy {
	/**
	 * Credentials per export page, the same size as the other LearnDash exporters.
	 *
	 * @since 5.3.2
	 *
	 * @var int
	 */
	private const PER_PAGE = 50;

	/**
	 * Credential repository.
	 *
	 * @since 5.3.2
	 *
	 * @var Repository
	 */
	private Repository $credentials;

	/**
	 * Snapshot repository.
	 *
	 * @since 5.3.2
	 *
	 * @var Snapshot_Repository
	 */
	private Snapshot_Repository $snapshots;

	/**
	 * Certificates logger.
	 *
	 * @since 5.3.2
	 *
	 * @var Logger
	 */
	private Logger $logger;

	/**
	 * Constructor.
	 *
	 * @since 5.3.2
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
	 * Exports a page of the credentials of the user with an email address.
	 *
	 * @since 5.3.2
	 *
	 * @param string $email_address Email address of the user to export.
	 * @param int    $page          Page number, from 1.
	 *
	 * @throws Credential_Exception If the credentials cannot be read.
	 *
	 * @return array{data: array<int, array{group_id: string, group_label: string, item_id: string, data: array<int, array{name: string, value: string}>}>, done: bool}
	 */
	public function export( string $email_address, int $page ): array {
		$user = get_user_by( 'email', trim( $email_address ) );

		if ( ! $user ) {
			return [
				'data' => [],
				'done' => true,
			];
		}

		$page   = max( 1, $page );
		$offset = ( $page - 1 ) * self::PER_PAGE;
		$items  = [];

		foreach ( $this->credentials->find_for_user( $user->ID, self::PER_PAGE, $offset ) as $credential ) {
			$items[] = $this->to_item( $credential );
		}

		return [
			'data' => $items,
			'done' => $offset + self::PER_PAGE >= $this->credentials->count_for_user( $user->ID ),
		];
	}

	/**
	 * Exports a page of the credentials of the user with an email address, or an error WordPress can send when they cannot be read.
	 *
	 * WordPress calls exporter callbacks without catching, so a failure is logged and returned as an error, not thrown and not hidden as an empty export.
	 *
	 * @since 5.3.2
	 *
	 * @param string $email_address Email address of the user to export.
	 * @param int    $page          Page number, from 1.
	 *
	 * @return array{data: array<int, array{group_id: string, group_label: string, item_id: string, data: array<int, array{name: string, value: string}>}>, done: bool}|WP_Error
	 */
	public function export_or_error( string $email_address, int $page ) {
		try {
			return $this->export( $email_address, $page );
		} catch ( Credential_Exception $e ) {
			$user = get_user_by( 'email', trim( $email_address ) );

			$this->logger->error(
				sprintf(
					'Credentials could not be exported for user %d. %s',
					$user ? $user->ID : 0,
					$e->getMessage()
				)
			);

			return new WP_Error(
				'learndash_credentials_export_failed',
				esc_html__( 'LearnDash certificate credentials could not be exported.', 'learndash' )
			);
		}
	}

	/**
	 * Deletes every credential of the user with an email address. A failure is logged and reported, and never stops the other erasers.
	 *
	 * WordPress reads `items_removed` and `items_retained` as flags and shows only the messages, so the count goes in a message.
	 *
	 * @since 5.3.2
	 *
	 * @param string $email_address Email address of the user to erase.
	 *
	 * @return array{items_removed: bool, items_retained: bool, messages: string[], done: bool}
	 */
	public function erase( string $email_address ): array {
		$result = [
			'items_removed'  => false,
			'items_retained' => false,
			'messages'       => [],
			'done'           => true,
		];

		$user = get_user_by( 'email', trim( $email_address ) );

		if ( ! $user ) {
			return $result;
		}

		try {
			$count        = $this->credentials->count_for_user( $user->ID );
			$snapshot_ids = $this->credentials->delete_for_user( $user->ID );
		} catch ( Exception $e ) {
			$this->logger->error(
				sprintf(
					'Credential could not be erased for user %d. %s',
					$user->ID,
					$e->getMessage()
				)
			);

			// The count may be what failed, so the credentials are retained whatever it was.
			$result['items_retained'] = true;
			$result['messages'][]     = esc_html__( 'LearnDash certificate credentials could not be erased.', 'learndash' );

			return $result;
		}

		if ( $count > 0 ) {
			$result['items_removed'] = true;
			$result['messages'][]    = sprintf(
				// translators: placeholder: number of credentials removed.
				esc_html( _n( '%s LearnDash certificate credential was removed.', '%s LearnDash certificate credentials were removed.', $count, 'learndash' ) ),
				number_format_i18n( $count )
			);
		}

		try {
			$this->snapshots->delete_unreferenced( $snapshot_ids );
		} catch ( Exception $e ) {
			// The credentials are gone, so they are not reported as retained. The snapshots left hold no learner data.
			$this->logger->error(
				sprintf(
					'Certificate template snapshots could not be cleaned up for user %d. %s',
					$user->ID,
					$e->getMessage()
				)
			);
		}

		return $result;
	}

	/**
	 * Turns a credential into an export item.
	 *
	 * @since 5.3.2
	 *
	 * @param Credential $credential Credential to export.
	 *
	 * @return array{group_id: string, group_label: string, item_id: string, data: array<int, array{name: string, value: string}>}
	 */
	private function to_item( Credential $credential ): array {
		return [
			'group_id'    => 'learndash-credentials',
			'group_label' => esc_html__( 'LearnDash LMS Certificate Credentials', 'learndash' ),
			'item_id'     => "learndash-credentials-{$credential->uuid}",
			'data'        => [
				[
					'name'  => esc_html__( 'Type', 'learndash' ),
					'value' => $credential->entity_type->label(),
				],
				[
					'name'  => esc_html__( 'Title', 'learndash' ),
					'value' => get_the_title( $credential->entity_id ),
				],
				[
					'name'  => esc_html__( 'Name on certificate', 'learndash' ),
					'value' => Cast::to_string( $credential->tokens['learner.full_name'] ?? '' ),
				],
				[
					'name'  => esc_html__( 'Completed', 'learndash' ),
					'value' => $this->format_date( $this->get_completed_at( $credential ) ),
				],
				[
					'name'  => esc_html__( 'Issued', 'learndash' ),
					'value' => $this->format_date( $credential->issued_at ),
				],
				[
					'name'  => esc_html__( 'Identifier', 'learndash' ),
					'value' => $credential->uuid,
				],
			],
		];
	}

	/**
	 * Returns when the learner completed what the credential was issued for, or 0.
	 *
	 * The credential keeps no completion date, so it is read from the learner's progress. A quiz credential's attempt is the attempt's timestamp.
	 *
	 * @since 5.3.2
	 *
	 * @param Credential $credential Credential to read.
	 *
	 * @return int
	 */
	private function get_completed_at( Credential $credential ): int {
		switch ( $credential->entity_type->getValue() ) {
			case Entity_Type::COURSE()->getValue():
				return Cast::to_int( learndash_user_get_course_completed_date( $credential->user_id, $credential->entity_id ) );
			case Entity_Type::GROUP()->getValue():
				return Cast::to_int( learndash_get_user_group_completed_timestamp( $credential->entity_id, $credential->user_id ) );
			default:
				return $credential->attempt;
		}
	}

	/**
	 * Formats a timestamp for the export, or returns an empty string for no date.
	 *
	 * @since 5.3.2
	 *
	 * @param int $timestamp Unix timestamp.
	 *
	 * @return string
	 */
	private function format_date( int $timestamp ): string {
		return $timestamp > 0
			? Cast::to_string( learndash_adjust_date_time_display( $timestamp ) )
			: '';
	}
}
