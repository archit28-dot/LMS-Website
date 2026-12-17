<?php
/**
 * Migrates a certificate template document from the previous schema version to one version.
 *
 * @since 5.3.0
 *
 * @package LearnDash\Core
 */

namespace LearnDash\Core\Modules\Certificates\V3\Template\Migrations\Contracts;

/**
 * Migrates a certificate template document from the previous schema version to one version.
 *
 * One class per version, named for it: `V2` migrates a version 1 document to version 2. Bumping `Document::VERSION` to
 * `N` is three edits: add `Migrations\V<N>`, bind it in `Migrations\Provider`, and add the `v<N>.json`
 * fixture. `FixturesTest` fails until all three exist. A bump that changed nothing stored still ships its class, with a
 * `migrate()` that returns the document untouched.
 *
 * Migrations run on the raw array, before any DTO is built, so an old document that no longer fits the current DTOs can
 * still be read. A migration preserves rendering, not defaults: when it fills a field that did not exist in the old
 * version, it writes the value that reproduces what the old version rendered, which is not always the default a fresh
 * template gets. An issued credential's snapshot passes through here, and its checksum certifies the design the learner
 * was issued.
 *
 * Migrations are internal to the plugin's own schema. Third-party code has no version to key one under and is not
 * expected to register any.
 *
 * @since 5.3.0
 */
interface Migration {
	/**
	 * Returns the version this migration produces.
	 *
	 * @since 5.3.0
	 *
	 * @return int
	 */
	public function version(): int;

	/**
	 * Migrates the raw document from the previous version to `version()`.
	 *
	 * @since 5.3.0
	 *
	 * @param array{version:int,page:array<string|int,mixed>,elements:list<array<string|int,mixed>>} $document Raw document at the previous version.
	 *
	 * @return array{version:int,page:array<string|int,mixed>,elements:list<array<string|int,mixed>>} Raw document at `version()`.
	 */
	public function migrate( array $document ): array;
}
