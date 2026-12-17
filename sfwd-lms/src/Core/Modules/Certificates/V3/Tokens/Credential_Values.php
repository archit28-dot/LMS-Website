<?php
/**
 * Certificate token values of a credential.
 *
 * @since 5.3.0
 *
 * @package LearnDash\Core
 */

namespace LearnDash\Core\Modules\Certificates\V3\Tokens;

use LearnDash\Core\Modules\Certificates\V3\Credentials\DTO\Credential;
use LearnDash\Core\Modules\Certificates\V3\Endpoints\Verification;
use LearnDash\Core\Modules\Certificates\V3\Tokens\Contracts\Token_Values;
use LearnDash\Core\Modules\Certificates\V3\Tokens\DTO\Field;
use LearnDash\Core\Utilities\Cast;

/**
 * Returns a credential's token values: the ones it stored at issue, and the certificate and site values read from the
 * credential and the current site.
 *
 * @since 5.3.0
 */
final class Credential_Values implements Token_Values {
	/**
	 * Every token a certificate can hold.
	 *
	 * @since 5.3.0
	 *
	 * @var Catalog
	 */
	private Catalog $catalog;

	/**
	 * Public certificate verification URL.
	 *
	 * @since 5.3.0
	 *
	 * @var Verification
	 */
	private Verification $endpoint;

	/**
	 * Turns each raw value into text.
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
	 * @param Catalog      $catalog   Every token a certificate can hold.
	 * @param Verification $endpoint  Public certificate verification URL.
	 * @param Formatter    $formatter Turns each raw value into text.
	 */
	public function __construct( Catalog $catalog, Verification $endpoint, Formatter $formatter ) {
		$this->catalog   = $catalog;
		$this->endpoint  = $endpoint;
		$this->formatter = $formatter;
	}

	/**
	 * Returns a value for every catalog token, each formatted by its token's format when it is read, and a token the
	 * credential has no value for is empty. A value the credential stored for a token outside the catalog, such as a
	 * custom token that is no longer registered, is formatted as text. Any other token has no value, so it stays as typed.
	 *
	 * @since 5.3.0
	 *
	 * @param Credential|null $credential Credential to render, or null when there is none.
	 *
	 * @return array<string,string>
	 */
	public function values( ?Credential $credential ): array {
		$fields = $this->catalog->fields();

		if ( ! $credential ) {
			return array_fill_keys( array_keys( $fields ), '' );
		}

		$raw = array_intersect_key( $credential->tokens, $fields );

		$raw['certificate.id']                = $credential->uuid;
		$raw['certificate.issue_date']        = $credential->issued_at;
		$raw['certificate.verification_link'] = $this->endpoint->get_url( $credential->uuid );
		$raw['site.name']                     = Cast::to_string( get_bloginfo( 'name' ) );

		$values = [];

		foreach ( $fields as $key => $field ) {
			$values[ $key ] = $this->formatter->format( $field, $raw[ $key ] ?? '' );
		}

		foreach ( array_diff_key( $credential->tokens, $fields ) as $key => $value ) {
			$values[ $key ] = $this->formatter->format(
				new Field(
					[
						'key'    => $key,
						'format' => Format::TEXT(),
					]
				),
				$value
			);
		}

		return $values;
	}
}
