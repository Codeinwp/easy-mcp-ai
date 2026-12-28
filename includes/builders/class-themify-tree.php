<?php

namespace Easy_MCP_AI\Builders;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Themify_Tree {

    const NESTED = 'builder_content';

    public static function entries( array $rows ): array {
        return self::rows( $rows, array(), '' );
    }

    public static function children( array $element, string $kind ): array {
        $children = array();
        foreach ( self::holders( $element, $kind ) as $keys ) {
            foreach ( self::value( $element, $keys ) as $child ) {
                if ( is_array( $child ) ) {
                    $children[] = array( self::child_kind( $kind, $child ), $child );
                }
            }
        }
        return $children;
    }

    public static function type( array $element, string $kind ): string {
        return 'module' === $kind && isset( $element['mod_name'] ) && is_string( $element['mod_name'] ) ? $element['mod_name'] : $kind;
    }

    public static function id( array $element ): string {
        return isset( $element['element_id'] ) && is_scalar( $element['element_id'] ) ? (string) $element['element_id'] : '';
    }

    public static function value( array $data, array $path ) {
        $value = $data;
        foreach ( $path as $key ) {
            if ( ! is_array( $value ) || ! array_key_exists( $key, $value ) ) {
                return null;
            }
            $value = $value[ $key ];
        }
        return $value;
    }

    public static function put( array $data, array $path, $value ): array {
        if ( array() === $path ) {
            return (array) $value;
        }
        $key = array_shift( $path );
        if ( array() === $path ) {
            $data[ $key ] = $value;
            return $data;
        }
        $data[ $key ] = self::put( isset( $data[ $key ] ) && is_array( $data[ $key ] ) ? $data[ $key ] : array(), $path, $value );
        return $data;
    }

    public static function json( string $text ): ?array {
        if ( '' === $text || ( '{' !== $text[0] && '[' !== $text[0] ) ) {
            return null;
        }
        for ( $try = 0; $try < 4; $try++ ) {
            $data = json_decode( $text, true );
            if ( JSON_ERROR_NONE === json_last_error() ) {
                return is_array( $data ) ? $data : null;
            }
            $text = stripslashes( $text );
        }
        return null;
    }

    private static function rows( array $rows, array $path, string $parent ): array {
        $entries = array();
        foreach ( $rows as $key => $row ) {
            if ( is_array( $row ) ) {
                $entries = array_merge( $entries, self::entry( $row, 'row', $path, $key, $parent ) );
            }
        }
        return $entries;
    }

    private static function entry( array $element, string $kind, array $list, $key, string $parent ): array {
        $path    = array_merge( $list, array( $key ) );
        $id      = self::id( $element );
        $entries = array(
            array(
                'id'     => $id,
                'kind'   => $kind,
                'type'   => self::type( $element, $kind ),
                'path'   => $path,
                'list'   => $list,
                'parent' => $parent,
            ),
        );
        foreach ( self::holders( $element, $kind ) as $keys ) {
            $below = array_merge( $path, $keys );
            foreach ( self::value( $element, $keys ) as $child_key => $child ) {
                if ( is_array( $child ) ) {
                    $entries = array_merge( $entries, self::entry( $child, self::child_kind( $kind, $child ), $below, $child_key, $id ) );
                }
            }
        }
        return $entries;
    }

    private static function holders( array $element, string $kind ): array {
        if ( 'module' !== $kind ) {
            $key = 'column' === $kind ? 'modules' : 'cols';
            return isset( $element[ $key ] ) && is_array( $element[ $key ] ) ? array( array( $key ) ) : array();
        }
        $holders = array();
        foreach ( isset( $element['mod_settings'] ) && is_array( $element['mod_settings'] ) ? $element['mod_settings'] : array() as $list => $items ) {
            foreach ( is_array( $items ) ? $items : array() as $index => $item ) {
                if ( is_array( $item ) && isset( $item[ self::NESTED ] ) && is_array( $item[ self::NESTED ] ) ) {
                    $holders[] = array( 'mod_settings', $list, $index, self::NESTED );
                }
            }
        }
        return $holders;
    }

    private static function child_kind( string $kind, array $child ): string {
        if ( 'module' === $kind ) {
            return 'row';
        }
        if ( 'column' !== $kind ) {
            return 'column';
        }
        return isset( $child['mod_name'] ) || ! isset( $child['cols'] ) ? 'module' : 'subrow';
    }
}
