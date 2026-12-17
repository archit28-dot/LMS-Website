<?php
/**
 * The font families the certificate builder offers.
 *
 * @since 5.3.0
 *
 * @package LearnDash\Core
 */

namespace LearnDash\Core\Modules\Certificates\V3\Fonts;

use LearnDash\Core\Modules\Certificates\V3\Fonts\DTO\Font_Family;

/**
 * The font families the certificate builder offers: the bundled families and the uploaded ones.
 *
 * The editor and the PDF read the same list, so the editor never offers a family the PDF cannot embed.
 *
 * @since 5.3.0
 */
final class Catalog {
	/**
	 * Key of the family a text element draws in when it names none, or names one that is not offered. It is listed
	 * first, so it is always the first family `get_families()` returns.
	 *
	 * @since 5.3.0
	 *
	 * @var string
	 */
	private const DEFAULT_KEY = 'freeserif';

	/**
	 * Bundled families.
	 *
	 * @since 5.3.0
	 *
	 * @var Bundled_Fonts
	 */
	private Bundled_Fonts $bundled_fonts;

	/**
	 * Uploaded families.
	 *
	 * @since 5.3.0
	 *
	 * @var Uploaded_Fonts
	 */
	private Uploaded_Fonts $uploaded_fonts;

	/**
	 * Offered families, cached for the request.
	 *
	 * @since 5.3.0
	 *
	 * @var Font_Family[]|null
	 */
	private ?array $families = null;

	/**
	 * Constructor.
	 *
	 * @since 5.3.0
	 *
	 * @param Bundled_Fonts  $bundled_fonts  Bundled families.
	 * @param Uploaded_Fonts $uploaded_fonts Uploaded families.
	 */
	public function __construct( Bundled_Fonts $bundled_fonts, Uploaded_Fonts $uploaded_fonts ) {
		$this->bundled_fonts  = $bundled_fonts;
		$this->uploaded_fonts = $uploaded_fonts;
	}

	/**
	 * Returns the offered families: the default family first, then the rest by label.
	 *
	 * An uploaded family whose key is a bundled family's key is left out, so an upload can never replace the default
	 * family every certificate falls back to.
	 *
	 * @since 5.3.0
	 *
	 * @return Font_Family[]
	 */
	public function get_families(): array {
		if ( null !== $this->families ) {
			return $this->families;
		}

		$families = [];

		foreach ( $this->bundled_fonts->get_families() as $family ) {
			$families[ $family->key ] = $family;
		}

		foreach ( $this->uploaded_fonts->get_families() as $family ) {
			if ( isset( $families[ $family->key ] ) ) {
				continue;
			}

			$families[ $family->key ] = $family;
		}

		usort(
			$families,
			static function ( Font_Family $a, Font_Family $b ): int {
				if ( self::DEFAULT_KEY === $a->key ) {
					return -1;
				}

				if ( self::DEFAULT_KEY === $b->key ) {
					return 1;
				}

				return strcasecmp( $a->label, $b->label );
			}
		);

		$this->families = $families;

		return $this->families;
	}

	/**
	 * Returns the offered family with a key, or null when no offered family has it.
	 *
	 * @since 5.3.0
	 *
	 * @param string $key Family key.
	 *
	 * @return Font_Family|null
	 */
	public function get( string $key ): ?Font_Family {
		foreach ( $this->get_families() as $family ) {
			if ( $family->key === $key ) {
				return $family;
			}
		}

		return null;
	}
}
