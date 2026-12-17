<?php
/**
 * The certificate the builder editor is open on.
 *
 * @since 5.3.0
 *
 * @package LearnDash\Core
 */

namespace LearnDash\Core\Modules\Certificates\V3\Builder;

use LearnDash\Core\Models\Certificate;
use LearnDash\Core\Modules\Certificates\V3\Template\DTO\Document;

/**
 * The certificate the builder editor is open on: its ID, its title and when it was last saved.
 *
 * @since 5.3.0
 */
final class Certificate_Settings {
	/**
	 * Returns the certificate's settings.
	 *
	 * The title is HTML-escaped so the printed script never contains `<` or `>`. A title with `<!--` and `<script`
	 * could otherwise stop the browser from ending the script element. It is nested because WordPress decodes HTML
	 * entities in top-level values.
	 *
	 * @since 5.3.0
	 *
	 * @param Certificate|null $certificate The certificate being edited.
	 * @param Document|null    $template    The certificate's saved template, or null when the editor opens on a default.
	 *
	 * @return array{id:int,title:string,saved_at:string|null}
	 */
	public function to_array( ?Certificate $certificate, ?Document $template ): array {
		if ( ! $certificate instanceof Certificate ) {
			return [
				'id'       => 0,
				'title'    => '',
				'saved_at' => null,
			];
		}

		$title = $certificate->get_post()->post_title;

		// When the editor opens on the saved template, the last save is the post's last change.
		$saved_at = $template instanceof Document
			? $this->modified_time( $certificate )
			: null;

		return [
			'id'       => $certificate->get_id(),
			'title'    => esc_html( $title ),
			'saved_at' => $saved_at,
		];
	}

	/**
	 * Returns when the certificate's post last changed, in GMT as ISO 8601.
	 *
	 * @since 5.3.0
	 *
	 * @param Certificate $certificate Certificate.
	 *
	 * @return string|null
	 */
	private function modified_time( Certificate $certificate ): ?string {
		$time = get_post_modified_time( DATE_ATOM, true, $certificate->get_post() );

		return is_string( $time ) ? $time : null;
	}
}
