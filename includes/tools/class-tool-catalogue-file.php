<?php
namespace Easy_MCP_AI\Tools;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Tool_Catalogue_File {
    private const WIDTH = 25;
    private const END   = 12;
    private $file;
    private $count;
    private $start;
    private $current;

    private function __construct( $file, int $count, int $start ) {
        $this->file  = $file;
        $this->count = $count;
        $this->start = $start;
    }

    public static function open(): ?self {
        $path = Tool_Index::dir() . 'catalogue.json';
        // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen -- Random access to the shipped index.
        $file = is_readable( $path ) ? fopen( $path, 'rb' ) : false;
        if ( ! $file ) {
            return null;
        }
        $header = fgets( $file, 32 );
        if ( ! $header || ! preg_match( '/^\[([1-9][0-9]*),\n\z/', $header, $match ) ) {
            return null;
        }
        if ( 0 !== fseek( $file, -self::END, SEEK_END ) ) {
            return null;
        }
        $length = ftell( $file );
        if ( ! preg_match( '/^"([0-9a-f]{8})"\]\n\z/', (string) fgets( $file ), $end ) || ! rewind( $file ) ) {
            return null;
        }
        $sum = hash_init( 'adler32' );
        if ( hash_update_stream( $sum, $file, $length ) !== $length || hash_final( $sum ) !== $end[1] ) {
            return null;
        }
        return new self( $file, (int) $match[1], strlen( $header ) );
    }

    private static function unpack( $value ) {
        if ( ! is_array( $value ) && ! is_object( $value ) ) {
            return $value;
        }
        if ( is_object( $value ) && ! (array) $value ) {
            return $value;
        }
        return array_map( array( self::class, 'unpack' ), (array) $value );
    }

    private function row( int $i, bool $sorted ): array {
        if ( 0 !== fseek( $this->file, $this->start + self::WIDTH * $i ) ) {
            throw new \RuntimeException( 'Cannot seek the tool index.' );
        }
        $pair = fgets( $this->file, self::WIDTH + 1 );
        if ( ! $pair || ! preg_match( '/^\[ *([0-9]+), *([0-9]+)\],\n\z/', $pair, $offset ) ) {
            throw new \RuntimeException( 'Invalid tool index offset.' );
        }
        $pos = $this->start + self::WIDTH * $this->count + (int) $offset[ $sorted ? 2 : 1 ];
        if ( 0 !== fseek( $this->file, $pos ) ) {
            throw new \RuntimeException( 'Cannot seek the tool definition.' );
        }
        $line = fgets( $this->file );
        $row  = $line ? json_decode( substr( $line, 0, -2 ) ) : null;
        if ( ! is_array( $row ) || 3 !== count( $row ) || ! is_string( $row[0] ) || ! isset( $row[1]->name ) ) {
            throw new \RuntimeException( 'Invalid tool index row.' );
        }
        return self::unpack( $row );
    }

    public function rows( bool $sorted ): \Generator {
        for ( $i = 0; $i < $this->count; ++$i ) {
            $this->current = $this->row( $i, $sorted );
            yield $this->current;
        }
    }

    public function find( string $name ): ?array {
        if ( ( $this->current[1]['name'] ?? null ) === $name ) {
            return $this->current;
        }
        $low  = 0;
        $high = $this->count - 1;
        while ( $low <= $high ) {
            $mid = intdiv( $low + $high, 2 );
            $row = $this->row( $mid, true );
            $cmp = strcmp( $row[1]['name'], $name );
            if ( 0 === $cmp ) {
                $this->current = $row;
                return $row;
            }
            if ( $cmp < 0 ) {
                $low = $mid + 1;
            } else {
                $high = $mid - 1;
            }
        }
        return null;
    }
}
