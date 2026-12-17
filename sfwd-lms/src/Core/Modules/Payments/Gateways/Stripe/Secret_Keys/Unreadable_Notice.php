<?php
/**
 * Stripe unreadable secret key notice.
 *
 * @since 5.3.3.1
 *
 * @package LearnDash\Core
 */

namespace LearnDash\Core\Modules\Payments\Gateways\Stripe\Secret_Keys;

use LearnDash\Core\Utilities\Location;
use StellarWP\Learndash\StellarWP\AdminNotices\AdminNotices;

/**
 * Tells admins on LearnDash admin pages to reconnect Stripe when a stored Stripe secret key cannot be decrypted.
 *
 * @since 5.3.3.1
 */
final class Unreadable_Notice {
	/**
	 * Admin notice ID.
	 *
	 * @since 5.3.3.1
	 *
	 * @var string
	 */
	private const NOTICE_ID = 'learndash_stripe_secret_key_unreadable';

	/**
	 * Secret key storage.
	 *
	 * @since 5.3.3.1
	 *
	 * @var Storage
	 */
	private Storage $storage;

	/**
	 * Constructor.
	 *
	 * @since 5.3.3.1
	 *
	 * @param Storage $storage Secret key storage.
	 */
	public function __construct( Storage $storage ) {
		$this->storage = $storage;
	}

	/**
	 * Registers the admin notice.
	 *
	 * @since 5.3.3.1
	 *
	 * @return void
	 */
	public function register_admin_notices(): void {
		$storage = $this->storage;

		AdminNotices::show(
			self::NOTICE_ID,
			function (): string {
				return $this->get_message();
			}
		)
			->when(
				static function () use ( $storage ): bool {
					return Location::is_learndash_admin_page()
						&& $storage->has_unreadable( get_option( Storage::$option ) );
				}
			)
			->ifUserCan( LEARNDASH_ADMIN_CAPABILITY_CHECK )
			->autoParagraph()
			->asError();
	}

	/**
	 * Returns the notice message.
	 *
	 * @since 5.3.3.1
	 *
	 * @return string
	 */
	private function get_message(): string {
		$unreadable = __( 'LearnDash cannot read the saved Stripe connection, so Stripe payments are paused. This happens when the security keys in wp-config.php change after Stripe was connected.', 'learndash' );

		$reconnect = sprintf(
			// translators: %1$s: Opening link tag to the Stripe payment settings. %2$s: Closing link tag.
			__( 'To take payments again, open the %1$sStripe payment settings%2$s, disconnect Stripe, and connect it again.', 'learndash' ),
			'<a href="' . esc_url( admin_url( 'admin.php?page=learndash_lms_payments&section-payment=settings_stripe_connection' ) ) . '">',
			'</a>'
		);

		return esc_html( $unreadable ) . "\n\n" . wp_kses_post( $reconnect );
	}
}
