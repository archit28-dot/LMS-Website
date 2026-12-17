<?php
/**
 * Public certificate verification URL.
 *
 * @since 5.3.0
 *
 * @package LearnDash\Core
 */

namespace LearnDash\Core\Modules\Certificates\V3\Endpoints;

use LearnDash\Core\Modules\Certificates\V3\Credentials\Credential_Exception;
use LearnDash\Core\Modules\Certificates\V3\Credentials\Entity_Type;
use LearnDash\Core\Modules\Certificates\V3\Credentials\Repository;

/**
 * Public certificate verification URL.
 *
 * Resolves `/?learndash_certificate_verify=<uuid>`.
 *
 * @since 5.3.0
 */
final class Verification extends Endpoint {
	/**
	 * Query var that carries the credential UUID.
	 *
	 * @since 5.3.0
	 *
	 * @var string
	 */
	public static string $query_var = 'learndash_certificate_verify';

	/**
	 * Credential repository.
	 *
	 * @since 5.3.0
	 *
	 * @var Repository
	 */
	private Repository $repository;

	/**
	 * Constructor.
	 *
	 * @since 5.3.0
	 *
	 * @param Repository $repository Credential repository.
	 */
	public function __construct( Repository $repository ) {
		$this->repository = $repository;
	}

	/**
	 * Returns the name of the query var that carries the credential UUID.
	 *
	 * @since 5.3.0
	 *
	 * @return string
	 */
	public function get_query_var_name(): string {
		return self::$query_var;
	}

	/**
	 * Returns the verification URL of a learner's credential for a course, quiz or group and an attempt.
	 *
	 * A credential that cannot be read counts as none, so the page asking shows no link.
	 *
	 * @since 5.3.0
	 *
	 * @param int         $user_id     Learner's user ID.
	 * @param Entity_Type $entity_type What the credential was issued for.
	 * @param int         $entity_id   Post ID of the course, quiz or group.
	 * @param int         $attempt     Which attempt. `0` for a course or a group.
	 *
	 * @return string The URL, or an empty string when there is no credential.
	 */
	public function get_url_for( int $user_id, Entity_Type $entity_type, int $entity_id, int $attempt = 0 ): string {
		if (
			$user_id <= 0
			|| $entity_id <= 0
		) {
			return '';
		}

		try {
			$credential = $this->repository->find_for( $user_id, $entity_type, $entity_id, $attempt );
		} catch ( Credential_Exception $e ) {
			return '';
		}

		return $credential !== null ? $this->get_url( $credential->uuid ) : '';
	}
}
