<?php
/**
 * Fonts the certificate template PDF renderer gives mPDF.
 *
 * @since 5.3.0
 *
 * @package LearnDash\Core
 *
 * cspell:ignore fontdata Kashida unifonts
 */

namespace LearnDash\Core\Modules\Certificates\V3\Pdf\Mpdf;

use LearnDash\Core\Modules\Certificates\V3\Credentials\Logger;
use LearnDash\Core\Modules\Certificates\V3\Fonts\Catalog;
use StellarWP\Learndash\Mpdf\Mpdf;
use StellarWP\Learndash\Mpdf\MpdfException;

/**
 * Turns the font families the builder offers into mPDF's font configuration, and resolves the family a text element is
 * printed in.
 *
 * The editor and the PDF read the same catalog, so every family an author can pick is a family the PDF has. A face mPDF
 * cannot read is left out of the render it fails in and recorded in the Certificates log, so one bad font file never
 * stops a certificate from printing.
 *
 * @since 5.3.0
 */
final class Font_Registry {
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
	 * Settings mPDF is given for the bundled families besides their files. OpenType layout is on for the two that have the glyphs of
	 * right-to-left scripts, so that scripts that need shaping, such as Arabic, are shaped.
	 *
	 * @since 5.3.0
	 *
	 * @var array<string,array<string,int>>
	 */
	private const BUNDLED_SETTINGS = [
		'freesans'  => [
			'useOTL' => 0xFF,
		],
		'freeserif' => [
			'useOTL'     => 0xFF,
			'useKashida' => 75,
		],
	];

	/**
	 * Name of each face the renderer loads, by its key in mPDF's `fontdata`, as the Certificates log writes it.
	 *
	 * @since 5.3.0
	 *
	 * @var array<string,string>
	 */
	private const LOADED_FACES = [
		'R'  => 'Regular',
		'B'  => 'Bold',
		'I'  => 'Italic',
		'BI' => 'Bold Italic',
	];

	/**
	 * The faces a text element is drawn in, in order, by the face its weight and italic setting pick: the picked face,
	 * then the faces it falls back to when the family has no file for it. Bold is dropped before Italic, and a face is
	 * never drawn bold or italic when the element did not pick it.
	 *
	 * @since 5.3.0
	 *
	 * @var array<string,string[]>
	 */
	private const FALLBACKS = [
		'regular'     => [ 'regular' ],
		'bold'        => [ 'bold', 'regular' ],
		'italic'      => [ 'italic', 'regular' ],
		'bold_italic' => [ 'bold_italic', 'italic', 'bold', 'regular' ],
	];

	/**
	 * Offered families.
	 *
	 * @since 5.3.0
	 *
	 * @var Catalog
	 */
	private Catalog $catalog;

	/**
	 * Certificates log.
	 *
	 * @since 5.3.0
	 *
	 * @var Logger
	 */
	private Logger $logger;

	/**
	 * Constructor.
	 *
	 * @since 5.3.0
	 *
	 * @param Catalog $catalog Offered families.
	 * @param Logger  $logger  Certificates log.
	 */
	public function __construct( Catalog $catalog, Logger $logger ) {
		$this->catalog = $catalog;
		$this->logger  = $logger;
	}

