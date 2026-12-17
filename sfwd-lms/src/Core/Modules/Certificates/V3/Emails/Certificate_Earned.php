<?php
/**
 * Certificate Earned email.
 *
 * @since 5.3.3
 *
 * @package LearnDash\Core
 */

namespace LearnDash\Core\Modules\Certificates\V3\Emails;

use LearnDash\Core\Modules\Certificates\V3\Credentials\DTO\Credential;
use LearnDash\Core\Modules\Certificates\V3\Credentials\DTO\Issuance_Context;
use LearnDash\Core\Modules\Certificates\V3\Credentials\Logger;
use LearnDash\Core\Modules\Certificates\V3\Endpoints\Verification;
use LearnDash\Core\Utilities\Cast;
use StellarWP\Learndash\StellarWP\Arrays\Arr;
use Exception;
use Throwable;

/**
 * Emails a learner the link to their certificate's verification page when a course, quiz or group credential is issued.
 *
 * @since 5.3.3
 */
final class Certificate_Earned {
	/**
	 * Option that holds the email's settings.
	 *
	 * @since 5.3.3
	 *
	 * @var string
	 */
	private const OPTION_NAME = 'learndash_settings_certificate_earned_email';

	/**
	 * Placeholder that holds the link to the certificate's verification page.
	 *
	 * @since 5.3.3
	 *
	 * @var string
	 */
	private const PLACEHOLDER_URL = '{certificate_url}';

	/**
	 * Placeholder that holds the certificate's ID.
	 *
	 * @since 5.3.3
	 *
	 * @var string
	 */
	private const PLACEHOLDER_ID = '{certificate_id}';

	/**
	 * Verification endpoint.
	 *
	 * @since 5.3.3
	 *
	 * @var Verification
	 */
	private Verification $endpoint;

	/**
	 * Certificates logger.
	 *
	 * @since 5.3.3
	 *
	 * @var Logger
	 */
	private Logger $logger;

	/**
	 * Constructor.
	 *
	 * @since 5.3.3
	 *
	 * @param Verification $endpoint Verification endpoint.
	 * @param Logger       $logger   Certificates logger.
	 */
	public function __construct( Verification $endpoint, Logger $logger ) {
		$this->endpoint = $endpoint;
		$this->logger   = $logger;
	}

	/**
	 * Returns the name of the option that holds the email's settings.
	 *
	 * @since 5.3.3
	 *
	 * @return string
	 */
	public static function option_name(): string {
		return self::OPTION_NAME;
	}

	/**
	 * Returns the default subject.
	 *
	 * @since 5.3.3
	 *
	 * @return string
	 */
	public static function default_subject(): string {
		return __( "You've earned your certificate for {item_title}", 'learndash' );
	}

	/**
	 * Returns the default message.
	 *
	 * @since 5.3.3
	 *
	 * @param bool $is_html Whether the message is sent as HTML, where the certificate link is clickable.
	 *
	 * @return string
	 */
	public static function default_message( bool $is_html = true ): string {
		$link = $is_html
			? sprintf( '<a href="%1$s" target="_blank">%1$s</a>', self::PLACEHOLDER_URL )
			: self::PLACEHOLDER_URL;

		return implode(
			"\n\n",
			[
				__( 'Hi {first_name},', 'learndash' ),
				__( 'Congratulations! You have completed the {item_type} {item_title} and been awarded a certificate.', 'learndash' ),
				implode(
					"\n",
					[
						sprintf(
							// translators: placeholder: Certificate link.
							__( 'View your certificate: %s', 'learndash' ),
							$link
						),
						sprintf(
							// translators: placeholder: Certificate ID.
							__( 'Certificate ID: %s', 'learndash' ),
							self::PLACEHOLDER_ID
						),
					]
				),
				__( 'Anyone you share this link with, such as an employer or a professional body, can open it to check that your certificate is genuine. Keep this email as your record of completion.', 'learndash' ),
				'{site_title}',
			]
		);
	}

