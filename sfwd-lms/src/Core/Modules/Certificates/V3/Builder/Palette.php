<?php
/**
 * The site's palette, as the certificate builder's color control offers it.
 *
 * @since 5.3.0
 *
 * @package LearnDash\Core
 */

namespace LearnDash\Core\Modules\Certificates\V3\Builder;

use LearnDash\Core\Utilities\Cast;
use StellarWP\Learndash\Mpdf\Color\NamedColors;
use StellarWP\Learndash\StellarWP\Arrays\Arr;

/**
 * The site's palette, as the certificate builder's color control offers it.
 *
 * @since 5.3.0
 */
final class Palette {
	/**
	 * Returns the site's palette as the color control's swatch groups: the theme's, then core's default.
	 *
	 * Every color is sent as a hex, because the PDF cannot print a `var()` or a `color-mix()`. A three-digit hex is
	 * sent as six digits, and a color named in mPDF's own table is sent as the hex that table holds. Anything else is
	 * left out. A group with no color left is not sent, and the Default group is not sent when the theme turns core's
	 * default palette off. Each group is `{ name, colors }`, the shape `ColorPalette` shows under a heading per group.
	 *
	 * @since 5.3.0
	 *
	 * @return array<int,array{name:string,colors:array<int,array{name:string,slug:string,color:string}>}>
	 */
	public function to_array(): array {
		$labels = [
			'theme'   => __( 'Theme', 'learndash' ),
			'default' => __( 'Default', 'learndash' ),
		];

		/**
		 * A theme turns core's default palette off with `defaultPalette: false`, and the post editor then stops
		 * offering it. The palette setting returns the `default` origin either way, so this setting is read on its
		 * own. Core's theme.json sets it to true, so a theme that says nothing keeps the group.
		 */
		$default_palette = Cast::to_bool( wp_get_global_settings( [ 'color', 'defaultPalette' ] ) );

		if ( ! $default_palette ) {
			unset( $labels['default'] );
		}

		$palettes = wp_get_global_settings( [ 'color', 'palette' ] );

		if ( ! is_array( $palettes ) ) {
			$palettes = [];
		}

		$groups = [];

		foreach ( $labels as $origin => $label ) {
			$entries  = $palettes[ $origin ] ?? [];
			$swatches = is_array( $entries ) ? $this->swatches( $entries ) : [];

			if ( empty( $swatches ) ) {
				continue;
			}

			$groups[] = [
				'name'   => $label,
				'colors' => $swatches,
			];
		}

		return $groups;
	}

	/**
	 * Returns the printable colors of one origin's palette, in the palette's order.
	 *
	 * @since 5.3.0
	 *
	 * @param array<mixed> $entries The origin's palette entries, as theme.json holds them.
	 *
	 * @return array<int,array{name:string,slug:string,color:string}>
	 */
	private function swatches( array $entries ): array {
		$swatches = [];

		foreach ( $entries as $entry ) {
			if ( ! is_array( $entry ) ) {
				continue;
			}

			$raw   = Cast::to_string( $entry['color'] ?? '' );
			$color = $this->hex( $raw );

			if ( null === $color ) {
				continue;
			}

			$swatches[] = [
				'name'  => Cast::to_string( $entry['name'] ?? '' ),
				'slug'  => Cast::to_string( $entry['slug'] ?? '' ),
				'color' => $color,
			];
		}

		return $swatches;
	}

	/**
	 * Returns a palette color as a six-digit hex, or null when the PDF cannot print it.
	 *
	 * @since 5.3.0
	 *
	 * @param string $raw Color as the palette holds it.
	 *
	 * @return string|null
	 */
	private function hex( string $raw ): ?string {
		/**
		 * A named color is sent as the hex mPDF prints it as, so that a stored color is always a hex. The table is
		 * mPDF's own, so the names kept here are the ones the renderer can print and there is no list of our own to
		 * maintain. `rebeccapurple` is not among them. Replacing mPDF means handling named colors differently.
		 */
		$name      = strtolower( trim( $raw ) );
		$named_hex = Cast::to_string( Arr::get( NamedColors::$colors, $name, '' ) );

		if ( '' !== $named_hex ) {
			$raw = $named_hex;
		}

		$color = sanitize_hex_color( $raw );

		if ( empty( $color ) ) {
			return null;
		}

		// `ColorPalette` returns a swatch's color as sent, and a stored color is always six digits.
		if ( 4 === strlen( $color ) ) {
			$red   = str_repeat( $color[1], 2 );
			$green = str_repeat( $color[2], 2 );
			$blue  = str_repeat( $color[3], 2 );
			$color = '#' . $red . $green . $blue;
		}

		return $color;
	}
}
