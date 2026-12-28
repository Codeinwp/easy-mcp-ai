<?php

namespace Easy_MCP_AI;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Url_Secrets {

    public static function mask( string $text, bool $html = false ): string {
        $spans = array();
        foreach ( self::query_depths( $html ) as $level => $depth ) {
            if ( ! preg_match_all( '/' . $depth['start'] . '((?:' . $depth['name'] . ')+)' . $depth['equals'] . '/i', $text, $found, PREG_OFFSET_CAPTURE ) ) {
                continue;
            }
            foreach ( $found[0] as $i => $match ) {
                if ( ! self::is_secret_parameter( self::decoded_name( $found[1][ $i ][0], $level ) ) ) {
                    continue;
                }
                $from    = $match[1] + strlen( $match[0] );
                $length  = preg_match( '/' . $depth['stop'] . '/i', $text, $stop, PREG_OFFSET_CAPTURE, $from ) ? $stop[0][1] - $from : strlen( $text ) - $from;
                $spans[] = array( $from, $from + $length );
            }
        }
        sort( $spans );
        $merged = array();
        foreach ( $spans as $span ) {
            $last = count( $merged ) - 1;
            if ( $last >= 0 && $span[0] <= $merged[ $last ][1] ) {
                $merged[ $last ][1] = max( $merged[ $last ][1], $span[1] );
            } elseif ( $span[1] > $span[0] ) {
                $merged[] = $span;
            }
        }
        foreach ( array_reverse( $merged ) as $span ) {
            $text = substr_replace( $text, Text_Redactor::MASK, $span[0], $span[1] - $span[0] );
        }
        return $text;
    }

    private static function decoded_name( string $name, int $level ): string {
        for ( $i = 0; $i <= $level; $i++ ) {
            $name = urldecode( $name );
        }
        return $name;
    }

    private static function query_depths( bool $html ): array {
        $raw = '[^=&#?\s"<>%]';
        return array(
            array(
                'start'  => $html ? '(?:&(?:amp|#0*38|#x0*26);|[?&])' : '[?&]',
                'equals' => '=',
                'name'   => '[^=&#?\s"<>]',
                'stop'   => '[&#\s"<>]',
            ),
            array(
                'start'  => '%(?:3f|26)',
                'equals' => '%3d',
                'name'   => $raw . '|%(?!3d|26|3f|23)[0-9a-f]{2}',
                'stop'   => '[&#\s"<>]|%(?:26|23)',
            ),
            array(
                'start'  => '%25(?:3f|26)',
                'equals' => '%253d',
                'name'   => $raw . '|%25(?!3d|26|3f|23)[0-9a-f]{2}|%(?!25|3d|26|3f|23)[0-9a-f]{2}',
                'stop'   => '[&#\s"<>]|%(?:26|23)|%25(?:26|23)',
            ),
        );
    }

    public static function is_secret_parameter( string $name ): bool {
        foreach ( (array) preg_split( '/[\[\]]+/', $name, -1, PREG_SPLIT_NO_EMPTY ) as $part ) {
            if ( Nested_Secrets::is_secret_key( (string) $part ) ) {
                return true;
            }
            $part = Ascii::lower( (string) $part );
            if ( in_array( $part, array( 'code', 'sig', 'otp', 'newuseremail' ), true )
                || 1 === preg_match( '/(?:key|hash)$/', $part )
                || Text_Redactor::is_sensitive_key( $part )
                || 1 === preg_match( '/signature|nonce|session|cookie/', $part ) ) {
                return true;
            }
        }
        return false;
    }
}
