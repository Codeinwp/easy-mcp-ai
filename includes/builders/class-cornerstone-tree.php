<?php

namespace Easy_MCP_AI\Builders;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Cornerstone_Tree {

    const CHILDREN = '_modules';

    public static function entries( array $elements, string $parent = '' ): array {
        $entries = array();
        foreach ( array_values( $elements ) as $index => $element ) {
            if ( is_array( $element ) ) {
                $address   = '' === $parent ? (string) $index : $parent . '.' . $index;
                $entries[] = array(
                    'address' => $address,
                    'element' => $element,
                );
                $entries   = array_merge( $entries, self::entries( self::children( $element ), $address ) );
            }
        }
        return $entries;
    }

    public static function at( array $elements, string $address ): ?array {
        $path = self::path( $address );
        if ( null === $path ) {
            return null;
        }
        $element = null;
        foreach ( $path as $index ) {
            $element = array_values( null === $element ? $elements : self::children( $element ) )[ $index ] ?? null;
            if ( ! is_array( $element ) ) {
                return null;
            }
        }
        return $element;
    }

    public static function with( array $elements, string $address, array $element ): array {
        $path = self::path( $address );
        return null === $path || null === self::at( $elements, $address ) ? $elements : self::put( $elements, $path, $element );
    }

    public static function children( array $element ): array {
        $children = $element[ self::CHILDREN ] ?? null;
        return is_array( $children ) ? $children : array();
    }

    public static function type( array $element ): string {
        return isset( $element['_type'] ) && is_string( $element['_type'] ) ? $element['_type'] : '';
    }

    private static function put( array $elements, array $path, array $element ): array {
        $elements = array_values( $elements );
        $index    = array_shift( $path );
        if ( array() !== $path ) {
            $parent                   = $elements[ $index ];
            $parent[ self::CHILDREN ] = self::put( self::children( $parent ), $path, $element );
            $element                  = $parent;
        }
        $elements[ $index ] = $element;
        return $elements;
    }

    private static function path( string $address ): ?array {
        return 1 === preg_match( '/^\d{1,6}(?:\.\d{1,6})*\z/', $address ) ? array_map( 'intval', explode( '.', $address ) ) : null;
    }
}
