<?php
/**
 * Certificate Earned email settings section.
 *
 * @since 5.3.3
 *
 * @package LearnDash\Core
 */

namespace LearnDash\Core\Modules\Certificates\V3\Emails\Settings;

use LearnDash\Core\Modules\Certificates\V3\Emails\Certificate_Earned as Email;
use LearnDash\Core\Utilities\Cast;
use LearnDash_Custom_Label;
use LearnDash_Settings_Section;

/**
 * Settings → Emails section for the Certificate Earned email.
 *
 * @since 5.3.3
 */
class Certificate_Earned extends LearnDash_Settings_Section {
	/**
	 * Constructor.
	 *
	 * @since 5.3.3
	 */
	protected function __construct() {
		$this->settings_page_id = 'learndash_lms_emails';

		// This is the 'option_name' key used in the wp_options table.
		$this->setting_option_key = Email::option_name();

		// This is the HTML form field prefix used.
		$this->setting_field_prefix = Email::option_name();

		// Used within the Settings API to uniquely identify this section.
		$this->settings_section_key = 'settings_certificate_earned_email';

		// Used to associate this section with the parent section.
		$this->settings_parent_section_key = 'settings_emails_list';

		// Section label/header.
		$this->settings_section_label = esc_html__( 'Certificate Earned', 'learndash' );

		parent::__construct();
	}

	/**
	 * Initializes the metabox settings values.
	 *
	 * An email that was never saved is on, on new and existing sites.
	 *
	 * @since 5.3.3
	 *
	 * @return void
	 */
	public function load_settings_values() {
		parent::load_settings_values();

		if ( ! isset( $this->setting_option_values['enabled'] ) ) {
			$this->setting_option_values['enabled'] = 'on';
		}

		if ( empty( $this->setting_option_values['subject'] ) ) {
			$this->setting_option_values['subject'] = Email::default_subject();
		}

		if ( empty( $this->setting_option_values['message'] ) ) {
			$this->setting_option_values['message'] = Email::default_message();
		}

		if ( ! isset( $this->setting_option_values['content_type'] ) ) {
			$this->setting_option_values['content_type'] = 'text/html';
		}
	}

