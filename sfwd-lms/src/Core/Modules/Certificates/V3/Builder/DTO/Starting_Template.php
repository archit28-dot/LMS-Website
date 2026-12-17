<?php
/**
 * Certificate builder starting template.
 *
 * @since 5.3.0
 *
 * @package LearnDash\Core
 */

namespace LearnDash\Core\Modules\Certificates\V3\Builder\DTO;

use LearnDash\Core\Modules\Certificates\V3\Template\DTO\Document;
use Learndash_DTO;

/**
 * Certificate builder starting template: a finished certificate document an author opens the editor on, with what the
 * templates gallery shows for it.
 *
 * @since 5.3.0
 */
final class Starting_Template extends Learndash_DTO {
	/**
	 * Property casts.
	 *
	 * @since 5.3.0
	 *
	 * @var array<string,string>
	 */
	protected $cast = [
		'key'         => 'string',
		'label'       => 'string',
		'description' => 'string',
		'context'     => 'string',
		'document'    => Document::class,
	];

	/**
	 * Properties left out of `to_array()`: the context is read server-side only.
	 *
	 * @since 5.3.0
	 *
	 * @var string[]
	 */
	protected $except_keys = [ 'context' ];

	/**
	 * Key the template is chosen by, such as "classic-rules".
	 *
	 * @since 5.3.0
	 *
	 * @var string
	 */
	public string $key = '';

	/**
	 * Translated template name, such as "Classic Rules".
	 *
	 * @since 5.3.0
	 *
	 * @var string
	 */
	public string $label = '';

	/**
	 * Translated one-sentence description of how the template looks.
	 *
	 * @since 5.3.0
	 *
	 * @var string
	 */
	public string $description = '';

	/**
	 * What the template is written for: a course, quiz or group post type key from `LDLMS_Post_Types`.
	 *
	 * @since 5.3.0
	 *
	 * @var string
	 */
	public string $context = '';

	/**
	 * The template's document.
	 *
	 * @since 5.3.0
	 *
	 * @var Document
	 */
	public Document $document;
}
