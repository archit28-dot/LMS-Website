<?php
/**
 * Retired certificate hooks.
 *
 * @since 5.3.0
 *
 * @package LearnDash\Core
 */

namespace LearnDash\Core\Modules\Certificates\Legacy;

use LearnDash\Core\Utilities\Cast;
use WP_Hook;

/**
 * Handles the v1 and v2 certificate hooks that could not survive the move from TCPDF to mPDF.
 *
 * Fifteen hooks handed out a `TCPDF` instance or an array describing TCPDF's arguments. None of
 * them can keep firing: passing the `Mpdf` in the `TCPDF` slot hands a callback an object whose
 * methods it will call and which does not have them, and dropping the argument instead is an
 * `ArgumentCountError` in the callback, because `apply_filters()` passes exactly the arguments it
 * is given. So they stop firing, and this class is what keeps a site from being silently reverted
 * to defaults on upgrade:
 *
 * - every retired hook raises `_deprecated_hook()` naming its replacement, but only when a
 *   callback is attached, because fifteen unguarded notices on every certificate would fill a
 *   debug log on a site that hooks none of them;
 * - a callback on one of the five document-metadata filters is re-registered on the `document_*`
 *   filter that replaced it, at its original priority, so the value it returns still reaches the
 *   document;
 * - the two hooks whose value partly survives are still applied, and the parts that described
 *   TCPDF's geometry are dropped with the notice saying which.
 *
 * A callback that asked for more arguments than the replacement can supply wanted the renderer
 * itself. It is skipped rather than called into a fatal, and its notice says so.
 *
 * @since 5.3.0
 */
final class Deprecated_Hooks {
	/**
	 * The version the retired hooks were deprecated in.
	 *
	 * @since 5.3.0
	 *
	 * @var string
	 */
	private const VERSION = '5.3.0';

	/**
	 * Every retired hook, against the hook to use instead.
	 *
	 * @since 5.3.0
	 *
	 * @var array<string, string>
	 */
	private const RETIRED = [
		'learndash_certificate_params'                     => 'learndash_certificate_mpdf_config',
		'learndash_certification_created'                  => 'learndash_certificate_mpdf_created',
		'learndash_pdf_creator'                            => 'learndash_certificate_document_creator',
		'learndash_pdf_author'                             => 'learndash_certificate_document_author',
		'learndash_pdf_title'                              => 'learndash_certificate_document_title',
		'learndash_pdf_subject'                            => 'learndash_certificate_document_subject',
		'learndash_pdf_keywords'                           => 'learndash_certificate_document_keywords',
		'learndash_certification_after'                    => 'learndash_certificate_mpdf_write_before',
		'learndash_certification_thumbnail_processing_start' => 'learndash_certificate_background',
		'learndash_certification_thumbnail_before'         => 'learndash_certificate_background',
		'learndash_certification_thumbnail_after'          => 'learndash_certificate_background',
		'learndash_certification_thumbnail_processing_end' => 'learndash_certificate_background',
		'learndash_certification_content_write_cell_before' => 'learndash_certificate_mpdf_write_before',
		'learndash_certification_content_write_cell_args'  => 'learndash_certificate_stylesheet',
		'learndash_certification_content_write_cell_after' => 'learndash_certificate_mpdf_write_after',
	];

	/**
	 * The filters still applied for the part of their value that survives.
	 *
	 * Each is reported where it is applied rather than up front, so its notice can name the keys
	 * that were dropped.
	 *
	 * @since 5.3.0
	 *
	 * @var string[]
	 */
	private const FORWARDED_FILTERS = [
		'learndash_certificate_params',
		'learndash_certification_content_write_cell_args',
	];

	/**
	 * The document-metadata filters, whose callbacks move onto their replacement.
	 *
	 * These are the ones where being silently reverted would be felt: a site that customized its
	 * certificate title would lose that on upgrade. A callback that declared one argument — the
	 * common shape for a title filter — keeps working untouched.
	 *
	 * @since 5.3.0
	 *
	 * @var string[]
	 */
	private const METADATA_FILTERS = [
		'learndash_pdf_creator',
		'learndash_pdf_author',
		'learndash_pdf_title',
		'learndash_pdf_subject',
		'learndash_pdf_keywords',
	];

	/**
	 * Hooks whose notices have already been raised this request.
	 *
	 * @since 5.3.0
	 *
	 * @var array<string, bool>
	 */
	private static $notified = [];

	/**
	 * Prepares the retired hooks for one certificate.
	 *
	 * Moves the metadata callbacks onto their replacements and raises a notice for every other
	 * retired hook a site still has something attached to.
	 *
	 * @since 5.3.0
	 *
	 * @return void
	 */
	public static function prepare(): void {
		self::$notified = [];

		foreach ( self::METADATA_FILTERS as $hook ) {
			self::migrate_metadata_callbacks( $hook );
		}

		foreach ( array_keys( self::RETIRED ) as $hook ) {
			if (
				in_array( $hook, self::METADATA_FILTERS, true )
				|| in_array( $hook, self::FORWARDED_FILTERS, true )
			) {
				continue;
			}

			self::notify( $hook );
		}
	}

