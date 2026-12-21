<?php
/**
 * Quiz-level settings for the WISDM Quiz Retake Cooldown plugin.
 *
 * @package WISDM_Quiz_Retake_Cooldown
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers and saves the quiz retake cooldown setting.
 */
class WISDM_Quiz_Settings {

	/** LearnDash quiz progress settings metabox key. */
	private const SETTINGS_KEY = 'learndash-quiz-progress-settings';

	/** LearnDash quiz REST field name for passing percentage. */
	private const PASSING_FIELD = 'passing_percentage';

	/** REST field name for the cooldown. */
	private const COOLDOWN_FIELD = 'retake_cooldown_hours';

	/** Quiz post meta key used to store the setting. */
	private const META_KEY = '_retake_cooldown_hours';

	/**
	 * Register settings integration and save validation.
	 */
	public function __construct() {
		add_filter( 'learndash_settings_fields', array( $this, 'add_cooldown_field' ), 10, 2 );
		add_filter( 'rest_pre_insert_sfwd-quiz', array( $this, 'validate_rest_quiz_save' ), 99, 2 );
		add_filter( 'rest_request_before_callbacks', array( $this, 'guard_rest_quiz_request' ), 10, 3 );
		add_action( 'rest_api_init', array( $this, 'register_cooldown_rest_field' ), 20 );
		add_action( 'admin_init', array( $this, 'validate_classic_quiz_save' ) );
		add_action( 'admin_print_footer_scripts', array( $this, 'print_editor_validation_notice' ) );
		add_action( 'save_post_sfwd-quiz', array( $this, 'save_classic_cooldown' ), 60, 3 );
		add_action( 'admin_notices', array( $this, 'show_classic_save_error' ) );
	}

