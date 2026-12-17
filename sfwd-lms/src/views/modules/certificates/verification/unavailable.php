<?php
/**
 * Public certificate verification page content, for a credential whose check could not run.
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
	class="ld-certificate-verification ld-certificate-verification--unavailable"
	data-learndash-certificate-verification="unavailable"
	data-js="learndash-view"
	data-learndash-breakpoints="<?php echo esc_attr( $this->get_breakpoints_json() ); ?>"
	data-learndash-breakpoint-pointer="<?php echo esc_attr( $this->get_breakpoint_pointer() ); ?>"
	aria-labelledby="ld-certificate-verification-heading"
>
	<div class="ld-alert ld-alert--modern ld-alert--warning">
		<div class="ld-alert__icon ld-alert__icon--warning">
			<?php
			$this->template(
				'components/icons/warning-2',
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
					<?php esc_html_e( 'Verification unavailable', 'learndash' ); ?>
				</h2>

				<p class="ld-certificate-verification__text">
					<?php esc_html_e( 'This certificate cannot be checked right now. Try again later.', 'learndash' ); ?>
				</p>
			</div>
		</div>
	</div>
</section>
