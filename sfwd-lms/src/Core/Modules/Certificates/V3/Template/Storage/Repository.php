<?php
/**
 * Certificate template repository.
 *
 * @since 5.3.0
 *
 * @package LearnDash\Core
 */

namespace LearnDash\Core\Modules\Certificates\V3\Template\Storage;

use LDLMS_Post_Types;
use LearnDash\Core\Modules\Certificates\V3\Assets\Template_Sync;
use LearnDash\Core\Modules\Certificates\V3\Json\Encoder;
use LearnDash\Core\Modules\Certificates\V3\Json\Encoding_Exception;
use LearnDash\Core\Modules\Certificates\V3\Template\DTO\Document;
use LearnDash\Core\Modules\Certificates\V3\Template\Migrations\Migrator;
use LearnDash\Core\Modules\Certificates\V3\Template\Migrations\Unsupported_Version_Exception;
use LearnDash\Core\Utilities\Cast;
use StellarWP\Learndash\StellarWP\DB\DB;
use WP_Post;

/**
 * Reads and writes the template document of a certificate, which is kept as JSON in the certificate post's content.
 *
 * This is the only class that knows where a document is stored. Callers hold a `Document`: the raw array exists only in
 * here, because the migrator needs the stored array before `Document::create()` drops the fields it no longer knows.
 *
 * @since 5.3.0
 */
final class Repository {
	/**
	 * Flags passed to `wp_json_encode()`.
	 *
	 * The hex flags write `<`, `&`, `'` and `"` as escape sequences, so the stored content holds nothing that the filters
	 * WordPress runs on the content of a user without the `unfiltered_html` capability would rewrite.
	 *
	 * @since 5.3.0
	 *
	 * @var int
	 */
	private const FLAGS = JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT;

	/**
	 * JSON encoder.
	 *
	 * @since 5.3.0
	 *
	 * @var Encoder
	 */
	private Encoder $encoder;

	/**
	 * Template document migrator.
	 *
	 * @since 5.3.0
	 *
	 * @var Migrator
	 */
	private Migrator $migrator;

	/**
	 * Keeps the record of the attachments a certificate's template names in step with it.
	 *
	 * @since 5.3.0
	 *
	 * @var Template_Sync
	 */
	private Template_Sync $template_sync;

	/**
	 * Constructor.
	 *
	 * @since 5.3.0
	 *
	 * @param Encoder       $encoder       JSON encoder.
	 * @param Migrator      $migrator      Template document migrator.
	 * @param Template_Sync $template_sync Keeps the record of the attachments a certificate's template names in step with it.
	 */
	public function __construct( Encoder $encoder, Migrator $migrator, Template_Sync $template_sync ) {
		$this->encoder       = $encoder;
		$this->migrator      = $migrator;
		$this->template_sync = $template_sync;
	}

	/**
	 * Returns the document stored in a certificate, at the current schema version.
	 *
	 * Reading never changes the post.
	 *
	 * @since 5.3.0
	 *
	 * @param int $certificate_id Certificate post ID.
	 *
	 * @throws Template_Exception If the document is stored at a schema version this version cannot read.
	 *
	 * @return Document|null The document, or null when the post is not a certificate or its content is not a v3 document.
	 */
	public function read( int $certificate_id ): ?Document {
		$post = $this->certificate_post( $certificate_id );

		if ( ! $post instanceof WP_Post ) {
			return null;
		}

		$stored = $this->decode( $post->post_content );

		if ( $stored === null ) {
			return null;
		}

		try {
			return $this->migrator->migrate( $stored );
		} catch ( Unsupported_Version_Exception $e ) {
			// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- The previous exception is not output.
			throw new Template_Exception( 'The certificate template is stored at a version this version cannot read.', 0, $e );
		}
	}

