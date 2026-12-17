<?php
/**
 * Resolves which engine built a certificate.
 *
 * @since 5.3.0
 *
 * @package LearnDash\Core
 */

namespace LearnDash\Core\Modules\Certificates\Engines;

use LearnDash\Core\Models\Certificate;
use LearnDash\Core\Modules\Certificates\V2\Block_Based_Marks;
use LearnDash\Core\Modules\Certificates\V3\WordPress_Requirement;

/**
 * Resolves which engine built a certificate.
 *
 * @since 5.3.0
 */
class Resolver {
	/**
	 * Constant a site sets in `wp-config.php` to pick the engine of a new certificate.
	 *
	 * @since 5.3.0
	 *
	 * @var string
	 */
	private const DEFAULT_ENGINE_CONSTANT = 'LEARNDASH_CERTIFICATE_DEFAULT_ENGINE';

	/**
	 * Marks the block-based builder leaves on a certificate it owns.
	 *
	 * @since 5.3.0
	 *
	 * @var Block_Based_Marks
	 */
	private Block_Based_Marks $block_based_marks;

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
	 * @param Block_Based_Marks     $block_based_marks     Marks the block-based builder leaves on a certificate it owns.
	 * @param WordPress_Requirement $wordpress_requirement WordPress version the drag and drop builder needs.
	 */
	public function __construct( Block_Based_Marks $block_based_marks, WordPress_Requirement $wordpress_requirement ) {
		$this->block_based_marks     = $block_based_marks;
		$this->wordpress_requirement = $wordpress_requirement;
	}

	/**
	 * Returns the engine a certificate was built in.
	 *
	 * A certificate that does not exist yet is built in the site's default engine. An existing certificate is built in
	 * the block-based builder when it carries a mark that builder leaves on a certificate it owns, and otherwise in the
	 * drag and drop builder when a certificate template was saved to it. One that is neither and has no content and no
	 * featured image holds no design yet, so it is built in the site's default engine too. Any other is a shortcode
	 * certificate.
	 *
	 * @since 5.3.0
	 *
	 * @param Certificate|null $certificate The certificate, or null for a certificate that does not exist yet.
	 *
	 * @return Engine
	 */
	public function resolve( ?Certificate $certificate ): Engine {
		if ( ! $certificate instanceof Certificate ) {
			return $this->default_engine();
		}

		// Checked first: the block-based builder's switch button keeps a saved template's mark, and a new block-based
		// draft is marked while it is still empty.
		if ( $this->block_based_marks->is_marked( $certificate ) ) {
			return Engine::V2();
		}

		if ( $certificate->has_template() ) {
			return Engine::V3();
		}

		if ( $this->is_empty( $certificate ) ) {
			return $this->default_engine();
		}

		return Engine::V1();
	}

	/**
	 * Returns whether a certificate has no content and no featured image.
	 *
	 * The content is checked as the template repository checks it before writing, so the drag and drop builder can save
	 * any empty certificate it opens. A featured image is a shortcode certificate's background, so a certificate with one
	 * is not empty.
	 *
	 * @since 5.3.0
	 *
	 * @param Certificate $certificate The certificate.
	 *
	 * @return bool
	 */
	private function is_empty( Certificate $certificate ): bool {
		return trim( $certificate->get_post()->post_content ) === ''
			&& ! has_post_thumbnail( $certificate->get_id() );
	}

	/**
	 * Returns the engine a new certificate is built in.
	 *
	 * The drag and drop builder, unless the `LEARNDASH_CERTIFICATE_DEFAULT_ENGINE` constant or the
	 * `learndash_certificate_default_engine` filter picks another engine. The filter wins when both are present. A
	 * value that is not an engine is ignored, leaving the engine picked without it.
	 *
	 * Below the WordPress version the drag and drop builder needs, the block-based builder is the default instead,
	 * and the drag and drop builder from either source is ignored the same way.
	 *
	 * @since 5.3.0
	 *
	 * @return Engine
	 */
	private function default_engine(): Engine {
		$engine = $this->wordpress_requirement->is_met()
			? Engine::V3()->getValue()
			: Engine::V2()->getValue();

		if ( defined( self::DEFAULT_ENGINE_CONSTANT ) ) {
			$constant = constant( self::DEFAULT_ENGINE_CONSTANT );

			if ( $this->is_selectable( $constant ) ) {
				$engine = $constant;
			}
		}

		/**
		 * Filters the engine a new certificate is built in.
		 *
		 * An existing certificate with no content and no featured image holds no design yet, so it is built in this
		 * engine too.
		 *
		 * Accepts `v1` for the shortcode certificates, `v2` for the block-based Certificate Builder and `v3` for the
		 * drag and drop builder. Any other value is ignored. Below the WordPress version the drag and drop builder needs,
		 * `v3` is ignored too. The filter runs several times while a certificate edit screen loads, so a callback must
		 * return the same value throughout a request.
		 *
		 * @since 5.3.0
		 *
		 * @param string|mixed $engine The engine a new certificate is built in: the `LEARNDASH_CERTIFICATE_DEFAULT_ENGINE`
		 *                             constant's engine when it is set to one, and `v3` otherwise. Below the WordPress
		 *                             version the drag and drop builder needs, it is `v2` in place of `v3`. An earlier
		 *                             callback may have changed it to any value.
		 *
		 * @return string|mixed The engine a new certificate is built in. A value that is not an engine is ignored.
		 */
		$filtered = apply_filters( 'learndash_certificate_default_engine', $engine );

		if ( $this->is_selectable( $filtered ) ) {
			$engine = $filtered;
		}

		return Engine::from( $engine );
	}

	/**
	 * Returns whether a value from the constant or the filter can be the default engine.
	 *
	 * The drag and drop builder can be the default only on the WordPress version it needs.
	 *
	 * @since 5.3.0
	 *
	 * @param mixed $value The value the constant or the filter gave.
	 *
	 * @return bool
	 */
	private function is_selectable( $value ): bool {
		if ( ! Engine::isValid( $value ) ) {
			return false;
		}

		return ! Engine::from( $value )->equals( Engine::V3() )
			|| $this->wordpress_requirement->is_met();
	}
}
