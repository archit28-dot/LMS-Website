<?php
/**
 * JSON schema of a certificate template document.
 *
 * @since 5.3.0
 *
 * @package LearnDash\Core
 */

namespace LearnDash\Core\Modules\Certificates\V3\Template;

use LearnDash\Core\Modules\Certificates\V3\Template\DTO\Background;
use LearnDash\Core\Modules\Certificates\V3\Template\DTO\Document;
use LearnDash\Core\Modules\Certificates\V3\Template\DTO\Elements\Element;
use LearnDash\Core\Modules\Certificates\V3\Template\DTO\Page;

/**
 * Builds the JSON schema a document at the current version must match, from the template classes themselves.
 *
 * Each property's type comes from the type of its default value, and its allowed values from the class's
 * `allowed_values()`, so a field or value added to a class is accepted without a second list. Ranges are not part of
 * the schema: reading a document rounds and clamps them.
 *
 * @since 5.3.0
 */
final class Document_Schema {
	/**
	 * JSON schema type of each `gettype()` result a default value can have.
	 *
	 * @since 5.3.0
	 *
	 * @var array<string,string>
	 */
	private const TYPES = [
		'boolean' => 'boolean',
		'integer' => 'integer',
		'double'  => 'number',
		'string'  => 'string',
		'array'   => 'object',
	];

	/**
	 * Properties every element has.
	 *
	 * @since 5.3.0
	 *
	 * @var string[]
	 */
	private const ELEMENT_REQUIRED = [ 'id', 'type', 'x', 'y', 'w' ];

	/**
	 * Returns the JSON schema of a document at the current schema version.
	 *
	 * @since 5.3.0
	 *
	 * @return array<string,mixed>
	 */
	public function get(): array {
		$page = $this->object_schema( Page::create()->to_array(), Page::allowed_values() );

		$page['properties']['background'] = $this->object_schema(
			Background::create()->to_array(),
			Background::allowed_values()
		);

		return [
			'type'       => 'object',
			'required'   => [ 'version', 'page', 'elements' ],
			'properties' => [
				'version'  => [
					'type' => 'integer',
					'enum' => [ Document::version() ],
				],
				'page'     => $page,
				'elements' => [
					'type'  => 'array',
					'items' => [
						'type'  => 'object',
						'oneOf' => $this->element_schemas(),
					],
				],
			],
		];
	}

	/**
	 * Returns one schema per element type, each accepting only its own `type`.
	 *
	 * @since 5.3.0
	 *
	 * @return array<int,array<string,mixed>>
	 */
	private function element_schemas(): array {
		$schemas = [];

		foreach ( Element::types() as $type => $element_class ) {
			$schema = $this->object_schema( $element_class::create()->to_array(), $element_class::allowed_values() );

			$schema['properties']['type']['enum'] = [ $type ];
			$schema['required']                   = self::ELEMENT_REQUIRED;

			$schemas[] = $schema;
		}

		return $schemas;
	}

	/**
	 * Returns the schema of an object whose properties take their types from default values.
	 *
	 * A value of a type with no JSON schema equivalent leaves its property untyped, so it is never refused.
	 *
	 * @since 5.3.0
	 *
	 * @param array<string,mixed>    $defaults       Default value of each property.
	 * @param array<string,string[]> $allowed_values Allowed values of the enumerated properties.
	 *
	 * @return array{type: string, properties: array<string,array<string,mixed>>}
	 */
	private function object_schema( array $defaults, array $allowed_values ): array {
		$properties = [];

		foreach ( $defaults as $key => $value ) {
			$property = [];
			$type     = self::TYPES[ gettype( $value ) ] ?? '';

			if ( $type !== '' ) {
				$property['type'] = $type;
			}

			if ( isset( $allowed_values[ $key ] ) ) {
				$property['enum'] = $allowed_values[ $key ];
			}

			$properties[ $key ] = $property;
		}

		return [
			'type'       => 'object',
			'properties' => $properties,
		];
	}
}
