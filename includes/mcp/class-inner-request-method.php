<?php

namespace Easy_MCP_AI\MCP;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Inner_Request_Method {

    const QUERY_METHODS = array( 'GET', 'HEAD' );

    const KEPT_KEYS = array( 'rest_route', '_locale' );

    const GLOBALS = array( 'GET', 'REQUEST' );

    private static $frames = array();

    private static $next_id = 0;

    private static $outer = array(
        'GET'     => array(),
        'REQUEST' => array(),
    );

    public static function open(): void {
        if ( ! self::$frames ) {
            add_filter( 'rest_request_before_callbacks', array( self::class, 'enter' ), PHP_INT_MIN, 3 );
            add_filter( 'rest_request_before_callbacks', array( self::class, 'settle' ), PHP_INT_MAX, 3 );
            add_filter( 'rest_request_after_callbacks', array( self::class, 'leave' ), PHP_INT_MAX, 3 );
            self::$outer = self::outer_keys();
        }
        self::push( true, null, 0, null );
    }

    public static function close(): void {
        for ( $at = count( self::$frames ) - 1; $at >= 0; $at-- ) {
            if ( self::$frames[ $at ]['call'] ) {
                self::unwind_to( $at );
                break;
            }
        }
        if ( ! self::$frames ) {
            remove_filter( 'rest_request_before_callbacks', array( self::class, 'enter' ), PHP_INT_MIN );
            remove_filter( 'rest_request_before_callbacks', array( self::class, 'settle' ), PHP_INT_MAX );
            remove_filter( 'rest_request_after_callbacks', array( self::class, 'leave' ), PHP_INT_MAX );
        }
    }

    public static function mark(): int {
        return self::$next_id;
    }

    public static function end_since( int $mark ): void {
        foreach ( self::$frames as $at => $frame ) {
            if ( $frame['id'] >= $mark ) {
                self::unwind_to( $at );
                return;
            }
        }
    }

    public static function enter( $response, $handler, $request ) {
        if ( $request instanceof \WP_REST_Request ) {
            $depth = self::stack_depth();
            self::end_abandoned( $depth );
            remove_filter( 'rest_request_before_callbacks', array( self::class, 'settle' ), PHP_INT_MAX );
            add_filter( 'rest_request_before_callbacks', array( self::class, 'settle' ), PHP_INT_MAX, 3 );
            $shows = in_array( strtoupper( (string) $request->get_method() ), self::QUERY_METHODS, true );
            self::push( false, $request, $depth, $shows ? self::query_as_parsed( (array) $request->get_query_params() ) : null );
            $_SERVER['REQUEST_METHOD'] = $request->get_method();
        }
        return $response;
    }

    public static function settle( $response, $handler, $request ) {
        if ( $request instanceof \WP_REST_Request ) {
            $at = self::frame_of( $request, self::stack_depth() );
            if ( null !== $at ) {
                self::unwind_to( $at + 1 );
            }
        }
        return $response;
    }

    public static function leave( $response, $handler, $request ) {
        if ( $request instanceof \WP_REST_Request ) {
            $at = self::frame_of( $request, self::stack_depth() );
            if ( null !== $at ) {
                self::unwind_to( $at );
            }
        }
        return $response;
    }

    private static function frame_of( \WP_REST_Request $request, int $depth ): ?int {
        $found = null;
        for ( $at = count( self::$frames ) - 1; $at >= 0 && ! self::$frames[ $at ]['call']; $at-- ) {
            if ( self::$frames[ $at ]['request'] !== $request ) {
                continue;
            }
            if ( self::$frames[ $at ]['depth'] === $depth ) {
                return $at;
            }
            $found = $at;
        }
        return $found;
    }

    private static function end_abandoned( int $depth ): void {
        $at = count( self::$frames );
        while ( $at > 0 && self::$frames[ $at - 1 ]['depth'] >= $depth ) {
            --$at;
        }
        self::unwind_to( $at );
    }

