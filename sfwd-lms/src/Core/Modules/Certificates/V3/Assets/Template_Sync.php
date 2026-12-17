<?php
/**
 * Certificate template asset sync.
 *
 * @since 5.3.0
 *
 * @package LearnDash\Core
 */

namespace LearnDash\Core\Modules\Certificates\V3\Assets;

use LearnDash\Core\Models\Certificate;
use LearnDash\Core\Modules\Certificates\V3\Credentials\Logger;
use LearnDash\Core\Modules\Certificates\V3\Template\Attachments;
use LearnDash\Core\Modules\Certificates\V3\Template\Fonts;
use LearnDash\Core\Modules\Certificates\V3\Template\Storage\Template_Exception;
use LearnDash\Core\Utilities\Cast;

/**
 * Keeps the record of the attachments and font families each certificate's template names in step with the certificate.
 *
 * @since 5.3.0
 */
final class Template_Sync {
	/**
	 * Statuses of a certificate whose assets are recorded: the ones the image and font delete warnings list.
	 *
	 * @since 5.3.0
	 *
	 * @var string[]
	 */
	private const RECORDED_STATUSES = [ 'publish', 'future', 'draft', 'pending', 'private' ];

	/**
	 * Reads the attachments a document names.
	 *
	 * @since 5.3.0
	 *
	 * @var Attachments
	 */
	private Attachments $attachments;

	/**
	 * Reads the font families a document names.
	 *
	 * @since 5.3.0
	 *
	 * @var Fonts
	 */
	private Fonts $fonts;

	/**
	 * Certificate asset repository.
	 *
	 * @since 5.3.0
	 *
	 * @var Repository
	 */
	private Repository $assets;

	/**
	 * Certificates logger.
	 *
	 * @since 5.3.0
	 *
	 * @var Logger
	 */
	private Logger $logger;

	/**
	 * Constructor.
	 *
	 * @since 5.3.0
	 *
	 * @param Attachments $attachments Reads the attachments a document names.
	 * @param Fonts       $fonts       Reads the font families a document names.
	 * @param Repository  $assets      Certificate asset repository.
	 * @param Logger      $logger      Certificates logger.
	 */
	public function __construct( Attachments $attachments, Fonts $fonts, Repository $assets, Logger $logger ) {
		$this->attachments = $attachments;
		$this->fonts       = $fonts;
		$this->assets      = $assets;
		$this->logger      = $logger;
	}

	/**
	 * Replaces the attachments and font families recorded for a certificate with the ones its template names now.
	 *
	 * A certificate that is not in a recorded status, or whose content is not a v3 document, is left with none. A
	 * certificate whose template is stored at a schema version this version cannot read keeps the assets recorded
	 * before: its template can still name them, and the version that could read it recorded them. A post that is not a
	 * certificate is left alone.
	 *
	 * The template is read through the certificate, which resolves the template repository when it reads. The template
	 * repository calls this after it puts content back, so taking it in the constructor here would be a cycle.
	 *
	 * A failure to record is logged rather than thrown, so it never stops the save that triggered it. The attachments and
	 * the font families are recorded under one lock, and a failure to record one does not stop the other.
	 *
	 * @since 5.3.0
	 *
	 * @param mixed $post_id Post ID.
	 *
	 * @return void
	 */
	public function sync( $post_id ): void {
		$post_id     = Cast::to_int( $post_id );
		$certificate = Certificate::find( $post_id );

		if ( ! $certificate instanceof Certificate ) {
			return;
		}

		$ids      = [];
		$families = [];

		if ( in_array( get_post_status( $post_id ), self::RECORDED_STATUSES, true ) ) {
			try {
				$document = $certificate->get_template();
			} catch ( Template_Exception $e ) {
				return;
			}

			if ( $document ) {
				$ids      = $this->attachments->named_by( $document );
				$families = $this->fonts->named_by( $document );
			}
		}

		try {
			$this->assets->replace_types(
				Owner_Type::TEMPLATE(),
				$post_id,
				[
					[
						'type' => Asset_Type::ATTACHMENT(),
						'keys' => $ids,
					],
					[
						'type' => Asset_Type::FONT(),
						'keys' => $families,
					],
				]
			);
		} catch ( Asset_Exception $e ) {
			$this->logger->error(
				sprintf(
					'The assets of certificate %d could not be recorded. %s',
					$post_id,
					$e->getMessage()
				)
			);
		}
	}

	/**
	 * Deletes the record of the attachments and font families a permanently deleted certificate named. The attachments
	 * and fonts themselves are not touched.
	 *
	 * @since 5.3.0
	 *
	 * @param mixed $post_id Certificate post ID.
	 *
	 * @return void
	 */
	public function delete( $post_id ): void {
		try {
			$this->assets->delete_owners( Owner_Type::TEMPLATE(), [ Cast::to_int( $post_id ) ] );
		} catch ( Asset_Exception $e ) {
			$this->logger->error(
				sprintf(
					'The record of the assets deleted certificate %d named could not be deleted. %s',
					Cast::to_int( $post_id ),
					$e->getMessage()
				)
			);
		}
	}
}
