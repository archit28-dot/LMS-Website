<?php
/**
 * Asset loading settings for certificate PDFs.
 *
 * @since 5.3.3
 *
 * @package LearnDash\Core
 */

namespace LearnDash\Core\Modules\Certificates\Legacy;

use LearnDash\Core\Utilities\Cast;
use ReflectionClass;
use StellarWP\Learndash\Mpdf\Container\SimpleContainer;
use StellarWP\Learndash\Mpdf\Mpdf;

/**
 * Gives a certificate's or invoice's mPDF instance the services and settings that keep it from loading what it should not.
 *
 * Certificate authors write the content that names a certificate's images and stylesheets, so a
 * remote asset is requested through WordPress's safe HTTP API and a local one is read only from the uploads
 * directory, apart from LearnDash's protected files. Shortcode and block-based certificates and purchase invoices share it.
 *
 * @since 5.3.3
 */
final class Safe_Asset_Services {
	/**
	 * Returns the mPDF configuration that limits its stream wrappers to HTTP and HTTPS.
	 *
	 * By default mPDF also allows `file://`, which lets the certificate content embed local files.
	 *
	 * @since 5.3.3
	 *
	 * @return array{whitelistStreamWrappers: string[]}
	 */
	public function get_config(): array {
		return [
			'whitelistStreamWrappers' => [ 'http', 'https' ],
		];
	}

	/**
	 * Builds the service mPDF fetches the certificate's images and stylesheets with.
	 *
	 * @since 5.3.3
	 *
	 * @return SimpleContainer
	 */
	public function get_container(): SimpleContainer {
		/**
		 * Filters the directories a certificate or invoice PDF may read local files from.
		 *
		 * Only the uploads directory by default. Add a directory when a certificate or invoice embeds an image from
		 * somewhere else on the server, such as a theme folder. Folders named `learndash`, `essays` and
		 * `assignments` stay refused under the uploads directory, where LearnDash keeps protected files, and below
		 * any directory added here. A directory added here may itself be named like one of them, such as a theme's
		 * `learndash` folder, and its files are readable.
		 *
		 * Applies to shortcode (v1) and block-based (v2) certificates, and to purchase invoices.
		 *
		 * @since 5.3.3
		 *
		 * @param string[] $directories Absolute paths of the directories, each including everything below it.
		 *
		 * @return string[]
		 */
		$uploads     = Cast::to_string( wp_get_upload_dir()['basedir'] ?? '' );
		$directories = apply_filters(
			'learndash_pdf_allowed_directories',
			[ $uploads ]
		);

		/* The placeholder mPDF draws for an image it cannot load. It sits in mPDF's own data folder, outside uploads. */
		$mpdf_file   = ( new ReflectionClass( Mpdf::class ) )->getFileName();
		$placeholder = $mpdf_file ? dirname( $mpdf_file ) . '/../data/no_image.jpg' : '';

		/* LearnDash keeps protected files, such as assignments and essays, in folders with these names, under every site's uploads and in older installs. */
		$loader = new Local_Content_Loader(
			$this->get_strings( $directories ),
			[ 'learndash', 'essays', 'assignments' ],
			[ $placeholder ],
			$uploads
		);

		return new SimpleContainer(
			[
				'assetFetcher' => new Safe_Asset_Fetcher( new Safe_Http_Client(), $loader ),
			]
		);
	}

	/**
	 * Keeps the non-empty strings of a filtered value.
	 *
	 * @since 5.3.3
	 *
	 * @param mixed $value Value a callback returned.
	 *
	 * @return string[]
	 */
	private function get_strings( $value ): array {
		if ( ! is_array( $value ) ) {
			return [];
		}

		return array_values(
			array_filter(
				$value,
				static function ( $item ): bool {
					return is_string( $item ) && '' !== $item;
				}
			)
		);
	}
}
