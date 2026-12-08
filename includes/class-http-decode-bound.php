<?php
namespace Easy_MCP_AI;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Http_Decode_Bound {

    private const BEFORE_REQUEST_HOOK = 'requests-requests.before_request';

    private const ENCODING_FIELD = '/\r?\nContent-Encoding(?::([^\n]*?(?:\r?\n[ \t][^\n]*?)*))?(?=\r?\n(?![ \t])|\z)/i';

    private const MARKERS = array( "\x1f\x8b", "\x78\x9c", "\x78\x01", "\x78\x5e", "\x78\xda" );

    private const INPUT_STEP = 64;

    private const MAX_DEPTH = 8;

    public const OEMBED_LIMIT = 1048576;

    public const MEMORY_LIMIT = 4194304;

    public const LARGE_LIMIT = 33554432;

    private static $matchers = array();

    public static function around( callable $request, callable $matches ) {
        self::$matchers[] = $matches;
        $outermost        = 1 === count( self::$matchers );
        $arm              = null;
        if ( $outermost ) {
            $states = class_exists( '\WeakMap' ) ? new \WeakMap() : new \SplObjectStorage();
            $arm    = static function ( &$url, &$headers, &$data, &$type, &$options ) use ( $states ): void {
                $hooks = $options['hooks'] ?? null;
                if ( ! is_object( $hooks ) ) {
                    return;
                }
                $limit = $options['max_bytes'] ?? false;
                $limit = self::is_limit( $limit ) && self::accepted( $options ) ? (int) $limit : 0;
                if ( isset( $states[ $hooks ] ) ) {
                    $states[ $hooks ]->limit = $limit;
                } elseif ( $limit > 0 ) {
                    $states[ $hooks ] = self::register( $hooks, $limit );
                }
            };
            add_action( self::BEFORE_REQUEST_HOOK, $arm, PHP_INT_MAX, 5 );
        }
        try {
            return $request();
        } finally {
            array_pop( self::$matchers );
            if ( $outermost ) {
                remove_action( self::BEFORE_REQUEST_HOOK, $arm, PHP_INT_MAX );
            }
        }
    }

    public static function around_every( callable $request ) {
        $limit = static function ( $args ) {
            $args = (array) $args;
            if ( ! self::is_limit( $args['limit_response_size'] ?? null ) ) {
                $args['limit_response_size'] = self::OEMBED_LIMIT;
            }
            return $args;
        };
        $memory = static function ( $args ) {
            $args = (array) $args;
            if ( empty( $args['stream'] ) && ! self::is_limit( $args['limit_response_size'] ?? null ) ) {
                $args['limit_response_size'] = self::MEMORY_LIMIT;
            }
            return $args;
        };
        // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- core's hook.
        add_filter( 'oembed_remote_get_args', $limit, PHP_INT_MAX );
        // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- core's hook.
        add_filter( 'http_request_args', $memory, PHP_INT_MAX );
        try {
            return self::around(
                $request,
                static function (): bool {
                    return true;
                }
            );
        } finally {
            remove_filter( 'http_request_args', $memory, PHP_INT_MAX );
            remove_filter( 'oembed_remote_get_args', $limit, PHP_INT_MAX );
        }
    }

    public static function is_limit( $value ): bool {
        return is_numeric( $value ) && (int) $value > 0;
    }

    private static function accepted( array $options ): bool {
        foreach ( self::$matchers as $matches ) {
            if ( $matches( $options ) ) {
                return true;
            }
        }
        return false;
    }

    private static function register( object $hooks, int $limit ): \stdClass {
        $state = (object) array(
            'limit'     => $limit,
            'requests'  => self::requests_of( $hooks ),
            'raw'       => null,
            'sent_on'   => null,
            'fields'    => '',
            'encodings' => array(),
            'encoded'   => false,
        );
        $hooks->register(
            'curl.after_request',
            static function ( string &$response ) use ( $state ): void {
                self::take_encoding( $response, $state, false );
            }
        );
        $hooks->register(
            'fsockopen.after_request',
            static function ( string &$response ) use ( $state ): void {
                self::take_encoding( $response, $state, true );
            }
        );
        $hooks->register(
            'requests.before_redirect_check',
            static function ( &$parsed ) use ( $state ): void {
                self::give_encoding_back( $parsed, $state );
            }
        );
        return $state;
    }

    private static function requests_of( object $hooks ): string {
        if ( $hooks instanceof \WpOrg\Requests\Hooks ) {
            return '\WpOrg\Requests\Requests';
        }
        if ( $hooks instanceof \Requests_Hooks ) {
            return '\Requests';
        }
        return class_exists( '\WpOrg\Requests\Requests' ) ? '\WpOrg\Requests\Requests' : '\Requests';
    }

    private static function take_encoding( string &$response, \stdClass $state, bool $encoded ): void {
        $state->raw       = null;
        $state->sent_on   = null;
        $state->fields    = '';
        $state->encodings = array();
        $state->encoded   = false;
        if ( $state->limit < 1 ) {
            return;
        }
        $end = strpos( $response, "\r\n\r\n" );
        if ( false === $end ) {
            return;
        }
        $head  = substr( $response, 0, $end );
        $found = preg_match_all( self::ENCODING_FIELD, $head, $fields );
        if ( 0 === $found ) {
            return;
        }
        $without = false === $found ? null : preg_replace( self::ENCODING_FIELD, '', $head );
        if ( null === $without ) {
            $response = '';
            return;
        }
        foreach ( $fields[1] as $value ) {
            $state->encodings[] = trim( (string) preg_replace( '/\n[ \t]/', ' ', str_replace( "\r\n", "\n", $value ) ) );
        }
        $state->raw     = $response;
        $state->fields  = implode( '', $fields[0] );
        $state->encoded = $encoded;
        $response       = $without . substr( $response, $end );
        $state->sent_on = $response;
    }

