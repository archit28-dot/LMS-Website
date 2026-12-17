<?php
/**
 * Notice shown while certificate verification pages are unavailable because the license is not active.
 *
 * @since 5.3.0
 *
 * @package LearnDash\Core
 */

namespace LearnDash\Core\Modules\Certificates\V3\Verification;

use LearnDash\Core\Utilities\Location;
use StellarWP\Learndash\StellarWP\AdminNotices\AdminNotices;

/**
 * Tells an administrator that certificate verification pages are unavailable while the license is not active.
 *
 * It checks the license the way the rest of the admin area does, which may recheck an expired result with the licensing server and stores the result the verification gate reads.
 *
 * @since 5.3.0
 */
final class License_Notice {
	/**
	 * Registers the notice.
	 *
	 * @since 5.3.0
	 *
	 * @return void
	 */
	public function display(): void {
		$message = esc_html__( 'Certificate verification pages are unavailable until the license is active.', 'learndash' );

		$license_page_url = lw_harbor_get_license_page_url();

		if ( ! empty( $license_page_url ) ) {
			$message .= ' ' . sprintf(
				// translators: %1$s - link opening tag, %2$s - link closing tag.
				esc_html__( 'Check your license on the %1$sLicense page%2$s.', 'learndash' ),
				'<a href="' . esc_url( $license_page_url ) . '">',
				'</a>'
			);
		}

		AdminNotices::show( 'learndash-certificate-verification-license', $message )
			->when(
				static function (): bool {
					return Location::is_learndash_admin_page()
						&& ! learndash_is_learndash_license_valid();
				}
			)
			->ifUserCan( LEARNDASH_ADMIN_CAPABILITY_CHECK )
			->autoParagraph()
			->asWarning();
	}
}
