<?php
/**
 * Purchase invoice functions
 *
 * @since 4.5.0
 * @package LearnDash
 */

use LearnDash\Core\Models\Transaction;
use LearnDash\Core\Modules\Payments\Invoices\Deprecated_Hooks;
use LearnDash\Core\Modules\Payments\Invoices\Pdf_Renderer;
use LearnDash\Core\Utilities\Cast;
use StellarWP\Learndash\Mpdf\MpdfException;

if ( ! defined( 'ABSPATH' ) ) {
	exit();
}

/**
 * Generates file name for purchase invoice PDF
 *
 * @since 4.1.0
 *
 * @param int $user_id User ID.
 * @param int $post_id Post ID.
 *
 * @return string|false $filename False if user or post invalid, otherwise file name of the purchase invoice PDF
 */
function learndash_purchase_invoice_filename( int $user_id = 0, int $post_id = 0 ) {
	$user_id = absint( $user_id );

	if ( empty( $user_id ) ) {
		return false;
	}

	$post_id = absint( $post_id );
	if ( empty( $post_id ) ) {
		return false;
	}

	$post = get_post( $post_id );
	if ( ( ! $post ) || ( ! is_a( $post, 'WP_Post' ) ) ) {
		return false;
	}

	if ( ! in_array( $post->post_type, learndash_get_post_type_slug( array( 'course', 'group' ) ), true ) ) {
		return false;
	}

	$file_time = microtime( true ) * 100;
	$filename  = sprintf( 'purchase_invoice_%d_%d_%d', $post_id, $file_time, $user_id );

	/**
	 * Filters the purchase invoice upload file name.
	 *
	 * @since 4.1.0
	 *
	 * @param string $filename   File name.
	 * @param int    $post_id    Post ID.
	 * @param string|float $file_time  Unix timestamp.
	 * @param int    $user_id    User ID
	 */
	$filename = apply_filters( 'learndash_purchase_invoice_filename', $filename, $post_id, $file_time, $user_id );

	$filename = basename( $filename );
	$filename = substr( $filename, 0, 255 );
	$filename = sanitize_file_name( $filename );

	return $filename . '.pdf';
}

/**
 * Generates file path for purchase invoice PDF
 *
 * @since 4.1.0
 *
 * @param int $post_id Post ID.
 *
 * @return string|false $filepath False if post invalid, otherwise file path of the purchase invoice PDF
 */
function learndash_purchase_invoice_filepath( int $post_id = 0 ) {
	$post_id = absint( $post_id );
	if ( empty( $post_id ) ) {
		return false;
	}

	$post = get_post( $post_id );

	if ( ! $post || ! is_a( $post, 'WP_Post' ) ) {
		return false;
	}

	$upload_dir      = wp_upload_dir();
	$upload_dir_base = str_replace( '\\', '/', $upload_dir['basedir'] );
	$ld_upload_dir   = $upload_dir_base . '/learndash';

	$time = current_time( 'mysql' );

	$y      = substr( $time, 0, 4 );
	$m      = substr( $time, 5, 2 );
	$subdir = "/$y/$m";

	$post_name = $post->post_name;

	$filepath                        = '';
	$ld_upload_purchase_invoices_dir = '';

	if ( file_exists( $ld_upload_dir ) && is_writable( $ld_upload_dir ) ) {
		$ld_upload_purchase_invoices_dir = trailingslashit( $ld_upload_dir ) . 'purchase_invoices/' . $post_name . trailingslashit( $subdir );

		if ( ! file_exists( $ld_upload_purchase_invoices_dir ) ) {
			if ( wp_mkdir_p( $ld_upload_purchase_invoices_dir ) !== false ) {
				// To prevent security browsing add an index.php file.
				learndash_put_directory_index_file( trailingslashit( $ld_upload_purchase_invoices_dir ) . 'index.php' );
			}
		}
		$filepath = $ld_upload_purchase_invoices_dir;
	}

	/**
	 * Filters the purchase invoice upload file path.
	 *
	 * @since 4.1.0
	 *
	 * @param string $filepath   File path.
	 * @param string $ld_upload_purchase_invoices_dir Directory location to save purchase invoice.
	 */
	return apply_filters( 'learndash_purchase_invoice_filepath', $filepath, $ld_upload_purchase_invoices_dir );
}

