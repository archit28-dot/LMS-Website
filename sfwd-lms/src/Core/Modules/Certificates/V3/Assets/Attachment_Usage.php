<?php
/**
 * Certificate attachment usage.
 *
 * @since 5.3.0
 *
 * @package LearnDash\Core
 */

namespace LearnDash\Core\Modules\Certificates\V3\Assets;

use LearnDash\Core\Utilities\Cast;
use WP_Query;

/**
 * Finds which certificate templates and how many issued certificates use attachments.
 *
 * @since 5.3.0
 */
final class Attachment_Usage {
	/**
	 * Certificate asset repository.
	 *
	 * @since 5.3.0
	 *
	 * @var Repository
	 */
	private Repository $assets;

	/**
	 * Constructor.
	 *
	 * @since 5.3.0
	 *
	 * @param Repository $assets Certificate asset repository.
	 */
	public function __construct( Repository $assets ) {
		$this->assets = $assets;
	}

	/**
	 * Returns the usage of each attachment, keyed by attachment ID, with one entry per ID given.
	 *
	 * An ID that is not an attachment gets an empty entry and is left out of the queries, so a document that names
	 * another post's ID by hand does not report usage for it. The certificates listed are the ones whose template names
	 * the attachment now. The count is of credentials issued on snapshots that name it, whatever state the certificate
	 * they were issued from is in.
	 *
	 * @since 5.3.0
	 *
	 * @param int[] $ids Attachment IDs.
	 *
	 * @throws Asset_Exception If the usage cannot be read.
	 *
	 * @return array<int, array{title: string, templates: array<int, array{id: int, title: string, status: string}>, issued: int}>
	 */
	public function for_attachments( array $ids ): array {
		$usage = [];
		$keys  = [];

		foreach ( $ids as $id ) {
			$id = Cast::to_int( $id );

			if ( $id < 1 ) {
				continue;
			}

			$is_attachment = 'attachment' === get_post_type( $id );

			$usage[ $id ] = [
				'title'     => $is_attachment ? Cast::to_string( get_post_field( 'post_title', $id ) ) : '',
				'templates' => [],
				'issued'    => 0,
			];

			if ( $is_attachment ) {
				$keys[] = (string) $id;
			}
		}

		foreach ( $this->assets->templates_using( Asset_Type::ATTACHMENT(), $keys ) as $row ) {
			$id = Cast::to_int( $row['asset_key'] );

			if ( isset( $usage[ $id ] ) ) {
				$usage[ $id ]['templates'][] = [
					'id'     => $row['id'],
					'title'  => $row['title'],
					'status' => $row['status'],
				];
			}
		}

		foreach ( $this->assets->credentials_using( Asset_Type::ATTACHMENT(), $keys ) as $key => $issued ) {
			$id = Cast::to_int( $key );

			if ( isset( $usage[ $id ] ) ) {
				$usage[ $id ]['issued'] = $issued;
			}
		}

		return $usage;
	}

	/**
	 * Returns the IDs of every attachment in the trash: what Empty Trash deletes.
	 *
	 * @since 5.3.0
	 *
	 * @return int[]
	 */
	public function trashed_ids(): array {
		$query = new WP_Query(
			[
				'post_type'      => 'attachment',
				'post_status'    => 'trash',
				'fields'         => 'ids',
				'posts_per_page' => -1,
				'no_found_rows'  => true,
				'orderby'        => 'ID',
				'order'          => 'ASC',
			]
		);

		return array_map( [ Cast::class, 'to_int' ], $query->posts );
	}
}