	/**
	 * Applies a retired filter for the part of its value that still means something.
	 *
	 * The hook does not reach the renderer any more, but what it returns can still be read. A
	 * callback that wants more arguments than can be supplied is left out of the call rather than
	 * called into a fatal, and the notice names both its replacement and the keys that were dropped.
	 *
	 * @since 5.3.0
	 *
	 * @param string       $hook         Retired filter.
	 * @param array<mixed> $value        Value to filter.
	 * @param array<mixed> $args         Further arguments the filter was always passed.
	 * @param string[]     $dropped_keys Keys of the returned value that have no meaning any more.
	 *
	 * @return array<mixed> The filtered value, or the value unchanged when nothing is attached.
	 */
	public static function apply_retired_filter(
		string $hook,
		array $value,
		array $args = [],
		array $dropped_keys = []
	): array {
		if ( ! has_filter( $hook ) ) {
			return $value;
		}

		$restore = self::detach_callbacks_wanting_more_than( $hook, count( $args ) + 1 );

		self::notify( $hook, $dropped_keys );

		/**
		 * The retired filter, applied only for the value it returns.
		 *
		 * @var array<mixed>|mixed $filtered
		 */
		$filtered = apply_filters_ref_array( $hook, array_merge( [ $value ], $args ) ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.DynamicHooknameFound -- A retired hook of this plugin, named by the caller.

		self::reattach( $hook, $restore );

		return is_array( $filtered ) ? $filtered : $value;
	}

	/**
	 * Carries `learndash_certificate_params` into the mPDF configuration.
	 *
	 * Page format, orientation and margins mean the same thing to either engine. The rest of what
	 * that filter returned described TCPDF's constructor and has nowhere to go.
	 *
	 * @since 5.3.0
	 *
	 * @param array<string, mixed> $config  mPDF constructor configuration.
	 * @param int                  $cert_id Certificate post ID.
	 *
	 * @return array<string, mixed>
	 */
	public static function forward_params( array $config, int $cert_id ): array {
		$tcpdf_params = [
			'orientation' => $config['orientation'] ?? 'P',
			'unit'        => 'mm',
			'format'      => $config['format'] ?? 'A4',
			'unicode'     => true,
			'encoding'    => 'UTF-8',
			'diskcache'   => false,
			'pdfa'        => false,
			'margins'     => [
				'top'    => $config['margin_top'] ?? 0,
				'right'  => $config['margin_right'] ?? 0,
				'bottom' => $config['margin_bottom'] ?? 0,
				'left'   => $config['margin_left'] ?? 0,
			],
		];

		$filtered = self::apply_retired_filter(
			'learndash_certificate_params',
			$tcpdf_params,
			[ $cert_id ],
			[ 'unit', 'unicode', 'encoding', 'diskcache', 'pdfa' ]
		);

		if ( isset( $filtered['format'] ) ) {
			$config['format'] = $filtered['format'];
		}

		if ( isset( $filtered['orientation'] ) ) {
			$config['orientation'] = $filtered['orientation'];
		}

		if (
			! isset( $filtered['margins'] )
			|| ! is_array( $filtered['margins'] )
		) {
			return $config;
		}

		foreach (
			[
				'top'    => 'margin_top',
				'right'  => 'margin_right',
				'bottom' => 'margin_bottom',
				'left'   => 'margin_left',
			] as $tcpdf_key => $mpdf_key
		) {
			if ( isset( $filtered['margins'][ $tcpdf_key ] ) ) {
				$config[ $mpdf_key ] = $filtered['margins'][ $tcpdf_key ];
			}
		}

		return $config;
	}

	/**
	 * Carries `learndash_certification_content_write_cell_args` into the document body.
	 *
	 * Its `content` is the certificate. Everything else in it described a TCPDF cell — a width, a
	 * border, a fill — and mPDF lays the document out from the stylesheet instead, which is what
	 * `learndash_certificate_stylesheet` is for.
	 *
	 * @since 5.3.0
	 *
	 * @param string               $content   Certificate body markup.
	 * @param array<string, mixed> $cert_args Certificate arguments, as the filter was always passed.
	 *
	 * @return string
	 */
	public static function forward_content( string $content, array $cert_args ): string {
		$cell_args = [
			'w'           => 0,
			'h'           => 0,
			'x'           => '',
			'y'           => '',
			'content'     => $content,
			'border'      => 0,
			'ln'          => 1,
			'fill'        => 0,
			'reseth'      => true,
			'align'       => '',
			'autopadding' => true,
		];

		$filtered = self::apply_retired_filter(
			'learndash_certification_content_write_cell_args',
			$cell_args,
			[ $cert_args ],
			[ 'w', 'h', 'x', 'y', 'border', 'ln', 'fill', 'reseth', 'align', 'autopadding' ]
		);

		return isset( $filtered['content'] ) && is_string( $filtered['content'] )
			? $filtered['content']
			: $content;
	}

	/**
	 * Raises the deprecation for a retired hook, once per request, when something is attached.
	 *
	 * @since 5.3.0
	 *
	 * @param string   $hook         Retired hook.
	 * @param string[] $dropped_keys Keys of its value that have no meaning any more.
	 *
	 * @return void
	 */
	private static function notify( string $hook, array $dropped_keys = [] ): void {
		if (
			isset( self::$notified[ $hook ] )
			|| ! has_filter( $hook )
		) {
			return;
		}

		self::$notified[ $hook ] = true;

		$message = '';

		if ( $dropped_keys ) {
			$message = sprintf(
				// translators: %s: comma-separated list of argument names.
				esc_html__(
					'These described the previous PDF engine and are no longer applied: %s.',
					'learndash'
				),
				implode( ', ', $dropped_keys )
			);
		}

		_deprecated_hook(
			esc_html( $hook ),
			esc_html( self::VERSION ),
			esc_html( self::RETIRED[ $hook ] ?? '' ),
			esc_html( $message )
		);
	}

	/**
	 * Re-registers a metadata filter's callbacks on the filter that replaced it.
	 *
	 * @since 5.3.0
	 *
	 * @param string $hook Retired metadata filter.
	 *
	 * @return void
	 */
	private static function migrate_metadata_callbacks( string $hook ): void {
		$registered = self::get_hook( $hook );

		if ( ! $registered instanceof WP_Hook ) {
			return;
		}

		$replacement = self::RETIRED[ $hook ] ?? '';
		$skipped     = false;

		foreach ( self::read_callbacks( $registered ) as $callback ) {
			/*
			 * More than one accepted argument means the callback wants the renderer, which is the
			 * one thing the replacement cannot hand it.
			 */
			if ( $callback['accepted_args'] > 1 ) {
				$skipped = true;
				continue;
			}

			add_filter( $replacement, $callback['function'], $callback['priority'], 1 );
		}

		self::notify(
			$hook,
			$skipped
				? [ esc_html__( 'any callback that asked for the renderer instance', 'learndash' ) ]
				: []
		);
	}

	/**
	 * Temporarily removes the callbacks that want more arguments than will be passed.
	 *
	 * @since 5.3.0
	 *
	 * @param string $hook         Retired filter.
	 * @param int    $passed_count How many arguments the filter is being applied with.
	 *
	 * @return array<int, array{function: callable, priority: int, accepted_args: int}> The detached callbacks.
	 */
	private static function detach_callbacks_wanting_more_than( string $hook, int $passed_count ): array {
		$registered = self::get_hook( $hook );

		if ( ! $registered instanceof WP_Hook ) {
			return [];
		}

		$detached = [];

		foreach ( self::read_callbacks( $registered ) as $callback ) {
			if ( $callback['accepted_args'] <= $passed_count ) {
				continue;
			}

			$detached[] = $callback;

			remove_filter( $hook, $callback['function'], $callback['priority'] );
		}

		return $detached;
	}

	/**
	 * Puts back the callbacks `detach_callbacks_wanting_more_than()` removed.
	 *
	 * @since 5.3.0
	 *
	 * @param string                                                                   $hook     Retired filter.
	 * @param array<int, array{function: callable, priority: int, accepted_args: int}> $detached The detached callbacks.
	 *
	 * @return void
	 */
	private static function reattach( string $hook, array $detached ): void {
		foreach ( $detached as $callback ) {
			add_filter( $hook, $callback['function'], $callback['priority'], $callback['accepted_args'] );
		}
	}

	/**
	 * Flattens a registered hook's callbacks into a shape worth reading.
	 *
	 * `WP_Hook::$callbacks` is public, so a callback's priority and accepted argument count need no
	 * internals — but what it holds is not typed, so each entry is checked rather than assumed.
	 *
	 * @since 5.3.0
	 *
	 * @param WP_Hook $registered Registered hook.
	 *
	 * @return array<int, array{function: callable, priority: int, accepted_args: int}>
	 */
	private static function read_callbacks( WP_Hook $registered ): array {
		$found = [];

		foreach ( $registered->callbacks as $priority => $callbacks ) {
			if ( ! is_array( $callbacks ) ) {
				continue;
			}

			foreach ( $callbacks as $callback ) {
				if (
					! is_array( $callback )
					|| ! isset( $callback['function'] )
					|| ! is_callable( $callback['function'] )
				) {
					continue;
				}

				$found[] = [
					'function'      => $callback['function'],
					'priority'      => Cast::to_int( $priority ),
					'accepted_args' => Cast::to_int( $callback['accepted_args'] ?? 1 ),
				];
			}
		}

		return $found;
	}

	/**
	 * Returns the registered hook object, when there is one.
	 *
	 * Core exposes no accessor for a single hook, so `$wp_filter` is read directly and the entry
	 * type-checked: a hook nothing has ever attached to simply is not in there.
	 *
	 * @since 5.3.0
	 *
	 * @param string $hook Hook name.
	 *
	 * @return WP_Hook|null
	 */
	private static function get_hook( string $hook ): ?WP_Hook {
		global $wp_filter;

		if (
			! is_array( $wp_filter )
			|| ! isset( $wp_filter[ $hook ] )
			|| ! $wp_filter[ $hook ] instanceof WP_Hook
		) {
			return null;
		}

		return $wp_filter[ $hook ];
	}
}
