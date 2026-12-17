<?php
/**
 * Thrown when a certificate template document has a version the plugin cannot read.
 *
 * @since 5.3.0
 *
 * @package LearnDash\Core
 */

namespace LearnDash\Core\Modules\Certificates\V3\Template\Migrations;

use RuntimeException;

/**
 * Thrown when a certificate template document has a version the plugin cannot read.
 *
 * @since 5.3.0
 */
final class Unsupported_Version_Exception extends RuntimeException {
	/**
	 * Constructor.
	 *
	 * @since 5.3.0
	 *
	 * @param mixed $version The document's version as stored.
	 * @param int   $latest  The latest version the plugin reads.
	 */
	public function __construct( $version, int $latest ) {
		parent::__construct(
			esc_html(
				sprintf(
					'Certificate template version %s is not supported. The latest supported version is %d.',
					var_export( $version, true ), // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_var_export -- Describes the value in a message.
					$latest
				)
			)
		);
	}
}
