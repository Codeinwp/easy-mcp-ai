<?php

namespace Easy_MCP_AI\MCP;

use Easy_MCP_AI\Approvals\Approval_Switch;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Reply_Fit {

    const READ_TOOL = 'wp_read_result';

    public static function text_of( array $result ): ?string {
        $content = $result['content'] ?? null;
        if ( ! empty( $result['isError'] ) || isset( $result['_meta'][ Approval_Switch::META_KEY ] ) || ! is_array( $content ) || 1 !== count( $content ) || ! isset( $content[0] ) || ! is_array( $content[0] ) ) {
            return null;
        }
        $block = $content[0];
        return isset( $block['type'], $block['text'] ) && 'text' === $block['type'] && is_string( $block['text'] ) ? $block['text'] : null;
    }

    public static function fits( string $text, int $limit ): bool {
        $lines = substr_count( $text, "\n" ) + ( '' === $text || "\n" === substr( $text, -1 ) ? 0 : 1 );
        return strlen( $text ) <= $limit && $lines <= Reply_Limit::MAX_LINES;
    }

    public static function result_fits( $result, int $spare = 0 ): bool {
        $limit = Reply_Limit::bytes();
        if ( 0 === $limit ) {
            return true;
        }
        $text = is_string( $result ) ? $result : \wp_json_encode( $result, Server::RESULT_JSON_FLAGS );
        return ! is_string( $text ) || self::fits( $text, $limit - $spare );
    }

    public static function long_last( array $result, array $keys ): array {
        if ( ! Server::current_call_reply_is_paged() || self::result_fits( $result ) ) {
            return $result;
        }
        $long = array();
        foreach ( $keys as $key ) {
            if ( array_key_exists( $key, $result ) ) {
                $long[ $key ] = $result[ $key ];
            }
        }
        return array_diff_key( $result, $long ) + $long;
    }

    public static function part( string $text, int $offset, int $limit, string $tool, string $id, bool $write, string $note = '' ): string {
        $total  = strlen( $text );
        $offset = self::character_start( $text, max( 0, min( $offset, $total ) ) );
        $around = strlen( self::first_line( $tool, $total, $total, $total, $total, $id, $write, $note ) ) + strlen( self::last_line( $id, $total ) ) + 2;
        $end    = self::cut( $text, $offset, max( 1, $limit - $around ) );
        $next   = $end < $total ? $end : null;
        return self::first_line( $tool, $offset, $end, $total, $next, $id, $write, $note ) . "\n" . substr( $text, $offset, $end - $offset ) . "\n" . self::last_line( $id, $next );
    }

    private static function cut( string $text, int $offset, int $room ): int {
        $total = strlen( $text );
        $plain = min( $total, $offset + $room );
        $end   = self::line_cap( $text, $offset, $plain );
        if ( $end >= $total ) {
            return $total;
        }
        $end = self::before_escape( $text, $offset, self::character_start( $text, $end ) );
        return $end > $offset ? $end : $plain;
    }

    private static function line_cap( string $text, int $offset, int $end ): int {
        $lines = substr_count( $text, "\n", $offset, $end - $offset ) + ( "\n" === $text[ $end - 1 ] ? 0 : 1 );
        if ( $lines <= Reply_Limit::MAX_LINES ) {
            return $end;
        }
        $at = $offset - 1;
        for ( $line = 0; $line < Reply_Limit::MAX_LINES; $line++ ) {
            $at = strpos( $text, "\n", $at + 1 );
        }
        return (int) $at + 1;
    }

    public static function character_start( string $text, int $at ): int {
        $total = strlen( $text );
        for ( $back = 0; $back <= 3; $back++ ) {
            $start = $at - $back;
            if ( $start <= 0 || $start >= $total || 0x80 !== ( ord( $text[ $start ] ) & 0xC0 ) ) {
                return max( 0, $start );
            }
        }
        return $at;
    }

    private static function before_escape( string $text, int $offset, int $end ): int {
        if ( self::escapes( $text, $offset, $end - 1 ) ) {
            --$end;
        } else {
            for ( $back = 2; $back <= 5; $back++ ) {
                $at = $end - $back;
                if ( $at >= $offset && 'u' === $text[ $at + 1 ] && self::escapes( $text, $offset, $at ) ) {
                    $end = $at;
                    break;
                }
            }
        }
        $high = $end - 6;
        if ( $high >= $offset && self::escapes( $text, $offset, $high ) && 1 === preg_match( '/^\\\\u[dD][89abAB][0-9a-fA-F]{2}\\\\u[dD][c-fC-F]/', substr( $text, $high, 10 ) ) ) {
            return $high;
        }
        return $end;
    }

    private static function escapes( string $text, int $offset, int $at ): bool {
        if ( $at < $offset || '\\' !== $text[ $at ] ) {
            return false;
        }
        $before = 0;
        for ( $i = $at - 1; $i >= $offset && '\\' === $text[ $i ]; $i-- ) {
            ++$before;
        }
        return 0 === $before % 2;
    }

    private static function first_line( string $tool, int $offset, int $end, int $total, ?int $next, string $id, bool $write, string $note ): string {
        $line = sprintf(
            '[Partial result of %1$s: bytes %2$s to %3$s of %4$s%5$s. The text below is a slice of the result, not a complete value: do not save it anywhere.',
            $tool,
            number_format( $offset ),
            number_format( max( $offset, $end - 1 ) ),
            number_format( $total ),
            null === $next ? ', the last part' : ''
        ) . $note;
        if ( null !== $next ) {
            $line .= sprintf( ' To read on, call %1$s with result_id "%2$s" and offset %3$d. Kept for %4$d minutes.', self::READ_TOOL, $id, $next, (int) ( Reply_Store::TTL / 60 ) );
        }
        $line .= $write
            ? sprintf( ' %s has already run: do not call it again to read the rest.', $tool )
            : sprintf( ' For a smaller result, call %s again with narrower arguments.', $tool );
        return $line . ']';
    }

    private static function last_line( string $id, ?int $next ): string {
        if ( null === $next ) {
            return '[End of result.]';
        }
        return sprintf( '[Continues: call %1$s with {"result_id":"%2$s","offset":%3$d}]', self::READ_TOOL, $id, $next );
    }
}