	/**
	 * Sends the email for a credential that was just issued. A failure is logged and never stops the completion.
	 *
	 * @since 5.3.3
	 *
	 * @param Credential       $credential The credential that was issued.
	 * @param Issuance_Context $context    What the credential was issued from.
	 *
	 * @return void
	 */
	public function handle( Credential $credential, Issuance_Context $context ): void {
		try {
			$settings = $this->get_settings();

			if ( ! $settings['enabled'] ) {
				return;
			}

			// A subject is plain text in either content type, so only the message escapes the learner's values.
			$subject = learndash_emails_parse_placeholders( $settings['subject'], $this->get_placeholders( $credential, $context, false ) );
			$message = learndash_emails_parse_placeholders( $settings['message'], $this->get_placeholders( $credential, $context, $settings['content_type'] === 'text/html' ) );

			$sent = learndash_emails_send(
				$context->learner->user_email,
				[
					'subject'      => $subject,
					'message'      => $message,
					'content_type' => $settings['content_type'],
				]
			);

			if ( ! $sent ) {
				$this->logger->error(
					sprintf( 'The Certificate Earned email could not be sent to user %d.', $context->learner->ID )
				);
			}
		} catch ( Throwable $e ) {
			$this->logger->error(
				sprintf(
					'The Certificate Earned email failed for user %d. %s',
					$context->learner->ID,
					$e instanceof Exception ? $e->getMessage() : get_class( $e )
				)
			);
		}
	}

	/**
	 * Returns the saved settings with the defaults filled in.
	 *
	 * A site that never saved the email has it on. Only an explicit empty switch turns it off.
	 *
	 * @since 5.3.3
	 *
	 * @return array{enabled: bool, subject: string, message: string, content_type: string}
	 */
	private function get_settings(): array {
		$saved = get_option( self::OPTION_NAME, [] );
		$saved = is_array( $saved ) ? $saved : [];

		$subject      = Cast::to_string( Arr::get( $saved, 'subject', '' ) );
		$message      = Cast::to_string( Arr::get( $saved, 'message', '' ) );
		$content_type = Cast::to_string( Arr::get( $saved, 'content_type', '' ) ) === 'text/plain' ? 'text/plain' : 'text/html';

		return [
			'enabled'      => ! array_key_exists( 'enabled', $saved ) || Cast::to_string( $saved['enabled'] ) !== '',
			'subject'      => $subject !== '' ? $subject : self::default_subject(),
			'message'      => $message !== '' ? $message : self::default_message( $content_type === 'text/html' ),
			'content_type' => $content_type,
		];
	}

	/**
	 * Returns the placeholders and what replaces them.
	 *
	 * @since 5.3.3
	 *
	 * @param Credential       $credential The credential that was issued.
	 * @param Issuance_Context $context    What the credential was issued from.
	 * @param bool             $is_html    Whether the email is sent as HTML, and the learner's values, the title and the link are escaped.
	 *
	 * @return array<string,string>
	 */
	private function get_placeholders( Credential $credential, Issuance_Context $context, bool $is_html ): array {
		$learner = $context->learner;

		$safe = static function ( string $value ) use ( $is_html ): string {
			return $is_html ? esc_html( $value ) : $value;
		};

		/*
		 * The placeholders are parsed for shortcodes after they are replaced, so a shortcode in a learner's profile must
		 * not run. The brackets become entities.
		 */
		$learner_value = static function ( string $value ) use ( $safe ): string {
			return str_replace( [ '[', ']' ], [ '&#91;', '&#93;' ], $safe( $value ) );
		};

		// The title filters turn an apostrophe into `&#8217;`, which a plain text subject would show as is.
		$title = html_entity_decode( get_the_title( $context->entity ), ENT_QUOTES, 'UTF-8' );
		$url   = $this->endpoint->get_url( $credential->uuid );

		return [
			'{user_login}'        => $learner_value( $learner->user_login ),
			'{first_name}'        => $learner_value( $learner->user_firstname !== '' ? $learner->user_firstname : $learner->display_name ),
			'{last_name}'         => $learner_value( $learner->user_lastname ),
			'{display_name}'      => $learner_value( $learner->display_name ),
			'{user_email}'        => $learner_value( $learner->user_email ),
			'{item_type}'         => $safe( learndash_get_custom_label_lower( $context->entity_type->getValue() ) ),
			'{item_title}'        => $safe( $title ),
			'{site_title}'        => wp_specialchars_decode( Cast::to_string( get_option( 'blogname' ) ), ENT_QUOTES ),
			'{site_url}'          => Cast::to_string( wp_parse_url( home_url(), PHP_URL_HOST ) ),
			self::PLACEHOLDER_URL => $is_html ? esc_url( $url ) : $url,
			self::PLACEHOLDER_ID  => $credential->uuid,
		];
	}
}
