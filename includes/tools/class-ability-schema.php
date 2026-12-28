<?php
namespace Easy_MCP_AI\Tools;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Ability_Schema {

    private const MAPS = array( 'properties', 'patternProperties', '$defs', 'definitions', 'dependentSchemas' );

    private const LISTS = array( 'allOf', 'anyOf', 'oneOf', 'prefixItems' );

    private const SCHEMAS = array( 'items', 'additionalProperties', 'additionalItems', 'contains', 'propertyNames', 'not', 'if', 'then', 'else' );

    private const ANYTHING = array( 'description' => '' );

    public static function as_arrays( array $schema ): array {
        $read = array();
        return self::node( $schema, $read );
    }

    private static function node( $node, array &$read ) {
        if ( $node instanceof \stdClass ) {
            $id = spl_object_id( $node );
            if ( ! isset( $read[ $id ] ) ) {
                $read[ $id ] = $node;
                $read[ $id ] = self::node( (array) $node, $read );
            }
            return $read[ $id ];
        }
        if ( ! is_array( $node ) ) {
            return $node;
        }
        foreach ( array_merge( self::MAPS, array( 'items' ) ) as $keyword ) {
            if ( isset( $node[ $keyword ] ) && self::is_empty_object( $node[ $keyword ] ) ) {
                unset( $node[ $keyword ] );
            }
        }
        foreach ( array_merge( self::MAPS, self::LISTS ) as $keyword ) {
            if ( isset( $node[ $keyword ] ) && ( is_array( $node[ $keyword ] ) || $node[ $keyword ] instanceof \stdClass ) ) {
                $node[ $keyword ] = self::each( (array) $node[ $keyword ], $read );
            }
        }
        foreach ( self::SCHEMAS as $keyword ) {
            if ( ! isset( $node[ $keyword ] ) || self::is_empty_object( $node[ $keyword ] ) ) {
                continue;
            }
            $is_list          = 'items' === $keyword && is_array( $node['items'] ) && isset( $node['items'][0] );
            $node[ $keyword ] = $is_list ? self::each( $node['items'], $read ) : self::node( $node[ $keyword ], $read );
        }
        return array() === $node ? self::ANYTHING : $node;
    }

    private static function is_empty_object( $value ): bool {
        return $value instanceof \stdClass && array() === (array) $value;
    }

    private static function each( array $schemas, array &$read ): array {
        foreach ( $schemas as $key => $schema ) {
            $schemas[ $key ] = self::node( $schema, $read );
        }
        return $schemas;
    }
}
