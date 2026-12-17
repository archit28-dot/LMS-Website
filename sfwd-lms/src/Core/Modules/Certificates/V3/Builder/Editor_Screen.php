<?php
/**
 * Certificate edit screens that host the certificate builder editor.
 *
 * @since 5.3.0
 *
 * @package LearnDash\Core
 */

namespace LearnDash\Core\Modules\Certificates\V3\Builder;

use InvalidArgumentException;
use LDLMS_Post_Types;
use LearnDash\Core\Models\Certificate;
use LearnDash\Core\Modules\Certificates\Engines\Engine;
use LearnDash\Core\Modules\Certificates\Engines\Resolver;
use LearnDash\Core\Modules\Certificates\V3\Template\DTO\Document;
use LearnDash\Core\Modules\Certificates\V3\Template\Storage\Template_Exception;
use LearnDash\Core\Modules\Certificates\V3\WordPress_Requirement;
use LearnDash\Core\Utilities\Cast;
use StellarWP\Learndash\StellarWP\SuperGlobals\SuperGlobals;
use WP_Post;
use WP_Screen;

/**
 * Certificate edit screens that host the certificate builder editor.
 *
 * The editor replaces the post editor on `post.php?post=<id>&action=edit` and
 * `post-new.php?post_type=sfwd-certificates` for the certificates the
 * `learndash_certificate_builder_v3_enabled` filter enables.
 *
 * @since 5.3.0
 */
final class Editor_Screen {
	/**
	 * ID of the element the editor mounts into.
	 *
	 * @since 5.3.0
	 *
	 * @var string
	 */
	private const ROOT_ID = 'learndash-certificates-v3-root';

	/**
	 * Body class added on the editor screen.
	 *
	 * @since 5.3.0
	 *
	 * @var string
	 */
	private const BODY_CLASS = 'learndash-certificates-v3-editor-page';

	/**
	 * Preference scope of the post editor's full-screen setting.
	 *
	 * @since 5.3.0
	 *
	 * @var string
	 */
	private const FULLSCREEN_PREFERENCE_SCOPE = 'core/edit-post';

	/**
	 * Preference name of the post editor's full-screen setting.
	 *
	 * @since 5.3.0
	 *
	 * @var string
	 */
	private const FULLSCREEN_PREFERENCE_NAME = 'fullscreenMode';

	/**
	 * Certificate the editor was rendered for.
	 *
	 * Null until the editor renders.
	 *
	 * TODO: Hold the certificate template rather than the certificate, once a certificate template model exists.
	 * The editor edits the design of a certificate, which the template owns, and the certificate is to become the
	 * credential issued to a learner from that template. Everywhere this class takes or returns the certificate
	 * model moves with it.
	 *
	 * @since 5.3.0
	 *
	 * @var Certificate|null
	 */
	private ?Certificate $certificate = null;

	/**
	 * Resolves which engine built a certificate.
	 *
	 * @since 5.3.0
	 *
	 * @var Resolver
	 */
	private Resolver $resolver;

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
	 * @param Resolver              $resolver              Resolves which engine built a certificate.
	 * @param WordPress_Requirement $wordpress_requirement WordPress version the v3 certificate builder needs.
	 */
	public function __construct( Resolver $resolver, WordPress_Requirement $wordpress_requirement ) {
		$this->resolver              = $resolver;
		$this->wordpress_requirement = $wordpress_requirement;
	}

