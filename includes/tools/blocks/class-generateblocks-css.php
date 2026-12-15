<?php
namespace Easy_MCP_AI\Tools\Blocks;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Generateblocks_Css {

    const BREAKING = '{}<;';

    public static function build( string $selector, array $styles ): ?string {
        $own    = array();
        $nested = '';
        foreach ( $styles as $key => $value ) {
            $key = (string) $key;
            if ( is_array( $value ) ) {
                $rules = self::nested( $selector, $key, $value );
                if ( null === $rules ) {
                    return null;
                }
                $nested .= $rules;
                continue;
            }
            if ( ! is_string( $value ) && ! is_int( $value ) && ! is_float( $value ) ) {
                return null;
            }
            $value = trim( (string) $value );
            if ( '' === $value ) {
                continue;
            }
            $property = self::property( $key );
            if ( null === $property || self::breaks( $value ) ) {
                return null;
            }
            $own[] = $property . ':' . $value;
        }
        return ( array() === $own ? '' : $selector . '{' . implode( ';', $own ) . '}' ) . $nested;
    }

    public static function sets( array $styles ): ?array {
        $css = self::build( '&', $styles );
        if ( null === $css ) {
            return null;
        }
        $sets   = array();
        $around = array();
        $text   = '';
        foreach ( '' === $css ? array() : str_split( $css ) as $character ) {
            if ( '{' === $character ) {
                $around[] = $text;
                $text     = '';
                continue;
            }
            if ( ';' !== $character && '}' !== $character ) {
                $text .= $character;
                continue;
            }
            if ( '' !== $text ) {
                list( $property, $value )                             = explode( ':', $text, 2 );
                $sets[ implode( '{', $around ) . '{' . $property ] = $value;
            }
            $text = '';
            if ( '}' === $character ) {
                array_pop( $around );
            }
        }
        ksort( $sets, SORT_STRING );
        $list = array();
        foreach ( $sets as $property => $value ) {
            $list[] = $property . ':' . $value;
        }
        return $list;
    }

    private static function nested( string $selector, string $key, array $styles ): ?string {
        $key   = trim( $key );
        $first = '' === $key ? '' : $key[0];
        if ( self::breaks( $key ) || ( '&' !== $first && '@' !== $first ) ) {
            return null;
        }
        if ( '&' === $first ) {
            $rules = '';
            foreach ( self::selectors( $key ) as $one ) {
                $own = '' === $one || '&' !== $one[0] || false !== strpos( $one, '&', 1 ) ? null : self::build( $selector . substr( $one, 1 ), $styles );
                if ( null === $own ) {
                    return null;
                }
                $rules .= $own;
            }
            return $rules;
        }
        $rules = self::build( $selector, $styles );
        if ( null === $rules ) {
            return null;
        }
        return '' === $rules ? '' : $key . '{' . $rules . '}';
    }

    private static function selectors( string $list ): array {
        $selectors = array( '' );
        $depth     = 0;
        $quote     = '';
        $escaped   = false;
        foreach ( str_split( $list ) as $character ) {
            if ( $escaped || '\\' === $character ) {
                $escaped = ! $escaped;
            } elseif ( '' !== $quote ) {
                $quote = $character === $quote ? '' : $quote;
            } elseif ( '"' === $character || "'" === $character ) {
                $quote = $character;
            } else {
                $depth += (int) in_array( $character, array( '(', '[' ), true ) - (int) in_array( $character, array( ')', ']' ), true );
                if ( ',' === $character && $depth <= 0 ) {
                    $selectors[] = '';
                    continue;
                }
            }
            $selectors[ count( $selectors ) - 1 ] .= $character;
        }
        return array_map( 'trim', $selectors );
    }

    private static function property( string $key ): ?string {
        if ( 1 === preg_match( '/^--[A-Za-z0-9_-]+\z/', $key ) ) {
            return $key;
        }
        if ( 1 !== preg_match( '/^[A-Za-z][A-Za-z0-9]*\z/', $key ) ) {
            return null;
        }
        return strtolower( (string) preg_replace( '/[A-Z]/', '-$0', $key ) );
    }

    private static function breaks( string $text ): bool {
        return strlen( $text ) !== strcspn( $text, self::BREAKING );
    }
}
