<?php
/**
 * Certificate template QR element.
 *
 * @since 5.3.0
 *
 * @package LearnDash\Core
 */

namespace LearnDash\Core\Modules\Certificates\V3\Template\DTO\Elements;

use Closure;
use LearnDash\Core\Modules\Certificates\V3\Template\DTO\Page;
use LearnDash\Core\Utilities\Cast;

/**
 * Certificate template QR element: a square code that encodes a link, drawn in a color over a background color.
 *
 * @since 5.3.0
 */
final class QR extends Element {
	/**
	 * Token that stands for the certificate's verification link.
	 *
	 * @since 5.3.0
	 *
	 * @var string
	 */
	private const VERIFICATION_LINK_TOKEN = '{certificate.verification_link}';

	/**
	 * Property casts.
	 *
	 * @since 5.3.0
	 *
	 * @var array<string,string>
	 */
	protected $cast = [
		'id'         => 'string',
		'type'       => 'string',
		'name'       => 'string',
		'x'          => 'float',
		'y'          => 'float',
		'w'          => 'float',
		'url'        => 'string',
		'color'      => 'string',
		'background' => 'string',
	];

	/**
	 * Element type.
	 *
	 * @since 5.3.0
	 *
	 * @var string
	 */
	public string $type = 'qr';

	/**
	 * Link the code encodes.
	 *
	 * @since 5.3.0
	 *
	 * @var string
	 */
	public string $url = '';

	/**
	 * Color the code is drawn in.
	 *
	 * @since 5.3.0
	 *
	 * @var string
	 */
	public string $color = '#000000';

	/**
	 * Color behind the code and its margin, so it reads on any page background.
	 *
	 * @since 5.3.0
	 *
	 * @var string
	 */
	public string $background = '#ffffff';

	/**
	 * Keeps the element on the page and cleans the link for storage.
	 *
	 * A link that is exactly the verification link token is kept, since the renderer resolves and escapes it.
	 * Any other link is cleaned: one with a protocol WordPress does not allow, or one that is not a URL, becomes empty.
	 *
	 * @since 5.3.0
	 *
	 * @param Page $page Page the element sits on.
	 *
	 * @return self
	 */
	public function fit( Page $page ): self {
		parent::fit( $page );

		if ( self::VERIFICATION_LINK_TOKEN !== $this->url ) {
			$this->url = esc_url_raw( $this->url );
		}

		return $this;
	}

	/**
	 * Returns a copy of the element with its link passed through the callback.
	 *
	 * @since 5.3.0
	 *
	 * @param Closure $map Gets the text and returns it changed.
	 *
	 * @return self
	 */
	public function map_text( Closure $map ): self {
		$qr = clone $this;

		$qr->url = Cast::to_string( $map( $this->url ) );

		return $qr;
	}
}
