<?php
/**
 * Nonce of a certificate link.
 *
 * @since 5.3.3
 *
 * @package LearnDash\Core
 */

namespace LearnDash\Core\Modules\Certificates\Legacy;

use LearnDash\Core\Modules\Certificates\V3\Credentials\Entity_Type;

/**
 * Creates and verifies the nonce carried by a course, group or quiz certificate link.
 *
 * The nonce action separates its parts and includes the certificate type, so that different combinations
 * of IDs, such as course 12 with user 345 and course 123 with user 45, never share a nonce.
 *
 * @since 5.3.3
 */
final class Link_Nonce {
	/**
	 * Creates the nonce for a certificate link.
	 *
	 * @since 5.3.3
	 *
	 * @param Entity_Type $type      Certificate type.
	 * @param int         $post_id      ID of the course, group or quiz.
	 * @param int         $cert_user_id ID of the user the certificate is for.
	 * @param int         $view_user_id ID of the user viewing the certificate.
	 *
	 * @return string
	 */
	public function create( Entity_Type $type, int $post_id, int $cert_user_id, int $view_user_id ): string {
		return wp_create_nonce( $this->get_action( $type, $post_id, $cert_user_id, $view_user_id ) );
	}

	/**
	 * Returns whether a nonce is valid for a certificate link.
	 *
	 * @since 5.3.3
	 *
	 * @param string      $nonce        Nonce from the link.
	 * @param Entity_Type $type      Certificate type.
	 * @param int         $post_id      ID of the course, group or quiz.
	 * @param int         $cert_user_id ID of the user the certificate is for.
	 * @param int         $view_user_id ID of the user viewing the certificate.
	 *
	 * @return bool
	 */
	public function verify( string $nonce, Entity_Type $type, int $post_id, int $cert_user_id, int $view_user_id ): bool {
		return false !== wp_verify_nonce( $nonce, $this->get_action( $type, $post_id, $cert_user_id, $view_user_id ) );
	}

	/**
	 * Gets the nonce action.
	 *
	 * @since 5.3.3
	 *
	 * @param Entity_Type $type      Certificate type.
	 * @param int         $post_id      ID of the course, group or quiz.
	 * @param int         $cert_user_id ID of the user the certificate is for.
	 * @param int         $view_user_id ID of the user viewing the certificate.
	 *
	 * @return string
	 */
	private function get_action( Entity_Type $type, int $post_id, int $cert_user_id, int $view_user_id ): string {
		return sprintf( 'learndash_certificate_%s_%d_user_%d_view_%d', $type->getValue(), $post_id, $cert_user_id, $view_user_id );
	}
}
