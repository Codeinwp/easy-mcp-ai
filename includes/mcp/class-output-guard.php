<?php

namespace Easy_MCP_AI\MCP;

use Easy_MCP_AI\OAuth\Root_Fallback;
use Easy_MCP_AI\Rest_Routes\Own_Namespaces;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Output_Guard {

    private static $levels = array();

    private static $serving = false;

    private static $drop = array();

    private static $window = '';

    public static function begin( string $uri, $rest_route, bool $root_endpoint = false, bool $own_page = false ): void {
        $ours = $own_page || self::addresses_us( $uri, $rest_route );
        if ( ! $ours && ! $root_endpoint ) {
            return;
        }
        self::open();
        self::watch_reply();
        \add_action( 'after_setup_theme', array( self::class, 'after_theme' ), PHP_INT_MAX );
        \add_action( 'template_redirect', array( self::class, 'before_template' ), PHP_INT_MAX );
        if ( ! $ours ) {
            \add_action( 'plugins_loaded', array( self::class, 'after_plugins' ), PHP_INT_MAX );
        }
    }

    public static function after_plugins(): void {
        if ( ! Root_Fallback::may_take() ) {
            \remove_action( 'after_setup_theme', array( self::class, 'after_theme' ), PHP_INT_MAX );
            self::release();
        }
    }

    public static function before_template(): void {
        if ( ! self::$serving ) {
            self::release();
        }
    }

    public static function after_theme(): void {
        foreach ( array_reverse( ob_get_status( true ) ) as $status ) {
            if ( ! ( (int) ( $status['flags'] ?? 0 ) & PHP_OUTPUT_HANDLER_DISABLED ) ) {
                if ( 0 === (int) ( $status['chunk_size'] ?? 0 ) ) {
                    self::cover();
                }
                return;
            }
        }
    }

    private static function cover(): void {
        if ( ! self::guard_on_top() ) {
            self::open();
        }
    }

    public static function addresses_us( string $uri, $rest_route ): bool {
        $path = rawurldecode( explode( '?', $uri, 2 )[0] );
        return 1 === preg_match( '#/easy-mcp-ai(?:-admin|-profile)?/v1(?:[/\\\\]|$)#i', $path )
            || ( is_string( $rest_route ) && '' !== self::namespace_of( $rest_route ) );
    }

    public static function on_serve(): void {
        if ( self::$serving ) {
            return;
        }
        self::$serving = true;
        self::cover();
        self::watch_reply();
    }

    public static function on_rest_pre_serve_request( $served, $result = null, $request = null ) {
        $namespace = $request instanceof \WP_REST_Request ? self::namespace_of( (string) $request->get_route() ) : '';
        if ( $served || '' === $namespace ) {
            self::release();
            return $served;
        }
        self::discard( $namespace );
        self::$window = $namespace;
        self::cover();
        \add_filter( 'rest_pre_echo_response', array( self::class, 'before_echo' ), PHP_INT_MAX );
        return $served;
    }

    public static function before_reply_length( $served, $result = null, $request = null ) {
        if ( '' === self::$window ) {
            return $served;
        }
        \remove_filter( 'rest_pre_echo_response', array( self::class, 'before_echo' ), PHP_INT_MAX );
        if ( $served ) {
            self::$window = '';
            self::release();
        } elseif ( $request instanceof \WP_REST_Request && 'HEAD' === $request->get_method() ) {
            self::close_window();
        } elseif ( \has_filter( 'rest_pre_echo_response' ) || ! $result instanceof \WP_REST_Response || null !== $result->get_data() || $result->get_links() ) {
            \add_filter( 'rest_pre_echo_response', array( self::class, 'before_echo' ), PHP_INT_MAX );
        } else {
            self::close_window();
        }
        return $served;
    }

    public static function before_echo( $result ) {
        self::close_window();
        return $result;
    }

    public static function before_jsonp_refusal( $enabled ) {
        $callback = $_GET['_jsonp'] ?? null; // phpcs:ignore WordPress.Security.NonceVerification.Recommended, WordPress.Security.ValidatedSanitizedInput -- read as core reads it, never stored or printed.
        if ( defined( 'REST_REQUEST' ) && REST_REQUEST && $callback && ( ! $enabled || ! \wp_check_jsonp_callback( $callback ) ) ) {
            $main  = $GLOBALS['wp'] ?? null;
            $route = is_object( $main ) && isset( $main->query_vars['rest_route'] ) && is_string( $main->query_vars['rest_route'] ) ? $main->query_vars['rest_route'] : '';
            self::$window = self::namespace_of( $route );
            \add_filter( 'status_header', array( self::class, 'before_refusal' ), PHP_INT_MAX );
        }
        return $enabled;
    }

    public static function before_refusal( $header ) {
        \remove_filter( 'status_header', array( self::class, 'before_refusal' ), PHP_INT_MAX );
        self::close_window();
        return $header;
    }

    public static function before_own_reply( string $what ): void {
        self::$window = '';
        self::discard( $what );
    }

    private static function close_window(): void {
        $namespace    = self::$window;
        self::$window = '';
        if ( '' !== $namespace ) {
            self::discard( $namespace );
        }
    }

    public static function drop_before_reply(): void {
        self::log( self::drop_when_flushed( ( Reply_Guard::outermost_running() ?? ob_get_level() ) - 1 ), Own_Namespaces::ALL[0] );
    }

    public static function pass( string $buffer ): string {
        $level = ob_get_level();
        if ( isset( self::$drop[ $level ] ) ) {
            $cut                   = min( self::$drop[ $level ], strlen( $buffer ) );
            $buffer                = (string) substr( $buffer, $cut );
            self::$drop[ $level ] -= $cut;
        }
        return $buffer;
    }

    private static function namespace_of( string $route ): string {
        $route = rtrim( $route, '/\\' );
        foreach ( Own_Namespaces::ALL as $namespace ) {
            if ( 1 === preg_match( '#^/?' . preg_quote( $namespace, '#' ) . '(?:/|$)#i', $route ) ) {
                return $namespace;
            }
        }
        return '';
    }

    private static function discard( string $namespace ): void {
        $bytes = 0;
        $calls = self::returned_calls();
        while ( true ) {
            $level = ob_get_level();
            $guard = self::guard_on_top();
            $call  = $calls[ $level ] ?? null;
            if ( ! $guard && null === $call ) {
                break;
            }
            $bytes += (int) ob_get_length() - ( null === $call ? self::$drop[ $level ] ?? 0 : $call->drop );
            if ( ! ob_end_clean() ) {
                break;
            }
            if ( $guard ) {
                array_pop( self::$levels );
            }
        }
        $first = self::first_live_guard();
        if ( null !== $first && ob_get_level() > $first ) {
            $bytes += self::drop_when_flushed( ob_get_level() );
            $status = ob_get_status();
            $length = (int) ob_get_length();
            if ( $length > 0 && 'default output handler' === ( $status['name'] ?? '' ) && ( (int) ( $status['flags'] ?? 0 ) & PHP_OUTPUT_HANDLER_CLEANABLE ) ) {
                $bytes += $length;
                ob_clean();
            }
        }
        self::log( $bytes, $namespace );
    }

    private static function drop_when_flushed( int $checked ): int {
        $bytes    = 0;
        $statuses = ob_get_status( true );
        foreach ( self::$levels as $guard ) {
            if ( $guard <= $checked && self::is_guard( $guard, $statuses ) && ! self::fed_by_another_buffer( $guard, $checked, $statuses ) ) {
                $used                 = (int) ( $statuses[ $guard - 1 ]['buffer_used'] ?? 0 );
                $bytes               += $used - ( self::$drop[ $guard ] ?? 0 );
                self::$drop[ $guard ] = $used;
            }
        }
        foreach ( self::returned_calls() as $level => $call ) {
            if ( $level <= $checked && ! self::fed_by_another_buffer( $level, $checked, $statuses ) ) {
                $used        = (int) ( $statuses[ $level - 1 ]['buffer_used'] ?? 0 );
                $bytes      += $used - $call->drop;
                $call->drop  = $used;
            }
        }
        return $bytes;
    }

    private static function returned_calls(): array {
        return class_exists( Reply_Guard::class, false ) ? Reply_Guard::returned_calls() : array();
    }

    private static function fed_by_another_buffer( int $guard, int $checked, array $statuses ): bool {
        for ( $level = $guard + 1; $level <= $checked; $level++ ) {
            if ( (int) ( $statuses[ $level - 1 ]['flags'] ?? 0 ) & PHP_OUTPUT_HANDLER_STARTED ) {
                return true;
            }
        }
        return false;
    }

    private static function first_live_guard(): ?int {
        $statuses = ob_get_status( true );
        foreach ( self::$levels as $guard ) {
            if ( self::is_guard( $guard, $statuses ) ) {
                return $guard;
            }
        }
        return null;
    }

    private static function is_guard( int $level, array $statuses ): bool {
        return isset( $statuses[ $level - 1 ]['name'] ) && self::class . '::pass' === $statuses[ $level - 1 ]['name'];
    }

    private static function log( int $bytes, string $namespace ): void {
        if ( $bytes > 0 && function_exists( 'error_log' ) ) {
            error_log( // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- the one trace of dropped output; neither the bytes nor the address are logged.
                sprintf( 'Easy MCP AI: discarded %d bytes printed before the reply to an %s request; another plugin, the theme or a tool printed them.', $bytes, $namespace )
            );
        }
    }

    private static function open(): void {
        if ( ob_start( array( self::class, 'pass' ) ) ) {
            self::$levels[] = ob_get_level();
        }
    }

    private static function watch_reply(): void {
        \add_filter( 'rest_pre_serve_request', array( self::class, 'on_rest_pre_serve_request' ), PHP_INT_MIN, 3 );
        \add_filter( 'rest_pre_serve_request', array( self::class, 'before_reply_length' ), PHP_INT_MAX - 1, 3 );
        \add_filter( 'rest_jsonp_enabled', array( self::class, 'before_jsonp_refusal' ), PHP_INT_MAX );
    }

    private static function release(): void {
        while ( self::guard_on_top() ) {
            if ( ! ob_end_flush() ) {
                break;
            }
            array_pop( self::$levels );
        }
    }

    private static function guard_on_top(): bool {
        while ( array() !== self::$levels && end( self::$levels ) > ob_get_level() ) {
            array_pop( self::$levels );
        }
        $level = end( self::$levels );
        return false !== $level && ob_get_level() === $level && self::is_guard( $level, ob_get_status( true ) );
    }
}
