<?php
/**
 * The certificate builder's tokens.
 *
 * @since 5.3.0
 *
 * @package LearnDash\Core
 */

namespace LearnDash\Core\Modules\Certificates\V3\Builder;

use LearnDash\Core\Modules\Certificates\V3\Tokens\Catalog;
use LearnDash\Core\Modules\Certificates\V3\Tokens\Contracts\Token_Values;
use LearnDash\Core\Modules\Certificates\V3\Tokens\DTO\Field;

/**
 * The certificate builder's tokens: the rows the token panel lists and what each inserts.
 *
 * @since 5.3.0
 */
final class Tokens {
	/**
	 * What the builder offers for each element type.
	 *
	 * @since 5.3.0
	 *
	 * @var Element_Presets
	 */
	private Element_Presets $element_presets;

	/**
	 * Every token a certificate can hold.
	 *
	 * @since 5.3.0
	 *
	 * @var Catalog
	 */
	private Catalog $catalog;

	/**
	 * Values the builder previews each token with.
	 *
	 * @since 5.3.0
	 *
	 * @var Token_Values
	 */
	private Token_Values $token_values;

	/**
	 * Constructor.
	 *
	 * @since 5.3.0
	 *
	 * @param Element_Presets $element_presets What the builder offers for each element type.
	 * @param Catalog         $catalog         Every token a certificate can hold.
	 * @param Token_Values    $token_values    Values the builder previews each token with.
	 */
	public function __construct( Element_Presets $element_presets, Catalog $catalog, Token_Values $token_values ) {
		$this->element_presets = $element_presets;
		$this->catalog         = $catalog;
		$this->token_values    = $token_values;
	}

	/**
	 * Returns the token rows, grouped as the catalog groups them.
	 *
	 * Each row carries the preset it inserts: the Paragraph preset sized for what the token holds, with the token as
	 * its content, or for the verification link the QR preset, with the token as its link. Each row also carries the
	 * sample value the builder previews the token with, read from the token values with no credential.
	 *
	 * @since 5.3.0
	 *
	 * @return array<int,array{label:string,rows:array<int,array{token:string,label:string,preset:array<string,mixed>,sample:string}>}>
	 */
	public function groups(): array {
		$presets = $this->element_presets->values();
		$sizes   = array_column( $this->element_presets->font_sizes(), 'size', 'slug' );
		$samples = $this->token_values->values( null );

		// Each token's text is the Paragraph preset sized for what it holds: the name stands out, titles are large,
		// short values are narrow. The verification link is the QR preset.
		$name   = [
			'paragraph',
			[
				'size'   => $sizes['large'],
				'weight' => 700,
				'w'      => 160.0,
			],
		];
		$title  = [
			'paragraph',
			[
				'size' => $sizes['medium'],
				'w'    => 160.0,
			],
		];
		$medium = [ 'paragraph', [ 'w' => 80.0 ] ];
		$short  = [ 'paragraph', [ 'w' => 50.0 ] ];
		$link   = [ 'qr', [] ];

		$sized = [
			'learner.full_name'             => $name,
			'learner.first_name'            => $medium,
			'learner.last_name'             => $medium,
			'learner.nickname'              => $medium,
			'certificate.id'                => $medium,
			'certificate.issue_date'        => $short,
			'certificate.verification_link' => $link,
			'course.title'                  => $title,
			'course.author'                 => $medium,
			'course.completion_date'        => $short,
			'course.enrollment_date'        => $short,
			'course.time_spent'             => $short,
			'group.title'                   => $title,
			'group.completion_date'         => $short,
			'group.enrollment_date'         => $short,
			'quiz.title'                    => $title,
			'quiz.percentage'               => $short,
			'quiz.points'                   => $short,
			'quiz.correct'                  => $short,
			'quiz.grade'                    => $short,
			'quiz.time_spent'               => $short,
			'quiz.completion_date'          => $short,
			'site.name'                     => $medium,
		];

		return array_map(
			static function ( array $group ) use ( $presets, $sized, $medium, $samples ): array {
				return [
					'label' => $group['label'],
					'rows'  => array_map(
						static function ( Field $field ) use ( $presets, $sized, $medium, $samples ): array {
							[ $preset_key, $overrides ] = $sized[ $field->key ] ?? $medium;

							$target = 'qr' === $presets[ $preset_key ]['type'] ? 'url' : 'content';

							return [
								'token'  => $field->key,
								'label'  => $field->label,
								'preset' => array_merge( $presets[ $preset_key ], $overrides, [ $target => '{' . $field->key . '}' ] ),
								'sample' => $samples[ $field->key ] ?? '',
							];
						},
						$group['fields']
					),
				];
			},
			$this->catalog->groups()
		);
	}
}