	/**
	 * Returns the font entries of mPDF's configuration: every offered family with each face it has, the directories of
	 * their files, the default font, and no fake bold.
	 *
	 * By default, mPDF draws a family that has no Bold face in a stroked fake bold. That is turned off, so Bold text in
	 * such a family prints in its Regular face, as the canvas draws it.
	 *
	 * mPDF looks a face's name up under each listed directory in turn and takes the first file that exists. Each face is
	 * named by its directory's name and its file name, such as `ttfonts/FreeSans.ttf`, under the directory's parent, so an
	 * uploaded file with the same name as a bundled one is still found in the uploads directory.
	 *
	 * @since 5.3.0
	 *
	 * @return array{fontdata:array<string,array<string,int|string>>,fontDir:string[],default_font:string,falseBoldWeight:int}
	 */
	public function get_config(): array {
		$font_data   = [];
		$directories = [];

		foreach ( $this->catalog->get_families() as $family ) {
			$faces = [];

			foreach ( self::MPDF_FACES as $face => $mpdf_face ) {
				if ( ! $family->has_face( $face ) ) {
					continue;
				}

				$path      = $family->faces[ $face ]['path'];
				$directory = dirname( $path );

				$faces[ $mpdf_face ] = wp_basename( $directory ) . '/' . wp_basename( $path );
				$directories[]       = dirname( $directory );
			}

			$font_data[ $family->key ] = array_merge( $faces, self::BUNDLED_SETTINGS[ $family->key ] ?? [] );
		}

		return [
			'fontdata'        => $font_data,
			'fontDir'         => array_values( array_unique( $directories ) ),
			'default_font'    => $this->get_default_key(),
			'falseBoldWeight' => 0,
		];
	}

	/**
	 * Returns the key of the family a text element is printed in: the family it names when that family is offered and its
	 * Regular face loads, and Free Serif otherwise.
	 *
	 * The family's Regular face and each Bold, Italic and Bold Italic face it has are loaded into the document the first
	 * time the family is resolved. A Bold, Italic or Bold Italic face that fails to load is left out of the document, so
	 * `resolve_face()` falls back past it. A Regular face that fails to load leaves the whole family out, so its text
	 * prints in Free Serif. Each failure is recorded in the Certificates log.
	 *
	 * Nothing is kept between calls: a family that failed earlier is no longer in the document's `fontdata`, and a face
	 * that loaded earlier is in its `fonts`.
	 *
	 * @since 5.3.0
	 *
	 * @param Mpdf   $mpdf   Document the family is printed in, configured with `get_config()`.
	 * @param string $family Family the text element names.
	 *
	 * @return string
	 */
	public function resolve( Mpdf $mpdf, string $family ): string {
		if (
			null === $this->catalog->get( $family )
			|| ! isset( $this->get_family_data( $mpdf, $family )['R'] )
		) {
			return $this->get_default_key();
		}

		if ( ! $this->load( $mpdf, $family, 'R' ) ) {
			$this->remove( $mpdf, $family, array_values( self::MPDF_FACES ) );

			return $this->get_default_key();
		}

		foreach ( [ 'B', 'I', 'BI' ] as $face ) {
			if (
				isset( $this->get_family_data( $mpdf, $family )[ $face ] )
				&& ! $this->load( $mpdf, $family, $face )
			) {
				$this->remove( $mpdf, $family, [ $face ] );
			}
		}

		return $family;
	}

	/**
	 * Returns the name of the face a text element is printed in: `regular`, `bold`, `italic` or `bold_italic`.
	 *
	 * The element's weight and italic setting pick a face. When the family has no face of that name left in the document,
	 * the first face the fallback order lists that it does have is returned. A face `resolve()` left out because it failed
	 * to load is not in the document, so it is never returned. Every family in the document has a Regular face.
	 *
	 * @since 5.3.0
	 *
	 * @param Mpdf   $mpdf   Document, with the family resolved by `resolve()`.
	 * @param string $family Family key `resolve()` returned.
	 * @param int    $weight Element's weight: 400 or 700.
	 * @param bool   $italic Element's italic setting.
	 *
	 * @return string
	 */
	public function resolve_face( Mpdf $mpdf, string $family, int $weight, bool $italic ): string {
		$bold   = $weight >= 700;
		$picked = $italic
			? ( $bold ? 'bold_italic' : 'italic' )
			: ( $bold ? 'bold' : 'regular' );
		$faces  = $this->get_family_data( $mpdf, $family );

		foreach ( self::FALLBACKS[ $picked ] as $face ) {
			if ( isset( $faces[ self::MPDF_FACES[ $face ] ] ) ) {
				return $face;
			}
		}

		return 'regular';
	}

