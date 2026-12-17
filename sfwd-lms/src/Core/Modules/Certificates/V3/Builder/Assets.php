<?php
/**
 * Assets for the certificate builder editor.
 *
 * @since 5.3.0
 *
 * @package LearnDash\Core
 */

namespace LearnDash\Core\Modules\Certificates\V3\Builder;

use StellarWP\Learndash\StellarWP\Assets\Asset;

/**
 * Assets for the certificate builder editor.
 *
 * @since 5.3.0
 */
final class Assets {
	/**
	 * Asset group.
	 *
	 * @since 5.3.0
	 *
	 * @var string
	 */
	private const GROUP = 'learndash-certificates-v3-editor';

	/**
	 * Editor screen.
	 *
	 * @since 5.3.0
	 *
	 * @var Editor_Screen
	 */
	private Editor_Screen $editor_screen;

	/**
	 * Settings the editor opens with.
	 *
	 * @since 5.3.0
	 *
	 * @var Editor_Settings
	 */
	private Editor_Settings $editor_settings;

	/**
	 * Constructor.
	 *
	 * @since 5.3.0
	 *
	 * @param Editor_Screen   $editor_screen   Editor screen.
	 * @param Editor_Settings $editor_settings Settings the editor opens with.
	 */
	public function __construct( Editor_Screen $editor_screen, Editor_Settings $editor_settings ) {
		$this->editor_screen   = $editor_screen;
		$this->editor_settings = $editor_settings;
	}

	/**
	 * Registers the editor script and style, enqueued on the editor screen only.
	 *
	 * @since 5.3.0
	 *
	 * @return void
	 */
	public function register_assets(): void {
		$script = Asset::add( 'learndash-certificates-v3-editor', 'index.js' );
		$style  = Asset::add( 'learndash-certificates-v3-editor-style', 'editor.css' );

		if (
			! $script instanceof Asset
			|| ! $style instanceof Asset
		) {
			return;
		}

		$is_editor_screen = function (): bool {
			return $this->editor_screen->is_editor_screen();
		};

		$script
			->add_to_group( self::GROUP )
			->set_path( 'src/assets/dist/js/admin/certificates/v3/builder/editor', false )
			->use_asset_file()
			->add_localize_script( 'learndashCertificatesV3', [ $this->editor_settings, 'to_array' ] )
			->set_condition( $is_editor_screen )
			->enqueue_on( 'admin_enqueue_scripts' )
			->register();

		$style
			->add_style_data( 'rtl', true )
			->add_to_group( self::GROUP )
			->set_path( 'src/assets/dist/css/admin/certificates/v3/builder', false )
			->set_dependencies( 'wp-components' )
			->set_condition( $is_editor_screen )
			->enqueue_on( 'admin_enqueue_scripts' )
			->register();
	}
}
