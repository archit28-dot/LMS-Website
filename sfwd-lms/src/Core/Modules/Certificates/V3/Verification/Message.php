<?php
/**
 * Verification link in the certificate notice.
 *
 * @since 5.3.0
 *
 * @package LearnDash\Core
 */

namespace LearnDash\Core\Modules\Certificates\V3\Verification;

use LDLMS_Post_Types;
use LearnDash\Core\Modules\Certificates\V3\Credentials\Entity_Type;
use LearnDash\Core\Modules\Certificates\V3\Endpoints\Verification;
use LearnDash\Core\Utilities\Cast;

/**
 * Adds the verification link to the certificate notice on course and group pages.
 *
 * @since 5.3.0
 */
final class Message {
	/**
	 * Verification endpoint.
	 *
	 * @since 5.3.0
	 *
	 * @var Verification
	 */
	private Verification $endpoint;

	/**
	 * Constructor.
	 *
	 * @since 5.3.0
	 *
	 * @param Verification $endpoint Verification endpoint.
	 */
	public function __construct( Verification $endpoint ) {
		$this->endpoint = $endpoint;
	}

	/**
	 * Adds the verification sentence to a course or group certificate notice's message.
	 *
	 * A quiz's notice is left alone, since it does not name the attempt its credential is for.
	 *
	 * @since 5.3.0
	 *
	 * @param mixed $message Notice message.
	 * @param mixed $post_id ID of the course, group or quiz the certificate is for.
	 * @param mixed $user_id User ID.
	 *
	 * @return mixed
	 */
	public function filter_message( $message, $post_id, $user_id ) {
		if ( ! is_string( $message ) ) {
			return $message;
		}

		$post_id     = Cast::to_int( $post_id );
		$entity_type = $this->find_entity_type( $post_id );

		if ( $entity_type === null ) {
			return $message;
		}

		$url = $this->endpoint->get_url_for( Cast::to_int( $user_id ), $entity_type, $post_id );

		if ( $url === '' ) {
			return $message;
		}

		return $message . ' ' . $this->sentence( $url );
	}

	/**
	 * Returns the entity type of a course or group, or null for any other post.
	 *
	 * @since 5.3.0
	 *
	 * @param int $post_id Post ID.
	 *
	 * @return Entity_Type|null
	 */
	private function find_entity_type( int $post_id ): ?Entity_Type {
		$post_type = get_post_type( $post_id );

		if ( $post_type === learndash_get_post_type_slug( LDLMS_Post_Types::COURSE ) ) {
			return Entity_Type::COURSE();
		}

		if ( $post_type === learndash_get_post_type_slug( LDLMS_Post_Types::GROUP ) ) {
			return Entity_Type::GROUP();
		}

		return null;
	}

	/**
	 * Returns the sentence that links to the verification page.
	 *
	 * @since 5.3.0
	 *
	 * @param string $url Verification URL.
	 *
	 * @return string
	 */
	private function sentence( string $url ): string {
		return sprintf(
			// translators: %s: Link to the certificate's verification page, labelled "verification page".
			esc_html__( 'Anyone can check that it is authentic on its %s.', 'learndash' ),
			sprintf(
				'<a href="%1$s" target="_blank">%2$s</a>',
				esc_url( $url ),
				esc_html__( 'verification page', 'learndash' )
			)
		);
	}
}
