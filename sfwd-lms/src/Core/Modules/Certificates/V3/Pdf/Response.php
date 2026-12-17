<?php
/**
 * PDF response.
 *
 * @since 5.3.0
 *
 * @package LearnDash\Core
 */

namespace LearnDash\Core\Modules\Certificates\V3\Pdf;

use LearnDash\Core\Modules\Certificates\V3\Credentials\DTO\Credential;

/**
 * Sends a PDF to the browser.
 *
 * It sends no `Cache-Control`, so the protections a caller already sent stay in place.
 *
 * @since 5.3.0
 */
final class Response {
	/**
	 * Sends a credential's PDF, shown inline under its file name.
	 *
	 * The caller ends the request.
	 *
	 * @since 5.3.0
	 *
	 * @param string     $pdf        PDF.
	 * @param Credential $credential Credential the PDF is printed for.
	 *
	 * @return void
	 */
	public function send( string $pdf, Credential $credential ): void {
		header( 'Content-Type: application/pdf' );
		header( 'Content-Disposition: inline; filename="' . $this->get_file_name( $credential ) . '.pdf"' );
		header( 'Content-Length: ' . strlen( $pdf ) );

		echo $pdf; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- The bytes of a PDF.
	}

	/**
	 * Returns the file name a credential's PDF is sent under, without its extension.
	 *
	 * @since 5.3.0
	 *
	 * @param Credential $credential Credential the PDF is printed for.
	 *
	 * @return string
	 */
	private function get_file_name( Credential $credential ): string {
		/**
		 * Filters the file name a v3 certificate's PDF is sent under, without its `.pdf` extension.
		 *
		 * It defaults to the credential's UUID, which keeps the learner's name off the public verification address that
		 * serves the same PDF. The name is made safe for a file name with `sanitize_file_name()`. A return that is not
		 * a string, or that is empty once made safe, keeps the UUID.
		 *
		 * @since 5.3.0
		 *
		 * @param string     $file_name  File name, without its extension. Default the credential's UUID.
		 * @param Credential $credential Credential the PDF is printed for.
		 *
		 * @return string File name, without its extension.
		 */
		$file_name = apply_filters( 'learndash_certificate_v3_pdf_filename', $credential->uuid, $credential );

		return $this->sanitize_or( $file_name, $credential->uuid );
	}

	/**
	 * Returns a filtered file name made safe for a file name, or the fallback when it is not a string or comes out empty.
	 *
	 * @since 5.3.0
	 *
	 * @param mixed  $file_name What the file name filter returned.
	 * @param string $fallback  File name to use instead.
	 *
	 * @return string
	 */
	private function sanitize_or( $file_name, string $fallback ): string {
		$sanitized = is_string( $file_name )
			? sanitize_file_name( $file_name )
			: '';

		return '' !== $sanitized
			? $sanitized
			: sanitize_file_name( $fallback );
	}
}
