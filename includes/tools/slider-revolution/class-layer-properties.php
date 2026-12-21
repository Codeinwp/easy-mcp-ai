<?php

namespace Easy_MCP_AI\Tools\Slider_Revolution;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Layer_Properties {

    const LEVELS = array( 'large_desktop', 'desktop', 'notebook', 'tablet', 'mobile' );

    const INHERIT = '#a';

    const INHERIT_WORD = 'inherit';

    const LENGTH = '/^-?(?:\d+|\d*\.\d+)(?:px|%)?\z/';

    const PROPERTIES = array(
        'text'           => array(
            'path'   => array( 'content', 'text' ),
            'layers' => array( 'text' ),
            'device' => false,
            'kind'   => 'text',
        ),
        'font_size'      => array(
            'path'    => array( 'font', 'size' ),
            'layers'  => array( 'text' ),
            'device'  => true,
            'kind'    => 'length',
            'default' => array( '#a', '20', '#a', '#a', '#a' ),
        ),
        'line_height'    => array(
            'path'    => array( 'lh' ),
            'layers'  => array( 'text', 'container' ),
            'device'  => true,
            'kind'    => 'length',
            'default' => array( '#a', '25', '#a', '#a', '#a' ),
        ),
        'letter_spacing' => array(
            'path'    => array( 'font', 'ls' ),
            'layers'  => array( 'text' ),
            'device'  => true,
            'kind'    => 'length',
            'default' => array( '#a', '0', '#a', '#a', '#a' ),
        ),
        'text_align'     => array(
            'path'    => array( 'tA' ),
            'layers'  => array( 'text', 'container' ),
            'device'  => true,
            'kind'    => 'choice',
            'values'  => array( 'left', 'center', 'right', 'justify' ),
            'default' => array( '#a', 'left', '#a', '#a', '#a' ),
        ),
        'x'              => array(
            'path'    => array( 'pos', 'x' ),
            'layers'  => array( 'placed' ),
            'device'  => true,
            'kind'    => 'length',
            'default' => array( '#a', 0, '#a', '#a', '#a' ),
        ),
        'y'              => array(
            'path'    => array( 'pos', 'y' ),
            'layers'  => array( 'placed' ),
            'device'  => true,
            'kind'    => 'length',
            'default' => array( '#a', 0, '#a', '#a', '#a' ),
        ),
        'h_align'        => array(
            'path'    => array( 'pos', 'h' ),
            'layers'  => array( 'placed' ),
            'device'  => true,
            'kind'    => 'choice',
            'values'  => array( 'left', 'center', 'right' ),
            'default' => array( 'left', 'left', 'left', 'left', 'left' ),
        ),
        'v_align'        => array(
            'path'    => array( 'pos', 'v' ),
            'layers'  => array( 'placed' ),
            'device'  => true,
            'kind'    => 'choice',
            'values'  => array( 'top', 'middle', 'bottom' ),
            'default' => array( 'top', 'top', 'top', 'top', 'top' ),
        ),
        'width'          => array(
            'path'    => array( 'size', 'w' ),
            'layers'  => array( 'any' ),
            'device'  => true,
            'kind'    => 'size',
            'default' => array( '#a', 'auto', '#a', '#a', '#a' ),
        ),
        'height'         => array(
            'path'    => array( 'size', 'h' ),
            'layers'  => array( 'any' ),
            'device'  => true,
            'kind'    => 'size',
            'default' => array( '#a', 'auto', '#a', '#a', '#a' ),
        ),
        'visible'        => array(
            'path'    => array( 'vis' ),
            'layers'  => array( 'any' ),
            'device'  => true,
            'kind'    => 'boolean',
            'default' => array( true, true, true, true, true ),
        ),
    );

    const FLOWING = array( 'row', 'column' );

    const BACKGROUND = 'slidebg';

    public static function of( array $layer ): array {
        $type    = isset( $layer['type'] ) && is_string( $layer['type'] ) ? $layer['type'] : '';
        $subtype = isset( $layer['subtype'] ) && is_string( $layer['subtype'] ) ? $layer['subtype'] : '';
        if ( self::BACKGROUND === $subtype ) {
            return array();
        }
        $names = array();
        foreach ( self::PROPERTIES as $name => $property ) {
            foreach ( $property['layers'] as $layers ) {
                if ( 'any' === $layers || ( 'placed' === $layers && ! in_array( $subtype, self::FLOWING, true ) ) || ( '' !== $type && $layers === $type ) ) {
                    $names[] = $name;
                    break;
                }
            }
        }
        return $names;
    }

    public static function value( array $layer, string $name ) {
        $property = self::PROPERTIES[ $name ];
        $value    = self::at( $layer, $property['path'] );
        if ( ! $property['device'] ) {
            return is_scalar( $value ) ? (string) $value : '';
        }
        return null === $value ? $property['default'] : $value;
    }

    public static function is_stored( array $layer, string $name ): bool {
        return null !== self::at( $layer, self::PROPERTIES[ $name ]['path'] );
    }

    public static function is_levels( $value ): bool {
        return is_array( $value ) && array( 0, 1, 2, 3, 4 ) === array_keys( $value );
    }

    public static function inherits_everywhere( array $levels ): bool {
        foreach ( $levels as $level ) {
            if ( self::INHERIT !== $level ) {
                return false;
            }
        }
        return true;
    }

    public static function level_value( string $name, $value ): array {
        $property = self::PROPERTIES[ $name ];
        if ( self::INHERIT_WORD === $value ) {
            return 'boolean' === $property['kind'] ? array( null, 'visible has no inherit: send true or false for each level' ) : array( self::INHERIT, null );
        }
        if ( 'boolean' === $property['kind'] ) {
            return is_bool( $value ) ? array( $value, null ) : array( null, 'must be true or false' );
        }
        if ( 'choice' === $property['kind'] ) {
            return is_string( $value ) && in_array( $value, $property['values'], true ) ? array( $value, null ) : array( null, 'must be one of ' . implode( ', ', $property['values'] ) . ' or inherit' );
        }
        if ( 'size' === $property['kind'] && 'auto' === $value ) {
            return array( $value, null );
        }
        if ( is_float( $value ) && is_finite( $value ) && floor( $value ) === $value && abs( $value ) < PHP_INT_MAX ) {
            return array( (int) $value, null );
        }
        if ( ( is_int( $value ) || is_float( $value ) ) && is_finite( (float) $value ) ) {
            return array( $value, null );
        }
        if ( is_string( $value ) && 1 === preg_match( self::LENGTH, $value ) ) {
            return array( $value, null );
        }
        return array( null, 'must be a number of pixels or a percentage (16, "16px", "50%")' . ( 'size' === $property['kind'] ? ', auto' : '' ) . ' or inherit' );
    }

    public static function at( array $tree, array $path ) {
        foreach ( $path as $key ) {
            if ( ! is_array( $tree ) || ! array_key_exists( $key, $tree ) ) {
                return null;
            }
            $tree = $tree[ $key ];
        }
        return $tree;
    }

    public static function put( array &$tree, array $path, $value ): void {
        $ref = &$tree;
        foreach ( $path as $key ) {
            if ( ! isset( $ref[ $key ] ) || ! is_array( $ref[ $key ] ) ) {
                $ref[ $key ] = array();
            }
            $ref = &$ref[ $key ];
        }
        $ref = $value;
        unset( $ref );
    }
}
