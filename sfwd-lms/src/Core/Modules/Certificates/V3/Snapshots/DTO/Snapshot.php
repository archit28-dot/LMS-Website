<?php
/**
 * Certificate template snapshot.
 *
 * @since 5.3.0
 *
 * @package LearnDash\Core
 */

namespace LearnDash\Core\Modules\Certificates\V3\Snapshots\DTO;

use LearnDash\Core\Modules\Certificates\V3\Template\DTO\Document;
use Learndash_DTO;

/**
 * A stored snapshot: its row ID and the template document it holds, in the current shape.
 *
 * @since 5.3.0
 */
final class Snapshot extends Learndash_DTO {
	/**
	 * Properties are being cast to the specified type on construction.
	 *
	 * @since 5.3.0
	 *
	 * @var array<string, string>
	 */
	protected $cast = [
		'id'       => 'int',
		'document' => Document::class,
	];

	/**
	 * Row ID.
	 *
	 * @since 5.3.0
	 *
	 * @var int
	 */
	public int $id = 0;

	/**
	 * Template document.
	 *
	 * @since 5.3.0
	 *
	 * @var Document
	 */
	public Document $document;
}
