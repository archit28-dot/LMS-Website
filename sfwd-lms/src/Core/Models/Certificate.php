<?php
/**
 * This class provides the easy way to operate a certificate.
 *
 * @since 4.21.0
 *
 * @package LearnDash\Core
 */

namespace LearnDash\Core\Models;

use LDLMS_Post_Types;
use LearnDash\Core\App;
use LearnDash\Core\Modules\Certificates\V2\Block_Based_Marks;
use LearnDash\Core\Modules\Certificates\V3\Template\DTO\Document;
use LearnDash\Core\Modules\Certificates\V3\Template\Storage\Repository;
use LearnDash\Core\Modules\Certificates\V3\Template\Storage\Template_Exception;
use LearnDash\Core\Utilities\Cast;

/**
 * Certificate model class.
 *
 * @since 4.21.0
 */
class Certificate extends Post {
	/**
	 * Post meta set on a certificate a template was saved to.
	 *
	 * @since 5.3.0
	 *
	 * @var string
	 */
	private const V3_META_KEY = '_ld_certificate_v3_template';

	/**
	 * Returns allowed post types.
	 *
	 * @since 4.21.0
	 *
	 * @return string[]
	 */
	public static function get_allowed_post_types(): array {
		return [
			LDLMS_Post_Types::get_post_type_slug( LDLMS_Post_Types::CERTIFICATE ),
		];
	}

	/**
	 * Returns the template document of a certificate built in the drag and drop builder.
	 *
	 * @since 5.3.0
	 *
	 * @throws Template_Exception If the document is stored at a schema version this version cannot read.
	 *
	 * @return Document|null The document at the current schema version, or null when the certificate holds no v3 document,
	 *                       such as a v1 or v2 certificate or one with no content yet. Reading never changes the post.
	 */
	public function get_template(): ?Document {
		return App::get( Repository::class )->read( $this->get_id() );
	}

	/**
	 * Returns whether the certificate has a template.
	 *
	 * Only the mark a save leaves is read, so the content is not decoded. A template at a schema version this version
	 * cannot read counts, as the version that saved it left the same mark.
	 *
	 * @since 5.3.0
	 *
	 * @return bool
	 */
	public function has_template(): bool {
		return Cast::to_bool( $this->getAttribute( self::V3_META_KEY ) );
	}

	/**
	 * Saves the template document of a certificate, replacing the one it holds, and marks it as a v3 certificate.
	 *
	 * @since 5.3.0
	 *
	 * @param Document $document Template document.
	 *
	 * @throws Template_Exception If the certificate holds content that is not a v3 document, so it is not overwritten, or
	 *                            the document cannot be saved.
	 *
	 * @return void
	 */
	public function save_template( Document $document ): void {
		App::get( Repository::class )->write( $this->get_id(), $document );

		$this->mark_v3();
	}

	/**
	 * Marks the certificate as one a template was saved to.
	 *
	 * @since 5.3.0
	 *
	 * @return void
	 */
	private function mark_v3(): void {
		$this->set_meta( self::V3_META_KEY, 1 );

		// A new certificate gets the block-based meta while the default engine is v2, and it would resolve to v2.
		App::get( Block_Based_Marks::class )->remove_mark( $this->get_id() );
	}
}
