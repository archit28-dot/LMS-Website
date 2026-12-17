<?php
/**
 * Counts the published certificates each engine built.
 *
 * @since 5.3.0
 *
 * @package LearnDash\Core
 */

namespace LearnDash\Core\Modules\Certificates\Engines;

use LDLMS_Post_Types;
use LearnDash\Core\Models\Certificate;
use LearnDash\Core\Utilities\Cast;
use StellarWP\Learndash\StellarWP\DB\DB;
use WP_Post;

/**
 * Counts the published certificates each engine built.
 *
 * @since 5.3.0
 */
class Counter {
	/**
	 * Number of certificates read and resolved at a time.
	 *
	 * @since 5.3.0
	 *
	 * @var int
	 */
	private const BATCH_SIZE = 100;

	/**
	 * Certificate engine resolver.
	 *
	 * @since 5.3.0
	 *
	 * @var Resolver
	 */
	private Resolver $resolver;

	/**
	 * Constructor.
	 *
	 * @since 5.3.0
	 *
	 * @param Resolver $resolver Certificate engine resolver.
	 */
	public function __construct( Resolver $resolver ) {
		$this->resolver = $resolver;
	}

	/**
	 * Returns how many published certificates resolve to each engine.
	 *
	 * Each certificate counts under the engine it resolves to, so one with no content and no featured image counts under
	 * the site's default engine. The certificates are read and resolved 100 at a time, in ID order.
	 *
	 * @since 5.3.0
	 *
	 * @return array<string,int> Count by engine value: `v1`, `v2` and `v3`, each present.
	 */
	public function count(): array {
		$counts = [
			Engine::V1()->getValue() => 0,
			Engine::V2()->getValue() => 0,
			Engine::V3()->getValue() => 0,
		];

		$post_type = Cast::to_string( learndash_get_post_type_slug( LDLMS_Post_Types::CERTIFICATE ) );
		$after_id  = 0;

		do {
			$ids = $this->next_ids( $post_type, $after_id );

			if ( empty( $ids ) ) {
				break;
			}

			$posts = get_posts(
				[
					'post_type'              => $post_type,
					'post_status'            => 'publish',
					'post__in'               => $ids,
					'orderby'                => 'post__in',
					'posts_per_page'         => count( $ids ),
					'no_found_rows'          => true,
					'update_post_term_cache' => false,
				]
			);

			foreach ( Certificate::create_many_from_posts( $posts ) as $certificate ) {
				++$counts[ $this->resolver->resolve( $certificate )->getValue() ];
			}

			$this->release( $posts );

			$after_id      = Cast::to_int( end( $ids ) );
			$is_full_batch = count( $ids ) === self::BATCH_SIZE;
		} while ( $is_full_batch );

		return $counts;
	}

	/**
	 * Returns the IDs of the next published certificates above an ID, in ID order, at most one batch of them.
	 *
	 * @since 5.3.0
	 *
	 * @param string $post_type Certificate post type.
	 * @param int    $after_id  ID the batch starts above.
	 *
	 * @return int[]
	 */
	private function next_ids( string $post_type, int $after_id ): array {
		return array_map(
			[ Cast::class, 'to_int' ],
			DB::get_col(
				DB::table( 'posts' )
					->select( 'ID' )
					->where( 'post_type', $post_type )
					->where( 'post_status', 'publish' )
					->where( 'ID', $after_id, '>' )
					->orderBy( 'ID', 'ASC' )
					->limit( self::BATCH_SIZE )
					->getSQL()
			)
		);
	}

	/**
	 * Removes a batch's posts and post meta from the object cache when that cache lasts only for this request, so the
	 * batches read before the last do not stay in memory. A persistent object cache keeps them for later requests.
	 *
	 * @since 5.3.0
	 *
	 * @param WP_Post[] $posts Batch of certificate posts.
	 *
	 * @return void
	 */
	private function release( array $posts ): void {
		if ( wp_using_ext_object_cache() ) {
			return;
		}

		foreach ( $posts as $post ) {
			wp_cache_delete( $post->ID, 'posts' );
			wp_cache_delete( $post->ID, 'post_meta' );
		}
	}
}
