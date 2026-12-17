<?php
/**
 * Starting templates for the certificate builder.
 *
 * @since 5.3.0
 *
 * @package LearnDash\Core
 */

namespace LearnDash\Core\Modules\Certificates\V3\Builder;

use LDLMS_Post_Types;
use LearnDash\Core\Modules\Certificates\V3\Builder\DTO\Starting_Template;
use LearnDash\Core\Modules\Certificates\V3\Template\DTO\Document;
use LearnDash\Core\Utilities\Cast;

/**
 * Starting templates for the certificate builder: finished certificate documents an author opens the editor on.
 *
 * The templates are PHP arrays rather than JSON files so their text can be translated. Each one is read through
 * `Document::create()`, so it is in the same format as a saved template.
 *
 * @since 5.3.0
 */
final class Starting_Templates {
	/**
	 * What the builder offers for each element type, whose insert presets every template element starts from.
	 *
	 * @since 5.3.0
	 *
	 * @var Element_Presets
	 */
	private Element_Presets $element_presets;

	/**
	 * Built templates, cached for the request so their element ids stay the same within it.
	 *
	 * @since 5.3.0
	 *
	 * @var array<string,Starting_Template>|null
	 */
	private ?array $templates = null;

	/**
	 * Constructor.
	 *
	 * @since 5.3.0
	 *
	 * @param Element_Presets $element_presets What the builder offers for each element type.
	 */
	public function __construct( Element_Presets $element_presets ) {
		$this->element_presets = $element_presets;
	}

	/**
	 * Returns the starting templates keyed by key, in the order a gallery lists them.
	 *
	 * @since 5.3.0
	 *
	 * @return array<string,Starting_Template>
	 */
	public function all(): array {
		if ( null !== $this->templates ) {
			return $this->templates;
		}

		$this->templates = [];

		foreach ( $this->templates() as $template ) {
			$this->templates[ $template->key ] = $template;
		}

		return $this->templates;
	}

	/**
	 * Returns the document a new certificate's editor opens on.
	 *
	 * @since 5.3.0
	 *
	 * @return Document The filtered default template's document, or an empty page when the filter names no template.
	 */
	public function default_document(): Document {
		/**
		 * Filters the key of the starting template a new v3 certificate's editor opens on.
		 *
		 * An empty string, or a key that names no starting template, opens an empty page.
		 *
		 * @since 5.3.0
		 *
		 * @param string $key The starting template's key, or an empty string for an empty page. Default empty.
		 *
		 * @return string The starting template's key.
		 */
		$key = Cast::to_string( apply_filters( 'learndash_certificate_builder_v3_starting_template_default', '' ) );

		$templates = $this->all();

		return isset( $templates[ $key ] ) ? $templates[ $key ]->document : Document::create();
	}

	/**
	 * Returns whether a new certificate opens on the starting template gallery.
	 *
	 * @since 5.3.0
	 *
	 * @return bool
	 */
	public function is_gallery_enabled(): bool {
		/**
		 * Filters whether a new v3 certificate opens on the starting template gallery.
		 *
		 * With the gallery off, a new certificate opens on the default document.
		 *
		 * @since 5.3.0
		 *
		 * @param bool $enabled Whether the gallery is shown. Default true.
		 *
		 * @return bool Whether the gallery is shown.
		 */
		return Cast::to_bool( apply_filters( 'learndash_certificate_builder_v3_starting_template_gallery_enabled', true ) );
	}

