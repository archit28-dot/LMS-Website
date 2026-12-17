<?php
/**
 * Fonts screen assets for v3 certificates.
 *
 * @since 5.3.0
 *
 * @package LearnDash\Core
 */

namespace LearnDash\Core\Modules\Certificates\V3\Fonts;

use StellarWP\Learndash\StellarWP\Assets\Asset;
use WP_Screen;

/**
 * Registers the script that asks for confirmation before the certificate Fonts screen removes a font that certificates
 * use.
 *
 * @since 5.3.0
 */
final class Remove_Warning_Assets {
	/**
	 * Handle of the script.
	 *
	 * @since 5.3.0
	 *
	 * @var string
	 */
	private const HANDLE = 'learndash-certificates-v3-font-remove-warning';

	/**
	 * End of the Fonts screen's ID. WP Core builds the ID from the parent menu's title, which a site can translate, and
	 * the page slug, which the v2 builder's `Fonts_Manager` sets.
	 *
	 * @since 5.3.0
	 *
	 * @var string
	 */
	private const SCREEN_ID_SUFFIX = '_page_learndash-lms-certificate-fonts-manager';

	/**
	 * Registers the script, enqueued in wp-admin on the Fonts screen.
	 *
	 * @since 5.3.0
	 *
	 * @return void
	 */
	public function register_assets(): void {
		$script = Asset::add( self::HANDLE, 'remove-warning.js' );

		if ( ! $script instanceof Asset ) {
			return;
		}

		$script
			->set_path( 'src/assets/dist/js/admin/certificates/v3/fonts', false )
			->use_asset_file()
			->set_translations( 'learndash', 'languages' )
			->set_condition( [ $this, 'should_enqueue' ] )
			->enqueue_on( 'admin_enqueue_scripts' )
			->register();
	}

	/**
	 * Returns whether the current screen is the certificate Fonts screen.
	 *
	 * @since 5.3.0
	 *
	 * @return bool
	 */
	public function should_enqueue(): bool {
		if ( ! is_admin() ) {
			return false;
		}

		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;

		return $screen instanceof WP_Screen && str_ends_with( $screen->id, self::SCREEN_ID_SUFFIX );
	}
}
