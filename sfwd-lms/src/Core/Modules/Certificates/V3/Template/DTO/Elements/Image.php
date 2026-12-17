<?php
/**
 * Certificate template image element.
 *
 * @since 5.3.0
 *
 * @package LearnDash\Core
 */

namespace LearnDash\Core\Modules\Certificates\V3\Template\DTO\Elements;

use LearnDash\Core\Modules\Certificates\V3\Template\DTO\Page;

/**
 * Certificate template image element: an attachment drawn at its own ratio.
 *
 * @since 5.3.0
 */
final class Image extends Element {
	/**
	 * Property casts.
	 *
	 * @since 5.3.0
	 *
	 * @var array<string,string>
	 */
	protected $cast = [
		'id'            => 'string',
		'type'          => 'string',
		'name'          => 'string',
		'x'             => 'float',
		'y'             => 'float',
		'w'             => 'float',
		'attachment_id' => 'int',
		'opacity'       => 'float',
	];

	/**
	 * Element type.
	 *
	 * @since 5.3.0
	 *
	 * @var string
	 */
	public string $type = 'image';

	/**
	 * Attachment ID. 0 when none.
	 *
	 * @since 5.3.0
	 *
	 * @var int
	 */
	public int $attachment_id = 0;

	/**
	 * Opacity from 0 to 1.
	 *
	 * @since 5.3.0
	 *
	 * @var float
	 */
	public float $opacity = 1.0;

	/**
	 * Keeps the element on the page and its opacity between 0 and 1, rounded to 0.01.
	 *
	 * The attachment is not checked: an element naming an attachment the site no longer has is read unchanged.
	 *
	 * @since 5.3.0
	 *
	 * @param Page $page Page the element sits on.
	 *
	 * @return self
	 */
	public function fit( Page $page ): self {
		parent::fit( $page );

		$this->opacity = min( max( round( $this->opacity, 2 ), 0.0 ), 1.0 );

		return $this;
	}
}
