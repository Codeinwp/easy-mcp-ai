<?php
namespace Easy_MCP_AI\Tools;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Tool_Index {

    private static $names = null;

    private static $records = array();

    private static $directories = array();

    private static $definitions = array();

    public static function name( string $class ): ?string {
        return self::names()[ $class ] ?? null;
    }

    private static function names(): array {
        if ( null === self::$names ) {
            self::$names = self::read( 'names' );
        }
        return self::$names;
    }

    public static function record( string $class ): ?array {
        $dir = self::directory( $class );
        if ( null === $dir ) {
            return null;
        }
        if ( ! isset( self::$records[ $dir ] ) ) {
            self::$records[ $dir ] = self::read( self::records_file( $dir ) );
        }
        return self::$records[ $dir ][ $class ] ?? null;
    }

    public static function record_named( string $name ): ?array {
        $class = self::class_named( $name );
        return null === $class ? null : self::record( $class );
    }

    public static function class_named( string $name ): ?string {
        $class = array_search( $name, self::names(), true );
        return false === $class ? null : $class;
    }

    public static function definition( string $class ): ?array {
        $record = self::record( $class );
        if ( null === $record || ! $record['static'] ) {
            return null;
        }
        $dir = (string) self::directory( $class );
        if ( ! isset( self::$definitions[ $dir ] ) ) {
            self::$definitions[ $dir ] = self::read( self::definitions_file( $dir ) );
        }
        $parts = self::$definitions[ $dir ][ $class ] ?? null;
        if ( null === $parts ) {
            return null;
        }
        return self::assemble( $record, $parts );
    }

    public static function assemble( array $record, array $parts ): ?array {
        foreach ( $record['unless'] ?? array() as $condition ) {
            if ( Site_Conditions::holds( $condition ) ) {
                return null;
            }
        }
        $parts = self::copy( $parts );
        return Base_Tool::definition_of(
            $record['name'],
            $parts['description'],
            $parts['inputSchema'],
            $parts['outputSchema'] ?? null,
            $record['annotations'],
            $parts['ui'] ?? Base_Tool::approval_card_meta( $record['annotations'] )
        );
    }

    private static function copy( array $value ): array {
        foreach ( $value as $key => $item ) {
            if ( $item instanceof \stdClass ) {
                $value[ $key ] = (object) self::copy( (array) $item );
            } elseif ( is_array( $item ) ) {
                $copy = self::copy( $item );
                if ( $copy !== $item ) {
                    $value[ $key ] = $copy;
                }
            }
        }
        return $value;
    }

    private static function directory( string $class ): ?string {
        if ( ! array_key_exists( $class, self::$directories ) ) {
            self::$directories[ $class ] = Tool_Directories::of( $class );
        }
        return self::$directories[ $class ];
    }

    public static function records_file( string $dir ): string {
        return 'records-' . str_replace( '/', '-', $dir );
    }

    public static function definitions_file( string $dir ): string {
        return 'definitions-' . str_replace( '/', '-', $dir );
    }

    public static function dir(): string {
        return dirname( __DIR__ ) . '/tool-index/';
    }

    private static function read( string $file ): array {
        $path = self::dir() . $file . '.php';
        $data = is_readable( $path ) ? require $path : array();
        return is_array( $data ) ? $data : array();
    }
}
