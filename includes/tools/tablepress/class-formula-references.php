<?php

namespace Easy_MCP_AI\Tools\Tablepress;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Formula_References {

    const END = '(?=[$A-Za-z0-9])(\$?[A-Za-z]{1,3})?(\$?[1-9][0-9]{0,8})?';

    const PATTERN = '/"(?:[^"]|"")*"|(?<![A-Za-z0-9_.$])(?|' . self::END . '(\s*:\s*)' . self::END . '|(\$?[A-Za-z]{1,3})(\$?[1-9][0-9]{0,8}))(?![A-Za-z0-9_.(])/';

    private $rows;

    private $columns;

    private $row_count;

    private $column_count;

    public function __construct( array $rows, int $row_count, array $columns, int $column_count ) {
        $this->rows         = $rows;
        $this->row_count    = $row_count;
        $this->columns      = $columns;
        $this->column_count = $column_count;
    }

    public static function is_formula( string $cell ): bool {
        return strlen( $cell ) > 1 && '=' === $cell[0];
    }

    public function move( string $cell ): array {
        if ( ! self::is_formula( $cell ) ) {
            return array( $cell, array() );
        }
        $lost = array();
        $move = function ( string $formula ) use ( &$lost ): string {
            return (string) preg_replace_callback(
                self::PATTERN,
                function ( array $match ) use ( &$lost ): string {
                    if ( '"' === $match[0][0] ) {
                        return $match[0];
                    }
                    $moved = $this->reference( $match );
                    if ( null === $moved ) {
                        $lost[] = $match[0];
                        return $match[0];
                    }
                    return $moved;
                },
                $formula
            );
        };
        if ( 1 === preg_match( '/{(.+?)}/', $cell ) ) {
            $moved = (string) preg_replace_callback(
                '/{(.+?)}/',
                static function ( array $match ) use ( $move ): string {
                    return '{' . $move( $match[1] ) . '}';
                },
                $cell
            );
        } else {
            $moved = '=' . $move( substr( $cell, 1 ) );
        }
        return array( $moved, $lost );
    }

    private function reference( array $match ): ?string {
        $match  += array_fill( 0, 6, '' );
        $columns = self::ends( array( $match[1], $match[4] ), '' !== $match[3], $this->columns, $this->column_count );
        $rows    = self::ends( array( $match[2], $match[5] ), '' !== $match[3], $this->rows, $this->row_count );
        if ( null === $columns || null === $rows ) {
            return null;
        }
        return $columns[0] . $rows[0] . $match[3] . $columns[1] . $rows[1];
    }

    private static function ends( array $sent, bool $is_range, array $order, int $count ): ?array {
        $named = array();
        foreach ( array_filter( $sent, 'strlen' ) as $end => $text ) {
            $name          = ltrim( $text, '$' );
            $named[ $end ] = ctype_digit( $name ) ? (int) $name - 1 : (int) Cell_Address::column( $name );
        }
        if ( array() === $named ) {
            return $sent;
        }
        $from = $named[0] ?? 0;
        $to   = $named[1] ?? ( $is_range ? max( $from, $count - 1 ) : $from );
        $now  = self::span( $order, $count, min( $from, $to ), max( $from, $to ) );
        if ( null === $now
            || ( ! isset( $named[0] ) && array() !== array_filter( array_slice( $order, 0, $now[0] ), 'is_int' ) )
            || ( $is_range && ! isset( $named[1] ) && array() !== array_filter( array_slice( $order, $now[1] + 1 ), 'is_int' ) )
        ) {
            return null;
        }
        foreach ( array_keys( $named ) as $end ) {
            $text         = $sent[ $end ];
            $name         = ctype_digit( ltrim( $text, '$' ) ) ? (string) ( $now[ $end ] + 1 ) : Cell_Address::letters( $now[ $end ] );
            $sent[ $end ] = ( '$' === $text[0] ? '$' : '' ) . ( strtolower( $text ) === $text ? strtolower( $name ) : $name );
        }
        return $sent;
    }

    private static function span( array $order, int $count, int $from, int $to ): ?array {
        $outside = count( $order ) - $count;
        if ( $from >= $count ) {
            return array( $from + $outside, $to + $outside );
        }
        $now = array();
        foreach ( $order as $index => $read ) {
            if ( null !== $read && $read >= $from && $read <= $to ) {
                $now[] = $index;
            }
        }
        if ( array() === $now ) {
            return null;
        }
        $first = min( $now );
        $last  = max( $now );
        for ( $index = $first; $index <= $last; $index++ ) {
            if ( null !== $order[ $index ] && ( $order[ $index ] < $from || $order[ $index ] > $to ) ) {
                return null;
            }
        }
        return array( $first, $to >= $count ? $to + $outside : $last );
    }
}
