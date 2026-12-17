<?php
/**
 * Adds the certificate count per engine to Site Health.
 *
 * @since 5.3.0
 *
 * @package LearnDash\Core
 */

namespace LearnDash\Core\Modules\Certificates\Engines;

use LearnDash_Custom_Label;

/**
 * Adds the published certificate count per engine to the LearnDash section of the Site Health information, which
 * telemetry sends.
 *
 * @since 5.3.0
 */
class Site_Health_Fields {
	/**
	 * Key of the LearnDash section in the Site Health information.
	 *
	 * @since 5.3.0
	 *
	 * @var string
	 */
	private const SECTION_KEY = 'learndash';

	/**
	 * Field the counts are listed after.
	 *
	 * @since 5.3.0
	 *
	 * @var string
	 */
	private const PRECEDING_FIELD = 'certificate_count';

	/**
	 * Counts the published certificates each engine built.
	 *
	 * @since 5.3.0
	 *
	 * @var Counter
	 */
	private Counter $counter;

	/**
	 * Constructor.
	 *
	 * @since 5.3.0
	 *
	 * @param Counter $counter Counts the published certificates each engine built.
	 */
	public function __construct( Counter $counter ) {
		$this->counter = $counter;
	}

	/**
	 * Adds `certificate_v1_count`, `certificate_v2_count` and `certificate_v3_count` to the LearnDash section, right after
	 * `certificate_count`, or after the section's last field when it has no `certificate_count`. Debug information with
	 * no LearnDash section is returned unchanged.
	 *
	 * @since 5.3.0
	 *
	 * @param array<string,mixed>|mixed $debug_info Site Health debug information, by section.
	 *
	 * @return array<string,mixed>|mixed
	 */
	public function add_fields( $debug_info ) {
		if ( ! is_array( $debug_info ) ) {
			return $debug_info;
		}

		$section = $debug_info[ self::SECTION_KEY ] ?? null;

		if (
			! is_array( $section )
			|| ! is_array( $section['fields'] ?? null )
		) {
			return $debug_info;
		}

		$fields   = $section['fields'];
		$position = array_search( self::PRECEDING_FIELD, array_keys( $fields ), true );
		$position = false === $position
			? count( $fields )
			: $position + 1;

		$section['fields'] = array_merge(
			array_slice( $fields, 0, $position, true ),
			$this->fields(),
			array_slice( $fields, $position, null, true )
		);

		$debug_info[ self::SECTION_KEY ] = $section;

		return $debug_info;
	}

	/**
	 * Returns the three fields, labelled with the certificates custom label.
	 *
	 * @since 5.3.0
	 *
	 * @return array<string,array{label:string,value:int}>
	 */
	private function fields(): array {
		$counts             = $this->counter->count();
		$certificates_label = LearnDash_Custom_Label::label_to_lower( 'certificates' );

		return [
			'certificate_v1_count' => [
				'label' => sprintf(
					/* translators: %1$s = Certificates custom label */
					__( 'Number of shortcode %1$s', 'learndash' ),
					$certificates_label
				),
				'value' => $counts[ Engine::V1()->getValue() ],
			],
			'certificate_v2_count' => [
				'label' => sprintf(
					/* translators: %1$s = Certificates custom label */
					__( 'Number of block-based %1$s', 'learndash' ),
					$certificates_label
				),
				'value' => $counts[ Engine::V2()->getValue() ],
			],
			'certificate_v3_count' => [
				'label' => sprintf(
					/* translators: %1$s = Certificates custom label */
					__( 'Number of drag and drop %1$s', 'learndash' ),
					$certificates_label
				),
				'value' => $counts[ Engine::V3()->getValue() ],
			],
		];
	}
}
