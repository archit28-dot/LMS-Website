<?php
/**
 * Certificate PDF generation.
 *
 * @since 5.3.0
 *
 * @package LearnDash\Core
 */

namespace LearnDash\Core\Modules\Certificates\Legacy;

use LearnDash\Core\App;
use LearnDash\Core\Models\Certificate;
use LearnDash\Core\Modules\Certificates\Engines\Engine;
use LearnDash\Core\Modules\Certificates\Engines\Resolver;
use LearnDash\Core\Modules\Certificates\V3\Pdf\Download;
use LearnDash\Core\Utilities\Cast;

/**
 * Generates the PDF for a certificate the user is allowed to view.
 *
 * A certificate built in the drag and drop builder is sent from the learner's credential. Any other is rendered here.
 *
 * @since 5.3.0
 */
final class Pdf_Generator {
	/**
	 * Generates the certificate PDF.
	 *
	 * Sends the credential of a certificate built in the drag and drop builder. For any other certificate it uses the default
	 * renderer unless a callback is hooked to `learndash_certificate_generate`.
	 *
	 * @since 5.3.0
	 *
	 * @param array<string, int> $cert_args {
	 *     Certificate arguments.
	 *
	 *     @type int $cert_id Certificate post ID.
	 *     @type int $user_id User ID.
	 *     @type int $post_id Related Course, Quiz or Group post ID.
	 *     @type int $attempt Optional. Quiz attempt's time, which identifies the credential of a quiz. Default 0.
	 * }
	 *
	 * @return void
	 */
	public static function generate( array $cert_args ): void {
		$certificate = Certificate::find( Cast::to_int( $cert_args['cert_id'] ?? 0 ) );

		if (
			$certificate
			&& App::get( Resolver::class )->resolve( $certificate )->equals( Engine::V3() )
		) {
			App::get( Download::class )->serve( $cert_args );

			return;
		}

		if (
			! has_action( 'learndash_certificate_generate' )
			&& ! has_action( 'learndash_tcpdf_init' )
		) {
			require_once LEARNDASH_LMS_PLUGIN_DIR . 'includes/ld-convert-post-pdf.php';
			learndash_certificate_post_shortcode( $cert_args );

			return;
		}

		/**
		 * Fires to generate the certificate PDF.
		 *
		 * Hooking this action replaces the default certificate rendering.
		 *
		 * Fires only for shortcode (v1) and block-based (v2) certificates.
		 *
		 * @since 5.3.0
		 *
		 * @param array<string, int> $cert_args {
		 *     Certificate arguments.
		 *
		 *     @type int $cert_id Certificate post ID.
		 *     @type int $user_id User ID.
		 *     @type int $post_id Related Course, Quiz or Group post ID.
		 * }
		 */
		do_action( 'learndash_certificate_generate', $cert_args );

		/**
		 * Fires on tcpdf initialization.
		 *
		 * Fires only for shortcode (v1) and block-based (v2) certificates.
		 *
		 * @since 3.2.0
		 * @deprecated 5.3.0 Use the {@see 'learndash_certificate_generate'} action instead.
		 *
		 * @param array $args {
		 *     @type int $cert_id      Certificate Post ID.
		 *     @type int $cert_user_id User ID.
		 *     @type int $post_id      Related Course, Quiz post ID.
		 * } Args.
		 */
		do_action_deprecated(
			'learndash_tcpdf_init',
			[ $cert_args ],
			'5.3.0',
			'learndash_certificate_generate',
			esc_html__( 'Certificates are no longer rendered with TCPDF.', 'learndash' )
		);
	}
}
