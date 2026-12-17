<?php
/**
 * Local asset loader for certificate PDFs.
 *
 * @since 5.3.3
 *
 * @package LearnDash\Core
 */

namespace LearnDash\Core\Modules\Certificates\Legacy;

use StellarWP\Learndash\Mpdf\File\LocalContentLoaderInterface;

/**
 * Reads the local files of a certificate only from the directories the site publishes assets in.
 *
 * The default mPDF loader reads any path the certificate content names, so an author could embed an image from anywhere
 * the web server can read. This loader refuses a path that does not resolve inside one of the allowed
 * directories, which also covers `..` segments and symbolic links pointing out of them. It also refuses a path
 * with a folder of an excluded name anywhere under an allowed directory, so protected folders stay closed whichever
 * site of a network they belong to and whether or not they exist yet. A few exact files outside the allowed
 * directories, such as the placeholder mPDF draws for a missing image, can be allowed by path.
 *
 * @since 5.3.3
 */
final class Local_Content_Loader implements LocalContentLoaderInterface {
	/**
	 * Resolved directories a file may be read from, each ending in a separator.
	 *
	 * @since 5.3.3
	 *
	 * @var string[]
	 */
	private $directories = [];

	/**
	 * Lowercase names of the folders a file may not be read from.
	 *
	 * @since 5.3.3
	 *
	 * @var string[]
	 */
	private $excluded_names = [];

	/**
	 * Resolved paths of the exact files that may be read from outside the allowed directories.
	 *
	 * @since 5.3.3
	 *
	 * @var string[]
	 */
	private $files = [];

	/**
	 * Resolved directory the excluded folder names are also checked against, ending in a separator, or an empty string.
	 *
	 * Unlike the allowed directories, a site cannot change it, so a protected folder stays closed even when an allowed
	 * directory is that folder or sits below it.
	 *
	 * @since 5.3.3
	 *
	 * @var string
	 */
	private $baseline = '';

	/**
	 * Constructor.
	 *
	 * @since 5.3.3
	 *
	 * @param string[] $directories    Directories a file may be read from.
	 * @param string[] $excluded_names Names of the folders a file may not be read from, wherever they are under an allowed directory.
	 * @param string[] $files          Exact files that may be read from outside the allowed directories.
	 * @param string   $baseline       Directory the excluded folder names are checked against whatever the allowed directories are.
	 */
	public function __construct( array $directories, array $excluded_names = [], array $files = [], string $baseline = '' ) {
		$resolved_baseline = '' === $baseline ? false : realpath( $baseline );

		if ( false !== $resolved_baseline ) {
			$this->baseline = rtrim( $resolved_baseline, DIRECTORY_SEPARATOR ) . DIRECTORY_SEPARATOR;
		}

		foreach ( $directories as $directory ) {
			$resolved = realpath( $directory );

			if ( false === $resolved ) {
				continue;
			}

			$this->directories[] = rtrim( $resolved, DIRECTORY_SEPARATOR ) . DIRECTORY_SEPARATOR;
		}

		$this->excluded_names = array_map( 'strtolower', $excluded_names );

		foreach ( $files as $file ) {
			$resolved = realpath( $file );

			if ( false !== $resolved ) {
				$this->files[] = $resolved;
			}
		}
	}

	/**
	 * Reads a local file.
	 *
	 * @since 5.3.3
	 *
	 * @param string $path File path.
	 *
	 * @return string|null The contents, or null when the file is outside the allowed directories, inside an excluded folder or unreadable.
	 */
	public function load( $path ) {
		$resolved = realpath( $path );

		if (
			false === $resolved
			|| ! is_file( $resolved )
		) {
			return null;
		}

		if ( in_array( $resolved, $this->files, true ) ) {
			$contents = file_get_contents( $resolved ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Local file.

			return false === $contents ? null : $contents;
		}

		if (
			'' !== $this->baseline
			&& 0 === strpos( $resolved, $this->baseline )
			&& $this->is_excluded( substr( dirname( $resolved ) . DIRECTORY_SEPARATOR, strlen( $this->baseline ) ) )
		) {
			return null;
		}

		$is_allowed = false;

		foreach ( $this->directories as $directory ) {
			if ( 0 !== strpos( $resolved, $directory ) ) {
				continue;
			}

			/* A protected folder stays closed even when another allowed directory sits inside it. */
			if ( $this->is_excluded( substr( dirname( $resolved ) . DIRECTORY_SEPARATOR, strlen( $directory ) ) ) ) {
				return null;
			}

			$is_allowed = true;
		}

		if ( $is_allowed ) {
			$contents = file_get_contents( $resolved ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Local file.

			return false === $contents ? null : $contents;
		}

		return null;
	}

	/**
	 * Returns whether a folder path, relative to an allowed directory, has a folder of an excluded name.
	 *
	 * @since 5.3.3
	 *
	 * @param string $relative_folder Folder path relative to an allowed directory.
	 *
	 * @return bool
	 */
	private function is_excluded( string $relative_folder ): bool {
		foreach ( explode( DIRECTORY_SEPARATOR, $relative_folder ) as $name ) {
			if ( in_array( strtolower( $name ), $this->excluded_names, true ) ) {
				return true;
			}
		}

		return false;
	}
}
