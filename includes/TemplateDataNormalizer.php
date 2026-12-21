<?php

namespace MediaWiki\Extension\TemplateData;

use stdClass;

/**
 * @license GPL-2.0-or-later
 */
class TemplateDataNormalizer {

	public const DEPRECATED_PARAMETER_TYPES = [
		'string/line' => 'line',
		'string/wiki-page-name' => 'wiki-page-name',
		'string/wiki-user-name' => 'wiki-user-name',
		'string/wiki-file-name' => 'wiki-file-name',
	];

	public function __construct(
		private readonly string $contentLanguageCode,
	) {
	}

	/**
	 * @param stdClass $data Expected to be valid according to the {@see TemplateDataValidator}
	 */
	public function normalize( stdClass $data ): void {
		$data->description ??= null;
		$data->params ??= (object)[];
		$data->sets ??= [];
		$data->maps ??= (object)[];
		$data->format ??= null;
		$data->params ??= (object)[];

		$this->normaliseInterfaceText( $data->description );
		foreach ( $data->sets as $setObj ) {
			$this->normaliseInterfaceText( $setObj->label );
		}

		foreach ( $data->params as $paramName => $param ) {
			if ( isset( $param->inherits ) && isset( $data->params->{ $param->inherits } ) ) {
				$parent = $data->params->{ $param->inherits };
				foreach ( $parent as $key => $value ) {
					if ( !isset( $param->$key ) ) {
						$param->$key = is_object( $parent->$key ) ?
							clone $parent->$key :
							$parent->$key;
					}
				}
				unset( $param->inherits );
			}
			$this->normalizeParameter( $paramName, $param );
		}
	}

	private function normalizeParameter( string $paramName, stdClass $paramObj ): void {
		$paramObj->label ??= null;
		$paramObj->description ??= null;
		$paramObj->required ??= false;
		$paramObj->suggested ??= false;
		$paramObj->deprecated ??= false;
		$paramObj->aliases ??= [];
		$paramObj->type ??= 'unknown';
		$paramObj->autovalue ??= null;
		$paramObj->default ??= null;
		$paramObj->suggestedvalues ??= [];
		$paramObj->example ??= null;

		$this->normaliseInterfaceText( $paramObj->label );
		$this->normaliseInterfaceText( $paramObj->description );
		$this->normaliseInterfaceText( $paramObj->default );
		$this->normaliseInterfaceText( $paramObj->example );

		foreach ( $paramObj->aliases as &$alias ) {
			// Integer aliases must be normalized to match the string keys in the "params" map
			$alias = trim( (string)$alias );
		}
		// Drop duplicate aliases
		$paramObj->aliases = array_values( array_unique( array_filter(
			$paramObj->aliases,
			// Drop empty aliases and aliases that just repeat the original parameter name
			static fn ( $alias ) => $alias !== '' && $alias !== trim( $paramName )
		) ) );

		// Map deprecated types to newer versions
		if ( isset( self::DEPRECATED_PARAMETER_TYPES[$paramObj->type] ) ) {
			$paramObj->type = self::DEPRECATED_PARAMETER_TYPES[$paramObj->type];
		}
	}

	/**
	 * @param string|stdClass &$text
	 */
	private function normaliseInterfaceText( &$text ): void {
		if ( is_string( $text ) ) {
			$text = (object)[ $this->contentLanguageCode => $text ];
		}
	}

}
