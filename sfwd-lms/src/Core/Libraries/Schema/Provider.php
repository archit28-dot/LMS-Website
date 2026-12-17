<?php
/**
 * LearnDash Schema Provider class.
 *
 * @since 5.3.0
 *
 * @package LearnDash\Core
 */

namespace LearnDash\Core\Libraries\Schema;

use LearnDash\Core\App;
use StellarWP\Learndash\lucatume\DI52\ServiceProvider;
use StellarWP\Learndash\StellarWP\DB\DB;
use StellarWP\Learndash\StellarWP\Schema\Config;

/**
 * Service provider class for initializing the Schema library.
 *
 * @since 5.3.0
 */
class Provider extends ServiceProvider {
	/**
	 * Configures the library.
	 *
	 * Runs on registration, not on a hook: module providers register their tables while the container boots, and the
	 * library throws when a table registers before it is configured.
	 *
	 * @since 5.3.0
	 *
	 * @return void
	 */
	public function register(): void {
		Config::set_container( App::container() );
		Config::set_db( DB::class );
	}
}
