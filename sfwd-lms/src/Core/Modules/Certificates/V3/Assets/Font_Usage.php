<?php
/**
 * Certificate font usage.
 *
 * @since 5.3.0
 *
 * @package LearnDash\Core
 */

namespace LearnDash\Core\Modules\Certificates\V3\Assets;

use LearnDash\Core\Utilities\Cast;

/**
 * Finds which certificate templates and how many issued certificates use font families.
 *
 * @since 5.3.0
 */
final class Font_Usage {
	/**
	 * Certificate asset repository.
	 *
	 * @since 5.3.0
	 *
	 * @var Repository
	 */
	private Repository $assets;

	/**
	 * Constructor.
	 *
	 * @since 5.3.0
	 *
	 * @param Repository $assets Certificate asset repository.
	 */
	public function __construct( Repository $assets ) {
		$this->assets = $assets;
	}

	/**
	 * Returns the usage of each font family, keyed by family key, with one entry per non-empty key given. A key made of
	 * digits is an integer key, as PHP stores it.
	 *
	 * The certificates listed are the ones whose template names the family now. The count is of credentials issued on
	 * snapshots that name it, whatever state the certificate they were issued from is in.
	 *
	 * @since 5.3.0
	 *
	 * @param string[] $keys Font family keys.
	 *
	 * @throws Asset_Exception If the usage cannot be read.
	 *
	 * @return array<int|string, array{templates: array<int, array{id: int, title: string, status: string}>, issued: int}>
	 */
	public function for_fonts( array $keys ): array {
		$usage = [];

		foreach ( $keys as $key ) {
			$key = Cast::to_string( $key );

			if ( '' === $key ) {
				continue;
			}

			$usage[ $key ] = [
				'templates' => [],
				'issued'    => 0,
			];
		}

		$keys = array_map( 'strval', array_keys( $usage ) );

		foreach ( $this->assets->templates_using( Asset_Type::FONT(), $keys ) as $row ) {
			if ( isset( $usage[ $row['asset_key'] ] ) ) {
				$usage[ $row['asset_key'] ]['templates'][] = [
					'id'     => $row['id'],
					'title'  => $row['title'],
					'status' => $row['status'],
				];
			}
		}

		foreach ( $this->assets->credentials_using( Asset_Type::FONT(), $keys ) as $key => $issued ) {
			if ( isset( $usage[ $key ] ) ) {
				$usage[ $key ]['issued'] = $issued;
			}
		}

		return $usage;
	}

	/**
	 * Returns whether a font family's usage lists a certificate or counts an issued certificate.
	 *
	 * @since 5.3.0
	 *
	 * @param array{templates: array<int, array{id: int, title: string, status: string}>, issued: int} $usage Usage of one
	 *                                                                                                       font family.
	 *
	 * @return bool
	 */
	public function is_in_use( array $usage ): bool {
		return [] !== $usage['templates'] || $usage['issued'] > 0;
	}
}
