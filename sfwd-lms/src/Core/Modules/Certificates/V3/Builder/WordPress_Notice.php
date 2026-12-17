<?php
/**
 * Notice on the Certificates screens of a site below the WordPress version the v3 certificate builder needs.
 *
 * @since 5.3.0
 *
 * @package LearnDash\Core
 */

namespace LearnDash\Core\Modules\Certificates\V3\Builder;

use LDLMS_Post_Types;
use LearnDash\Core\Modules\Certificates\V3\WordPress_Requirement;
use WP_Screen;

/**
 * Tells the admin, on the Certificates list and every certificate edit screen, that the v3 certificate builder needs a
 * newer WordPress version.
 *
 * The Certificates list and the classic editor show it as an admin notice and the block editor in its own notices
 * area, because the block editor does not reliably show the markup `admin_notices` prints. It cannot be dismissed, as
 * the builder stays unavailable until WordPress is updated.
 *
 * @since 5.3.0
 */
class WordPress_Notice {
	/**
	 * ID of the notice in the block editor's notices store.
	 *
	 * @since 5.3.0
	 *
	 * @var string
	 */
	private const NOTICE_ID = 'learndash-certificate-wordpress-notice';

	/**
	 * Script handle the block editor notice is added after.
	 *
	 * @since 5.3.0
	 *
	 * @var string
	 */
	private const BLOCK_EDITOR_SCRIPT_HANDLE = 'wp-edit-post';

	/**
	 * Screen bases the notice shows on: the Certificates list and the certificate edit screens.
	 *
	 * @since 5.3.0
	 *
	 * @var string[]
	 */
	private const SCREEN_BASES = [ 'edit', 'post' ];

	/**
	 * WordPress version the v3 certificate builder needs.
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
	 * @param WordPress_Requirement $wordpress_requirement WordPress version the v3 certificate builder needs.
	 */
	public function __construct( WordPress_Requirement $wordpress_requirement ) {
		$this->wordpress_requirement = $wordpress_requirement;
	}

	/**
	 * Prints the notice on the Certificates list and in the classic editor.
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

		$link = '';

		if ( current_user_can( 'update_core' ) ) {
			$link = sprintf(
				' <a href="%s">%s</a>',
				esc_url( $this->get_update_url() ),
				esc_html( $this->get_update_label() )
			);
		}

		printf(
			'<div class="notice notice-warning"><p>%s%s</p></div>',
			esc_html( $this->get_message() ),
			$link // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped when built above.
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

		$options = [
			'id'            => self::NOTICE_ID,
			'isDismissible' => false,
		];

		if ( current_user_can( 'update_core' ) ) {
			$options['actions'] = [
				[
					'label' => $this->get_update_label(),
					'url'   => $this->get_update_url(),
				],
			];
		}

		wp_add_inline_script(
			self::BLOCK_EDITOR_SCRIPT_HANDLE,
			sprintf(
				'wp.domReady( function() { wp.data.dispatch( "core/notices" ).createWarningNotice( %s, %s ); } );',
				wp_json_encode( $this->get_message() ),
				wp_json_encode( $options )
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
		return sprintf(
			// translators: %s: WordPress version.
			__( 'The new Certificate Builder requires WordPress %s or higher.', 'learndash' ),
			$this->wordpress_requirement->get_minimum_version()
		);
	}

	/**
	 * Returns whether the notice should show on the current screen: the Certificates list or a certificate edit
	 * screen, on a site below the WordPress version the v3 certificate builder needs.
	 *
	 * @since 5.3.0
	 *
	 * @return bool
	 */
	public function should_show(): bool {
		if ( $this->wordpress_requirement->is_met() ) {
			return false;
		}

		$screen = get_current_screen();

		return $screen instanceof WP_Screen
			&& in_array( $screen->base, self::SCREEN_BASES, true )
			&& $screen->post_type === learndash_get_post_type_slug( LDLMS_Post_Types::CERTIFICATE );
	}

	/**
	 * Returns the URL of the WordPress Updates page.
	 *
	 * On Multisite the page is in the network admin, the only place a user who can update WordPress updates it.
	 *
	 * @since 5.3.0
	 *
	 * @return string
	 */
	private function get_update_url(): string {
		return network_admin_url( 'update-core.php' );
	}

	/**
	 * Returns the label of the link to the WordPress Updates page.
	 *
	 * @since 5.3.0
	 *
	 * @return string
	 */
	private function get_update_label(): string {
		return __( 'Update WordPress', 'learndash' );
	}
}
