<?php
/**
 * Public certificate verification page content, for a credential that passed its check.
 *
 * The theme renders it inside its own page template. It shows no credential data of its own, only the certificate PDF.
 *
 * @since 5.3.0
 * @version 5.3.0
 *
 * @var Template $this         Current instance of template engine rendering this template.
 * @var string   $pdf_url      Address of the credential's certificate PDF. Empty or unset when there is none to show.
 * @var float    $paper_width  Width of the certificate's page, in any unit. Only its ratio to the height is used. Unset when unknown.
 * @var float    $paper_height Height of the certificate's page, in the unit of the width. Unset when unknown.
 *
 * @package LearnDash\Core
 */

use LearnDash\Core\Template\Template;

$alert_classes = [ 'ld-alert', 'ld-alert--modern', 'ld-alert--info' ];

if ( ! empty( $pdf_url ) ) {
	$alert_classes[] = 'ld-alert--action-button';
}

$frame_style = '';

if (
	! empty( $paper_width )
	&& ! empty( $paper_height )
) {
	$frame_style = sprintf(
		'--ld-certificate-verification-paper-width: %1$s; --ld-certificate-verification-paper-height: %2$s;',
		round( (float) $paper_width, 2 ),
		round( (float) $paper_height, 2 )
	);
}

?>
<section
	class="ld-certificate-verification ld-certificate-verification--verified"
	data-learndash-certificate-verification="verified"
	data-js="learndash-view"
	data-learndash-breakpoints="<?php echo esc_attr( $this->get_breakpoints_json() ); ?>"
	data-learndash-breakpoint-pointer="<?php echo esc_attr( $this->get_breakpoint_pointer() ); ?>"
	aria-labelledby="ld-certificate-verification-heading"
>
	<div class="<?php echo esc_attr( implode( ' ', $alert_classes ) ); ?>">
		<div class="ld-alert__icon ld-alert__icon--info">
			<?php
			$this->template(
				'components/icons/success',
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
					<?php esc_html_e( 'Certificate verified', 'learndash' ); ?>
				</h2>

				<p class="ld-certificate-verification__text">
					<?php esc_html_e( 'This certificate is authentic. Its record matches the one made when it was issued.', 'learndash' ); ?>
				</p>
			</div>

			<?php if ( ! empty( $pdf_url ) ) : ?>
				<div class="ld-alert__action ld-alert__action--button">
					<a
						class="ld-alert__button"
						href="<?php echo esc_url( $pdf_url ); ?>"
						download
					>
						<?php esc_html_e( 'Download certificate', 'learndash' ); ?>

						<?php
						$this->template(
							'components/icons/download-mini',
							[
								'classes'        => [ 'ld-alert__button-icon' ],
								'is_aria_hidden' => true,
							]
						);
						?>
					</a>
				</div>
			<?php endif; ?>
		</div>
	</div>

	<?php if ( ! empty( $pdf_url ) ) : ?>
		<iframe
			class="ld-certificate-verification__frame"
			<?php if ( $frame_style !== '' ) : ?>
				style="<?php echo esc_attr( $frame_style ); ?>"
			<?php endif; ?>
			src="<?php echo esc_url( $pdf_url ); ?>"
			title="<?php esc_attr_e( 'Certificate PDF', 'learndash' ); ?>"
			loading="lazy"
		></iframe>
	<?php endif; ?>
</section>