if ( ! function_exists( 'learndash_generate_purchase_invoice' ) ) {
	/**
	 * Generate PDF purchase invoice.
	 *
	 * @since 4.5.0
	 *
	 * @param int $transaction_id Transaction ID.
	 *
	 * @return false|array<mixed>
	 */
	function learndash_generate_purchase_invoice( int $transaction_id ) {
		$email_setting = LearnDash_Settings_Section_Emails_Purchase_Invoice::get_section_settings_all();

		if ( 'on' !== $email_setting['enabled'] ) {
			return false;
		}

		$transaction_id = absint( $transaction_id );
		if ( empty( $transaction_id ) ) {
			return false;
		}

		$user_id = (int) get_post_field( 'post_author', $transaction_id );

		if ( empty( $user_id ) ) {
			return false;
		}

		$user = get_user_by( 'id', $user_id );
		if ( ( ! $user ) || ( ! is_a( $user, 'WP_User' ) ) ) {
			return false;
		}

		$post_id = intval( get_post_meta( $transaction_id, 'post_id', true ) );
		if ( empty( $post_id ) ) {
			return false;
		}

		$purchased_post = get_post( $post_id );
		if ( ! $purchased_post || ! is_a( $purchased_post, 'WP_Post' ) ) {
			return false;
		}

		$transaction_post = get_post( $transaction_id );
		if ( ( ! $transaction_post ) || ( ! is_a( $transaction_post, 'WP_Post' ) ) ) {
			return false;
		}

		if ( ! in_array(
			$purchased_post->post_type,
			learndash_get_post_type_slug(
				array(
					LDLMS_Post_Types::COURSE,
					LDLMS_Post_Types::GROUP,
				)
			),
			true
		) ) {
			return false;
		}

		if ( learndash_get_post_type_slug( LDLMS_Post_Types::TRANSACTION ) !== $transaction_post->post_type ) {
			return false;
		}

		$placeholders = array(
			'{user_login}'   => $user->user_login,
			'{first_name}'   => $user->user_firstname,
			'{last_name}'    => $user->user_lastname,
			'{display_name}' => $user->display_name,
			'{user_email}'   => $user->user_email,
			'{post_title}'   => $purchased_post->post_title,
		);

		/**
		 * Filters purchase email placeholders.
		 *
		 * @since 4.2.0
		 *
		 * @param array $placeholders Array of email placeholders and values.
		 * @param int   $user_id      User ID.
		 * @param int   $post_id      Post ID.
		 */
		$placeholders = apply_filters( 'learndash_purchase_invoice_email_placeholders', $placeholders, $user_id, $post_id );

		$transaction_meta = (array) get_post_meta( $transaction_id, '', true );

		// Remove Stripe's metadata from meta array.
		if ( true === array_key_exists( 'stripe_metadata', $transaction_meta ) ) {
			unset( $transaction_meta['stripe_metadata'] );
		}

		$purchase_date  = learndash_adjust_date_time_display(
			(int) strtotime( $transaction_post->post_date_gmt ),
			strval( get_option( 'date_format' ) )
		);
		$purchase_date .= ' ';
		$purchase_date .= learndash_adjust_date_time_display(
			(int) strtotime( $transaction_post->post_date_gmt ),
			strval( get_option( 'time_format' ) )
		);

		add_filter(
			'learndash_purchase_invoice_filepath',
			/**
			 * Filter invoice PDF filepath so that it always return correct year and month according to transaction date.
			 *
			 * @param string $filepath File path.
			 *
			 * @return string
			 */
			function ( string $filepath ) use ( $transaction_post ) {
				$transaction_year  = gmdate( 'Y', (int) strtotime( $transaction_post->post_date ) );
				$transaction_month = gmdate( 'm', (int) strtotime( $transaction_post->post_date ) );
				$sub_dir           = "$transaction_year/$transaction_month";

				if ( mb_strpos( $filepath, $sub_dir ) === false ) {
					$filepath = preg_replace( '/(\d{4})\/(\d{2})/', $sub_dir, $filepath );
				}

				return $filepath;
			}
		);

		$pdf_data = array(
			'purchaser_name'  => array(
				'label' => esc_html__( 'Purchased by: ', 'learndash' ),
				'value' => learndash_emails_parse_placeholders( $email_setting['purchaser_name'], $placeholders ),
			),
			'purchase_date'   => array(
				'label' => esc_html__( 'Date: ', 'learndash' ),
				'value' => $purchase_date,
			),
			'transaction_id'  => array(
				'label' => '',
				'value' => $transaction_id,
			),
			'vat_number'      => array(
				'label' => esc_html__( 'Vat/Tax: ', 'learndash' ),
				'value' => $email_setting['vat_number'],
			),
			'company_name'    => array(
				'label' => '',
				'value' => $email_setting['company_name'],
			),
			'company_address' => array(
				'label' => '',
				'value' => $email_setting['company_address'],
			),
			'company_logo'    => array(
				'label' => '',
				'value' => esc_url( (string) wp_get_attachment_url( $email_setting['company_logo'] ) ),
			),
			'logo_location'   => array(
				'label' => '',
				'value' => $email_setting['logo_location'],
			),
		);

		$existing_pdf = get_post_meta( $transaction_id, 'purchase_invoice_filename', true );

		/*
		 * The purchased post and the filter registered above are what learndash_purchase_invoice_pdf()
		 * builds the directory from, so a reused invoice has to be looked for under the same two.
		 */
		$filepath = Cast::to_string( learndash_purchase_invoice_filepath( $post_id ) );

		if (
			is_string( $existing_pdf )
			&& '' !== $existing_pdf
			&& file_exists( $filepath . $existing_pdf )
		) {
			return [
				'filepath' => $filepath,
				'filename' => $existing_pdf,
			];
		}

		$pdf = learndash_purchase_invoice_pdf(
			[
				'pdf_data' => $pdf_data,
			]
		);

		if ( empty( $pdf ) ) {
			return false;
		}

		update_post_meta( $transaction_id, 'purchase_invoice_filename', $pdf['filename'] );

		return $pdf;
	}
}