	/**
	 * Initializes the metabox settings fields.
	 *
	 * @since 5.3.3
	 *
	 * @return void
	 */
	public function load_settings_fields() {
		$course = LearnDash_Custom_Label::get_label( 'course' );
		$quiz   = LearnDash_Custom_Label::get_label( 'quiz' );
		$group  = LearnDash_Custom_Label::get_label( 'group' );

		$course_lower = LearnDash_Custom_Label::label_to_lower( 'course' );
		$quiz_lower   = LearnDash_Custom_Label::label_to_lower( 'quiz' );
		$group_lower  = LearnDash_Custom_Label::label_to_lower( 'group' );

		$this->setting_option_fields = [
			'enabled'      => [
				'name'    => 'enabled',
				'type'    => 'checkbox-switch',
				'label'   => esc_html__( 'Active', 'learndash' ),
				'value'   => $this->setting_option_values['enabled'],
				'options' => [
					'on' => '',
					''   => '',
				],
			],
			'recipients'   => [
				'name'  => 'recipients',
				'label' => esc_html__( 'Recipient(s)', 'learndash' ),
				'type'  => 'html',
				'value' => esc_html__( 'Learner', 'learndash' ),
			],
			'subject'      => [
				'name'  => 'subject',
				'label' => esc_html__( 'Subject', 'learndash' ),
				'type'  => 'text',
				'class' => '-medium',
				'value' => $this->setting_option_values['subject'],
			],
			'message'      => [
				'name'              => 'message',
				'label'             => esc_html__( 'Message', 'learndash' ),
				'type'              => 'wpeditor',
				'value'             => $this->setting_option_values['message'],
				'editor_args'       => [
					'textarea_name' => $this->setting_option_key . '[message]',
					'textarea_rows' => 8,
				],
				'label_description' => '<div>
					<h4>' . esc_html__( 'Supported placeholders', 'learndash' ) . ':</h4>
					<ul>
						<li><span>{user_login}</span> - ' . esc_html__( 'User Login', 'learndash' ) . '</li>
						<li><span>{first_name}</span> - ' . esc_html__( 'User First Name', 'learndash' ) . '</li>
						<li><span>{last_name}</span> - ' . esc_html__( 'User Last Name', 'learndash' ) . '</li>
						<li><span>{display_name}</span> - ' . esc_html__( 'User Display Name', 'learndash' ) . '</li>
						<li><span>{user_email}</span> - ' . esc_html__( 'User Email', 'learndash' ) . '</li>
						<li><span>{item_type}</span> - ' . sprintf(
							// translators: placeholders: Lowercase Course label, lowercase Quiz label, lowercase Group label.
							esc_html_x( 'Item Type: %1$s, %2$s or %3$s', 'placeholders: lowercase Course, Quiz and Group labels', 'learndash' ),
							esc_html( $course_lower ),
							esc_html( $quiz_lower ),
							esc_html( $group_lower )
						) . '</li>
						<li><span>{item_title}</span> - ' . sprintf(
							// translators: placeholders: Course label, Quiz label, Group label.
							esc_html_x( '%1$s, %2$s or %3$s Title', 'placeholders: Course, Quiz and Group labels', 'learndash' ),
							esc_html( $course ),
							esc_html( $quiz ),
							esc_html( $group )
						) . '</li>
						<li><span>{certificate_url}</span> - ' . esc_html__( 'Certificate Link', 'learndash' ) . '</li>
						<li><span>{certificate_id}</span> - ' . esc_html__( 'Certificate ID', 'learndash' ) . '</li>
						<li><span>{site_title}</span> - ' . esc_html__( 'Site Title', 'learndash' ) . '</li>
						<li><span>{site_url}</span> - ' . esc_html__( 'Site URL', 'learndash' ) . '</li>
					</ul>
				</div>',
			],
			'content_type' => [
				'name'    => 'content_type',
				'type'    => 'select',
				'label'   => esc_html__( 'Content Type', 'learndash' ),
				'value'   => $this->setting_option_values['content_type'],
				'default' => 'text/html',
				'options' => [
					'text/html'  => esc_html__( 'HTML/Text', 'learndash' ),
					'text/plain' => esc_html__( 'Text only', 'learndash' ),
				],
			],
		];

		/** This filter is documented in includes/settings/settings-metaboxes/class-ld-settings-metabox-course-access-settings.php */
		$fields = apply_filters( 'learndash_settings_fields', $this->setting_option_fields, $this->settings_section_key );

		if ( is_array( $fields ) ) {
			$this->setting_option_fields = $fields;
		}

		parent::load_settings_fields();
	}

	/**
	 * Filters the section saved values. A message without the certificate link saves, with a warning.
	 *
	 * @since 5.3.3
	 *
	 * @param array<string, mixed> $value                An array of setting fields values.
	 * @param mixed                $old_value            The array of setting fields old values.
	 * @param string               $settings_section_key Settings section key.
	 * @param string               $settings_screen_id   Settings screen ID.
	 *
	 * @return array<string, mixed> The filtered values.
	 */
	public function filter_section_save_fields( $value, $old_value, $settings_section_key, $settings_screen_id ) {
		if (
			$settings_section_key !== $this->settings_section_key
			|| ! $this->verify_metabox_nonce_field()
		) {
			return $value;
		}

		if ( ! isset( $value['enabled'] ) ) {
			$value['enabled'] = '';
		}

		$message = Cast::to_string( $value['message'] ?? '' );

		// A cleared message sends the default, which holds the link.
		if (
			$message !== ''
			&& strpos( $message, '{certificate_url}' ) === false
		) {
			add_settings_error(
				$this->setting_option_key,
				'certificate_earned_missing_link',
				esc_html__( "The message does not include the {certificate_url} placeholder, so learners won't receive their certificate link.", 'learndash' ),
				'warning'
			);
		}

		$saved = is_array( $old_value )
			? array_filter( $old_value, 'is_string', ARRAY_FILTER_USE_KEY )
			: [];

		return array_merge( $saved, $value );
	}
}