	/**
	 * Returns the starting templates, in the order a gallery lists them.
	 *
	 * Each template lists its whole page and every element.
	 *
	 * @since 5.3.0
	 *
	 * @return array<int,Starting_Template>
	 */
	private function templates(): array {
		return [
			new Starting_Template(
				[
					'key'         => 'classic-rules',
					'label'       => __( 'Classic Rules', 'learndash' ),
					'description' => __( 'A centered layout on a white page, with a double rule above and below.', 'learndash' ),
					'context'     => LDLMS_Post_Types::COURSE,
					'document'    => $this->document_from(
						$this->a4_landscape( '#ffffff' ),
						array_merge(
							[
								$this->rule( 12.0, 0.8, '#2271b1' ),
								$this->rule( 14.5, 0.3, '#d9e3ec' ),
							],
							$this->centered_layout(
								sprintf(
									// translators: %1$s: Course title token. %2$s: Course completion date token.
									__( 'has successfully completed %1$s on %2$s.', 'learndash' ),
									'{course.title}',
									'{course.completion_date}'
								),
								'{course.author}'
							),
							[
								$this->rule( 195.2, 0.3, '#d9e3ec' ),
								$this->rule( 197.2, 0.8, '#2271b1' ),
							]
						)
					),
				]
			),
			new Starting_Template(
				[
					'key'         => 'modern-minimal',
					'label'       => __( 'Modern Minimal', 'learndash' ),
					'description' => __( 'A centered layout on a white page, with no rules above or below.', 'learndash' ),
					'context'     => LDLMS_Post_Types::QUIZ,
					'document'    => $this->document_from(
						$this->a4_landscape( '#ffffff' ),
						$this->centered_layout(
							sprintf(
								// translators: %1$s: Quiz title token. %2$s: Quiz percentage token. %3$s: Quiz completion date token.
								__( 'has passed %1$s with a score of %2$s on %3$s.', 'learndash' ),
								'{quiz.title}',
								'{quiz.percentage}',
								'{quiz.completion_date}'
							)
						)
					),
				]
			),
			new Starting_Template(
				[
					'key'         => 'warm-parchment',
					'label'       => __( 'Warm Parchment', 'learndash' ),
					'description' => __( 'A centered layout on a soft cream page, with a thin rule above and below.', 'learndash' ),
					'context'     => LDLMS_Post_Types::GROUP,
					'document'    => $this->document_from(
						$this->a4_landscape( '#fbf7ef' ),
						array_merge(
							[
								$this->rule( 13.0, 0.3, '#d8cbb0' ),
							],
							$this->centered_layout(
								sprintf(
									// translators: %1$s: Group title token. %2$s: Group completion date token.
									__( 'has successfully completed %1$s on %2$s.', 'learndash' ),
									'{group.title}',
									'{group.completion_date}'
								)
							),
							[
								$this->rule( 196.7, 0.3, '#d8cbb0' ),
							]
						)
					),
				]
			),
		];
	}

	/**
	 * Returns an A4 landscape page with a color background, as a raw document page holds it.
	 *
	 * The direction is left out, so the page takes it from the site locale.
	 *
	 * @since 5.3.0
	 *
	 * @param string $background Background color.
	 *
	 * @return array<string,mixed>
	 */
	private function a4_landscape( string $background ): array {
		return [
			'paper_size'  => 'a4',
			'orientation' => 'landscape',
			'background'  => [
				'type'  => 'color',
				'color' => $background,
			],
		];
	}

	/**
	 * Returns a rule across the page inside its margin, 277 mm wide from x 10, as a raw element.
	 *
	 * @since 5.3.0
	 *
	 * @param float  $y         Top edge in millimeters.
	 * @param float  $thickness Thickness in millimeters.
	 * @param string $color     Line color.
	 *
	 * @return array<string,mixed>
	 */
	private function rule( float $y, float $thickness, string $color ): array {
		return [
			'preset'    => 'divider',
			'x'         => 10.0,
			'y'         => $y,
			'w'         => 277.0,
			'thickness' => $thickness,
			'color'     => $color,
		];
	}

