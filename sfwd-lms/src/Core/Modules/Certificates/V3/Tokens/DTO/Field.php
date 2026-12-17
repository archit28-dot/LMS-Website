<?php
/**
 * Certificate token field.
 *
 * @since 5.3.0
 *
 * @package LearnDash\Core
 */

namespace LearnDash\Core\Modules\Certificates\V3\Tokens\DTO;

use LearnDash\Core\Modules\Certificates\V3\Tokens\Format;
use Learndash_DTO;

/**
 * One token the catalog defines: its key, the label of its group, its label, its format and its sample.
 *
 * @since 5.3.0
 */
final class Field extends Learndash_DTO {
	/**
	 * Property casts.
	 *
	 * @since 5.3.0
	 *
	 * @var array<string,string>
	 */
	protected $cast = [
		'key'    => 'string',
		'group'  => 'string',
		'label'  => 'string',
		'format' => Format::class,
	];

	/**
	 * Token without its braces, such as `learner.full_name`.
	 *
	 * @since 5.3.0
	 *
	 * @var string
	 */
	public string $key = '';

	/**
	 * Translated label of the group the token is listed under.
	 *
	 * @since 5.3.0
	 *
	 * @var string
	 */
	public string $group = '';

	/**
	 * Translated label.
	 *
	 * @since 5.3.0
	 *
	 * @var string
	 */
	public string $label = '';

	/**
	 * Kind of raw value the token holds.
	 *
	 * @since 5.3.0
	 *
	 * @var Format
	 */
	public Format $format;

	/**
	 * Generic raw value the token previews with, of the token's format. Never a real learner's.
	 *
	 * @since 5.3.0
	 *
	 * @var mixed
	 */
	public $sample = '';
}