	/**
	 * Replaces the post editor with the certificate builder editor for an enabled certificate.
	 *
	 * WordPress runs the `replace_editor` filter twice on `post.php`: once while it sets up the screen, before the
	 * `current_screen` action, and once to load the editor. The editor renders only on the call after `current_screen`,
	 * and only once per request.
	 *
	 * @since 5.3.0
	 *
	 * @param bool|mixed $replace Whether to replace the editor.
	 * @param mixed      $post    The post being edited.
	 *
	 * @return bool|mixed
	 */
	public function replace_editor( $replace, $post ) {
		if (
			! $post instanceof WP_Post
			|| $post->post_type !== learndash_get_post_type_slug( LDLMS_Post_Types::CERTIFICATE )
		) {
			return $replace;
		}

		try {
			$certificate = Certificate::create_from_post( $post );
		} catch ( InvalidArgumentException $exception ) {
			return $replace;
		}

		$is_new = ( $GLOBALS['pagenow'] ?? '' ) === 'post-new.php';

		if ( ! $this->is_enabled_for( $is_new ? null : $certificate ) ) {
			return $replace;
		}

		/**
		 * TODO: Store and guard on the certificate template once a certificate template model exists. The template
		 * is what the editor needs, and a new certificate has none until one is created for the draft, so this
		 * decides whether to create it here or to render without one and let the editor create it on the first
		 * save. Whichever it is, the guard that renders once per request keys on the template instead.
		 */
		if (
			did_action( 'current_screen' ) > 0
			&& ! $this->certificate instanceof Certificate
		) {
			$this->certificate = $certificate;

			/*
			 * The media library the background image control opens. `MediaUpload` calls `wp.media()`, which the
			 * block editor gets from `wp_enqueue_editor()`, so a replaced editor has to enqueue it itself the way
			 * it has to load the admin header.
			 *
			 * Before the header, which is what fires `admin_enqueue_scripts` and then prints the scripts, so the
			 * media scripts are in the queue by the time anything is printed.
			 */
			wp_enqueue_media();

			$this->load_admin_header();

			printf(
				'<div id="%s"></div>',
				esc_attr( self::ROOT_ID )
			);
		}

		return true;
	}

	/**
	 * Returns whether a certificate opens in the v3 certificate builder editor.
	 *
	 * Below the WordPress version the v3 certificate builder needs, no certificate opens in it, whatever the
	 * `learndash_certificate_builder_v3_enabled` filter returns.
	 *
	 * @since 5.3.0
	 *
	 * @param Certificate|null $certificate The certificate being edited, or null for a new certificate.
	 *
	 * @return bool
	 */
	public function is_enabled_for( ?Certificate $certificate ): bool {
		$enabled = $this->resolver->resolve( $certificate )->equals( Engine::V3() );

		/**
		 * Filters whether a certificate opens in the v3 certificate builder.
		 *
		 * The filter runs several times while a certificate edit screen loads, so a callback must return the same
		 * value for the same certificate throughout a request. Below the WordPress version the v3 certificate builder
		 * needs, the certificate does not open in it whatever a callback returns.
		 *
		 * @since 5.3.0
		 *
		 * @param bool             $enabled     Whether the certificate opens in the v3 certificate builder.
		 * @param Certificate|null $certificate The certificate being edited, or null for a new certificate.
		 *
		 * @return bool Whether the certificate opens in the v3 certificate builder.
		 */
		$enabled = (bool) apply_filters(
			'learndash_certificate_builder_v3_enabled',
			$enabled,
			$certificate
		);

		return $enabled && $this->wordpress_requirement->is_met();
	}

	/**
	 * Returns the certificate the editor was rendered for.
	 *
	 * @since 5.3.0
	 *
	 * @return Certificate|null The certificate, or null before the editor renders.
	 */
	public function get_certificate(): ?Certificate {
		return $this->certificate;
	}

	/**
	 * Returns the template the certificate the editor was rendered for holds.
	 *
	 * @since 5.3.0
	 *
	 * @return Document|null The saved template, or null before the editor renders, when the certificate has none, or
	 *                       when it is stored at a schema version this version cannot read.
	 */
	public function get_template(): ?Document {
		if ( ! $this->certificate instanceof Certificate ) {
			return null;
		}

		try {
			return $this->certificate->get_template();
		} catch ( Template_Exception $e ) {
			// A template stored at a schema version this version cannot read opens on the default document.
			return null;
		}
	}

	/**
	 * Returns whether the current admin screen adds a new certificate.
	 *
	 * @since 5.3.0
	 *
	 * @return bool
	 */
	public function is_new_certificate(): bool {
		$screen = get_current_screen();

		return $screen instanceof WP_Screen
			&& 'add' === $screen->action;
	}

	/**
	 * Marks the Certificates item as the current submenu item on the editor screen.
	 *
	 * @since 5.3.0
	 *
	 * @param string|null $submenu_file The submenu item slug.
	 *
	 * @return string|null
	 */
	public function filter_submenu_file( $submenu_file ) {
		if ( ! $this->is_editor_screen() ) {
			return $submenu_file;
		}

		return add_query_arg(
			[
				'post_type' => learndash_get_post_type_slug( LDLMS_Post_Types::CERTIFICATE ),
			],
			'edit.php'
		);
	}

