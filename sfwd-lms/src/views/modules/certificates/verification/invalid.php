<?php
/**
 * Public certificate verification page content, for a UUID that matches no credential, a value that is not a UUID, or a credential that failed its check.
 *
 * The theme renders it inside its own page template. It shows no credential data.
 *
 * @since 5.3.0
 * @version 5.3.0
 *
 * @var Template $this Current instance of template engine rendering this template.
 *
 * @package LearnDash\Core
 */

use LearnDash\Core\Template\Template;

?>
<section
	class="ld-certificate-verification ld-certificate-verification--invalid"
	data-learndash-certificate-verification="invalid"
	data-js="learndash-view"
	data-learndash-breakpoints="<?php echo esc_attr( $this->get_breakpoints_json() ); ?>"
	data-learndash-breakpoint-pointer="<?php echo esc_attr( $this->get_breakpoint_pointer() ); ?>"
	aria-labelledby="ld-certificate-verification-heading"
>
	<div class="ld-alert ld-alert--modern ld-alert--error">
		<div class="ld-alert__icon ld-alert__icon--error">
			<?php
			$this->template(
				'components/icons/error',
				[
					'classes'        => [ 'ld-alert__icon-svg' ],
					'is_aria_hidden' => true,
				]
			);
			?>
		</div>

		<div class="ld-alert__content">
			<div class="ld-certificate-verification__summary">
				<h2 id="ld-certificate-verification-heading" class="ld-certificate-verification__heading">
					<?php esc_html_e( 'Certificate not verified', 'learndash' ); ?>
				</h2>

				<p class="ld-certificate-verification__text">
					<?php esc_html_e( 'This certificate could not be verified. The link may be wrong, or the certificate\'s record has changed since it was issued.', 'learndash' ); ?>
				</p>
			</div>
		</div>
	</div>
</section>