	/**
	 * Add the custom field to LearnDash's quiz progression settings section.
	 *
	 * LearnDash applies this filter while loading the Settings tab and while
	 * registering the settings fields exposed to its REST controller.
	 *
	 * @param array  $fields              Settings fields.
	 * @param string $settings_section_key Settings section key.
	 * @return array
	 */
	public function add_cooldown_field( $fields, $settings_section_key ) {
		if ( self::SETTINGS_KEY !== $settings_section_key || ! is_array( $fields ) ) {
			return $fields;
		}

		// Let the pre-insert validator return our specific message for an empty
		// or non-numeric value, instead of REST rejecting it before that filter.
		if ( isset( $fields['passingpercentage']['rest']['rest_args']['schema']['type'] ) ) {
			$fields['passingpercentage']['rest']['rest_args']['schema']['type'] = array( 'number', 'integer', 'string' );
		}

		$post_id = get_the_ID();
		if ( ! $post_id && isset( $_GET['post'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$post_id = absint( wp_unslash( $_GET['post'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		}

		$cooldown = $post_id ? get_post_meta( $post_id, self::META_KEY, true ) : 0;
		$cooldown = $this->is_non_negative_integer( $cooldown ) ? (int) $cooldown : 0;

		$fields[ self::COOLDOWN_FIELD ] = array(
			'name'        => self::COOLDOWN_FIELD,
			'label'       => esc_html__( 'Retake cooldown (hours)', 'wisdm-quiz-retake-cooldown' ),
			'type'        => 'number',
			'value'       => $cooldown,
			'help_text'   => esc_html__( 'Enter 0 to disable the retake cooldown.', 'wisdm-quiz-retake-cooldown' ),
			'help_show'   => true,
			'attrs'       => array(
				'min'  => 0,
				'step' => 1,
			),
			'rest'        => array(
				'show_in_rest' => true,
				'rest_args'    => array(
					'schema'          => array(
						'field_key'   => self::COOLDOWN_FIELD,
						'description' => esc_html__( 'Retake cooldown in whole hours. Use 0 to disable.', 'wisdm-quiz-retake-cooldown' ),
						'type'        => array( 'integer', 'number', 'string' ),
					),
					'get_callback'    => array( $this, 'get_rest_cooldown' ),
					'update_callback' => array( $this, 'update_rest_cooldown' ),
				),
			),
		);

		return $fields;
	}

	/**
	 * Register the cooldown directly with WordPress REST for the block editor.
	 *
	 * LearnDash only exposes its settings fields through its REST controller
	 * when that optional API is enabled. The WordPress editor still saves quiz
	 * posts through the core post endpoint, so register this field there too.
	 * LearnDash's V2 controller temporarily swaps these fields for its own
	 * metabox registrations when handling its route.
	 *
	 * @return void
	 */
	public function register_cooldown_rest_field() {
		register_rest_field(
			'sfwd-quiz',
			self::COOLDOWN_FIELD,
			array(
				'get_callback'    => array( $this, 'get_rest_cooldown' ),
				'update_callback' => array( $this, 'update_rest_cooldown' ),
				'schema'          => array(
					'description' => esc_html__( 'Retake cooldown in whole hours. Use 0 to disable.', 'wisdm-quiz-retake-cooldown' ),
					'type'        => array( 'integer', 'number', 'string' ),
					'context'     => array( 'view', 'edit' ),
				),
			)
		);
	}

	/**
	 * Return the stored cooldown in REST responses.
	 *
	 * @param array           $postdata   REST post data.
	 * @param string          $field_name REST field name.
	 * @param WP_REST_Request $request    REST request.
	 * @param string          $post_type  Post type.
	 * @return int
	 */
	public function get_rest_cooldown( $postdata, $field_name, $request, $post_type ) { // phpcs:ignore VariableAnalysis.CodeAnalysis.VariableAnalysis.UnusedVariable
		$post_id = isset( $postdata['id'] ) ? absint( $postdata['id'] ) : 0;
		$value   = $post_id ? get_post_meta( $post_id, self::META_KEY, true ) : 0;

		return $this->is_non_negative_integer( $value ) ? (int) $value : 0;
	}

	/**
	 * Save a REST-submitted cooldown after the pre-insert validation has passed.
	 *
	 * WordPress calls REST additional-field update callbacks after inserting or
	 * updating the post. The rest_pre_insert_sfwd-quiz validator therefore
	 * validates the same request before this method or LearnDash can persist it.
	 *
	 * @param mixed           $value      Submitted value.
	 * @param WP_Post         $post       Quiz post.
	 * @param string          $field_name REST field name.
	 * @param WP_REST_Request $request    REST request.
	 * @param string          $post_type  Post type.
	 * @return bool
	 */
	public function update_rest_cooldown( $value, $post, $field_name, $request, $post_type ) { // phpcs:ignore VariableAnalysis.CodeAnalysis.VariableAnalysis.UnusedVariable
		$hours = 0;
		if ( ! ( $post instanceof WP_Post ) || ! current_user_can( 'edit_post', $post->ID ) || ! $this->parse_cooldown( $value, $hours ) ) {
			return false;
		}

		update_post_meta( $post->ID, self::META_KEY, $hours );
		return true;
	}

	/**
	 * Reject invalid REST quiz saves before WordPress writes the post.
	 *
	 * The core REST posts controller checks for WP_Error returned from
	 * prepare_item_for_database() before calling wp_insert_post() or
	 * wp_update_post(). LearnDash settings fields and their post metadata are
	 * processed later, so returning WP_Error here rejects the whole request.
	 *
	 * @param stdClass        $prepared_post Prepared post data.
	 * @param WP_REST_Request $request       REST request.
	 * @return stdClass|WP_Error
	 */
	public function validate_rest_quiz_save( $prepared_post, $request ) {
		$post_id = isset( $prepared_post->ID ) ? absint( $prepared_post->ID ) : 0;
		$hours   = 0;
		$submitted_cooldown = null;
		$submitted_passing_percentage = null;
		$has_submitted_cooldown = $this->find_submitted_value(
			$request->get_params(),
			array(
				self::COOLDOWN_FIELD,
				'learndash-quiz-progress-settings[' . self::COOLDOWN_FIELD . ']',
				self::META_KEY,
			),
			$submitted_cooldown
		);
		$has_submitted_passing_percentage = $this->find_submitted_value(
			$request->get_params(),
			array(
				self::PASSING_FIELD,
				'passingpercentage',
				'sfwd-quiz_passingpercentage',
				'_sfwd-quiz_passingpercentage',
				'learndash-quiz-progress-settings[passingpercentage]',
				'learndash-quiz-progress-settings[' . self::PASSING_FIELD . ']',
				'learndash-quiz-progress-settings_passingpercentage',
			),
			$submitted_passing_percentage
		);

		// The editor can issue follow-up REST saves for unrelated post data after
		// saving quiz settings. Do not treat those requests as a missing pass
		// percentage; enforce the rule when either relevant setting is submitted.
		if ( ! $has_submitted_cooldown && ! $has_submitted_passing_percentage ) {
			return $prepared_post;
		}

		if ( $has_submitted_cooldown ) {
			if ( ! $this->parse_cooldown( $submitted_cooldown, $hours ) ) {
				return new WP_Error(
					'wisdm_invalid_retake_cooldown',
					esc_html__( 'Retake cooldown must be a non-negative whole number.', 'wisdm-quiz-retake-cooldown' ),
					array( 'status' => 400 )
				);
			}
		} elseif ( $post_id ) {
			$stored_hours = get_post_meta( $post_id, self::META_KEY, true );
			if ( '' !== $stored_hours && ! $this->parse_cooldown( $stored_hours, $hours ) ) {
				return new WP_Error(
					'wisdm_invalid_retake_cooldown',
					esc_html__( 'Retake cooldown must be a non-negative whole number.', 'wisdm-quiz-retake-cooldown' ),
					array( 'status' => 400 )
				);
			}
		}

		if ( $hours > 0 ) {
			if ( ! $has_submitted_passing_percentage ) {
				return new WP_Error(
					'wisdm_missing_passing_percentage',
					esc_html__( 'Passing percentage must be included in this save and greater than zero when retake cooldown is enabled.', 'wisdm-quiz-retake-cooldown' ),
					array( 'status' => 400 )
				);
			}

			if ( ! $this->is_valid_passing_percentage( $submitted_passing_percentage ) ) {
				return new WP_Error(
					'wisdm_invalid_passing_percentage',
					esc_html__( 'Passing percentage must be greater than zero when retake cooldown is enabled.', 'wisdm-quiz-retake-cooldown' ),
					array( 'status' => 400 )
				);
			}
		}

		return $prepared_post;
	}

	/**
	 * Find a value submitted under any accepted key in a nested REST payload.
	 *
	 * LearnDash's settings API uses `passingpercentage` internally and
	 * `passing_percentage` for REST. Depending on the editor save path, the
	 * value can be top-level or nested with other settings. This searches only
	 * the current request payload and never falls back to saved settings.
	 *
	 * @param array $payload Request parameters.
	 * @param array $keys    Accepted exact parameter keys.
	 * @param mixed $value   Found submitted value, including an empty string.
	 * @return bool
	 */
	private function find_submitted_value( $payload, $keys, &$value ) {
		if ( ! is_array( $payload ) ) {
			return false;
		}

		foreach ( $payload as $key => $candidate ) {
			if ( in_array( (string) $key, $keys, true ) ) {
				$value = $candidate;
				return true;
			}
		}

		foreach ( $payload as $candidate ) {
			if ( is_array( $candidate ) && $this->find_submitted_value( $candidate, $keys, $value ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Validate quiz REST saves before their route callback is run.
	 *
	 * This is an additional guard for the LearnDash editor. It runs after REST
	 * authentication, before route permission callbacks and controller methods.
	 * The capability check below ensures that only users who could perform the
	 * save receive this feature's validation response.
	 *
	 * @param mixed           $response Current REST response, if any.
	 * @param array           $handler  Matched REST route handler.
	 * @param WP_REST_Request $request  REST request.
	 * @return mixed|WP_Error
	 */
	public function guard_rest_quiz_request( $response, $handler, $request ) {
		if ( is_wp_error( $response ) || ! ( $request instanceof WP_REST_Request ) || ! in_array( $request->get_method(), array( 'POST', 'PUT', 'PATCH' ), true ) ) {
			return $response;
		}

		$route = untrailingslashit( $request->get_route() );
		$quiz_id = 0;
		$matched = false;

		$post_type_object = get_post_type_object( 'sfwd-quiz' );
		$core_rest_base    = ( $post_type_object && ! empty( $post_type_object->rest_base ) ) ? $post_type_object->rest_base : 'sfwd-quiz';
		$core_pattern      = '#^/wp/v2/' . preg_quote( $core_rest_base, '#' ) . '(?:/(\d+))?$#';
		if ( preg_match( $core_pattern, $route, $matches ) ) {
			$matched = true;
			$quiz_id = isset( $matches[1] ) ? absint( $matches[1] ) : 0;
		}

		$learndash_namespace = defined( 'LEARNDASH_REST_API_NAMESPACE' ) ? LEARNDASH_REST_API_NAMESPACE : 'ldlms';
		$learndash_quiz_rest_base = class_exists( 'LearnDash_Settings_Section' )
			? LearnDash_Settings_Section::get_section_setting( 'LearnDash_Settings_Section_General_REST_API', 'quizzes_v2', 'quizzes' )
			: 'quizzes';
		$learndash_quiz_rest_bases = array_unique( array_filter( array( $learndash_quiz_rest_base, 'quizzes', 'sfwd-quiz' ) ) );
		foreach ( $learndash_quiz_rest_bases as $rest_base ) {
			$learndash_pattern = '#^/' . preg_quote( $learndash_namespace, '#' ) . '/v2/' . preg_quote( $rest_base, '#' ) . '(?:/(\d+))?$#';
			if ( ! $matched && preg_match( $learndash_pattern, $route, $matches ) ) {
				$matched = true;
				$quiz_id = isset( $matches[1] ) ? absint( $matches[1] ) : 0;
				break;
			}
		}

		if ( ! $matched ) {
			return $response;
		}

		if ( $quiz_id ) {
			if ( ! current_user_can( 'edit_post', $quiz_id ) ) {
				return $response;
			}
		} elseif ( ! $post_type_object || ! current_user_can( $post_type_object->cap->create_posts ) ) {
			return $response;
		}

		$result = $this->validate_rest_quiz_save( (object) array( 'ID' => $quiz_id ), $request );
		return is_wp_error( $result ) ? $result : $response;
	}

	/**
	 * Preflight traditional wp-admin quiz form submissions before core saves them.
	 *
	 * This compatibility path does not run for the block editor REST save. It
	 * verifies WordPress's form nonce and capability before redirecting an
	 * invalid request, so edit_post()/write_post() and their metadata writes do
	 * not run.
	 */
	public function validate_classic_quiz_save() {
		if ( ! is_admin() || 'POST' !== strtoupper( $_SERVER['REQUEST_METHOD'] ?? '' ) ) {
			return;
		}

		$action = isset( $_POST['action'] )
			? sanitize_key( wp_unslash( $_POST['action'] ) )
			: ( isset( $_REQUEST['action'] ) ? sanitize_key( wp_unslash( $_REQUEST['action'] ) ) : '' );

		// A true metabox-loader request only renders panels. The block editor's
		// actual save also carries meta-box-loader=1 in its URL, but its POST
		// action is editpost. Do not skip that real save request.
		if ( ( isset( $_GET['meta-box-loader'] ) || isset( $_POST['meta-box-loader'] ) ) && ! in_array( $action, array( 'editpost', 'post' ), true ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			return;
		}

		if ( ! in_array( $action, array( 'editpost', 'post' ), true ) ) {
			return;
		}

		$post_id   = isset( $_POST['post_ID'] ) ? absint( $_POST['post_ID'] ) : 0;
		$post_type = $post_id ? get_post_type( $post_id ) : ( isset( $_POST['post_type'] ) ? sanitize_key( wp_unslash( $_POST['post_type'] ) ) : '' );
		if ( 'sfwd-quiz' !== $post_type ) {
			return;
		}

		if ( 'editpost' === $action ) {
			if ( ! $post_id || ! current_user_can( 'edit_post', $post_id ) || ! isset( $_REQUEST['_wpnonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_REQUEST['_wpnonce'] ) ), 'update-post_' . $post_id ) ) {
				return;
			}
		} else {
			$post_type_object = get_post_type_object( 'sfwd-quiz' );
			if ( ! $post_type_object || ! current_user_can( $post_type_object->cap->create_posts ) || ! isset( $_REQUEST['_wpnonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_REQUEST['_wpnonce'] ) ), 'add-sfwd-quiz' ) ) {
				return;
			}
		}

		$settings = isset( $_POST[ self::SETTINGS_KEY ] ) && is_array( $_POST[ self::SETTINGS_KEY ] )
			? wp_unslash( $_POST[ self::SETTINGS_KEY ] )
			: array();

		$hours = 0;
		$cooldown_submitted = array_key_exists( self::COOLDOWN_FIELD, $settings ) || array_key_exists( self::COOLDOWN_FIELD, $_POST );
		$passing_submitted  = array_key_exists( 'passingpercentage', $settings )
			|| array_key_exists( self::PASSING_FIELD, $_POST )
			|| array_key_exists( 'passingpercentage', $_POST );

		if ( ! $cooldown_submitted && ! $passing_submitted ) {
			return;
		}

		$cooldown_value     = array_key_exists( self::COOLDOWN_FIELD, $settings )
			? $settings[ self::COOLDOWN_FIELD ]
			: ( $_POST[ self::COOLDOWN_FIELD ] ?? null );

		if ( $cooldown_submitted ) {
			if ( ! $this->parse_cooldown( wp_unslash( $cooldown_value ), $hours ) ) {
				$this->redirect_with_classic_error( $post_id, esc_html__( 'Retake cooldown must be a non-negative whole number.', 'wisdm-quiz-retake-cooldown' ) );
			}
		} elseif ( $post_id ) {
			$stored_hours = get_post_meta( $post_id, self::META_KEY, true );
			if ( '' !== $stored_hours && ! $this->parse_cooldown( $stored_hours, $hours ) ) {
				$this->redirect_with_classic_error( $post_id, esc_html__( 'Retake cooldown must be a non-negative whole number.', 'wisdm-quiz-retake-cooldown' ) );
			}
		}

		$passing_value     = array_key_exists( 'passingpercentage', $settings )
			? $settings['passingpercentage']
			: ( $_POST[ self::PASSING_FIELD ] ?? $_POST['passingpercentage'] ?? null );

		if ( $hours > 0 && ( ! $passing_submitted || ! $this->is_valid_passing_percentage( wp_unslash( $passing_value ) ) ) ) {
			$this->redirect_with_classic_error( $post_id, esc_html__( 'Passing percentage must be greater than zero when retake cooldown is enabled.', 'wisdm-quiz-retake-cooldown' ) );
		}
	}

	/**
	 * Show a useful editor notice when the metabox save request is rejected.
	 *
	 * The LearnDash block editor uses wp.apiFetch for its post.php metabox
	 * request. Its 400 response can be an empty JSON object, so the normal
	 * editor error notice has no message to display. The server has already
	 * rejected the save; this middleware supplies the matching explanation.
	 *
	 * @return void
	 */
	public function print_editor_validation_notice() {
		$screen = get_current_screen();
		if ( ! $screen || 'sfwd-quiz' !== $screen->post_type ) {
			return;
		}

		$message = wp_json_encode( esc_html__( 'Passing percentage must be greater than zero when retake cooldown is enabled.', 'wisdm-quiz-retake-cooldown' ) );
		$script = <<<'JS'
(function(w,message){
	if(!w.fetch||w.__wisdmQuizCooldownFetchWrapped){return;}
	w.__wisdmQuizCooldownFetchWrapped=true;
	var originalFetch=w.fetch.bind(w);
	var hideQuizUpdated=function(){
		var docs=[document];
		document.querySelectorAll('iframe').forEach(function(frame){try{if(frame.contentDocument){docs.push(frame.contentDocument);}}catch(e){}});
		docs.forEach(function(doc){doc.querySelectorAll('.components-snackbar,.components-notice-list__notice,[role="status"],[aria-live="polite"]').forEach(function(item){if(/^Quiz Updated\b/.test((item.textContent||'').trim())){item.remove();}});});
	};
	var removeQuizUpdatedNotice=function(){
		if(!w.wp||!w.wp.data){return;}
		var notices=w.wp.data.select('core/notices');
		if(!notices||!notices.getNotices){return;}
		notices.getNotices().forEach(function(notice){if('success'===notice.status&&/^Quiz Updated\b/.test((notice.content||'').trim())){w.wp.data.dispatch('core/notices').removeNotice(notice.id);}});
	};
	w.fetch=function(input,init){
		var requestUrl=typeof input==='string'?input:(input&&input.url)||'';
		var requestMethod=(init&&init.method)||(input&&input.method)||'GET';
		return originalFetch(input,init).then(function(response){
			if('POST'===requestMethod.toUpperCase()&&400===response.status&&requestUrl.indexOf('/wp-admin/post.php')!==-1&&requestUrl.indexOf('meta-box-loader=1')!==-1){
				try{if(w.wp&&w.wp.data){w.wp.data.dispatch('core/notices').createErrorNotice(message,{id:'wisdm_quiz_cooldown_validation_error',isDismissible:true});}}catch(e){}
				if(!document.getElementById('wisdm-quiz-cooldown-error')){var notice=document.createElement('div');notice.id='wisdm-quiz-cooldown-error';notice.className='notice notice-error is-dismissible';var text=document.createElement('p');text.textContent=message;notice.appendChild(text);var target=document.querySelector('#wpbody-content')||document.body;target.insertBefore(notice,target.firstChild);}
				hideQuizUpdated();
				removeQuizUpdatedNotice();
				if(w.wp&&w.wp.data){var unsubscribe=w.wp.data.subscribe(removeQuizUpdatedNotice);setTimeout(unsubscribe,15000);}
				var observer=new MutationObserver(hideQuizUpdated);observer.observe(document.body,{childList:true,subtree:true});
				var interval=setInterval(hideQuizUpdated,100);setTimeout(function(){observer.disconnect();clearInterval(interval);},15000);
			}
			return response;
		});
	};
})(window,__WISDM_MESSAGE__);
JS;
		$script = str_replace( '__WISDM_MESSAGE__', $message, $script );
		wp_print_inline_script_tag( $script );
	}

	/**
	 * Persist a valid cooldown submitted by the traditional quiz editor.
	 *
	 * @param int     $post_id Quiz ID.
	 * @param WP_Post $post    Quiz post.
	 * @param bool    $update  Whether this is an update.
	 * @return void
	 */
	public function save_classic_cooldown( $post_id, $post, $update ) { // phpcs:ignore VariableAnalysis.CodeAnalysis.VariableAnalysis.UnusedVariable
		if ( wp_is_post_autosave( $post_id ) || wp_is_post_revision( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		$settings = isset( $_POST[ self::SETTINGS_KEY ] ) && is_array( $_POST[ self::SETTINGS_KEY ] )
			? wp_unslash( $_POST[ self::SETTINGS_KEY ] )
			: array();
		if ( ! isset( $settings['nonce'] ) || ! wp_verify_nonce( sanitize_text_field( $settings['nonce'] ), self::SETTINGS_KEY ) || ! array_key_exists( self::COOLDOWN_FIELD, $settings ) ) {
			return;
		}

		$hours = 0;
		if ( $this->parse_cooldown( $settings[ self::COOLDOWN_FIELD ], $hours ) ) {
			update_post_meta( $post_id, self::META_KEY, $hours );
		}
	}

	/**
	 * Show and consume a one-time admin notice for a rejected classic save.
	 *
	 * @return void
	 */
	public function show_classic_save_error() {
		if ( ! isset( $_GET['wisdm_quiz_settings_error'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			return;
		}

		$token = sanitize_key( wp_unslash( $_GET['wisdm_quiz_settings_error'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$key   = $this->get_error_transient_key( get_current_user_id(), $token );
		$error = get_transient( $key );
		if ( ! is_string( $error ) || '' === $error ) {
			return;
		}

		delete_transient( $key );
		echo '<div class="notice notice-error is-dismissible"><p>' . esc_html( $error ) . '</p></div>';
	}

	/**
	 * Validate and normalize a whole non-negative cooldown value.
	 *
	 * @param mixed $value Submitted value.
	 * @param int   $hours Normalized hours on success.
	 * @return bool
	 */
	private function parse_cooldown( $value, &$hours ) {
		if ( is_int( $value ) && $value >= 0 ) {
			$hours = $value;
			return true;
		}

		if ( ! is_string( $value ) || ! preg_match( '/^(0|[1-9][0-9]*)$/D', $value ) ) {
			return false;
		}

		$hours = (int) $value;
		return (string) $hours === $value;
	}

	/**
	 * Check a value has the shape of a non-negative whole integer.
	 *
	 * @param mixed $value Value to inspect.
	 * @return bool
	 */
	private function is_non_negative_integer( $value ) {
		$hours = 0;
		return $this->parse_cooldown( $value, $hours );
	}

	/**
	 * Validate LearnDash's passing percentage range.
	 *
	 * LearnDash renders this field with a 0–100 range. A cooldown requires a
	 * submitted numeric value above zero; omitted values are never read from
	 * previously saved settings.
	 *
	 * @param mixed $value Passing percentage.
	 * @return bool
	 */
	private function is_valid_passing_percentage( $value ) {
		return ( is_string( $value ) || is_int( $value ) || is_float( $value ) )
			&& '' !== $value
			&& is_numeric( $value )
			&& (float) $value > 0
			&& (float) $value <= 100;
	}

	/**
	 * Store a one-time error and redirect before WordPress handles a classic save.
	 *
	 * @param int    $post_id Quiz ID, or zero for a new quiz.
	 * @param string $message Error message.
	 * @return never
	 */
	private function redirect_with_classic_error( $post_id, $message ) {
		// LearnDash's current admin editor submits this form with fetch(). A
		// redirect is followed inside fetch and can look like a successful save
		// to the editor, even though this validation stopped WordPress before the
		// quiz was written. Return a REST-shaped 400 response so the editor can
		// display the validation message and keep the user on the page.
		if ( $this->is_async_admin_save_request() ) {
			wp_die(
				$message,
				'',
				array(
					'code'     => 'wisdm_invalid_quiz_settings',
					'response' => 400,
				)
			);
		}

		$token = wp_generate_password( 20, false, false );
		set_transient( $this->get_error_transient_key( get_current_user_id(), $token ), $message, MINUTE_IN_SECONDS );

		if ( $post_id ) {
			$url = get_edit_post_link( $post_id, 'url' );
		} else {
			$url = admin_url( 'post-new.php?post_type=sfwd-quiz' );
		}

		$url = add_query_arg( 'wisdm_quiz_settings_error', $token, $url );
		wp_safe_redirect( $url );
		exit;
	}

	/**
	 * Detect admin save submissions made through fetch or XMLHttpRequest.
	 *
	 * @return bool
	 */
	private function is_async_admin_save_request() {
		if ( wp_doing_ajax() || ( function_exists( 'wp_is_json_request' ) && wp_is_json_request() ) ) {
			return true;
		}

		if ( ! empty( $_SERVER['HTTP_X_REQUESTED_WITH'] ) ) {
			return 'xmlhttprequest' === strtolower( sanitize_text_field( wp_unslash( $_SERVER['HTTP_X_REQUESTED_WITH'] ) ) );
		}

		// Fetch requests send Sec-Fetch-Dest: empty; an ordinary form navigation
		// uses "document". Some clients omit the header value entirely, so accept
		// both representations while still checking the fetch mode.
		return isset( $_SERVER['HTTP_SEC_FETCH_MODE'], $_SERVER['HTTP_SEC_FETCH_DEST'] )
			&& in_array( strtolower( sanitize_text_field( wp_unslash( $_SERVER['HTTP_SEC_FETCH_MODE'] ) ) ), array( 'cors', 'same-origin' ), true )
			&& in_array( strtolower( sanitize_text_field( wp_unslash( $_SERVER['HTTP_SEC_FETCH_DEST'] ) ) ), array( '', 'empty' ), true );
	}

	/**
	 * Build the user-scoped transient key for a one-time validation error.
	 *
	 * @param int    $user_id Current user ID.
	 * @param string $token   Random redirect token.
	 * @return string
	 */
	private function get_error_transient_key( $user_id, $token ) {
		return 'wisdm_quiz_settings_error_' . absint( $user_id ) . '_' . sanitize_key( $token );
	}
}