    private static function stack_depth(): int {
        return count( debug_backtrace( DEBUG_BACKTRACE_IGNORE_ARGS ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_debug_backtrace -- counts the frames to name a dispatch, nothing is logged.
    }

    private static function push( bool $call, ?\WP_REST_Request $request, int $depth, ?array $query ): void {
        $frame = array(
            'call'    => $call,
            'request' => $request,
            'depth'   => $depth,
            'method'  => self::current(),
            'id'      => self::$next_id++,
            'order'   => array(),
            'writes'  => array(),
        );
        foreach ( self::GLOBALS as $global ) {
            $frame['order'][ $global ] = array_keys( self::target( $global ) );
        }
        foreach ( self::written_before() as $was ) {
            if ( array( $was[4], $was[5] ) === self::read( $was[0], $was[1] ) ) {
                $frame['writes'][] = self::write( $was[0], $was[1], $was[2], $was[3] );
            }
        }
        if ( ! $call ) {
            foreach ( self::GLOBALS as $global ) {
                foreach ( self::$outer[ $global ] as $name => $value ) {
                    $now = self::read( $global, $name );
                    if ( $now[0] && $now[1] === $value ) {
                        $frame['writes'][] = self::write( $global, $name, false, null );
                    }
                }
                foreach ( (array) $query as $name => $value ) {
                    $frame['writes'][] = self::write( $global, $name, true, $value );
                }
            }
        }
        self::$frames[] = $frame;
    }

    private static function unwind_to( int $at ): void {
        while ( count( self::$frames ) > $at ) {
            $frame = array_pop( self::$frames );
            foreach ( array_reverse( $frame['writes'] ) as $write ) {
                self::write( $write[0], $write[1], $write[2], $write[3] );
            }
            foreach ( $frame['order'] as $global => $names ) {
                self::reorder( $global, $names );
            }
            if ( count( self::$frames ) === $at ) {
                self::restore( $frame['method'] );
            }
        }
    }

    private static function written_before(): array {
        $keys = array();
        foreach ( self::$frames as $frame ) {
            foreach ( $frame['writes'] as $write ) {
                if ( ! isset( $keys[ $write[0] ] ) || ! array_key_exists( $write[1], $keys[ $write[0] ] ) ) {
                    $keys[ $write[0] ][ $write[1] ] = $write;
                } else {
                    $last = $keys[ $write[0] ][ $write[1] ];
                    if ( array( $last[4], $last[5] ) !== array( $write[2], $write[3] ) ) {
                        $keys[ $write[0] ][ $write[1] ] = $write;
                        continue;
                    }
                    $keys[ $write[0] ][ $write[1] ][4] = $write[4];
                    $keys[ $write[0] ][ $write[1] ][5] = $write[5];
                }
            }
        }
        $out = array();
        foreach ( $keys as $writes ) {
            foreach ( $writes as $write ) {
                $out[] = $write;
            }
        }
        return $out;
    }

    private static function outer_keys(): array {
        $kept = array_fill_keys( self::KEPT_KEYS, true );
        return array(
            'GET'     => array_diff_key( self::target( 'GET' ), $kept ),
            'REQUEST' => array_diff_key( self::target( 'REQUEST' ), $kept ),
        );
    }

    private static function query_as_parsed( array $query ): array {
        $parsed = array();
        parse_str( http_build_query( $query ), $parsed );
        unset( $parsed['rest_route'] );
        return (array) wp_slash( $parsed );
    }

    private static function &target( string $global ): array {
        // phpcs:disable WordPress.Security.NonceVerification -- handed to code that reads and writes keys back unchanged.
        if ( 'GET' === $global ) {
            return $_GET;
        }
        return $_REQUEST;
        // phpcs:enable WordPress.Security.NonceVerification
    }

    private static function read( string $global, $name ): array {
        $target = self::target( $global );
        return array( array_key_exists( $name, $target ), $target[ $name ] ?? null );
    }

    private static function write( string $global, $name, bool $set, $value ): array {
        $target = &self::target( $global );
        $was    = array( $global, $name, array_key_exists( $name, $target ), $target[ $name ] ?? null, $set, $set ? $value : null );
        if ( $set ) {
            $target[ $name ] = $value;
        } else {
            unset( $target[ $name ] );
        }
        return $was;
    }

    private static function reorder( string $global, array $names ): void {
        $target  = &self::target( $global );
        $rest    = $target;
        $ordered = array();
        foreach ( $names as $name ) {
            if ( array_key_exists( $name, $rest ) ) {
                $ordered[ $name ] = $rest[ $name ];
                unset( $rest[ $name ] );
            }
        }
        $target = $ordered + $rest;
    }

    private static function current(): array {
        return array( array_key_exists( 'REQUEST_METHOD', $_SERVER ), $_SERVER['REQUEST_METHOD'] ?? null ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- kept as found, to be put back unchanged.
    }

    private static function restore( array $was ): void {
        if ( $was[0] ) {
            $_SERVER['REQUEST_METHOD'] = $was[1];
        } else {
            unset( $_SERVER['REQUEST_METHOD'] );
        }
    }
}
