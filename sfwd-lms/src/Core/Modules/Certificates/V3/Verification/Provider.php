<?php
/**
 * Provider for the public certificate verification URL.
 *
 * @since 5.3.0
 *
 * @package LearnDash\Core
 */

namespace LearnDash\Core\Modules\Certificates\V3\Verification;

use StellarWP\Learndash\lucatume\DI52\ContainerException;
use StellarWP\Learndash\lucatume\DI52\ServiceProvider;

/**
 * Provider for the public certificate verification URL.
 *
 * @since 5.3.0
 */
final class Provider extends ServiceProvider {
	/**
	 * Registers the page, its assets, the certificate PDF, the links to the page and the notice for a closed license gate.
	 *
	 * @since 5.3.0
	 *
	 * @throws ContainerException If a binding cannot be resolved.
	 *
	 * @return void
	 */
	public function register(): void {
		$this->container->singleton( Page::class );
		$this->container->singleton( Assets::class );
		$this->container->singleton( Pdf::class );
		$this->container->singleton( Message::class );
		$this->container->singleton( License_Notice::class );

		$this->hooks();
	}

	/**
	 * Registers the hooks.
	 *
	 * @since 5.3.0
	 *
	 * @throws ContainerException If a binding cannot be resolved.
	 *
	 * @return void
	 */
	protected function hooks(): void {
		add_filter(
			'the_posts',
			$this->container->callback( Page::class, 'filter_posts' ),
			10,
			2
		);

		// Runs after `wpautop()` and shortcodes, so the verification template reaches the theme as it was written.
		add_filter(
			'the_content',
			$this->container->callback( Page::class, 'filter_content' ),
			20
		);

		add_action(
			'wp_enqueue_scripts',
			$this->container->callback( Assets::class, 'enqueue' )
		);

		// Runs after the headers of the endpoints, so the PDF response and the responses with no PDF carry them.
		add_action(
			'template_redirect',
			$this->container->callback( Pdf::class, 'serve' ),
			11
		);

		add_action(
			'admin_init',
			$this->container->callback( License_Notice::class, 'display' )
		);

		$this->certificate_notice_hooks();
		$this->quiz_results_hooks();
	}

	/**
	 * Registers the hooks that link the certificate notice on course and group pages to the verification page.
	 *
	 * @since 5.3.0
	 *
	 * @throws ContainerException If a binding cannot be resolved.
	 *
	 * @return void
	 */
	private function certificate_notice_hooks(): void {
		add_filter(
			'learndash_certificate_notice_message',
			$this->container->callback( Message::class, 'filter_message' ),
			10,
			3
		);
	}

	/**
	 * Registers the hooks that link the quiz results box to the submitted attempt's verification page.
	 *
	 * @since 5.3.0
	 *
	 * @throws ContainerException If a binding cannot be resolved.
	 *
	 * @return void
	 */
	private function quiz_results_hooks(): void {
		add_filter(
			'learndash_quiz_completed_result_settings',
			$this->container->callback( Quiz_Results::class, 'add_url' ),
			10,
			2
		);

		// Runs before footer scripts print, at 20, and after the quiz has enqueued its script while rendering.
		add_action(
			'wp_footer',
			$this->container->callback( Quiz_Assets::class, 'enqueue' )
		);
	}
}