	/**
	 * Loads one face of a family into the document, and records it in the Certificates log when it fails.
	 *
	 * @since 5.3.0
	 *
	 * @param Mpdf   $mpdf   Document.
	 * @param string $family Family key.
	 * @param string $face   Face key in mPDF's `fontdata`: `R`, `B`, `I` or `BI`.
	 *
	 * @return bool Whether the face is loaded.
	 */
	private function load( Mpdf $mpdf, string $family, string $face ): bool {
		$style = 'R' === $face ? '' : $face;
		$fonts = is_array( $mpdf->fonts ) ? $mpdf->fonts : [];

		if ( isset( $fonts[ $family . $style ] ) ) {
			return true;
		}

		try {
			$mpdf->AddFont( $family, $style );
		} catch ( MpdfException $exception ) {
			$this->logger->error(
				sprintf(
					'The %s face of the font family "%s" could not be loaded, so it is left out of this certificate: %s',
					self::LOADED_FACES[ $face ],
					$family,
					$exception->getMessage()
				)
			);

			return false;
		}

		return true;
	}

	/**
	 * Removes faces of a family from the document, so mPDF neither loads them nor picks them for text. A family with no
	 * face left is removed whole, settings included.
	 *
	 * @since 5.3.0
	 *
	 * @param Mpdf     $mpdf   Document.
	 * @param string   $family Family key.
	 * @param string[] $faces  Keys of the faces to remove in mPDF's `fontdata`: `R`, `B`, `I` or `BI`.
	 *
	 * @return void
	 */
	private function remove( Mpdf $mpdf, string $family, array $faces ): void {
		$font_data   = is_array( $mpdf->fontdata ) ? $mpdf->fontdata : [];
		$family_data = $this->get_family_data( $mpdf, $family );
		$removed     = [];

		foreach ( $faces as $face ) {
			unset( $family_data[ $face ] );

			// mPDF lists a family's Regular face under the family's key alone.
			$removed[] = $family . ( 'R' === $face ? '' : $face );
		}

		if ( [] === array_intersect_key( $family_data, array_flip( self::MPDF_FACES ) ) ) {
			unset( $font_data[ $family ] );
		} else {
			$font_data[ $family ] = $family_data;
		}

		$mpdf->fontdata = $font_data;

		// mPDF picks a face from these lists, and prints a face that is not in them in the family's Regular face.
		$mpdf->available_unifonts      = $this->without( $mpdf->available_unifonts, $removed );
		$mpdf->default_available_fonts = $this->without( $mpdf->default_available_fonts, $removed );
	}

	/**
	 * Returns a family's entry in the document's `fontdata`, or an empty array when the document has none.
	 *
	 * @since 5.3.0
	 *
	 * @param Mpdf   $mpdf   Document.
	 * @param string $family Family key.
	 *
	 * @return array<mixed>
	 */
	private function get_family_data( Mpdf $mpdf, string $family ): array {
		$font_data = is_array( $mpdf->fontdata ) ? $mpdf->fontdata : [];

		return is_array( $font_data[ $family ] ?? null ) ? $font_data[ $family ] : [];
	}

	/**
	 * Returns one of mPDF's lists of face keys without the given keys.
	 *
	 * @since 5.3.0
	 *
	 * @param mixed    $face_keys List mPDF keeps.
	 * @param string[] $removed   Face keys to leave out.
	 *
	 * @return string[]
	 */
	private function without( $face_keys, array $removed ): array {
		$face_keys = array_filter( is_array( $face_keys ) ? $face_keys : [], 'is_string' );

		return array_values( array_diff( $face_keys, $removed ) );
	}

	/**
	 * Returns the key of the family a text element is printed in when it names none, or names one that is not offered:
	 * the family the catalog lists first, which is its default.
	 *
	 * @since 5.3.0
	 *
	 * @return string The key, or an empty string when the catalog offers no family.
	 */
	private function get_default_key(): string {
		$families = $this->catalog->get_families();

		return isset( $families[0] ) ? $families[0]->key : '';
	}
}
