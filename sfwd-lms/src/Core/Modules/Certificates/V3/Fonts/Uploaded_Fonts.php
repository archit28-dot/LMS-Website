<?php
/**
 * The font families uploaded on the certificate Fonts screen.
 *
 * @since 5.3.0
 *
 * @package LearnDash\Core
 */

namespace LearnDash\Core\Modules\Certificates\V3\Fonts;

use LearnDash\Core\Modules\Certificates\V3\Fonts\DTO\Font_Family;
use LearnDash\Core\Utilities\Cast;
use LearnDash_Certificate_Builder\Controller\Fonts_Manager;

/**
 * The font families uploaded on the Fonts screen under LearnDash > Certificates.
 *
 * Reads the store the v2 certificate builder writes and never changes it. While the v2 builder is turned off, with its
 * `learndash_module_certificate_builder_disabled` filter or `LEARNDASH_MODULE_CERTIFICATE_BUILDER_DISABLED` constant,
 * no uploaded fonts are offered.
 *
 * @since 5.3.0
 */
final class Uploaded_Fonts {
	/**
	 * The key the v2 Fonts screen stores each face's URL under. These are mPDF's `fontdata` keys, which v2 passes to
	 * mPDF unchanged.
	 *
	 * @since 5.3.0
	 *
	 * @var array<string,string>
	 */
	private const STORED_FACES = [
		'regular'     => 'R',
		'bold'        => 'B',
		'italic'      => 'I',
		'bold_italic' => 'BI',
	];

	/**
	 * Directory the v2 Fonts screen keeps uploaded font files in, relative to the uploads directory and URL.
	 *
	 * The v2 builder builds the same path in `IO::get_user_font_path()` and `Fonts_Manager::correct_upload_path()`, and
	 * neither returns it to other code: the first is a protected trait method that also creates the directory, and the
	 * second is an upload filter callback.
	 *
	 * @since 5.3.0
	 *
	 * @var string
	 */
	private const USER_FONTS_DIRECTORY = '/learndash-certificate-builder/user_fonts/';

	/**
	 * Returns the uploaded families, with only the faces whose font file exists.
	 *
	 * Each face is found by its file name in the upload directory, because the stored URL goes stale when the site's domain
	 * or uploads URL changes. A family whose Regular file does not exist is left out.
	 *
	 * @since 5.3.0
	 *
	 * @return Font_Family[]
	 */
	public function get_families(): array {
		if ( ! class_exists( Fonts_Manager::class ) ) {
			return [];
		}

		$stored = get_option( Fonts_Manager::OPTION_NAME, [] );

		if ( ! is_array( $stored ) ) {
			return [];
		}

		$upload_dir = wp_upload_dir();
		$families   = [];

		foreach ( $stored as $key => $font ) {
			$key = Cast::to_string( $key );

			if (
				'' === $key
				|| ! is_array( $font )
			) {
				continue;
			}

			$faces = [];

			foreach ( self::STORED_FACES as $face => $stored_face ) {
				$file = $this->file_name( $font[ $stored_face ] ?? null );

				if (
					'' === $file
					|| ! is_file( $upload_dir['basedir'] . self::USER_FONTS_DIRECTORY . $file )
				) {
					continue;
				}

				$faces[ $face ] = [
					'path' => $upload_dir['basedir'] . self::USER_FONTS_DIRECTORY . $file,
					'url'  => $upload_dir['baseurl'] . self::USER_FONTS_DIRECTORY . rawurlencode( $file ),
				];
			}

			if ( ! isset( $faces['regular'] ) ) {
				continue;
			}

			$label = isset( $font['name'] ) && is_string( $font['name'] ) && '' !== $font['name']
				? $font['name']
				: $key;

			$families[] = Font_Family::create(
				[
					'key'   => $key,
					'label' => $label,
					'faces' => $faces,
				]
			);
		}

		return $families;
	}

	/**
	 * Returns the file name a stored face URL points at, or an empty string when the value is not a URL with a file name.
	 *
	 * @since 5.3.0
	 *
	 * @param mixed $url Stored face URL.
	 *
	 * @return string
	 */
	private function file_name( $url ): string {
		if (
			! is_string( $url )
			|| '' === $url
		) {
			return '';
		}

		$path = wp_parse_url( $url, PHP_URL_PATH );

		if (
			! is_string( $path )
			|| '' === $path
		) {
			return '';
		}

		return wp_basename( rawurldecode( $path ) );
	}
}
