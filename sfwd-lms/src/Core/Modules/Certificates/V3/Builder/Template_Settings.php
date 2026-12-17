<?php
/**
 * The template schema the certificate builder editor builds documents from.
 *
 * @since 5.3.0
 *
 * @package LearnDash\Core
 */

namespace LearnDash\Core\Modules\Certificates\V3\Builder;

use LearnDash\Core\Enums\Distance_Unit;
use LearnDash\Core\Modules\Certificates\V3\Fonts\Catalog;
use LearnDash\Core\Modules\Certificates\V3\Fonts\DTO\Font_Family;
use LearnDash\Core\Modules\Certificates\V3\Template\DTO\Document;
use LearnDash\Core\Modules\Certificates\V3\Template\DTO\Page;
use LearnDash\Core\Modules\Certificates\V3\Template\Enums\Background_Fit;
use LearnDash\Core\Modules\Certificates\V3\Template\Enums\Direction;
use LearnDash\Core\Modules\Certificates\V3\Template\Enums\Orientation;
use LearnDash\Core\Modules\Certificates\V3\Template\Enums\Paper_Size;

/**
 * The template schema the certificate builder editor builds documents from.
 *
 * The store builds a new page from the page defaults and a newly inserted element from its type's defaults, and the
 * inspector lists the options, so none of them lives in JavaScript. Defaults use the document's own keys.
 *
 * @since 5.3.0
 */
final class Template_Settings {
	/**
	 * What the builder offers for each element type.
	 *
	 * @since 5.3.0
	 *
	 * @var Element_Presets
	 */
	private Element_Presets $element_presets;

	/**
	 * Tokens.
	 *
	 * @since 5.3.0
	 *
	 * @var Tokens
	 */
	private Tokens $tokens;

	/**
	 * Starting templates.
	 *
	 * @since 5.3.0
	 *
	 * @var Starting_Templates
	 */
	private Starting_Templates $starting_templates;

	/**
	 * Font families the builder offers.
	 *
	 * @since 5.3.0
	 *
	 * @var Catalog
	 */
	private Catalog $catalog;

	/**
	 * Constructor.
	 *
	 * @since 5.3.0
	 *
	 * @param Element_Presets    $element_presets    What the builder offers for each element type.
	 * @param Tokens             $tokens             Tokens.
	 * @param Starting_Templates $starting_templates Starting templates.
	 * @param Catalog            $catalog            Font families the builder offers.
	 */
	public function __construct( Element_Presets $element_presets, Tokens $tokens, Starting_Templates $starting_templates, Catalog $catalog ) {
		$this->element_presets    = $element_presets;
		$this->tokens             = $tokens;
		$this->starting_templates = $starting_templates;
		$this->catalog            = $catalog;
	}

	/**
	 * Returns the template settings.
	 *
	 * @since 5.3.0
	 *
	 * @param Document|null $template           The certificate's saved template, or null to open on the default.
	 * @param bool          $is_new_certificate Whether the editor is open on a new certificate.
	 *
	 * @return array<string,mixed>
	 */
	public function to_array( ?Document $template, bool $is_new_certificate ): array {
		$types = array_map(
			static fn( DTO\Element_Type $type ): array => $type->to_array(),
			$this->element_presets->types()
		);

		// The document the editor opens on: the certificate's saved template, or else the default starting document, an
		// empty page unless a site filters it. The gallery replaces it with the template the author chooses.
		$document = $template ?? $this->starting_templates->default_document();

		$starting_templates = array_map(
			static fn( DTO\Starting_Template $starting_template ): array => $starting_template->to_array(),
			array_values( $this->starting_templates->all() )
		);

		// In catalog order, each with a URL per face. The editor carries no list of its own.
		$fonts = array_map(
			static fn( Font_Family $family ): array => $family->to_array(),
			$this->catalog->get_families()
		);

		return [
			'version'            => Document::version(),
			'defaults'           => [
				'page' => Page::create()->to_array(),
			],
			'types'              => $types,
			'tokens'             => $this->tokens->groups(),
			'document'           => $document->to_array(),
			'starting_templates' => [
				'gallery'   => $is_new_certificate && $this->starting_templates->is_gallery_enabled(),
				'templates' => $starting_templates,
			],
			// What the inspector offers, keyed by field: the page's enumerated fields as value to label, and the text
			// size presets as the list `FontSizePicker` reads. `unit` is the exception among the fields: it is not a
			// page field but the editor's own display setting, and it is listed here so the units control is built
			// from the enum rather than from a list in JavaScript, as the other four already are. `fit` belongs to the
			// page's background rather than to the page itself, which is the one field here that sits a level down.
			'options'            => [
				'paper_size'  => $this->paper_size_options(),
				'orientation' => $this->labels( Orientation::values() ),
				'direction'   => $this->labels( Direction::values() ),
				'fit'         => $this->labels( Background_Fit::values() ),
				'unit'        => $this->labels( Distance_Unit::values() ),
				// In points, the sizes the Heading and Paragraph presets use.
				'font_sizes'  => $this->element_presets->font_sizes(),
				'fonts'       => $fonts,
			],
		];
	}

	/**
	 * Returns every paper size's option, keyed by value.
	 *
	 * @since 5.3.0
	 *
	 * @return array<string,array{label:string,dimensions:string,unit:string,width:float,height:float}>
	 */
	private function paper_size_options(): array {
		$options = [];

		foreach ( Paper_Size::values() as $paper_size ) {
			$options[ $paper_size->getValue() ] = $paper_size->to_option();
		}

		return $options;
	}

	/**
	 * Returns enum labels keyed by value.
	 *
	 * @since 5.3.0
	 *
	 * @param array<string,Background_Fit|Distance_Unit|Orientation|Direction> $values Enum members.
	 *
	 * @return array<string,string>
	 */
	private function labels( array $values ): array {
		$labels = [];

		foreach ( $values as $value ) {
			$labels[ $value->getValue() ] = $value->label();
		}

		return $labels;
	}
}
