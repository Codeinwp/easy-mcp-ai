<?php

namespace Easy_MCP_AI;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Scrub_Bounds {

    const MAX_DEPTH = 128;

    const MAX_NODES = 1000000;

    const MAX_DECODE_BYTES = 4194304;

    const READ = 'read';

    const LOSSY = 'lossy';

    const BOUND = 'bound';

    const UNREADABLE = 'unreadable';

    const PLAIN = 'plain';

    private static $left = null;

    public static function run( callable $scrub, callable $exhausted ) {
        if ( null !== self::$left ) {
            return $scrub();
        }
        self::$left = self::MAX_NODES;
        try {
            return $scrub();
        } catch ( Scrub_Exhausted $e ) {
            unset( $e );
            return $exhausted();
        } finally {
            self::$left = null;
        }
    }

    public static function spend( int $nodes = 1 ): void {
        if ( null === self::$left ) {
            return;
        }
        self::$left -= $nodes;
        if ( self::$left < 0 ) {
            throw new Scrub_Exhausted( 'The credential scrub ran out of its node budget.' );
        }
    }

    public static function fits( $value ): bool {
        if ( ! is_array( $value ) && ! is_object( $value ) ) {
            return true;
        }
        $left = self::MAX_NODES;
        $open = array();
        $memo = array();
        try {
            return null !== self::measure( $value, 0, $left, $open, $memo );
        } catch ( Scrub_Exhausted $e ) {
            unset( $e );
            return false;
        }
    }

    private static function measure( $value, int $depth, int &$left, array &$open, array &$memo ): ?int {
        if ( --$left < 0 ) {
            return null;
        }
        if ( ! is_array( $value ) && ! is_object( $value ) ) {
            return 1;
        }
        if ( $depth >= self::MAX_DEPTH ) {
            return null;
        }
        if ( is_object( $value ) ) {
            $id = 'o' . spl_object_id( $value );
            if ( isset( $open[ $id ] ) ) {
                return null;
            }
            if ( isset( $memo[ $id ] ) ) {
                return self::counted( $memo[ $id ][0], $left );
            }
            $open[ $id ] = true;
            $form        = self::json_form( $value );
            $count       = is_object( $form ) ? self::measure_members( get_object_vars( $form ), $depth, $left, $open, $memo ) : self::measure( $form, $depth, $left, $open, $memo );
            unset( $open[ $id ] );
            if ( null !== $count ) {
                $memo[ $id ] = array( $count, $form );
            }
            return $count;
        }
        return self::measure_members( $value, $depth, $left, $open, $memo );
    }

    private static function measure_members( array $members, int $depth, int &$left, array &$open, array &$memo ): ?int {
        $count = 1;
        foreach ( $members as $key => $item ) {
            $reference = \ReflectionReference::fromArrayElement( $members, $key );
            if ( null === $reference ) {
                $nodes = self::measure( $item, $depth + 1, $left, $open, $memo );
            } else {
                $id = 'r' . $reference->getId();
                if ( isset( $open[ $id ] ) ) {
                    return null;
                }
                if ( isset( $memo[ $id ] ) ) {
                    $nodes = self::counted( $memo[ $id ][0], $left );
                } else {
                    $open[ $id ] = true;
                    $nodes       = self::measure( $item, $depth + 1, $left, $open, $memo );
                    unset( $open[ $id ] );
                    if ( null !== $nodes ) {
                        $memo[ $id ] = array( $nodes, $members );
                    }
                }
            }
            if ( null === $nodes ) {
                return null;
            }
            $count += $nodes;
        }
        return $count;
    }

    private static function counted( int $nodes, int &$left ): ?int {
        $left -= $nodes;
        return $left < 0 ? null : $nodes;
    }

    public static function json_form( object $value ) {
        for ( $i = 0; $i < self::MAX_DEPTH; $i++ ) {
            if ( self::is_plain_object( $value ) ) {
                return $value;
            }
            $form = $value;
            if ( $value instanceof \JsonSerializable ) {
                $form = $value->jsonSerialize();
            } elseif ( $value instanceof \BackedEnum ) {
                $form = $value->value;
            }
            if ( $form === $value ) {
                return self::public_members( $value );
            }
            if ( ! is_object( $form ) ) {
                $keys = is_array( $form ) ? array_keys( $form ) : array();
                return array_keys( $keys ) === $keys ? $form : (object) $form;
            }
            $value = $form;
        }
        throw new Scrub_Exhausted( 'An object that answers with another object without end.' );
    }

    public static function is_plain_object( object $value ): bool {
        return \stdClass::class === get_class( $value );
    }

