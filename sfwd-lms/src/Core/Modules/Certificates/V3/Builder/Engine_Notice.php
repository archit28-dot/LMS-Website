<?php
/**
 * Notice on the edit screen of a certificate built in another engine than the drag and drop builder.
 *
 * @since 5.3.0
 *
 * @package LearnDash\Core
 */

namespace LearnDash\Core\Modules\Certificates\V3\Builder;

use LDLMS_Post_Types;
use LearnDash\Core\Models\Certificate;
use LearnDash\Core\Modules\Certificates\Engines\Engine;
use LearnDash\Core\Modules\Certificates\Engines\Resolver;
use LearnDash\Core\Modules\Certificates\V3\WordPress_Requirement;
use LearnDash\Core\Utilities\Cast;
use StellarWP\Learndash\StellarWP\SuperGlobals\SuperGlobals;
use WP_Screen;

/**
 * Tells the admin, on the edit screen of a v1 or v2 certificate, what only the drag and drop builder offers.
 *
 * The classic editor shows it as an admin notice and the block editor in its own notices area, because the block
 * editor does not reliably show the markup `admin_notices` prints. The notice can be dismissed for the page view
 * only, so nothing is stored.
 *
 * @since 5.3.0
 */
class Engine_Notice {
	/**
	 * ID of the notice in the block editor's notices store.
	 *
	 * @since 5.3.0
	 *
	 * @var string
	 */
	private const NOTICE_ID = 'learndash-certificate-engine-notice';

	/**
	 * Script handle the block editor notice is added after.
	 *
	 * @since 5.3.0
	 *
	 * @var string
	 */
	private const BLOCK_EDITOR_SCRIPT_HANDLE = 'wp-edit-post';

	/**
	 * Certificate edit screens that host the certificate builder editor.
	 *
	 * @since 5.3.0
	 *
	 * @var Editor_Screen
	 */
	private Editor_Screen $editor_screen;

	/**
	 * Resolves which engine built a certificate.
	 *
	 * @since 5.3.0
	 *
	 * @var Resolver
	 */
	private Resolver $resolver;

	/**
	 * WordPress version the drag and drop builder needs.
	 *
	 * @since 5.3.0
	 *
	 * @var WordPress_Requirement
	 */
	private WordPress_Requirement $wordpress_requirement;

	/**
	 * Constructor.
	 *
	 * @since 5.3.0
	 *
	 * @param Editor_Screen         $editor_screen         Certificate edit screens that host the certificate builder editor.
	 * @param Resolver              $resolver              Resolves which engine built a certificate.
	 * @param WordPress_Requirement $wordpress_requirement WordPress version the drag and drop builder needs.
	 */
	public function __construct( Editor_Screen $editor_screen, Resolver $resolver, WordPress_Requirement $wordpress_requirement ) {
		$this->editor_screen         = $editor_screen;
		$this->resolver              = $resolver;
		$this->wordpress_requirement = $wordpress_requirement;
	}

	/**
	 * Prints the notice in the classic editor.
	 *
	 * @since 5.3.0
	 *
	 * @return void
	 */
	public function print_notice(): void {
		$screen = get_current_screen();

		if (
			! $screen instanceof WP_Screen
			|| $screen->is_block_editor()
			|| ! $this->should_show()
		) {
			return;
		}

		printf(
			'<div class="notice notice-info is-dismissible"><p>%s</p></div>',
			esc_html( $this->get_message() )
		);
	}

	/**
	 * Adds the notice to the block editor's notices.
	 *
	 * @since 5.3.0
	 *
	 * @return void
	 */
	public function add_block_editor_notice(): void {
		$screen = get_current_screen();

		if (
			! $screen instanceof WP_Screen
			|| ! $screen->is_block_editor()
			|| ! $this->should_show()
		) {
			return;
		}

		wp_add_inline_script(
			self::BLOCK_EDITOR_SCRIPT_HANDLE,
			sprintf(
				'wp.domReady( function() { wp.data.dispatch( "core/notices" ).createInfoNotice( %s, %s ); } );',
				wp_json_encode( $this->get_message() ),
				wp_json_encode(
					[
						'id'            => self::NOTICE_ID,
						'isDismissible' => true,
					]
				)
			)
		);
	}

	/**
	 * Returns the notice's message.
	 *
	 * @since 5.3.0
	 *
	 * @return string
	 */
	public function get_message(): string {
		return __( 'Certificate verification, checksums and QR codes are available only for certificates built in the drag and drop builder.', 'learndash' );
	}

	/**
	 * Returns whether the notice should show on the current screen: the edit screen of a v1 or v2 certificate.
	 *
	 * Below the WordPress version the drag and drop builder needs, the screen shows the WordPress version notice in
	 * its place, since the builder this notice points to cannot be used.
	 *
	 * @since 5.3.0
	 *
	 * @return bool
	 */
	public function should_show(): bool {
		$screen = get_current_screen();

		if (
			! $this->wordpress_requirement->is_met()
			|| ! $screen instanceof WP_Screen
			|| $screen->base !== 'post'
			|| $screen->post_type !== learndash_get_post_type_slug( LDLMS_Post_Types::CERTIFICATE )
			|| $this->editor_screen->is_editor_screen()
		) {
			return false;
		}

		if ( $screen->action === 'add' ) {
			return ! $this->resolver->resolve( null )->equals( Engine::V3() );
		}

		$certificate = Certificate::find(
			Cast::to_int( SuperGlobals::get_get_var( 'post', 0 ) )
		);

		return $certificate instanceof Certificate
			&& ! $this->resolver->resolve( $certificate )->equals( Engine::V3() );
	}
}