    private static function give_encoding_back( &$parsed, \stdClass $state ): void {
        if ( null === $state->raw || ! is_object( $parsed ) ) {
            return;
        }
        foreach ( $state->encodings as $value ) {
            $parsed->headers['content-encoding'] = $value;
        }
        $raw = is_string( $parsed->raw ?? null ) ? $parsed->raw : null;
        if ( $raw === $state->sent_on ) {
            $parsed->raw = $state->raw;
        } elseif ( null !== $raw && false !== strpos( $raw, "\r\n\r\n" ) ) {
            $end         = strpos( $raw, "\r\n\r\n" );
            $parsed->raw = substr( $raw, 0, $end ) . $state->fields . substr( $raw, $end );
        }
        if ( $state->encoded ) {
            $parsed->body = self::decompress( (string) $parsed->body, $state );
        }
        $state->raw       = null;
        $state->sent_on   = null;
        $state->fields    = '';
        $state->encodings = array();
        $state->encoded   = false;
    }

    private static function decompress( string $data, \stdClass $state ): string {
        $markers = '\Requests' === $state->requests ? array_slice( self::MARKERS, 0, 2 ) : self::MARKERS;
        if ( '' === trim( $data ) || ! in_array( substr( $data, 0, 2 ), $markers, true ) ) {
            return $data;
        }
        if ( ! function_exists( 'inflate_init' ) || ! function_exists( 'inflate_add' ) || ! function_exists( 'inflate_get_status' ) ) {
            return $data;
        }
        $streams = self::streams( $data );
        if ( null === $streams ) {
            return $data;
        }
        foreach ( $streams as $stream ) {
            if ( null === $stream ) {
                break;
            }
            $probe = self::probe( $data, $stream[0], $stream[1], $state->limit );
            if ( is_string( $probe ) ) {
                return $probe;
            }
            if ( true === $probe ) {
                break;
            }
        }
        return (string) call_user_func( array( $state->requests, 'decompress' ), $data );
    }

    private static function streams( string $data ): ?array {
        $raw = self::raw_streams( $data, 0, 0 );
        if ( null === $raw ) {
            return null;
        }
        $streams = function_exists( 'gzdecode' ) ? array( array( 0, ZLIB_ENCODING_GZIP ) ) : array();
        foreach ( $raw as $offset ) {
            $streams[] = null === $offset ? null : array( $offset, ZLIB_ENCODING_RAW );
        }
        return $streams;
    }

    private static function raw_streams( string $data, int $at, int $depth ): ?array {
        $length = strlen( $data );
        if ( $at >= $length || strspn( $data, " \t\n\r\0\x0B", $at ) === $length - $at ) {
            return array();
        }
        $streams = array();
        if ( "\x1f\x8b\x08" === substr( $data, $at, 3 ) ) {
            if ( $depth >= self::MAX_DEPTH ) {
                return null;
            }
            $inner = self::raw_streams( $data, $at + self::gzip_header_length( $data, $at ), $depth + 1 );
            if ( null === $inner ) {
                return null;
            }
            $streams = $inner;
        }
        if ( "\x50\x4b\x03\x04" === substr( $data, $at, 4 ) ) {
            $flags = unpack( 'v', str_pad( substr( $data, $at + 6, 2 ), 2, "\0" ) );
            $streams[] = 0x08 === ( 0x08 & $flags[1] ) ? $at + 30 + array_sum( unpack( 'v2', str_pad( substr( $data, $at + 26, 4 ), 4, "\0" ) ) ) : null;
            return $streams;
        }
        $streams[] = $at;
        $streams[] = $at + 2;
        return $streams;
    }

    private static function gzip_header_length( string $data, int $at ): int {
        $length = 10;
        $flags  = ord( (string) substr( $data, $at + 3, 1 ) );
        if ( $flags & 4 ) {
            $length += 2;
        }
        foreach ( array( 8, 16 ) as $flag ) {
            if ( $flags & $flag ) {
                $from   = $at + $length;
                $nul    = $from <= strlen( $data ) ? strpos( $data, "\0", $from ) : false;
                $length = ( false === $nul ? 0 : $nul - $at ) + 1;
            }
        }
        if ( $flags & 2 ) {
            $length += 2;
        }
        return $length;
    }

    private static function probe( string $data, int $offset, int $encoding, int $limit ) {
        $context = @inflate_init( $encoding ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- A refused context is false.
        if ( false === $context ) {
            return false;
        }
        $decoded = '';
        $length  = strlen( $data );
        for ( $at = $offset; ; $at += self::INPUT_STEP ) {
            $last = $at + self::INPUT_STEP >= $length;
            $part = @inflate_add( $context, (string) substr( $data, $at, self::INPUT_STEP ) . ( $last ? "\0" : '' ) ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- Data zlib cannot read warns; false is the answer.
            if ( false === $part ) {
                return false;
            }
            $decoded .= $part;
            if ( strlen( $decoded ) > $limit ) {
                return substr( $decoded, 0, $limit );
            }
            if ( ZLIB_STREAM_END === inflate_get_status( $context ) ) {
                return true;
            }
            if ( $last ) {
                break;
            }
        }
        return false;
    }
}