	/**
	 * Hides the telemetry opt-in modal on the editor screen.
	 *
	 * The modal prints while the screen is set up, before the page markup, and would cover the editor.
	 *
	 * @since 5.3.0
	 *
	 * @param bool|mixed $should_show Whether to show the telemetry modal.
	 *
	 * @return bool|mixed
	 */
	public function filter_show_telemetry_modal( $should_show ) {
		if ( ! $this->is_editor_screen() ) {
			return $should_show;
		}

		return false;
	}

	/**
	 * Removes the LearnDash admin pointers from the editor screen.
	 *
	 * The setup pointer points at the LearnDash menu and would cover the editor. In full-screen mode the menu is hidden.
	 *
	 * @since 5.3.0
	 *
	 * @param array<mixed>|mixed $pointers Pointers for the current screen.
	 *
	 * @return array<mixed>|mixed
	 */
	public function filter_screen_pointers( $pointers ) {
		if ( ! $this->is_editor_screen() ) {
			return $pointers;
		}

		return [];
	}

	/**
	 * Uses LearnDash's modern header on the editor screen.
	 *
	 * Certificates that open in their previous editor keep the header variant they had.
	 *
	 * @since 5.3.0
	 *
	 * @param string|mixed $variant The header variant.
	 *
	 * @return string|mixed
	 */
	public function filter_header_variant( $variant ) {
		if ( ! $this->is_editor_screen() ) {
			return $variant;
		}

		return 'modern';
	}

	/**
	 * Adds the editor's body class on the editor screen, and the full-screen body class when the post editor's
	 * full-screen setting is on.
	 *
	 * The editor's script keeps the full-screen class in step with the setting after load. Adding it here as well
	 * makes the page load in the right layout.
	 *
	 * @since 5.3.0
	 *
	 * @param string|mixed $classes Space-separated body classes.
	 *
	 * @return string|mixed
	 */
	public function filter_admin_body_class( $classes ) {
		if (
			! is_string( $classes )
			|| ! $this->is_editor_screen()
		) {
			return $classes;
		}

		$classes .= ' ' . self::BODY_CLASS;

		if ( $this->is_fullscreen_mode_on() ) {
			$classes .= ' is-fullscreen-mode';
		}

		return $classes;
	}

	/**
	 * Returns whether the current admin screen shows the certificate builder editor.
	 *
	 * @since 5.3.0
	 *
	 * @return bool
	 */
	public function is_editor_screen(): bool {
		$screen = get_current_screen();

		if (
			! $screen instanceof WP_Screen
			|| $screen->base !== 'post'
			|| $screen->post_type !== learndash_get_post_type_slug( LDLMS_Post_Types::CERTIFICATE )
		) {
			return false;
		}

		if ( $screen->action === 'add' ) {
			return $this->is_enabled_for( null );
		}

		$certificate = Certificate::find(
			Cast::to_int( SuperGlobals::get_get_var( 'post', 0 ) )
		);

		return $certificate instanceof Certificate
			&& $this->is_enabled_for( $certificate );
	}

	/**
	 * Loads the WordPress admin header.
	 *
	 * The post edit screens load the admin header from the editor they include, so a replaced editor has to load it.
	 *
	 * @since 5.3.0
	 *
	 * @return void
	 */
	private function load_admin_header(): void {
		require_once ABSPATH . 'wp-admin/admin-header.php';
	}

	/**
	 * Returns whether the current user's post editor full-screen setting is on.
	 *
	 * The post editor treats a setting that was never saved as on, so an unset or unexpected value counts as on.
	 *
	 * @since 5.3.0
	 *
	 * @return bool
	 */
	private function is_fullscreen_mode_on(): bool {
		// The preferences are stored in site-prefixed user meta, which is what user options read.
		$preferences = get_user_option( 'persisted_preferences' );

		if (
			! is_array( $preferences )
			|| ! isset( $preferences[ self::FULLSCREEN_PREFERENCE_SCOPE ] )
			|| ! is_array( $preferences[ self::FULLSCREEN_PREFERENCE_SCOPE ] )
		) {
			return true;
		}

		return ( $preferences[ self::FULLSCREEN_PREFERENCE_SCOPE ][ self::FULLSCREEN_PREFERENCE_NAME ] ?? true ) !== false;
	}
}
