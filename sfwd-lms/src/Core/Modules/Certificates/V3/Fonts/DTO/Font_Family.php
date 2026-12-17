<?php
/**
 * A font family the certificate builder offers.
 *
 * @since 5.3.0
 *
 * @package LearnDash\Core
 */

namespace LearnDash\Core\Modules\Certificates\V3\Fonts\DTO;

use Learndash_DTO;

/**
 * A font family the certificate builder offers: its key, its label and the faces it has files for.
 *
 * @since 5.3.0
 */
final class Font_Family extends Learndash_DTO {
	/**
	 * The name of every face a family can have.
	 *
	 * @since 5.3.0
	 *
	 * @var string[]
	 */
	private const FACE_NAMES = [ 'regular', 'bold', 'italic', 'bold_italic' ];

	/**
	 * Property casts.
	 *
	 * @since 5.3.0
	 *
	 * @var array<string,string>
	 */
	protected $cast = [
		'key'   => 'string',
		'label' => 'string',
		'faces' => 'array',
	];

	/**
	 * Key a text element stores to name this family.
	 *
	 * @since 5.3.0
	 *
	 * @var string
	 */
	public string $key = '';

	/**
	 * Name shown to authors.
	 *
	 * @since 5.3.0
	 *
	 * @var string
	 */
	public string $label = '';

	/**
	 * Faces with a font file, keyed by a name `face_names()` lists, each with the file's path and URL.
	 *
	 * @since 5.3.0
	 *
	 * @var array<string,array{path:string,url:string}>
	 */
	public array $faces = [];

	/**
	 * Returns the name of every face a family can have: `regular`, `bold`, `italic` and `bold_italic`.
	 *
	 * @since 5.3.0
	 *
	 * @return string[]
	 */
	public static function face_names(): array {
		return self::FACE_NAMES;
	}

	/**
	 * Returns whether the family has a font file for a face.
	 *
	 * @since 5.3.0
	 *
	 * @param string $face Face name: `regular`, `bold`, `italic` or `bold_italic`.
	 *
	 * @return bool
	 */
	public function has_face( string $face ): bool {
		return isset( $this->faces[ $face ] );
	}

	/**
	 * Returns the family as the editor receives it: its key, its label and a URL for each face.
	 *
	 * Paths stay on the server, so each face is reduced to its URL.
	 *
	 * @since 5.3.0
	 *
	 * @return array{key:string,label:string,faces:array<string,string>}
	 */
	public function to_array(): array {
		return [
			'key'   => $this->key,
			'label' => $this->label,
			'faces' => array_map(
				static fn( array $face ): string => $face['url'],
				$this->faces
			),
		];
	}
}