    private static function public_members( object $value ): \stdClass {
        $members = $value instanceof \Closure ? array() : (array) $value;
        if ( ! $value instanceof \ArrayObject && ! $value instanceof \ArrayIterator ) {
            $members = get_object_vars( $value ) + $members;
        }
        $out = new \stdClass();
        foreach ( $members as $name => $item ) {
            if ( 0 !== strncmp( (string) $name, "\0", 1 ) ) {
                $out->{$name} = $item;
            }
        }
        return $out;
    }

    public static function read( string $text, int $depth = 0 ): array {
        if ( self::is_json_text( $text ) ) {
            return self::read_json( $text, $depth );
        }
        if ( self::is_serialized_array( $text ) ) {
            return self::read_serialized( $text, $depth );
        }
        if ( self::is_serialized_object( $text ) ) {
            return array( self::UNREADABLE, null );
        }
        return array( self::PLAIN, null );
    }

    public static function is_unproven( string $status ): bool {
        return self::LOSSY === $status || self::BOUND === $status || self::UNREADABLE === $status;
    }

    public static function rebuilt( $container, array $changes ) {
        if ( array() === $changes ) {
            return $container;
        }
        if ( is_array( $container ) ) {
            $out = array();
            foreach ( $container as $key => $item ) {
                $out[ $key ] = array_key_exists( $key, $changes ) ? $changes[ $key ] : $item;
            }
            return $out;
        }
        $out = new \stdClass();
        foreach ( $container as $key => $item ) {
            $out->{$key} = array_key_exists( $key, $changes ) ? $changes[ $key ] : $item;
        }
        return $out;
    }

    public static function is_json_text( string $text ): bool {
        $first = substr( $text, strspn( $text, " \t\r\n" ), 1 );
        return '{' === $first || '[' === $first;
    }

    public static function is_serialized_array( string $text ): bool {
        return 0 === strncmp( $text, 'a:', 2 ) && 0 !== preg_match( '/^a:\d+:\{/', $text );
    }

    public static function is_serialized_object( string $text ): bool {
        return ( 0 === strncmp( $text, 'O:', 2 ) || 0 === strncmp( $text, 'C:', 2 ) ) && 0 !== preg_match( '/^[OC]:\d+:"/', $text );
    }

    private static function read_json( string $text, int $depth ): array {
        $room = self::MAX_DEPTH - $depth;
        if ( strlen( $text ) > self::MAX_DECODE_BYTES || $room < 1 ) {
            return array( self::BOUND, null );
        }
        $decoded = json_decode( $text, true, $room );
        $error   = json_last_error();
        if ( JSON_ERROR_DEPTH === $error ) {
            return array( self::BOUND, null );
        }
        if ( JSON_ERROR_NONE !== $error ) {
            return array( self::UNREADABLE, null );
        }
        $objects = json_decode( $text, false, $room );
        if ( JSON_ERROR_NONE !== json_last_error() ) {
            return array( self::LOSSY, null );
        }
        $members = self::members( $objects, 0 );
        if ( self::names_in( $text ) !== $members ) {
            return array( self::LOSSY, null );
        }
        return array( self::READ, $decoded );
    }

