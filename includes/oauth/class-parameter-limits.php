<?php

namespace Easy_MCP_AI\OAuth;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Parameter_Limits {

    const MAX_VALUE_BYTES = 4096;

    const MAX_SCOPE_BYTES = 65535;

    const MAX_SCOPE_TOKEN_BYTES = 1024;

    const MAX_TEXT_CHARS = 65535;

    public static function fits( $value, int $bytes = self::MAX_VALUE_BYTES ): bool {
        return ! is_string( $value ) || strlen( $value ) <= $bytes;
    }

    public static function cut( $value ) {
        return self::fits( $value ) ? $value : mb_substr( $value, 0, intdiv( self::MAX_VALUE_BYTES, 4 ) );
    }

    public static function reduce( $value ) {
        if ( self::fits( $value ) ) {
            return $value;
        }
        $text = wp_check_invalid_utf8( $value );
        if ( false !== strpos( $text, '<' ) ) {
            $text = strip_tags( self::without_scripts( (string) wp_pre_kses_less_than( $text ) ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.strip_tags_strip_tags -- wp_strip_all_tags() is the slow step; its other half runs just before.
        }
        return self::without_octets( $text );
    }

    private static function without_scripts( string $text ): string {
        $lower    = strtolower( $text );
        $kept     = '';
        $from     = 0;
        $at       = 0;
        $unclosed = array();
        while ( 1 === preg_match( '/<(script|style)/', $lower, $match, PREG_OFFSET_CAPTURE, $at ) ) {
            $start = $match[0][1];
            $name  = $match[1][0];
            $at    = $start + 1;
            if ( isset( $unclosed[ $name ] ) ) {
                continue;
            }
            $close = '</' . $name . '>';
            $body  = strpos( $lower, '>', $at );
            $end   = false === $body ? false : strpos( $lower, $close, $body );
            if ( false === $end ) {
                $unclosed[ $name ] = true;
                continue;
            }
            $kept .= substr( $text, $from, $start - $from );
            $from  = $end + strlen( $close );
            $at    = $from;
        }
        return $kept . substr( $text, $from );
    }

    public static function without_octets( string $text ): string {
        $kept   = 0;
        $length = strlen( $text );
        for ( $i = 0; $i < $length; $i++ ) {
            $text[ $kept++ ] = $text[ $i ];
            if ( $kept > 2 && '%' === $text[ $kept - 3 ] && ctype_xdigit( $text[ $kept - 2 ] . $text[ $kept - 1 ] ) ) {
                $kept -= 3;
            }
        }
        return substr( $text, 0, $kept );
    }

    public static function clean_text( string $text, int $chars ): string {
        $text = mb_substr( ltrim( $text ), 0, self::MAX_TEXT_CHARS );
        return mb_substr( sanitize_text_field( self::reduce( $text ) ), 0, $chars );
    }

    public static function scope_list( $scope ): ?array {
        if ( self::fits( $scope ) ) {
            return array_values( array_filter( array_map( 'trim', explode( ' ', sanitize_text_field( $scope ) ) ) ) );
        }
        if ( ! self::fits( $scope, self::MAX_SCOPE_BYTES ) ) {
            return null;
        }
        $scopes = array();
        foreach ( preg_split( '/[\r\n\t ]+/', $scope, -1, PREG_SPLIT_NO_EMPTY ) as $token ) {
            if ( ! self::fits( $token, self::MAX_SCOPE_TOKEN_BYTES ) ) {
                return null;
            }
            $scopes[] = sanitize_text_field( $token );
        }
        return array_values( array_filter( $scopes ) );
    }
}
