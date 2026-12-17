<?php
/**
 * Marks the block-based certificate builder leaves on a certificate it owns.
 *
 * @since 5.3.0
 *
 * @package LearnDash\Core
 */

namespace LearnDash\Core\Modules\Certificates\V2;

use LearnDash\Core\Models\Certificate;
use LearnDash\Core\Utilities\Cast;

/**
 * Marks the block-based certificate builder leaves on a certificate it owns.
 *
 * The add-on marks a certificate it owns two ways: a post meta, and its block at the start of the certificate's
 * content. Both are written by `LearnDash_Certificate_Builder\Controller\Switcher`, which is legacy code under
 * `includes/`, so the strings are repeated here, once, rather than read from that class.
 *
 * @since 5.3.0
 */
class Block_Based_Marks {
	/**
	 * Post meta the block-based builder sets on a certificate switched to it.
	 *
	 * @since 5.3.0
	 *
	 * @var string
	 */
	private const META_KEY = 'ld_certificate_builder_on';

	/**
	 * Block the block-based builder writes at the start of a certificate it owns.
	 *
	 * @since 5.3.0
	 *
	 * @var string
	 */
	private const BLOCK_NAME = 'learndash/ld-certificate-builder';

	/**
	 * Font the block-based builder's switcher gives the block of a certificate it switches.
	 *
	 * @since 5.3.0
	 *
	 * @var string
	 */
	private const FONT = 'dejavusanscondensed';

	/**
	 * Returns whether a certificate carries either mark of the block-based builder.
	 *
	 * Either mark on its own is enough: a certificate switched before the meta existed carries only the block, and a
	 * certificate whose content was emptied carries only the meta.
	 *
	 * The block has to be the first one, not merely present. The block-based builder registers the certificate post
	 * type's block template as that one block with `template_lock` set to `all`, so nothing can precede it, and every
	 * decision it makes about a certificate reads the first block alone. A certificate whose builder block is not
	 * first is one it will not open or render, so it is not a block-based certificate.
	 *
	 * @since 5.3.0
	 *
	 * @param Certificate $certificate The certificate.
	 *
	 * @return bool
	 */
	public function is_marked( Certificate $certificate ): bool {
		$is_switched = Cast::to_int(
			get_post_meta( $certificate->get_id(), self::META_KEY, true )
		) === 1;

		if ( $is_switched ) {
			return true;
		}

		return $this->has_block( $certificate );
	}

	/**
	 * Returns whether a certificate's content opens with the block-based builder's block.
	 *
	 * The block-based builder renders a certificate from that first block, so a certificate that carries only the post
	 * meta has nothing for it to render.
	 *
	 * @since 5.3.3
	 *
	 * @param Certificate $certificate The certificate.
	 *
	 * @return bool
	 */
	public function has_block( Certificate $certificate ): bool {
		$blocks = parse_blocks( $certificate->get_post()->post_content );

		return isset( $blocks[0]['blockName'] )
			&& $blocks[0]['blockName'] === self::BLOCK_NAME;
	}

	/**
	 * Marks a certificate as built in the block-based builder, as the switcher does.
	 *
	 * @since 5.3.0
	 *
	 * @param int $post_id The certificate's post ID.
	 *
	 * @return void
	 */
	public function mark( int $post_id ): void {
		update_post_meta( $post_id, self::META_KEY, 1 );
	}

	/**
	 * Removes the post meta the block-based builder sets on a certificate switched to it.
	 *
	 * @since 5.3.0
	 *
	 * @param int $post_id The certificate's post ID.
	 *
	 * @return void
	 */
	public function remove_mark( int $post_id ): void {
		delete_post_meta( $post_id, self::META_KEY );
	}

	/**
	 * Returns the block editor template of a certificate built in the block-based builder.
	 *
	 * The builder's block, with the font the switcher gives it.
	 *
	 * @since 5.3.0
	 *
	 * @return array<int,array{string,array<string,string>}>
	 */
	public function block_template(): array {
		return [
			[
				self::BLOCK_NAME,
				[ 'font' => self::FONT ],
			],
		];
	}
}
