<?php
/**
 * Assets of the public certificate verification page.
 *
 * @since 5.3.0
 *
 * @package LearnDash\Core
 */

namespace LearnDash\Core\Modules\Certificates\V3\Verification;

use LearnDash\Core\Modules\Certificates\V3\Endpoints\Verification;
use StellarWP\Learndash\StellarWP\Assets\Asset;
use StellarWP\Learndash\StellarWP\Assets\Assets as Base_Assets;

/**
 * Assets of the public certificate verification page.
 *
 * @since 5.3.0
 */
final class Assets {
	/**
	 * Asset group name.
	 *
	 * @since 5.3.0
	 *
	 * @var string
	 */
	private const GROUP = 'learndash-certificate-verification';

	/**
	 * Verification URL.
	 *
	 * @since 5.3.0
	 *
	 * @var Verification
	 */
	private Verification $endpoint;

	/**
	 * Constructor.
	 *
	 * @since 5.3.0
	 *
	 * @param Verification $endpoint Verification URL.
	 */
	public function __construct( Verification $endpoint ) {
		$this->endpoint = $endpoint;
	}

	/**
	 * Enqueues the page's stylesheet, the modern LD30 stylesheet it builds on, and the breakpoint script on a verification request.
	 *
	 * @since 5.3.0
	 *
	 * @return void
	 */
	public function enqueue(): void {
		/*
		 * Checked here rather than with set_condition(), which would also hold back the shared modern stylesheet and
		 * breakpoint script on the other pages that enqueue them.
		 */
		if ( ! $this->endpoint->is_request() ) {
			return;
		}

		$breakpoints = Base_Assets::instance()->get( 'learndash-breakpoints' );

		if ( $breakpoints instanceof Asset ) {
			$breakpoints->add_to_group( self::GROUP );
		}

		// Returns the asset as already added when the modern LD30 theme or the registration page added it first.
		$modern_stylesheet = Asset::add( 'learndash-ld30-modern', 'css/modern.css' );

		if ( $modern_stylesheet instanceof Asset ) {
			$modern_stylesheet
				->add_to_group( self::GROUP )
				->set_path( 'themes/ld30/assets' )
				->set_dependencies( 'dashicons' )
				->register();
		}

		$page_stylesheet = Asset::add( 'learndash-certificate-verification-style', 'verification.css' );

		if ( $page_stylesheet instanceof Asset ) {
			$page_stylesheet
				->add_style_data( 'rtl', true )
				->add_to_group( self::GROUP )
				->set_path( 'src/assets/dist/css/modules/certificates', false )
				->set_dependencies( 'learndash-ld30-modern' )
				->register();
		}

		Base_Assets::instance()->enqueue_group( self::GROUP );
	}
}
