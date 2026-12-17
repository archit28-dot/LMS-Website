<?php
/**
 * Certificate builder element type.
 *
 * @since 5.3.0
 *
 * @package LearnDash\Core
 */

namespace LearnDash\Core\Modules\Certificates\V3\Builder\DTO;

use Learndash_DTO;

/**
 * Certificate builder element type: its label, the defaults a new element starts from and its insert presets.
 *
 * @since 5.3.0
 */
final class Element_Type extends Learndash_DTO {
	/**
	 * Property casts.
	 *
	 * @since 5.3.0
	 *
	 * @var array<string,string>
	 */
	protected $cast = [
		'label'    => 'string',
		'defaults' => 'array',
		'presets'  => 'array',
	];

	/**
	 * Translated type name, such as "Text".
	 *
	 * @since 5.3.0
	 *
	 * @var string
	 */
	public string $label = '';

	/**
	 * The element's defaults, as the document stores it.
	 *
	 * @since 5.3.0
	 *
	 * @var array<string,mixed>
	 */
	public array $defaults = [];

	/**
	 * Insert presets, keyed by a key no preset of any type shares.
	 *
	 * @since 5.3.0
	 *
	 * @var array<string,Preset>
	 */
	public array $presets = [];
}
