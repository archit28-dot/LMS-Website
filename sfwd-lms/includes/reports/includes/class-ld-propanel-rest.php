<?php
/**
 * REST API functionality.
 *
 * @since 4.17.0
 *
 * @package LearnDash
 */

use LearnDash\Core\Utilities\Cast;

defined( 'ABSPATH' ) || die;

/**
 * Class LearnDash_ProPanel_REST
 *
 * API functionality.
 *
 * @since 4.17.0
 */
class LearnDash_ProPanel_REST {
	protected static $instance;

	/**
	 * Returns the *Singleton* instance of this class.
	 *
	 * @since 4.17.0
	 *
	 * @return LearnDash_ProPanel_REST The *Singleton* instance.
	 */
	public static function get_instance() {
		if ( null === static::$instance ) {
			static::$instance = new static();
		}

		return static::$instance;
	}

	/**
	 * Override class function for 'this'.
	 *
	 * @return LearnDash_ProPanel_REST  Reference to the current instance.
	 */
	static function this() {
		return self::$instance;
	}

	/**
	 * LearnDash_ProPanel_REST constructor.
	 *
	 * @since 4.17.0
	 */
	function __construct() {
		add_action( 'rest_api_init', array( $this, 'add_endpoints' ) ); }

	/**
	 * Adds REST API endpoints
	 *
	 * @since 4.17.0
	 *
	 * @return void
	 */
	public function add_endpoints() {
		register_rest_route(
			'ld-propanel/v1',
			'/gutenberg-get-posts/',
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'gutenberg_get_posts' ),
				'args'                => array(
					's'         => array(
						'required' => true,
					),
					'post_type' => array(
						'required' => true,
					),
					'offset'    => array(),
					'per_page'  => array(),
				),
				'permission_callback' => function ( $request ) {
					return current_user_can( 'edit_posts' );
				},
			)
		);

		register_rest_route(
			'ld-propanel/v1',
			'/gutenberg-get-post/',
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'gutenberg_get_post' ),
				'args'                => array(
					'id' => array(
						'required' => true,
					),
				),
				'permission_callback' => function ( $request ) {
					return current_user_can( 'edit_posts' );
				},
			)
		);

		register_rest_route(
			'ld-propanel/v1',
			'/gutenberg-get-users/',
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'gutenberg_get_users' ),
				'args'                => array(
					's'        => array(
						'required' => true,
					),
					'offset'   => array(),
					'per_page' => array(),
				),
				'permission_callback' => function ( $request ) {
					return current_user_can( 'edit_posts' );
				},
			)
		);

		register_rest_route(
			'ld-propanel/v1',
			'/gutenberg-get-user/',
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'gutenberg_get_user' ),
				'args'                => array(
					'id' => array(
						'required' => true,
					),
				),
				'permission_callback' => function ( $request ) {
					return current_user_can( 'edit_posts' );
				},
			)
		);  }

	/**
	 * Returns a list of Posts to be used within the Gutenberg Block
	 *
	 * @since 4.17.0
	 *
	 * @param WP_REST_Request $request   Request Object.
	 *
	 * @return WP_REST_Response            Response Object.
	 */
	public function gutenberg_get_posts( $request ) {
		$post_type = $request->get_param( 'post_type' );

		if ( ! in_array( $post_type, $this->get_searchable_post_types(), true ) ) {
			return new WP_REST_Response(
				[
					'options' => [],
					'hasMore' => false,
					'total'   => 0,
				]
			);
		}

		try {
			$query_args = array(
				'post_type' => $post_type,
				's'         => $request->get_param( 's' ),
			);

			$total_query = new WP_Query(
				array_merge(
					$query_args,
					array(
						'posts_per_page' => -1,
						'fields'         => 'ids',
					)
				)
			);

			$total = count( $total_query->posts );

			$per_page = $request->get_param( 'per_page' );
			$per_page = ( $per_page ) ? (int) $per_page : 10;

			$offset = $request->get_param( 'offset' );
			$offset = ( $offset ) ? (int) $offset : 0;

			$results = new WP_Query(
				array_merge(
					$query_args,
					array(
						'offset'         => $offset,
						'posts_per_page' => $per_page,
						'orderby'        => 'title',
						'order'          => 'ASC',
					)
				)
			);

			$has_more = false;
			$options  = array();

			if ( $results->have_posts() ) {
				$posts = wp_list_pluck( $results->posts, 'post_title', 'ID' );

				// Converts the data to something that our Select field will tolerate.
				$options = array_values(
					array_map(
						function ( $key, $value ) {
							return array(
								'value' => $key,
								'label' => $value,
							);
						},
						array_keys( $posts ),
						$posts
					)
				);

				$processed_count = count( $results->posts ) + $offset;

				// Check if there are more to be found.
				if ( $processed_count < $total ) {
					$has_more = true;
				}
			}

			return new WP_REST_Response(
				array(
					'options' => $options,
					'hasMore' => $has_more,
					'total'   => (int) $total,
				)
			);
		} catch ( Exception $exception ) {
			return new WP_REST_Response(
				array(
					'options' => array(),
					'hasMore' => false,
				),
				500
			);
		}   }

	/**
	 * Returns a specific Post to be used when populating a default value
	 *
	 * @since 4.17.0
	 *
	 * @param WP_REST_Request $request Request Object.
	 *
	 * @return WP_REST_Response Response Object.
	 */
	public function gutenberg_get_post( $request ) {
		$post_id = Cast::to_int( $request->get_param( 'id' ) );

		// get_post() returns the global post for an ID of 0, so reject it here.
		$post = $post_id > 0 ? get_post( $post_id ) : null;

		if ( ! $post instanceof WP_Post ) {
			return new WP_REST_Response(
				[
					'post' => [],
				]
			);
		}

		/**
		 * The saved ID is always returned so the block keeps its value. The title is only
		 * included when the current user can read the post.
		 */
		return new WP_REST_Response(
			[
				'post' => [
					'value' => $post->ID,
					'label' => current_user_can( 'read_post', $post->ID )
						? $post->post_title
						: $this->get_id_label( $post->ID ),
				],
			]
		);
	}

	/**
	 * Returns a list of Users to be used within the Gutenberg Block
	 *
	 * @since 4.17.0
	 *
	 * @param WP_REST_Request $request Request Object.
	 *
	 * @return WP_REST_Response Response Object.
	 */
	public function gutenberg_get_users( $request ) {
		$searchable_user_ids = $this->get_searchable_user_ids();

		if ( [] === $searchable_user_ids ) {
			return new WP_REST_Response(
				[
					'options' => [],
					'hasMore' => false,
					'total'   => 0,
				]
			);
		}

		try {
			$query_args = array(
				'search' => "*{$request->get_param( 's' )}*",
			);

			if ( is_array( $searchable_user_ids ) ) {
				$query_args['include'] = $searchable_user_ids;
			}

			$total_query = new WP_User_Query(
				array_merge(
					$query_args,
					array(
						'number' => -1,
						'fields' => 'ID',
					)
				)
			);

			$total = $total_query->get_total();

			$per_page = $request->get_param( 'per_page' );
			$per_page = ( $per_page ) ? (int) $per_page : 10;

			$offset = $request->get_param( 'offset' );
			$offset = ( $offset ) ? (int) $offset : 0;

			$current_query = new WP_User_Query(
				array_merge(
					$query_args,
					array(
						'offset' => $offset,
						'number' => $per_page,
					)
				)
			);

			$has_more = false;
			$options  = array();

			if ( $results = $current_query->get_results() ) {
				// Converts the data to something that our Select field will tolerate.
				$options = array_map(
					function ( WP_User $user ) {
						return array(
							'value' => $user->ID,
							'label' => $this->get_user_label( $user ),
						);
					},
					array_values(
						array_filter(
							$results,
							function ( $user ) {
								return $user instanceof WP_User;
							}
						)
					)
				);

				$processed_count = count( $results ) + $offset;

				// Check if there are more to be found.
				if ( $processed_count < $total ) {
					$has_more = true;
				}
			}

			return new WP_REST_Response(
				array(
					'options' => $options,
					'hasMore' => $has_more,
					'total'   => (int) $total,
				)
			);
		} catch ( Exception $exception ) {
			return new WP_REST_Response(
				array(
					'options' => array(),
					'hasMore' => false,
				),
				500
			);
		}   }

	/**
	 * Returns a specific User to be used when populating a default value
	 *
	 * @since 4.17.0
	 *
	 * @param WP_REST_Request $request Request Object.
	 *
	 * @return WP_REST_Response Response Object.
	 */
	public function gutenberg_get_user( $request ) {
		$user = get_user_by( 'id', Cast::to_int( $request->get_param( 'id' ) ) );

		if ( ! $user instanceof WP_User ) {
			return new WP_REST_Response(
				[
					'user' => [],
				]
			);
		}

		/**
		 * The saved ID is always returned so the block keeps its value. The username is only
		 * included when the current user could find this user through the search endpoint.
		 */
		return new WP_REST_Response(
			[
				'user' => [
					'value' => $user->ID,
					'label' => $this->can_search_user( $user->ID )
						? $this->get_user_label( $user )
						: $this->get_id_label( $user->ID ),
				],
			]
		);
	}

	/**
	 * Returns the post types the post search endpoint accepts.
	 *
	 * These are the post types the ProPanel blocks filter by.
	 *
	 * @since 5.3.3
	 *
	 * @return string[]
	 */
	private function get_searchable_post_types(): array {
		return [
			Cast::to_string( learndash_get_post_type_slug( LDLMS_Post_Types::COURSE ) ),
			Cast::to_string( learndash_get_post_type_slug( LDLMS_Post_Types::GROUP ) ),
		];
	}

	/**
	 * Returns the IDs of the users the current user may search for.
	 *
	 * Users with the `list_users` capability may search all users. Group Leaders may search
	 * the users in the groups they lead. Everyone else may search no users.
	 *
	 * @since 5.3.3
	 *
	 * @return int[]|null The user IDs, or null when the current user may search all users.
	 */
	private function get_searchable_user_ids(): ?array {
		if ( current_user_can( 'list_users' ) ) {
			return null;
		}

		if ( ! learndash_is_group_leader_user( get_current_user_id() ) ) {
			return [];
		}

		return array_values(
			array_map(
				'absint',
				learndash_get_group_leader_groups_users( get_current_user_id() )
			)
		);
	}

	/**
	 * Checks whether the current user may search for a user.
	 *
	 * @since 5.3.3
	 *
	 * @param int $user_id User ID.
	 *
	 * @return bool
	 */
	private function can_search_user( int $user_id ): bool {
		$searchable_user_ids = $this->get_searchable_user_ids();

		if ( null === $searchable_user_ids ) {
			return true;
		}

		return in_array( $user_id, $searchable_user_ids, true );
	}

	/**
	 * Returns the dropdown label for a user.
	 *
	 * @since 5.3.3
	 *
	 * @param WP_User $user User.
	 *
	 * @return string
	 */
	private function get_user_label( WP_User $user ): string {
		return sprintf( '%s (#%d)', $user->user_login, $user->ID );
	}

	/**
	 * Returns the dropdown label for an ID whose name the current user may not see.
	 *
	 * @since 5.3.3
	 *
	 * @param int $id Post or user ID.
	 *
	 * @return string
	 */
	private function get_id_label( int $id ): string {
		return sprintf( '#%d', $id );
	}
}
