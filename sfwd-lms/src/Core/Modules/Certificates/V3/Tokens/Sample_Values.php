<?php
/**
 * Certificate token sample values.
 *
 * @since 5.3.0
 *
 * @package LearnDash\Core
 */

namespace LearnDash\Core\Modules\Certificates\V3\Tokens;

use LearnDash\Core\Modules\Certificates\V3\Credentials\DTO\Credential;
use LearnDash\Core\Modules\Certificates\V3\Tokens\Contracts\Token_Values;
use LearnDash\Core\Modules\Certificates\V3\Tokens\DTO\Field;

/**
 * Returns each catalog token's sample, for a preview. Never a real learner's values.
 *
 * @since 5.3.0
 */
final class Sample_Values implements Token_Values {
	/**
	 * Every token a certificate can hold.
	 *
	 * @since 5.3.0
	 *
	 * @var Catalog
	 */
	private Catalog $catalog;

	/**
	 * Turns each sample into text.
	 *
	 * @since 5.3.0
	 *
	 * @var Formatter
	 */
	private Formatter $formatter;

	/**
	 * Constructor.
	 *
	 * @since 5.3.0
	 *
	 * @param Catalog   $catalog   Every token a certificate can hold.
	 * @param Formatter $formatter Turns each sample into text.
	 */
	public function __construct( Catalog $catalog, Formatter $formatter ) {
		$this->catalog   = $catalog;
		$this->formatter = $formatter;
	}

	/**
	 * Returns every catalog token's sample, formatted the way a credential's value of the same token is. The credential is
	 * ignored, so a preview never shows a real learner.
	 *
	 * @since 5.3.0
	 *
	 * @param Credential|null $credential Ignored.
	 *
	 * @return array<string,string>
	 */
	public function values( ?Credential $credential ): array {
		return array_map(
			function ( Field $field ): string {
				return $this->formatter->format( $field, $field->sample );
			},
			$this->catalog->fields()
		);
	}
}