	/**
	 * Returns a centered certificate layout around the sentence naming what was completed, each element naming the
	 * insert preset it starts from.
	 *
	 * With an author token, the Instructor block holds the token on the line above its label, level with the Date issued
	 * block. Without one, the label sits lower, leaving the space above it for a signature.
	 *
	 * @since 5.3.0
	 *
	 * @param string $sentence Sentence naming what was completed.
	 * @param string $author   Token naming the instructor, or an empty string for none. Default empty.
	 *
	 * @return array<int,array<string,mixed>>
	 */
	private function centered_layout( string $sentence, string $author = '' ): array {
		return [
			[
				'preset'         => 'paragraph',
				'content'        => '{site.name}',
				'x'              => 68.5,
				'y'              => 27.86,
				'w'              => 160.0,
				'size'           => 9.0,
				'weight'         => 700,
				'letter_spacing' => 2.16,
				'transform'      => 'uppercase',
				'color'          => '#8a939e',
			],
			[
				'preset'         => 'heading',
				'content'        => __( 'Certificate of Completion', 'learndash' ),
				'x'              => 38.5,
				'y'              => 42.76,
				'w'              => 220.0,
				'size'           => 22.0,
				'letter_spacing' => 0.44,
				'color'          => '#1a2230',
			],
			[
				'preset'         => 'paragraph',
				'content'        => __( 'This is to certify that', 'learndash' ),
				'x'              => 58.5,
				'y'              => 71.86,
				'w'              => 180.0,
				'size'           => 9.0,
				'letter_spacing' => 0.18,
				'color'          => '#6b7684',
			],
			[
				'preset'  => 'paragraph',
				'content' => '{learner.full_name}',
				'x'       => 38.5,
				'y'       => 80.86,
				'w'       => 220.0,
				'size'    => 30.0,
				'color'   => '#12181f',
			],
			[
				'preset'    => 'divider',
				'x'         => 113.5,
				'y'         => 107.75,
				'w'         => 70.0,
				'thickness' => 0.5,
				'color'     => '#c9d1da',
			],
			[
				'preset'  => 'paragraph',
				'content' => $sentence,
				'x'       => 63.5,
				'y'       => 115.24,
				'w'       => 170.0,
				'size'    => 10.0,
				'color'   => '#3c4652',
			],
			[
				'preset'  => 'paragraph',
				'content' => '' !== $author
					? $author . "\n" . __( 'Instructor', 'learndash' )
					: __( 'Instructor', 'learndash' ),
				'x'       => 33.0,
				'y'       => '' !== $author ? 160.71 : 165.0,
				'w'       => 90.0,
				'size'    => 9.0,
				'weight'  => 500,
				'color'   => '#3c4652',
			],
			[
				'preset'  => 'paragraph',
				'content' => '{certificate.issue_date}' . "\n" . __( 'Date issued', 'learndash' ),
				'x'       => 174.0,
				'y'       => 160.71,
				'w'       => 90.0,
				'size'    => 9.0,
				'weight'  => 500,
				'color'   => '#3c4652',
			],
			[
				'preset'     => 'qr',
				'url'        => '{certificate.verification_link}',
				'x'          => 138.5,
				'y'          => 158.0,
				'w'          => 20.0,
				'color'      => '#1a2230',
				'background' => '#ffffff',
			],
			[
				'preset'         => 'paragraph',
				'content'        => '{certificate.id}',
				'x'              => 88.5,
				'y'              => 188.21,
				'w'              => 120.0,
				'size'           => 7.5,
				'weight'         => 500,
				'letter_spacing' => 0.6,
				'color'          => '#8a939e',
			],
		];
	}

	/**
	 * Returns a template's document from its raw page and elements.
	 *
	 * Each element is its insert preset's values with the element's own fields and a new id laid over them, and the
	 * document is read through `Document::create()`.
	 *
	 * @since 5.3.0
	 *
	 * @param array<string,mixed>            $page     The page's fields, as a raw document page holds them.
	 * @param array<int,array<string,mixed>> $elements Every element in paint order, each with a `preset` key naming the
	 *                                                 insert preset it starts from.
	 *
	 * @return Document
	 */
	private function document_from( array $page, array $elements ): Document {
		$presets = $this->element_presets->values();
		$raw     = [];

		foreach ( $elements as $element ) {
			$preset = Cast::to_string( $element['preset'] ?? '' );

			unset( $element['preset'] );

			$raw[] = array_merge( $presets[ $preset ] ?? [], $element, [ 'id' => wp_generate_uuid4() ] );
		}

		return Document::create(
			[
				'version'  => Document::version(),
				'page'     => $page,
				'elements' => $raw,
			]
		);
	}
}
