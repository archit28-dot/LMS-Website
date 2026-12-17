<?php
/**
 * The font families LearnDash ships for certificates.
 *
 * @since 5.3.0
 *
 * @package LearnDash\Core
 */

namespace LearnDash\Core\Modules\Certificates\V3\Fonts;

use LearnDash\Core\Modules\Certificates\V3\Fonts\DTO\Font_Family;
use StellarWP\Learndash\Mpdf\Config\FontVariables;

/**
 * The font families LearnDash ships for certificates, from the font files bundled with mPDF.
 *
 * @since 5.3.0
 */
final class Bundled_Fonts {
	/**
	 * Each bundled family's label, keyed by its mPDF `fontdata` key.
	 *
	 * Edit this list to change which families are bundled. The labels are font names, so they are not translated.
	 *
	 * @since 5.3.0
	 *
	 * @var array<string,string>
	 */
	private const LABELS = [
		'freeserif' => 'Free Serif',
		'freesans'  => 'Free Sans',
		'freemono'  => 'Free Mono',
	];

	/**
	 * The key mPDF's `fontdata` names each face's file under.
	 *
	 * @since 5.3.0
	 *
	 * @var array<string,string>
	 */
	private const MPDF_FACES = [
		'regular'     => 'R',
		'bold'        => 'B',
		'italic'      => 'I',
		'bold_italic' => 'BI',
	];

	/**
	 * Directory of the bundled font files, relative to the plugin's directory and URL.
	 *
	 * @since 5.3.0
	 *
	 * @var string
	 */
	private const BUNDLED_DIRECTORY = 'vendor-prefixed/mpdf/mpdf/ttfonts/';

	/**
	 * Returns the bundled families, with only the faces whose font file exists.
	 *
	 * A family whose Regular file does not exist is left out.
	 *
	 * @since 5.3.0
	 *
	 * @return Font_Family[]
	 */
	public function get_families(): array {
		$defaults  = ( new FontVariables() )->getDefaults();
		$font_data = is_array( $defaults ) && is_array( $defaults['fontdata'] ?? null )
			? $defaults['fontdata']
			: [];
		$families  = [];

		foreach ( self::LABELS as $key => $label ) {
			$files = is_array( $font_data[ $key ] ?? null ) ? $font_data[ $key ] : [];
			$faces = [];

			foreach ( self::MPDF_FACES as $face => $mpdf_face ) {
				$file = $files[ $mpdf_face ] ?? '';

				if (
					! is_string( $file )
					|| '' === $file
					|| ! is_file( LEARNDASH_LMS_PLUGIN_DIR . self::BUNDLED_DIRECTORY . $file )
				) {
					continue;
				}

				$faces[ $face ] = [
					'path' => LEARNDASH_LMS_PLUGIN_DIR . self::BUNDLED_DIRECTORY . $file,
					'url'  => LEARNDASH_LMS_PLUGIN_URL . self::BUNDLED_DIRECTORY . $file,
				];
			}

			if ( ! isset( $faces['regular'] ) ) {
				continue;
			}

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
}
