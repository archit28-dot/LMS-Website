<?php
/**
 * Settings the certificate builder editor opens with.
 *
 * @since 5.3.0
 *
 * @package LearnDash\Core
 */

namespace LearnDash\Core\Modules\Certificates\V3\Builder;

use LDLMS_Post_Types;
use LearnDash\Core\Models\Certificate;
use LearnDash\Core\Utilities\Cast;

/**
 * Settings the certificate builder editor opens with, localized as `learndashCertificatesV3`.
 *
 * Composes the top-level keys the editor reads. Each section builds its own key, and the screen state they share is
 * read here once.
 *
 * @since 5.3.0
 */
final class Editor_Settings {
	/**
	 * Editor screen.
	 *
	 * @since 5.3.0
	 *
	 * @var Editor_Screen
	 */
	private Editor_Screen $editor_screen;

	/**
	 * The certificate being edited.
	 *
	 * @since 5.3.0
	 *
	 * @var Certificate_Settings
	 */
	private Certificate_Settings $certificate_settings;

	/**
	 * The template schema and what the inspector offers.
	 *
	 * @since 5.3.0
	 *
	 * @var Template_Settings
	 */
	private Template_Settings $template_settings;

	/**
	 * The site's palette.
	 *
	 * @since 5.3.0
	 *
	 * @var Palette
	 */
	private Palette $palette;

	/**
	 * Constructor.
	 *
	 * @since 5.3.0
	 *
	 * @param Editor_Screen        $editor_screen        Editor screen.
	 * @param Certificate_Settings $certificate_settings The certificate being edited.
	 * @param Template_Settings    $template_settings    The template schema and what the inspector offers.
	 * @param Palette              $palette              The site's palette.
	 */
	public function __construct( Editor_Screen $editor_screen, Certificate_Settings $certificate_settings, Template_Settings $template_settings, Palette $palette ) {
		$this->editor_screen        = $editor_screen;
		$this->certificate_settings = $certificate_settings;
		$this->template_settings    = $template_settings;
		$this->palette              = $palette;
	}

	/**
	 * Returns the settings the editor opens with.
	 *
	 * @since 5.3.0
	 *
	 * @return array<string,mixed>
	 */
	public function to_array(): array {
		$certificate        = $this->editor_screen->get_certificate();
		$template           = $this->editor_screen->get_template();
		$is_new_certificate = $this->editor_screen->is_new_certificate();

		return [
			'certificate' => $this->certificate_settings->to_array( $certificate, $template ),
			'urls'        => $this->urls( $certificate ),
			'template'    => $this->template_settings->to_array( $template, $is_new_certificate ),
			'palette'     => $this->palette->to_array(),
		];
	}

	/**
	 * Returns the admin URLs the editor links to.
	 *
	 * @since 5.3.0
	 *
	 * @param Certificate|null $certificate The certificate being edited.
	 *
	 * @return array{certificates:string,edit:string}
	 */
	private function urls( ?Certificate $certificate ): array {
		$post_type        = Cast::to_string( learndash_get_post_type_slug( LDLMS_Post_Types::CERTIFICATE ) );
		$list_url         = admin_url( 'edit.php' );
		$certificates_url = add_query_arg( [ 'post_type' => $post_type ], $list_url );

		// Where a new certificate's address goes after its first save.
		$edit_url = '';

		if ( $certificate instanceof Certificate ) {
			$edit_link = get_edit_post_link( $certificate->get_id(), 'raw' );
			$edit_url  = Cast::to_string( $edit_link );
		}

		return [
			'certificates' => $certificates_url,
			'edit'         => $edit_url,
		];
	}
}