	/**
	 * Writes the document of a certificate, replacing the one stored.
	 *
	 * Only a certificate whose content is empty or already a v3 document is written, so a certificate built in another
	 * engine is never overwritten.
	 *
	 * A filter on the content can rewrite what `wp_update_post()` saves, so the saved content is read back and compared
	 * with the document that was written. When it differs, the previous content is restored, so the certificate is left
	 * as it was and can be saved again.
	 *
	 * @since 5.3.0
	 *
	 * @param int      $certificate_id Certificate post ID.
	 * @param Document $document       Template document.
	 *
	 * @throws Template_Exception If the post is not a certificate, holds content that is not a v3 document, cannot be
	 *                            encoded or updated, or is saved as something other than the document.
	 *
	 * @return void
	 */
	public function write( int $certificate_id, Document $document ): void {
		$post = $this->certificate_post( $certificate_id );

		if ( ! $post instanceof WP_Post ) {
			throw new Template_Exception( 'The certificate template can only be saved to a certificate.' );
		}

		$previous = $post->post_content;

		if (
			trim( $previous ) !== ''
			&& $this->decode( $previous ) === null
		) {
			throw new Template_Exception( 'The certificate holds content that is not a v3 template, so it is not overwritten.' );
		}

		try {
			$json = $this->encoder->encode( $document->to_array(), self::FLAGS );
		} catch ( Encoding_Exception $e ) {
			// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- The previous exception is not output.
			throw new Template_Exception( 'The certificate template could not be encoded.', 0, $e );
		}

		// `wp_update_post()` strips slashes from what it is given, and the JSON holds backslashes.
		$result = wp_update_post(
			wp_slash(
				[
					'ID'           => $certificate_id,
					'post_content' => $json,
				]
			),
			true
		);

		if ( is_wp_error( $result ) ) {
			throw new Template_Exception( 'The certificate template could not be saved.' );
		}

		// The update cleaned the post cache, so this is the content as it was stored.
		$saved = get_post( $certificate_id );

		if (
			! $saved instanceof WP_Post
			|| $this->decode( $saved->post_content ) !== $this->decode( $json )
		) {
			$this->restore( $certificate_id, $previous );

			throw new Template_Exception( 'The certificate template was changed while it was saved, so it was not kept.' );
		}
	}

	/**
	 * Puts back the content a certificate had.
	 *
	 * This skips `wp_update_post()` on purpose: the filters that rewrote the content on the way in would rewrite what is
	 * put back as well. No post hook runs for it either, so the attachments the restored template names are recorded
	 * here.
	 *
	 * @since 5.3.0
	 *
	 * @param int    $certificate_id Certificate post ID.
	 * @param string $content        Post content.
	 *
	 * @return void
	 */
	private function restore( int $certificate_id, string $content ): void {
		DB::query(
			Cast::to_string(
				DB::prepare(
					'UPDATE %i SET post_content = %s WHERE ID = %d',
					DB::prefix( 'posts' ),
					$content,
					$certificate_id
				)
			)
		);

		clean_post_cache( $certificate_id );

		$this->template_sync->sync( $certificate_id );
	}

	/**
	 * Returns a certificate post.
	 *
	 * @since 5.3.0
	 *
	 * @param int $certificate_id Post ID.
	 *
	 * @return WP_Post|null The post, or null when there is no post with that ID or it is not a certificate.
	 */
	private function certificate_post( int $certificate_id ): ?WP_Post {
		// `get_post( 0 )` returns the post being displayed.
		if ( $certificate_id < 1 ) {
			return null;
		}

		$post = get_post( $certificate_id );

		if (
			! $post instanceof WP_Post
			|| $post->post_type !== learndash_get_post_type_slug( LDLMS_Post_Types::CERTIFICATE )
		) {
			return null;
		}

		return $post;
	}

	/**
	 * Decodes content into a raw v3 document.
	 *
	 * @since 5.3.0
	 *
	 * @param string $content Post content.
	 *
	 * @return array<string|int,mixed>|null The document, or null when the content is not a JSON object with an integer
	 *                                      version and a page.
	 */
	private function decode( string $content ): ?array {
		$data = json_decode( $content, true );

		if (
			! is_array( $data )
			|| ! is_int( $data['version'] ?? null )
			|| ! is_array( $data['page'] ?? null )
		) {
			return null;
		}

		return $data;
	}
}
