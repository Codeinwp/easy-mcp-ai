<?php

namespace Easy_MCP_AI\Tools;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Route_Pagination_Mismatch {

    public static function of( array $query, $data, ?array $per_page ): ?array {
        $asked = array();
        foreach ( array( 'page', 'per_page' ) as $key ) {
            $value = self::whole_number( $query[ $key ] ?? null );
            if ( null !== $value && $value > 0 ) {
                $asked[ $key ] = $value;
            }
        }
        if ( ! $asked ) {
            return null;
        }
        $paginators = self::paginators( $data );
        if ( 1 !== count( $paginators ) ) {
            return null;
        }
        list( $in, $paginator ) = $paginators[0];
        $returned               = array(
            'page'     => (int) self::whole_number( $paginator->current_page ),
            'per_page' => (int) self::whole_number( $paginator->per_page ),
        );
        $wrong     = array();
        if ( isset( $asked['page'] ) && $returned['page'] !== $asked['page'] ) {
            $wrong[] = 'page';
        }
        if ( isset( $asked['per_page'] ) && self::per_page_differs( $asked['per_page'], $returned['per_page'], $per_page ) ) {
            $wrong[] = 'per_page';
        }
        if ( ! $wrong ) {
            return null;
        }
        $said = array();
        foreach ( $wrong as $key ) {
            $said[] = sprintf( '%s %d, not %d', $key, $returned[ $key ], $asked[ $key ] );
        }
        return array(
            'asked'    => $asked,
            'returned' => $returned,
            'in'       => $in,
            'note'     => sprintf( 'The route did not return the page asked for: its reply%s says %s. The data below is that page, not the one in `query`.', '' === $in ? '' : ' (`' . $in . '`)', implode( ' and ', $said ) ),
        );
    }

    public static function decode( string $json ) {
        return json_decode( $json );
    }

    private static function per_page_differs( int $asked, int $returned, ?array $argument ): bool {
        if ( $returned > $asked ) {
            return true;
        }
        $maximum = self::whole_number( $argument['maximum'] ?? null );
        return $returned < $asked && null !== $maximum && $returned < min( $asked, $maximum );
    }

    private static function paginators( $data ): array {
        if ( ! is_object( $data ) && ! is_array( $data ) ) {
            return array();
        }
        $found = array();
        if ( self::is_paginator( $data ) ) {
            $found[] = array( '', $data );
        }
        foreach ( is_object( $data ) ? get_object_vars( $data ) : $data as $key => $value ) {
            if ( self::is_paginator( $value ) ) {
                $found[] = array( (string) $key, $value );
            }
        }
        return $found;
    }

    private static function is_paginator( $value ): bool {
        return $value instanceof \stdClass
            && null !== self::whole_number( $value->current_page ?? null )
            && null !== self::whole_number( $value->per_page ?? null )
            && isset( $value->data ) && is_array( $value->data );
    }

    private static function whole_number( $value ): ?int {
        if ( is_int( $value ) ) {
            return $value;
        }
        if ( is_string( $value ) && 1 === preg_match( '/^\d+\z/', $value ) ) {
            return (int) $value;
        }
        if ( is_float( $value ) && floor( $value ) === $value && abs( $value ) < PHP_INT_MAX ) {
            return (int) $value;
        }
        return null;
    }
}
