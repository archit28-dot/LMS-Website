<?php
/**
 * Certificate template divider element.
 *
 * @since 5.3.0
 *
 * @package LearnDash\Core
 */

namespace LearnDash\Core\Modules\Certificates\V3\Template\DTO\Elements;

use LearnDash\Core\Modules\Certificates\V3\Template\DTO\Page;

/**
 * Certificate template divider element: a horizontal line with a thickness and a color.
 *
 * @since 5.3.0
 */
final class Divider extends Element {
	/**
	 * Property casts.
	 *
	 * @since 5.3.0
	 *
	 * @var array<string,string>
	 */
	protected $cast = [
		'id'        => 'string',
		'type'      => 'string',
		'name'      => 'string',
		'x'         => 'float',
		'y'         => 'float',
		'w'         => 'float',
		'thickness' => 'float',
		'color'     => 'string',
	];

	/**
	 * Element type.
	 *
	 * @since 5.3.0
	 *
	 * @var string
	 */
	public string $type = 'divider';

	/**
	 * Line thickness in millimeters.
	 *
	 * @since 5.3.0
	 *
	 * @var float
	 */
	public float $thickness = 0.5;

	/**
	 * Line color. The default is a mid gray, lighter than text but darker than the editor's snap grid.
	 *
	 * @since 5.3.0
	 *
	 * @var string
	 */
	public string $color = '#757575';

	/**
	 * Keeps the element on the page and the thickness between 0.1 and 5 mm, rounded to 0.01 mm.
	 *
	 * @since 5.3.0
	 *
	 * @param Page $page Page the element sits on.
	 *
	 * @return self
	 */
	public function fit( Page $page ): self {
		parent::fit( $page );

		$this->thickness = min( max( round( $this->thickness, 2 ), 0.1 ), 5.0 );

		return $this;
	}
}
