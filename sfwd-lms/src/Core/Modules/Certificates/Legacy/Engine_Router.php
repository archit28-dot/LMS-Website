<?php
/**
 * Sends a certificate reaching the legacy renderer function to the renderer of its engine.
 *
 * @since 5.3.3
 *
 * @package LearnDash\Core
 */

namespace LearnDash\Core\Modules\Certificates\Legacy;

use LearnDash\Core\Models\Certificate;
use LearnDash\Core\Modules\Certificates\Engines\Engine;
use LearnDash\Core\Modules\Certificates\Engines\Resolver;
use LearnDash\Core\Modules\Certificates\V2\Block_Based_Marks;
use LearnDash\Core\Modules\Certificates\V2\Sub_Plugin;
use LearnDash\Core\Modules\Certificates\V3\Pdf\Download;
use LearnDash\Core\Utilities\Cast;
use LearnDash_Certificate_Builder\Component\PDF;

/**
 * Sends a certificate reaching the legacy renderer function to the renderer of its engine.
 *
 * Third-party certificate plugins call `learndash_certificate_post_shortcode()` directly when nothing listens on
 * `learndash_tcpdf_init`. A drag and drop certificate is served from the learner's credential, and a block-based
 * certificate that opens with the builder block is rendered by the Certificate Builder. Every other certificate is left
 * to the legacy renderer.
 *
 * Nothing here fires an action or calls `Pdf_Generator`, so a call cannot come back to the legacy renderer function.
 *
 * @since 5.3.3
 */
final class Engine_Router {
	/**
	 * Engine resolver.
	 *
	 * @since 5.3.3
	 *
	 * @var Resolver
	 */
	private Resolver $resolver;

	/**
	 * Marks the block-based builder leaves on a certificate.
	 *
	 * @since 5.3.3
	 *
	 * @var Block_Based_Marks
	 */
	private Block_Based_Marks $block_based_marks;

	/**
	 * The bundled Certificate Builder add-on.
	 *
	 * @since 5.3.3
	 *
	 * @var Sub_Plugin
	 */
	private Sub_Plugin $certificate_builder;

	/**
	 * Drag and drop certificate download.
	 *
	 * @since 5.3.3
	 *
	 * @var Download
	 */
	private Download $download;

	/**
	 * Constructor.
	 *
	 * @since 5.3.3
	 *
	 * @param Resolver          $resolver            Engine resolver.
	 * @param Block_Based_Marks $block_based_marks   Marks the block-based builder leaves on a certificate.
	 * @param Sub_Plugin        $certificate_builder The bundled Certificate Builder add-on.
	 * @param Download          $download            Drag and drop certificate download.
	 */
	public function __construct(
		Resolver $resolver,
		Block_Based_Marks $block_based_marks,
		Sub_Plugin $certificate_builder,
		Download $download
	) {
		$this->resolver            = $resolver;
		$this->block_based_marks   = $block_based_marks;
		$this->certificate_builder = $certificate_builder;
		$this->download            = $download;
	}

	/**
	 * Renders a certificate with the renderer of its engine, unless that renderer is the legacy one.
	 *
	 * A drag and drop certificate is served from the learner's credential, which ends the request. A block-based
	 * certificate that opens with the builder block is rendered by the Certificate Builder while either copy of it is
	 * loaded, as the learner, since the builder reads the current user for the file name and for its content.
	 *
	 * @since 5.3.3
	 *
	 * @param array<string, mixed> $cert_args {
	 *     Certificate arguments, already checked by the legacy renderer function.
	 *
	 *     @type int $cert_id Certificate post ID.
	 *     @type int $user_id User ID.
	 *     @type int $post_id Related Course, Quiz or Group post ID.
	 *     @type int $attempt Optional. Quiz attempt's time, which identifies the credential of a quiz. Default 0.
	 * }
	 *
	 * @return bool Whether the certificate was rendered. False when the legacy renderer should render it.
	 */
	public function render( array $cert_args ): bool {
		$certificate = Certificate::find( Cast::to_int( $cert_args['cert_id'] ?? 0 ) );

		if ( ! $certificate ) {
			return false;
		}

		$engine = $this->resolver->resolve( $certificate );

		if ( $engine->equals( Engine::V3() ) ) {
			$this->download->serve(
				[
					'cert_id' => $certificate->get_id(),
					'user_id' => Cast::to_int( $cert_args['user_id'] ?? 0 ),
					'post_id' => Cast::to_int( $cert_args['post_id'] ?? 0 ),
					'attempt' => Cast::to_int( $cert_args['attempt'] ?? 0 ),
				]
			);

			return true;
		}

		if (
			! $engine->equals( Engine::V2() )
			|| ! $this->block_based_marks->has_block( $certificate )
			|| ! $this->certificate_builder->is_loaded()
		) {
			return false;
		}

		$this->render_with_certificate_builder(
			$certificate,
			Cast::to_int( $cert_args['user_id'] ?? 0 ),
			Cast::to_int( $cert_args['post_id'] ?? 0 )
		);

		return true;
	}

	/**
	 * Renders a block-based certificate with the Certificate Builder as the learner, then restores the current user.
	 *
	 * @since 5.3.3
	 *
	 * @param Certificate $certificate The certificate.
	 * @param int         $user_id     The learner.
	 * @param int         $post_id     Course, quiz or group the certificate is awarded for.
	 *
	 * @return void
	 */
	private function render_with_certificate_builder( Certificate $certificate, int $user_id, int $post_id ): void {
		$viewer_id = get_current_user_id();

		if ( $viewer_id !== $user_id ) {
			wp_set_current_user( $user_id );
		}

		try {
			( new PDF() )->serve(
				parse_blocks( $certificate->get_post()->post_content ),
				$certificate->get_id(),
				$post_id
			);
		} finally {
			if ( $viewer_id !== $user_id ) {
				wp_set_current_user( $viewer_id );
			}
		}
	}
}
