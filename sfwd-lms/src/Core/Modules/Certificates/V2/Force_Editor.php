<?php
/**
 * Forces the block-based certificate builder's editor on a new certificate.
 *
 * @since 5.3.0
 *
 * @package LearnDash\Core
 */

namespace LearnDash\Core\Modules\Certificates\V2;

use LDLMS_Post_Types;
use LearnDash\Core\Modules\Certificates\Engines\Engine;
use LearnDash\Core\Modules\Certificates\Engines\Resolver;
use WP_Block_Editor_Context;
use WP_Post;

/**
 * Forces the block-based certificate builder's editor on a new certificate while the site's default engine is v2.
 *
 * The block-based builder opens only a certificate whose content starts with its block, and a new certificate has
 * none, so without this a new certificate always opens in the classic editor and is switched to the builder by hand.
 *
 * @since 5.3.0
 */
class Force_Editor {
	/**
	 * Marks the block-based builder leaves on a certificate it owns.
	 *
	 * @since 5.3.0
	 *
	 * @var Block_Based_Marks
	 */
	private Block_Based_Marks $marks;

	/**
	 * Resolves which engine built a certificate.
	 *
	 * @since 5.3.0
	 *
	 * @var Resolver
	 */
	private Resolver $resolver;

	/**
	 * Constructor.
	 *
	 * @since 5.3.0
	 *
	 * @param Resolver          $resolver Resolves which engine built a certificate.
	 * @param Block_Based_Marks $marks    Marks the block-based builder leaves on a certificate it owns.
	 */
	public function __construct( Resolver $resolver, Block_Based_Marks $marks ) {
		$this->resolver = $resolver;
		$this->marks    = $marks;
	}

	/**
	 * Opens the block editor for a new certificate while the site's default engine is v2.
	 *
	 * `filter_block_editor_settings()` puts the block-based builder's block in place. WordPress asks this only when no
	 * `replace_editor` callback claimed the screen, so a callback that opens the v3 builder still wins.
	 *
	 * @since 5.3.0
	 *
	 * @param bool|mixed $use_block_editor Whether the post is edited in the block editor.
	 * @param mixed      $post             The post being edited.
	 *
	 * @return bool|mixed
	 */
	public function filter_use_block_editor( $use_block_editor, $post ) {
		if ( ! $this->is_new_block_based_certificate( $post ) ) {
			return $use_block_editor;
		}

		return true;
	}

	/**
	 * Starts a new certificate's block editor on the block-based builder's block while the site's default engine is v2.
	 *
	 * The add-on means to give the certificate post type this block as its template, but sets it before the post type
	 * is registered, so the post type has none. Without it a new certificate opens on an empty editor, with no builder
	 * block and so nowhere to add its background image. The block gets the font the switcher gives it, and no template
	 * lock, as a certificate switched to the builder has none either.
	 *
	 * @since 5.3.0
	 *
	 * @param array<string,mixed>|mixed $settings The block editor settings.
	 * @param mixed                     $context  The block editor context.
	 *
	 * @return array<string,mixed>|mixed
	 */
	public function filter_block_editor_settings( $settings, $context ) {
		if (
			! is_array( $settings )
			|| ! $context instanceof WP_Block_Editor_Context
			|| ! $this->is_new_block_based_certificate( $context->post )
		) {
			return $settings;
		}

		$settings['template'] = $this->marks->block_template();

		return $settings;
	}

	/**
	 * Marks a new certificate as built in the block-based builder while its block editor loads.
	 *
	 * Writes the same post meta the block-based builder's switcher writes, so the certificate resolves to v2 and the
	 * certificates list shows it as a builder certificate before its first save puts the block in its content. It is
	 * written here rather than when the draft is inserted, because the draft is inserted before `replace_editor`
	 * runs, and a callback may still send it to the v3 builder.
	 *
	 * @since 5.3.0
	 *
	 * @return void
	 */
	public function mark_as_block_based(): void {
		$post = get_post();

		if ( ! $this->is_new_block_based_certificate( $post ) ) {
			return;
		}

		$this->marks->mark( $post->ID );
	}

	/**
	 * Returns whether a post is a new certificate that is built in the block-based builder.
	 *
	 * Only the new certificate screen edits an auto-draft.
	 *
	 * @since 5.3.0
	 *
	 * @phpstan-assert-if-true WP_Post $post
	 *
	 * @param mixed $post The post.
	 *
	 * @return bool
	 */
	private function is_new_block_based_certificate( $post ): bool {
		return $post instanceof WP_Post
			&& $post->post_type === learndash_get_post_type_slug( LDLMS_Post_Types::CERTIFICATE )
			&& $post->post_status === 'auto-draft'
			&& $this->resolver->resolve( null )->equals( Engine::V2() );
	}
}
