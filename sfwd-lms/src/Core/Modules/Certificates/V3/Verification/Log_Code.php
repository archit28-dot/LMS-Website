<?php
/**
 * Verification log code enum.
 *
 * @since 5.3.0
 *
 * @package LearnDash\Core
 */

namespace LearnDash\Core\Modules\Certificates\V3\Verification;

use StellarWP\Learndash\MyCLabs\Enum\Enum;

/**
 * The code a Certificates log line carries for the way a verification request did not verify a credential. Each value is the text support greps for.
 *
 * @since 5.3.0
 *
 * @extends Enum<string>
 *
 * @method static self GATE_CLOSED()
 * @method static self CHECK_FAILED()
 * @method static self RECORD_UNREADABLE()
 * @method static self CHECKSUM_MISMATCH()
 * @method static self CREDENTIAL_NOT_FOUND()
 */
class Log_Code extends Enum {
	/**
	 * Code 'gate_closed': the license is not active, so the credential was not read.
	 *
	 * @since 5.3.0
	 */
	private const GATE_CLOSED = 'gate_closed';

	/**
	 * Code 'check_failed': the credential or its snapshot could not be read, so the check could not run.
	 *
	 * @since 5.3.0
	 */
	private const CHECK_FAILED = 'check_failed';

	/**
	 * Code 'record_unreadable': the credential's stored values could not be decoded.
	 *
	 * @since 5.3.0
	 */
	private const RECORD_UNREADABLE = 'record_unreadable';

	/**
	 * Code 'checksum_mismatch': the recomputed checksum differs from the stored one.
	 *
	 * @since 5.3.0
	 */
	private const CHECKSUM_MISMATCH = 'checksum_mismatch';

	/**
	 * Code 'credential_not_found': the requested value is not a UUID, or no credential holds it.
	 *
	 * @since 5.3.0
	 */
	private const CREDENTIAL_NOT_FOUND = 'credential_not_found';

	/**
	 * Returns the human-readable label for the code.
	 *
	 * @since 5.3.0
	 *
	 * @return string
	 */
	public function label(): string {
		switch ( $this->getValue() ) {
			case self::GATE_CLOSED:
				return esc_html__( 'License gate closed', 'learndash' );
			case self::CHECK_FAILED:
				return esc_html__( 'Check failed', 'learndash' );
			case self::RECORD_UNREADABLE:
				return esc_html__( 'Record unreadable', 'learndash' );
			case self::CHECKSUM_MISMATCH:
				return esc_html__( 'Checksum mismatch', 'learndash' );
			case self::CREDENTIAL_NOT_FOUND:
				return esc_html__( 'Credential not found', 'learndash' );
			default:
				return '';
		}
	}
}
