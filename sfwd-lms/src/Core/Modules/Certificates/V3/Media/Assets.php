<?php
/**
 * Media Library assets for v3 certificates.
 *
 * @since 5.3.0
 *
 * @package LearnDash\Core
 */

namespace LearnDash\Core\Modules\Certificates\V3\Media;

use LearnDash\Core\Models\Certificate;
use LearnDash\Core\Modules\Certificates\V3\Builder\Editor_Screen;
use StellarWP\Learndash\StellarWP\Assets\Asset;
use WP_Screen;

/**
 * Registers the script that warns before the Media Library, or the media modal another screen opens, trashes or deletes
 * an image a certificate uses.
 *
 * @since 5.3.0
 */
final class Assets {
	/**
	 * Handle of the script.
	 *
	 * @since 5.3.0
	 *
	 * @var string
	 */
	private const HANDLE = 'learndash-certificates-v3-media-delete-warning';

	/**
	 * Certificate builder editor screen.
	 *
	 * @since 5.3.0
	 *
	 * @var Editor_Screen
	 */
	private Editor_Screen $editor_screen;

	/**
	 * Constructor.
	 *
	 * @since 5.3.0
	 *
	 * @param Editor_Screen $editor_screen Certificate builder editor screen.
	 */
	public function __construct( Editor_Screen $editor_screen ) {
		$this->editor_screen = $editor_screen;
	}

	/**
	 * Registers the script, enqueued in wp-admin on the Media Library and wherever the media modal is loaded.
	 *
	 * The Media Library's list view does not load the media modal, so the Media Library is enqueued on its own.
	 *
	 * @since 5.3.0
	 *
	 * @return void
	 */
	public function register_assets(): void {
		$script = Asset::add( self::HANDLE, 'delete-warning.js' );

		if ( ! $script instanceof Asset ) {
			return;
		}

		$script
			->set_path( 'src/assets/dist/js/admin/certificates/v3/media', false )
			->use_asset_file()
			->set_translations( 'learndash', 'languages' )
			->add_localize_script(
				'learndashCertificatesV3MediaDeleteWarning',
				function (): array {
					// The certificate open in the builder is left out of the warning. 0 on any other screen.
					$certificate = $this->editor_screen->is_editor_screen() ? $this->editor_screen->get_certificate() : null;

					return [
						'editingCertificateId' => $certificate instanceof Certificate ? $certificate->get_id() : 0,
					];
				}
			)
			->set_condition( [ $this, 'should_enqueue' ] )
			->enqueue_on( 'admin_enqueue_scripts' )
			->enqueue_on( 'wp_enqueue_media' )
			->register();
	}

	/**
	 * Returns whether the script is enqueued for the action running now: in wp-admin wherever the media modal is loaded,
	 * and on the Media Library.
	 *
	 * @since 5.3.0
	 *
	 * @return bool
	 */
	public function should_enqueue(): bool {
		if ( ! is_admin() ) {
			return false;
		}

		if ( doing_action( 'wp_enqueue_media' ) ) {
			return true;
		}

		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;

		return $screen instanceof WP_Screen && 'upload' === $screen->id;
	}
}