if ( ! function_exists( 'learndash_purchase_invoice_pdf' ) ) {
	/**
	 * Converts purchase invoice content to PDF.
	 *
	 * @since 4.2.0
	 *
	 * @param array $pdf_content Array of data for generating the PDF template. Default empty array.
	 *
	 * @phpstan-param array{
	 *     pdf_data?: array{
	 *         purchaser_name:array{label:string,value:mixed},
	 *         purchase_date:array{label:string,value:mixed},
	 *         transaction_id:array{label:string,value:mixed},
	 *         vat_number:array{label:string,value:mixed},
	 *         company_name:array{label:string,value:mixed},
	 *         company_address:array{label:string,value:mixed},
	 *         company_logo:array{label:string,value:mixed},
	 *         logo_location:array{label:string,value:mixed}
	 *     },
	 *     post_id?: int,
	 *     user_id?: int,
	 *     lang?: string,
	 *     filename?: string,
	 *     filename_url?: string,
	 *     filename_type?: string,
	 *     pdf_title?: string,
	 *     ratio?: int
	 * } $pdf_content
	 *
	 * @return array<mixed> Generated filename and path.
	 */
	function learndash_purchase_invoice_pdf( array $pdf_content = array() ) {
		$purchase_invoice_defaults = array(
			'post_id'       => 0,     // The Course/Group Post ID.
			'user_id'       => 0,     // The User ID for the purchase_invoice.
			'lang'          => 'eng', // The default language.

			'filename'      => '',
			'filename_url'  => '',
			'filename_type' => 'title',

			'pdf_data'      => array(),
			'pdf_title'     => '',
			'ratio'         => 1,

			/*
			I: send the file inline to the browser (default).
			D: send to the browser and force a file download with the name given by name.
			F: save to a local server file with the name given by name.
			S: return the document as a string (name is ignored).
			FI: equivalent to F + I option
			FD: equivalent to F + D option
			E: return the document as base64 mime multi-part email attachment (RFC 2045)
			*/
		);

		/**
		 * Args.
		 *
		 * @var array{
		 *     pdf_data: array{
		 *         purchaser_name:array{label:string,value:mixed},
		 *         purchase_date:array{label:string,value:mixed},
		 *         transaction_id:array{label:string,value:mixed},
		 *         vat_number:array{label:string,value:mixed},
		 *         company_name:array{label:string,value:mixed},
		 *         company_address:array{label:string,value:mixed},
		 *         company_logo:array{label:string,value:mixed},
		 *         logo_location:array{label:string,value:mixed}
		 *     },
		 *     post_id: int,
		 *     user_id: int,
		 *     lang: string,
		 *     filename: string,
		 *     filename_url: string,
		 *     filename_type: string,
		 *     pdf_title: string,
		 *     ratio: int
		 * } $purchase_invoice_args
		 */
		$purchase_invoice_args = shortcode_atts( $purchase_invoice_defaults, $pdf_content );

		if ( empty( $pdf_content['pdf_data'] ) ) {
			wp_die( esc_html__( 'No data to generate PDF.', 'learndash' ) );
		}

		$pdf_content = $pdf_content['pdf_data'];

		// Just to ensure we have valid IDs.
		$transaction_id      = absint( $pdf_content['transaction_id']['value'] );
		$transaction_user_id = (int) get_post_field( 'post_author', $transaction_id );

		if ( empty( $transaction_user_id ) ) {
			if ( isset( $_GET['user'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
				$transaction_user_id = absint( $_GET['user'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			} elseif ( isset( $_GET['user_id'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
				$transaction_user_id = absint( $_GET['user_id'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			}
		}

		$purchased_post_id = intval( get_post_meta( $transaction_id, 'post_id', true ) );

		$purchase_invoice_args['purchase_invoice_post'] = get_post( $transaction_id );
		if ( is_null( $purchase_invoice_args['purchase_invoice_post'] ) ) {
			wp_die( esc_html__( 'Post does not exist.', 'learndash' ) );
		}

		$purchase_invoice_args['purchase_invoice_id'] = $transaction_id;

		$purchase_invoice_args['user'] = get_user_by( 'ID', $transaction_user_id );
		if ( ( ! $purchase_invoice_args['user'] ) || ( ! is_a( $purchase_invoice_args['user'], 'WP_User' ) ) ) {
			wp_die( esc_html__( 'User does not exist.', 'learndash' ) );
		}

		/*
		 * Language codes are the three-character form, eng, fra, ger and so on. `pdf_lang` is
		 * checked first since it may need to differ from `lang`.
		 */
		$config_lang_tmp = '';
		if ( ! empty( $_GET['pdf_lang'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$config_lang_tmp = substr(
				esc_attr( sanitize_text_field( wp_unslash( $_GET['pdf_lang'] ) ) ), // phpcs:ignore WordPress.Security.NonceVerification.Recommended
				0,
				3
			);
		} elseif ( ! empty( $_GET['lang'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$config_lang_tmp = substr(
				esc_attr( sanitize_text_field( wp_unslash( $_GET['lang'] ) ) ), // phpcs:ignore WordPress.Security.NonceVerification.Recommended
				0,
				3
			);
		}

		/*
		 * The code is recorded so a caller or a filter reading the args still sees it, and it goes
		 * no further. Nothing has ever handed it to the renderer: TCPDF learns its direction from
		 * setLanguageArray(), which this plugin never calls, so the config the invoice used to
		 * include set a global that nothing read. Giving the code an effect is a separate ticket.
		 */
		if ( strlen( $config_lang_tmp ) === 3 ) {
			$purchase_invoice_args['lang'] = $config_lang_tmp;
		}

		$purchase_invoice_args['filename_type'] = 'title';

		$font      = 'freesans';
		$font_size = '12';

		ob_start();

		/**
		 * Filters font used in the purchase invoice PDF.
		 *
		 * @since 4.2.0
		 * @deprecated 5.3.0 Use the {@see 'learndash_purchase_invoice_document_font'} filter instead.
		 *
		 * @param string $font Font family
		 */
		$font = apply_filters_deprecated(
			'learndash_purchase_invoice_font',
			[ $font ],
			'5.3.0',
			'learndash_purchase_invoice_document_font',
			esc_html__( 'Use an mPDF font family instead of a TCPDF font name.', 'learndash' )
		);

		/**
		 * Filters the font family used in the purchase invoice PDF.
		 *
		 * Supported families: `freesans`, `freeserif` and `freemono`. Other values fall back to
		 * `freesans`.
		 *
		 * @since 5.3.0
		 *
		 * @param string $font                Font family.
		 * @param int    $purchase_invoice_id purchase_invoice post ID.
		 */
		$font = apply_filters(
			'learndash_purchase_invoice_document_font',
			$font,
			$purchase_invoice_args['purchase_invoice_id']
		);

		/**
		 * Filters font size used in the purchase invoice PDF.
		 *
		 * @since 4.2.0
		 * @deprecated 5.3.0 Use the {@see 'learndash_purchase_invoice_document_font_size'} filter instead.
		 *
		 * @param string $font Font size
		 */
		$font_size = apply_filters_deprecated(
			'learndash_purchase_invoice_font_size',
			[ $font_size ],
			'5.3.0',
			'learndash_purchase_invoice_document_font_size'
		);

		/**
		 * Filters the font size used in the purchase invoice PDF, in points.
		 *
		 * Values that are not positive numbers fall back to 12.
		 *
		 * @since 5.3.0
		 *
		 * @param string $font_size           Font size in points.
		 * @param int    $purchase_invoice_id purchase_invoice post ID.
		 */
		$font_size = apply_filters(
			'learndash_purchase_invoice_document_font_size',
			$font_size,
			$purchase_invoice_args['purchase_invoice_id']
		);

		$purchase_invoice_args['purchase_invoice_title'] = wp_strip_all_tags(
			$purchase_invoice_args['purchase_invoice_post']->post_title
		);

		/** This filter is documented in https://developer.wordpress.org/reference/hooks/document_title_separator/ */
		$sep = apply_filters( 'document_title_separator', '_' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WP Core Hook

		/**
		 * Filters username of the user to be used in creating purchase_invoice PDF.
		 *
		 * @since 4.1.0
		 *
		 * @param string $user_name User display name.
		 * @param int    $user_id   User ID.
		 * @param int    $purchase_invoice_id   purchase_invoice post ID.
		 */
		$learndash_pdf_username = apply_filters(
			'learndash_purchase_invoice_pdf_username',
			$purchase_invoice_args['user']->user_login,
			$transaction_user_id,
			$purchase_invoice_args['purchase_invoice_id']
		);

		$purchase_invoice_args['pdf_title'] = __( 'Purchase Invoice - ', 'learndash' ) . get_the_title( $transaction_id ) . ' - ' . $pdf_content['purchase_date']['value'];

		$purchase_invoice_for_post_title = get_the_title( $transaction_id );
		wp_strip_all_tags( $purchase_invoice_for_post_title );

		$purchase_invoice_args['purchase_invoice_permalink'] = get_permalink( $purchase_invoice_args['purchase_invoice_post']->ID );
		$purchase_invoice_args['pdf_author_name']            = $purchase_invoice_args['user']->display_name;

		$tags_array                            = array();
		$purchase_invoice_args['pdf_keywords'] = '';
		$tags_data                             = wp_get_post_tags( $purchase_invoice_args['purchase_invoice_post']->ID );

		if ( is_array( $tags_data ) ) {
			foreach ( $tags_data as $val ) {
				$tags_array[] = $val->name;
			}
			$purchase_invoice_args['pdf_keywords'] = implode( ' ', $tags_array );
		}

		$transaction = Transaction::find( $transaction_id );
		if ( ! $transaction ) {
			// Leaving the buffer open here would hand it to whatever handles the end of the request.
			ob_end_clean();

			wp_die(
				sprintf(
					// Translators: %s: Order label.
					esc_html__( '%s now found.', 'learndash' ),
					esc_html(
						learndash_get_custom_label( 'order' )
					)
				)
			);
		}

		$transaction_pricing = $transaction->get_pricing();

		$pricing = '';

		// Transaction with coupon.
		if ( $transaction->has_coupon() ) {
			try {
				$coupon_data = $transaction->get_coupon_data();
			} catch ( Learndash_DTO_Validation_Exception $e ) {
				ob_end_clean();

				wp_die( esc_html__( 'Something went wrong.', 'learndash' ) );
			}

			$pricing .= __( 'Original Price: ', 'learndash' ) . learndash_get_price_formatted( $transaction_pricing->price, $transaction_pricing->currency ) . '<br />';
			$pricing .= __( 'Coupon: ', 'learndash' ) . $coupon_data->code . '<br />';
			$pricing .= __( 'Discount: ', 'learndash' ) . learndash_get_price_formatted( $transaction_pricing->discount * -1, $transaction_pricing->currency ) . '<br />';
			$pricing .= __( 'Discounted Price: ', 'learndash' ) . learndash_get_price_formatted( $transaction_pricing->discounted_price, $transaction_pricing->currency ) . '<br />';
		} elseif ( $transaction->is_subscription() && $transaction->has_trial() ) {
			// Transaction with trial.
			$pricing .= sprintf(
				// translators: trial price, trial duration value, trial duration length.
				_x( 'Trial: %1$s for %2$s %3$s then', 'placeholder: Course', 'learndash' ),
				learndash_get_price_formatted( $transaction_pricing->trial_price, $transaction_pricing->currency ),
				$transaction_pricing->trial_duration_value,
				learndash_get_grammatical_number_label_for_interval( $transaction_pricing->trial_duration_value, $transaction_pricing->trial_duration_length )
			) . '<br />';
			$pricing .= sprintf(
				// translators: item price, duration value, duration length, product of recurring times multiplied by duration value, duration length.
				_x( '%1$s every %2$s %3$s for %4$s %5$s', 'placeholder: Course', 'learndash' ),
				learndash_get_price_formatted( $transaction_pricing->price, $transaction_pricing->currency ),
				$transaction_pricing->duration_value,
				learndash_get_grammatical_number_label_for_interval( $transaction_pricing->duration_value, $transaction_pricing->duration_length ),
				$transaction_pricing->recurring_times * $transaction_pricing->duration_value,
				learndash_get_grammatical_number_label_for_interval( $transaction_pricing->recurring_times * $transaction_pricing->duration_value, $transaction_pricing->duration_length )
			);
		} elseif ( $transaction->is_subscription() && ! $transaction->has_trial() ) {
			$pricing .= sprintf(
				// translators: item price, duration value, duration length, product of recurring times multiplied by duration value, duration length.
				_x( '%1$s every %2$s %3$s for %4$s %5$s', 'placeholder: Course', 'learndash' ),
				learndash_get_price_formatted( $transaction_pricing->price, $transaction_pricing->currency ),
				$transaction_pricing->duration_value,
				learndash_get_grammatical_number_label_for_interval( $transaction_pricing->duration_value, $transaction_pricing->duration_length ),
				$transaction_pricing->recurring_times * $transaction_pricing->duration_value,
				learndash_get_grammatical_number_label_for_interval( $transaction_pricing->recurring_times * $transaction_pricing->duration_value, $transaction_pricing->duration_length )
			);
		} else {
			// Normal transaction.
			$pricing .= learndash_get_price_formatted( $transaction_pricing->price, $transaction_pricing->currency );
		}

		$fields = $pdf_content;

		// Remove unnecessary fields from displaying in invoice.
		unset( $fields['transaction_id'], $fields['company_logo'], $fields['logo_location'] );

		/**
		 * Fields displayed at top of purchase invoice PDF.
		 *
		 * Example array
		 *
		 * 'example_field' => array(
		 *     'label' => 'Example Label: ',
		 *     'value' => 'Example Value',
		 * )
		 *
		 * @since 4.4.0
		 *
		 * @param array $fields Multidimensional array of fields displayed at top of purchase invoice PDF.
		 */
		$fields = apply_filters( 'learndash_purchase_invoice_fields', $fields );

		$purchase_invoice_content = '';

		foreach ( $fields as $field ) {
			$purchase_invoice_content .= $field['label'] . $field['value'] . '<br />';
		}

		$table = '
		<table align="center" style="padding-top:30px;">
		<tr>
			<th align="left"><i>' . __( 'Item Name', 'learndash' ) . '</i></th>
			<th align="right"><i>' . __( 'Price', 'learndash' ) . '</i></th>
		</tr>
		<tr>
			<td align="left">' . $transaction->get_product_name() . '</td>
			<td align="right">' . $pricing . '</td>
		</tr>
		</table>
		';

		$purchase_invoice_content .= '<hr />' . $table;

		// Convert relative image path to absolute image path.
		$purchase_invoice_content = (string) preg_replace(
			"/<img([^>]*?)src=['\"]((?!(http:\/\/|https:\/\/|\/))[^'\"]+?)['\"]([^>]*?)>/i",
			'<img$1src="' . site_url() . '/$2"$4>',
			$purchase_invoice_content
		);

		// For other source code.
		$purchase_invoice_content = (string) preg_replace(
			'/<pre[^>]*?><code[^>]*?>(.*?)<\/code><\/pre>/is',
			'<pre style="word-wrap:break-word; color: #406040; background-color: #F1F1F1; border: 1px solid #9F9F9F;">$1</pre>',
			$purchase_invoice_content
		);

		// For blockquote.
		$purchase_invoice_content = (string) preg_replace(
			'/<blockquote[^>]*?>(.*?)<\/blockquote>/is',
			'<blockquote style="color: #406040;">$1</blockquote>',
			$purchase_invoice_content
		);

		/*
		 * One break, where the invoice used to open with two. mPDF renders both, and TCPDF drew
		 * the pair as a single line, so keeping two moves every field down a line.
		 */
		$purchase_invoice_content = '<br/>' . $purchase_invoice_content;

		/**
		 * If the $font variable is not empty we use it to replace all font
		 * definitions. This only affects inline styles within the structure
		 * of the purchase_invoice content HTML elements.
		 */
		if ( ! empty( $font ) ) {
			$purchase_invoice_content = (string) preg_replace(
				'/(<[^>]*?font-family[^:]*?:)([^;]*?;[^>]*?>)/is',
				'$1' . $font . ',$2',
				$purchase_invoice_content
			);
		}

		/**
		 * Filters purchase_invoice content after all processing.
		 *
		 * @since 4.1.0
		 *
		 * @param string $purchase_invoice_content purchase_invoice post content HTML/TEXT.
		 * @param int    $purchase_invoice_id      purchase_invoice post ID.
		 */
		$purchase_invoice_content = apply_filters(
			'learndash_purchase_invoice_content',
			$purchase_invoice_content,
			$purchase_invoice_args['purchase_invoice_id']
		);

		Deprecated_Hooks::prepare();

		/**
		 * Filters the value of pdf creator.
		 *
		 * Replaces `learndash_purchase_invoice_pdf_creator`, whose single-argument callbacks
		 * are migrated onto this filter. The default is the literal `LearnDash`, since
		 * TCPDF's `PDF_CREATOR` constant went with TCPDF.
		 *
		 * @since 5.3.0
		 *
		 * @param string $pdf_creator         The name of the PDF creator.
		 * @param int    $purchase_invoice_id purchase_invoice post ID.
		 */
		$learndash_invoice_pdf_creator = apply_filters(
			'learndash_purchase_invoice_document_creator',
			'LearnDash',
			$purchase_invoice_args['purchase_invoice_id']
		);

		/**
		 * Filters the name of the pdf author.
		 *
		 * Replaces `learndash_purchase_invoice_pdf_author`, whose single-argument callbacks are
		 * migrated onto this filter.
		 *
		 * @since 5.3.0
		 *
		 * @param string $pdf_author_name     PDF author name.
		 * @param int    $purchase_invoice_id purchase_invoice post ID.
		 */
		$learndash_invoice_pdf_author = apply_filters(
			'learndash_purchase_invoice_document_author',
			$purchase_invoice_args['pdf_author_name'],
			$purchase_invoice_args['purchase_invoice_id']
		);

		/**
		 * Filters the title of the pdf.
		 *
		 * Replaces `learndash_purchase_invoice_pdf_title`, whose single-argument callbacks are
		 * migrated onto this filter.
		 *
		 * @since 5.3.0
		 *
		 * @param string $pdf_title           PDF title.
		 * @param int    $purchase_invoice_id purchase_invoice post ID.
		 */
		$learndash_invoice_pdf_title = apply_filters(
			'learndash_purchase_invoice_document_title',
			$purchase_invoice_args['pdf_title'],
			$purchase_invoice_args['purchase_invoice_id']
		);

		/**
		 * Filters the subject of the pdf.
		 *
		 * Replaces `learndash_purchase_invoice_pdf_subject`, whose single-argument callbacks are
		 * migrated onto this filter.
		 *
		 * @since 5.3.0
		 *
		 * @param string $pdf_subject         PDF subject.
		 * @param int    $purchase_invoice_id purchase_invoice post ID.
		 */
		$learndash_invoice_pdf_subject = apply_filters(
			'learndash_purchase_invoice_document_subject',
			wp_strip_all_tags(
				Cast::to_string(
					get_the_category_list( ',', '', $purchase_invoice_args['purchase_invoice_id'] )
				)
			),
			$purchase_invoice_args['purchase_invoice_id']
		);

		/**
		 * Filters the pdf keywords.
		 *
		 * Replaces `learndash_purchase_invoice_pdf_keywords`, whose single-argument callbacks are
		 * migrated onto this filter.
		 *
		 * @since 5.3.0
		 *
		 * @param string $pdf_keywords        PDF keywords.
		 * @param int    $purchase_invoice_id purchase_invoice post ID.
		 */
		$learndash_invoice_pdf_keywords = apply_filters(
			'learndash_purchase_invoice_document_keywords',
			$purchase_invoice_args['pdf_keywords'],
			$purchase_invoice_args['purchase_invoice_id']
		);

		$learndash_invoice_metadata = [
			'creator'  => Cast::to_string( $learndash_invoice_pdf_creator ),
			'author'   => Cast::to_string( $learndash_invoice_pdf_author ),
			'title'    => Cast::to_string( $learndash_invoice_pdf_title ),
			'subject'  => Cast::to_string( $learndash_invoice_pdf_subject ),
			'keywords' => Cast::to_string( $learndash_invoice_pdf_keywords ),
		];

		/*
		 * Closes the buffer opened before the filters above, rather than only emptying it. The renderer writes the
		 * invoice to a file and nothing after this point prints, so the buffer has no reader left, and one left
		 * open outlives the call and belongs to whatever runs next.
		 */
		ob_end_clean();

		$filepath = learndash_purchase_invoice_filepath( $purchased_post_id );
		$filename = learndash_purchase_invoice_filename( $transaction_user_id, $purchased_post_id );
		$file     = array(
			'filepath' => $filepath,
			'filename' => $filename,
		);

		wp_mkdir_p( Cast::to_string( $filepath ) );

		$learndash_invoice_renderer = new Pdf_Renderer( $purchase_invoice_args['purchase_invoice_id'] );

		try {
			$learndash_invoice_renderer->render(
				[
					'path'      => Cast::to_string( $filepath ) . Cast::to_string( $filename ),
					'body'      => Deprecated_Hooks::forward_content( $purchase_invoice_content, $purchase_invoice_args ),
					'font'      => Cast::to_string( $font ),
					'font_size' => Cast::to_string( $font_size ),
					'metadata'  => $learndash_invoice_metadata,
					'logo'      => [
						'url'   => Cast::to_string( $pdf_content['company_logo']['value'] ),
						'side'  => 'right' === $pdf_content['logo_location']['value'] ? 'right' : 'left',
						'width' => 25.0,
						'ratio' => Cast::to_float( $purchase_invoice_args['ratio'] ),
					],
				]
			);
		} catch ( MpdfException $e ) {
			return [];
		}

		if ( file_exists( $filepath . $filename ) ) {
			return $file;
		} else {
			return array();
		}
	}
}
