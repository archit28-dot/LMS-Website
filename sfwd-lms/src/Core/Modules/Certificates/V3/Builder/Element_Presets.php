<?php
/**
 * What the certificate builder offers for each element type.
 *
 * @since 5.3.0
 *
 * @package LearnDash\Core
 */

namespace LearnDash\Core\Modules\Certificates\V3\Builder;

use LearnDash\Core\Modules\Certificates\V3\Builder\DTO\Element_Type;
use LearnDash\Core\Modules\Certificates\V3\Builder\DTO\Preset;
use LearnDash\Core\Modules\Certificates\V3\Template\DTO\Elements\Element;

/**
 * What the certificate builder offers for each element type: its label, its insert presets and the text sizes.
 *
 * Builder UI data, kept out of the template's element classes so they stay the document's schema.
 *
 * @since 5.3.0
 */
final class Element_Presets {
	/**
	 * Built types, cached for the request.
	 *
	 * @since 5.3.0
	 *
	 * @var array<string,Element_Type>|null
	 */
	private ?array $types = null;

	/**
	 * Returns each element type's label, defaults and insert presets, keyed by type in the order of `Element::types()`.
	 *
	 * Each preset's values start with its type.
	 *
	 * @since 5.3.0
	 *
	 * @return array<string,Element_Type>
	 */
	public function types(): array {
		if ( null !== $this->types ) {
			return $this->types;
		}

		$labels  = $this->labels();
		$presets = $this->presets();

		$this->types = [];

		foreach ( Element::types() as $type => $element_class ) {
			$type_presets = $presets[ $type ] ?? [];

			foreach ( $type_presets as $preset ) {
				$preset->values = array_merge( [ 'type' => $type ], $preset->values );
			}

			$this->types[ $type ] = new Element_Type(
				[
					'label'    => $labels[ $type ],
					'defaults' => $element_class::create()->to_array(),
					'presets'  => $type_presets,
				]
			);
		}

		return $this->types;
	}

	/**
	 * Returns every insert preset's values, of every type, keyed by preset.
	 *
	 * @since 5.3.0
	 *
	 * @return array<string,array<string,mixed>>
	 */
	public function values(): array {
		$values = [];

		foreach ( $this->types() as $type ) {
			foreach ( $type->presets as $key => $preset ) {
				$values[ $key ] = $preset->values;
			}
		}

		return $values;
	}

	/**
	 * Returns the text size presets in points, as the list `FontSizePicker` reads.
	 *
	 * @since 5.3.0
	 *
	 * @return array<int,array{name:string,slug:string,size:float}>
	 */
	public function font_sizes(): array {
		return [
			[
				'name' => __( 'Small', 'learndash' ),
				'slug' => 'small',
				'size' => 10.0,
			],
			[
				'name' => __( 'Medium', 'learndash' ),
				'slug' => 'medium',
				'size' => 14.0,
			],
			[
				'name' => __( 'Large', 'learndash' ),
				'slug' => 'large',
				'size' => 20.0,
			],
			[
				'name' => __( 'Extra large', 'learndash' ),
				'slug' => 'x-large',
				'size' => 32.0,
			],
		];
	}

	/**
	 * Returns each type's translated name, keyed by type.
	 *
	 * @since 5.3.0
	 *
	 * @return array<string,string>
	 */
	private function labels(): array {
		return [
			'text'    => __( 'Text', 'learndash' ),
			'divider' => __( 'Divider', 'learndash' ),
			'image'   => __( 'Image', 'learndash' ),
			'qr'      => __( 'QR', 'learndash' ),
		];
	}

	/**
	 * Returns each type's presets, keyed by type then by a key no preset of any type shares.
	 *
	 * Each preset's values hold the fields it sets over the type's defaults, without `type`.
	 *
	 * @since 5.3.0
	 *
	 * @return array<string,array<string,Preset>>
	 */
	private function presets(): array {
		$sizes = array_column( $this->font_sizes(), 'size', 'slug' );

		$paragraph = [
			'content' => __( 'Paragraph', 'learndash' ),
			'size'    => $sizes['small'],
			'weight'  => 400,
			'align'   => 'center',
			'w'       => 90.0,
		];

		return [
			'text'    => [
				'heading'   => new Preset(
					[
						'label'  => __( 'Heading', 'learndash' ),
						'values' => array_merge(
							$paragraph,
							[
								'content' => __( 'Heading', 'learndash' ),
								'size'    => $sizes['large'],
								'weight'  => 700,
							]
						),
					]
				),
				'paragraph' => new Preset(
					[
						'label'  => __( 'Paragraph', 'learndash' ),
						'values' => $paragraph,
					]
				),
			],
			'divider' => [
				'divider' => new Preset(
					[
						'label'  => __( 'Divider', 'learndash' ),
						'values' => [ 'w' => 60.0 ],
					]
				),
			],
			'image'   => [
				'image' => new Preset(
					[
						'label'  => __( 'Image', 'learndash' ),
						'values' => [],
					]
				),
			],
			'qr'      => [
				'qr' => new Preset(
					[
						'label'  => __( 'QR', 'learndash' ),
						'values' => [ 'w' => 25.0 ],
					]
				),
			],
		];
	}
}
