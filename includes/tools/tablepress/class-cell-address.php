<?php

namespace Easy_MCP_AI\Tools\Tablepress;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Cell_Address {

    public static function letters( int $column ): string {
        $letters = '';
        for ( $left = $column + 1; $left > 0; $left = intdiv( $left - 1, 26 ) ) {
            $letters = chr( 65 + ( $left - 1 ) % 26 ) . $letters;
        }
        return $letters;
    }

    public static function column( string $letters ): ?int {
        if ( 1 !== preg_match( '/^[A-Za-z]{1,3}\z/', $letters ) ) {
            return null;
        }
        $index = 0;
        foreach ( str_split( strtoupper( $letters ) ) as $letter ) {
            $index = $index * 26 + ord( $letter ) - 64;
        }
        return $index - 1;
    }

    public static function of( int $row, int $column ): string {
        return self::letters( $column ) . ( $row + 1 );
    }

    public static function parse( string $address ): ?array {
        if ( 1 !== preg_match( '/^([A-Za-z]{1,3})([1-9][0-9]{0,8})\z/', $address, $match ) ) {
            return null;
        }
        return array( (int) $match[2] - 1, (int) self::column( $match[1] ) );
    }
}
