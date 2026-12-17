<?php
/**
 * Bundled LearnDash LMS - Certificate Builder add-on class.
 *
 * @since 5.3.0
 *
 * @package LearnDash\Core
 */

namespace LearnDash\Core\Modules\Certificates\V2;

use LearnDash\Core\Libraries\Plugin_Absorber\Autoloaded_Sub_Plugin;
use StellarWP\Learndash\Nexcess\PluginAbsorber\Absorber;
use StellarWP\Learndash\Nexcess\PluginAbsorber\Exceptions\Config_Exception;

/**
 * Registers the bundled Certificate Builder add-on with the Plugin Absorber.
 *
 * No `dependency_check`: the add-on's only dependency was LearnDash itself, which is the plugin it now ships inside.
 *
 * @since 5.3.0
 */
class Sub_Plugin extends Autoloaded_Sub_Plugin {
	/**
	 * Slug the Plugin Absorber knows the bundled add-on by.
	 *
	 * @since 5.3.0
	 *
	 * @var string
	 */
	private const SLUG = 'learndash-certificate-builder';

	/**
	 * Slug the Plugin Absorber knows the bundled add-on by.
	 *
	 * @since 5.3.0
	 *
	 * @return string
	 */
	public function get_slug(): string {
		return self::SLUG;
	}

	/**
	 * PSR-4 prefixes the bundled copy ships.
	 *
	 * The prefix the add-on's own classes declare. It is registered from the Absorber's load announcement rather
	 * than in this plugin's `composer.json`, so an active standalone copy of the add-on is never served these
	 * classes in place of its own.
	 *
	 * The one prefix covers everything that has to be mapped from here. The add-on's legacy
	 * `LearnDash_Certificate_Builder` classes and its vendored libraries come from the class map its main file
	 * requires, which registers an autoloader of its own.
	 *
	 * @since 5.3.0
	 *
	 * @return array<string,string>
	 */
	protected function get_psr4_prefixes(): array {
		return [
			'LearnDash\\Certificate_Builder\\' => LEARNDASH_LMS_PLUGIN_DIR . 'includes/certificate-builder/src/App',
		];
	}

	/**
	 * Registers the add-on with the Plugin Absorber.
	 *
	 * @since 5.3.0
	 *
	 * @throws Config_Exception If the sub-plugin configuration is unusable.
	 *
	 * @return void
	 */
	protected function register(): void {
		Absorber::register(
			[
				'slug'                       => self::SLUG,
				'bundled_plugin_file'        => LEARNDASH_LMS_PLUGIN_DIR . 'includes/certificate-builder/learndash-certificate-builder.php',
				'plugin_loaded_constant'     => 'LEARNDASH_CERTIFICATE_BUILDER_FILE',
				'standalone_plugin_basename' => 'learndash-certificate-builder/learndash-certificate-builder.php',
				'enabled'                    => function (): bool {
					return $this->should_load();
				},
				'conflict_notice_message'    => function (): string {
					return $this->get_conflict_notice_message();
				},
			]
		);
	}

	/**
	 * Message shown when a standalone copy of the add-on is found.
	 *
	 * @since 5.3.0
	 *
	 * @return string
	 */
	private function get_conflict_notice_message(): string {
		return sprintf(
			// translators: %1$s - strong opening tag, %2$s - strong closing tag, %3$s - paragraph opening tag, %4$s - line break tag, %5$s - paragraph closing tag.
			__(
				'%1$sThe certificate builder is now part of LearnDash LMS.%2$s %3$sThe certificate builder features have been added directly into LearnDash, with no separate plugin needed.%4$sIf the LearnDash LMS - Certificate Builder add-on was previously installed, it\'s no longer required and can be safely uninstalled.%5$s',
				'learndash'
			),
			'<strong>',
			'</strong>',
			'<p>',
			'<br>',
			'</p>'
		);
	}
}
