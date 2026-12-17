<?php
/**
 * LearnDash Admin Import File Handler.
 *
 * @since 4.3.0
 *
 * @package LearnDash
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if (
	class_exists( 'Learndash_Admin_Import_Export_File_Handler' ) &&
	! class_exists( 'Learndash_Admin_Import_File_Handler' )
) {
	/**
	 * Class LearnDash Admin Import File Handler.
	 *
	 * @since 4.3.0
	 */
	class Learndash_Admin_Import_File_Handler extends Learndash_Admin_Import_Export_File_Handler {
		const IMPORT_DIRECTORY = 'learndash' . DIRECTORY_SEPARATOR . 'import';

		/**
		 * Init.
		 *
		 * @since 4.3.0
		 *
		 * @throws Exception If the "uploads" directory is not writable.
		 *
		 * @return void
		 */
		protected function init(): void {
			$this->create_work_directory( self::IMPORT_DIRECTORY );
		}

		/**
		 * Unzips an archive and saves to the import folder.
		 *
		 * @since 4.3.0
		 * @since 5.3.3 Extracts only the import files and the allowed media files.
		 *
		 * @param ZipArchive $zip_archive Archive.
		 *
		 * @throws Exception If the "uploads" directory is not writable.
		 *
		 * @return string Working directory.
		 */
		public function unzip( ZipArchive $zip_archive ): string {
			if ( empty( $this->work_dir ) ) {
				$this->init();
			}

			$entries = $this->get_entries_to_extract( $zip_archive );

			if ( $entries ) {
				$zip_archive->extractTo( $this->work_dir, $entries );
			}

			return $this->work_dir;
		}

		/**
		 * Sets the working directory.
		 *
		 * @since 4.3.0
		 *
		 * @param string $path Path.
		 *
		 * @return void
		 */
		public function set_working_directory( string $path ): void {
			if ( empty( $path ) || ! is_dir( $path ) ) {
				return;
			}

			$this->work_dir = $path;

			$files = array_diff( scandir( $path ), array( '.', '..' ) );

			foreach ( $files as $file ) {
				$this->files[ $file ] = $path . DIRECTORY_SEPARATOR . $file;
			}
		}

		/**
		 * Allows to read the file by lines with a foreach loop.
		 *
		 * @since 4.3.0
		 *
		 * @param string $file_path File path.
		 *
		 * @return Generator
		 */
		public function get_items( string $file_path ): Generator {
			if ( ! file_exists( $file_path ) || 0 === filesize( $file_path ) ) {
				return;
			}

			$file = fopen( $file_path, 'r' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_read_fopen

			if ( ! $file ) {
				return;
			}

			// phpcs:ignore WordPress.CodeAnalysis.AssignmentInCondition.FoundInWhileCondition
			while ( false !== ( $line = fgets( $file ) ) ) {
				$decoded_line = json_decode( $line, true );

				/**
				 * Filters decoded file line data for files that are being imported per line.
				 *
				 * @since 4.3.0
				 *
				 * @param array  $decoded_line Decoded file line data.
				 * @param string $file_path    File path.
				 *
				 * @return array Decoded file line data.
				 */
				yield apply_filters( 'learndash_import_decoded_file_line_data', $decoded_line, $file_path );
			}

			fclose( $file ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_read_fclose
		}

		/**
		 * Returns the archive entries the import reads: top-level ".ld" files and media files with an allowed file type.
		 * Entries with a disallowed inner extension, like "file.php.jpg", are left out.
		 *
		 * @since 5.3.3
		 *
		 * @param ZipArchive $zip_archive Archive.
		 *
		 * @return string[] Entry names.
		 */
		private function get_entries_to_extract( ZipArchive $zip_archive ): array {
			$entries      = [];
			$media_prefix = self::MEDIA_NAME . '/';

			// phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase
			for ( $i = 0; $i < $zip_archive->numFiles; $i++ ) {
				$entry = $zip_archive->getNameIndex( $i );

				if ( ! is_string( $entry ) ) {
					continue;
				}

				// Exports made on Windows use backslashes in media entry names.
				$name = str_replace( '\\', '/', $entry );

				if ( ! str_contains( $name, '/' ) ) {
					if (
						str_ends_with( $name, self::FILE_EXTENSION )
						&& $this->has_allowed_inner_extensions( $name )
					) {
						$entries[] = $entry;
					}

					continue;
				}

				$media_file_name = substr( $name, strlen( $media_prefix ) );

				if (
					str_starts_with( $name, $media_prefix )
					&& ! str_contains( $media_file_name, '/' )
					&& wp_check_filetype( $media_file_name )['ext']
					&& $this->has_allowed_inner_extensions( $media_file_name )
				) {
					$entries[] = $entry;
				}
			}

			return $entries;
		}

		/**
		 * Returns whether every inner part of a file name that reads as an extension is an allowed upload type.
		 *
		 * Matches the parts sanitize_file_name() treats as extensions.
		 *
		 * @since 5.3.3
		 *
		 * @param string $file_name File name.
		 *
		 * @return bool
		 */
		private function has_allowed_inner_extensions( string $file_name ): bool {
			foreach ( array_slice( explode( '.', $file_name ), 1, -1 ) as $part ) {
				if (
					preg_match( '/^[a-zA-Z]{2,5}\d?$/', $part )
					&& ! wp_check_filetype( 'file.' . $part )['ext']
				) {
					return false;
				}
			}

			return true;
		}
	}
}
