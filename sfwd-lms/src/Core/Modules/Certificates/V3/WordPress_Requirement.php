<?php
/**
 * WordPress version the v3 certificate builder needs.
 *
 * @since 5.3.0
 *
 * @package LearnDash\Core
 */

namespace LearnDash\Core\Modules\Certificates\V3;

/**
 * Says whether the site runs a WordPress version the v3 certificate builder supports.
 *
 * The version is read from the running site on each call, so a site updated to a supported version meets the
 * requirement on its next request.
 *
 * @since 5.3.0
 */
class WordPress_Requirement {
	/**
	 * Lowest WordPress version the v3 certificate builder supports.
	 *
	 * @since 5.3.0
	 *
	 * @var string
	 */
	private const MINIMUM_VERSION = '6.9';

	/**
	 * Returns whether the site's WordPress version is at or above the version the v3 certificate builder needs.
	 *
	 * A pre-release of that version, such as 6.9-RC1, is below it.
	 *
	 * @since 5.3.0
	 *
	 * @return bool
	 */
	public function is_met(): bool {
		return version_compare(
			learndash_sanitize_version_string( get_bloginfo( 'version' ) ),
			learndash_sanitize_version_string( self::MINIMUM_VERSION ),
			'>='
		);
	}

	/**
	 * Returns the lowest WordPress version the v3 certificate builder supports.
	 *
	 * @since 5.3.0
	 *
	 * @return string
	 */
	public function get_minimum_version(): string {
		return self::MINIMUM_VERSION;
	}
}