    private static function read_serialized( string $text, int $depth ): array {
        if ( strlen( $text ) > self::MAX_DECODE_BYTES ) {
            return array( self::BOUND, null );
        }
        // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.serialize_unserialize -- no class is allowed, so nothing is instantiated.
        $data = @unserialize( $text, array( 'allowed_classes' => false ) ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- a malformed value is answered below.
        if ( ! is_array( $data ) ) {
            return array( self::UNREADABLE, null );
        }
        if ( ! self::fits( $data ) ) {
            return array( self::BOUND, null );
        }
        $kind = self::holds( $data, $depth + 1 );
        if ( null !== $kind ) {
            return array( 'object' === $kind ? self::UNREADABLE : self::BOUND, null );
        }
        // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.serialize_serialize -- compared with the text it was read from.
        $again = serialize( $data );
        if ( $again !== $text && self::without_floats( $again ) !== self::without_floats( $text ) ) {
            return array( self::LOSSY, null );
        }
        return array( self::READ, $data );
    }

    private static function without_floats( string $text ): string {
        $out = preg_replace( '/(?<=[;{])d:[-+.0-9EINAF]*;/', 'd:;', $text );
        return is_string( $out ) ? $out : $text;
    }

    public static function holds_member( string $text ): bool {
        if ( 0 !== preg_match( '/[{;]s:\d+:"/', $text ) ) {
            return true;
        }
        $len    = strlen( $text );
        $at     = 0;
        $opened = false;
        while ( $at < $len ) {
            $next = $at + strcspn( $text, '"\\', $at );
            if ( $next >= $len ) {
                return false;
            }
            if ( '\\' === $text[ $next ] ) {
                if ( $next + 1 >= $len || "\n" === $text[ $next + 1 ] ) {
                    $opened = false;
                } elseif ( '"' === $text[ $next + 1 ] ) {
                    $opened = true;
                }
                $at = $next + 2;
                continue;
            }
            if ( $opened ) {
                $after = $next + 1 + strspn( $text, " \t\n\r\f\v", $next + 1 );
                if ( $after < $len && ':' === $text[ $after ] ) {
                    return true;
                }
            }
            $opened = true;
            $at     = $next + 1;
        }
        return false;
    }

    public static function strings_in( string $text ): ?array {
        $strings = array();
        if ( self::is_json_text( $text ) ) {
            foreach ( self::json_strings( $text ) as $raw ) {
                $strings[] = false === strpos( $raw, '\\' ) ? $raw : self::json_string( $raw );
            }
            return $strings;
        }
        $at    = 0;
        $bytes = 0;
        while ( 1 === ( $found = preg_match( '/s:(\d+):"/', $text, $match, PREG_OFFSET_CAPTURE, $at ) ) ) {
            $start  = $match[0][1] + strlen( $match[0][0] );
            $length = min( (int) $match[1][0], strlen( $text ) - $start );
            $bytes += $length;
            if ( $bytes > self::MAX_DECODE_BYTES ) {
                return null;
            }
            $strings[] = (string) substr( $text, $start, $length );
            $at        = $start;
        }
        if ( false === $found ) {
            return null;
        }
        return $strings;
    }

    private static function json_string( string $raw ): string {
        $read = json_decode( '"' . $raw . '"' );
        if ( is_string( $read ) ) {
            return $read;
        }
        $read = preg_replace_callback(
            '/\\\\(?:u[0-9a-fA-F]{4}|.?)/s',
            static function ( array $match ): string {
                $char = json_decode( '"' . $match[0] . '"' );
                return is_string( $char ) ? $char : (string) substr( $match[0], 1 );
            },
            $raw
        );
        return is_string( $read ) ? $read : stripslashes( $raw );
    }

    private static function json_strings( string $text ): array {
        $out = array();
        $len = strlen( $text );
        $at  = 0;
        while ( false !== ( $at = strpos( $text, '"', $at ) ) ) {
            $end = $at + 1;
            while ( true ) {
                $end += strcspn( $text, '"\\', $end );
                if ( $end >= $len ) {
                    $out[] = (string) substr( $text, $at + 1 );
                    return $out;
                }
                if ( '\\' === $text[ $end ] ) {
                    if ( $end + 1 < $len && "\n" === $text[ $end + 1 ] ) {
                        break;
                    }
                    $end += 2;
                    continue;
                }
                $out[] = (string) substr( $text, $at + 1, $end - $at - 1 );
                break;
            }
            $at = $end + 1;
        }
        return $out;
    }

    private static function holds( array $data, int $depth ): ?string {
        if ( $depth >= self::MAX_DEPTH ) {
            return 'deep';
        }
        foreach ( $data as $item ) {
            self::spend();
            if ( is_object( $item ) ) {
                return 'object';
            }
            if ( is_array( $item ) ) {
                $kind = self::holds( $item, $depth + 1 );
                if ( null !== $kind ) {
                    return $kind;
                }
            }
        }
        return null;
    }

    private static function members( $value, int $count ): int {
        if ( $value instanceof \stdClass ) {
            foreach ( $value as $item ) {
                self::spend();
                $count = self::members( $item, $count + 1 );
            }
        } elseif ( is_array( $value ) ) {
            foreach ( $value as $item ) {
                self::spend();
                $count = self::members( $item, $count );
            }
        }
        return $count;
    }

    private static function names_in( string $text ): int {
        $count = 0;
        $len   = strlen( $text );
        $at    = 0;
        while ( false !== ( $at = strpos( $text, '"', $at ) ) ) {
            $end = $at + 1;
            while ( true ) {
                $end += strcspn( $text, '"\\', $end );
                if ( $end >= $len ) {
                    return -1;
                }
                if ( '\\' === $text[ $end ] ) {
                    $end += 2;
                    continue;
                }
                break;
            }
            $at  = $end + 1;
            $at += strspn( $text, " \t\r\n", $at );
            if ( $at < $len && ':' === $text[ $at ] ) {
                ++$count;
            }
        }
        return $count;
    }
}
