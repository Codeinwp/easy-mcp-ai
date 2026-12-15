<?php
namespace Easy_MCP_AI\MCP;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Wp_Die_Trap {

    const FILTERS = array( 'wp_die_handler', 'wp_die_ajax_handler', 'wp_die_json_handler', 'wp_die_jsonp_handler', 'wp_die_xmlrpc_handler', 'wp_die_xml_handler' );

    private static $running = array();

    const FATAL_ERRORS = E_ERROR | E_PARSE | E_USER_ERROR | E_COMPILE_ERROR | E_RECOVERABLE_ERROR;

    const MESSAGE_LIMIT = 300;

    public static function run( callable $fn, string $what ) {
        $server      = function_exists( 'rest_get_server' ) ? \rest_get_server() : null;
        $hooks       = self::current_filter_depth();
        $dispatching = self::dispatching_depth( $server );
        $frames      = Inner_Request_Method::mark();
        $filter      = self::filter_for(
            static function ( $message, $title = '', $args = array() ) use ( $what ): void {
                if ( is_array( $args ) && array_key_exists( 'exit', $args ) && ! $args['exit'] ) {
                    return;
                }
                self::refuse( $what, $message );
            }
        );
        foreach ( self::FILTERS as $hook ) {
            \add_filter( $hook, $filter, PHP_INT_MAX );
        }
        if ( array() === self::$running ) {
            \add_action( 'doing_it_wrong_run', array( self::class, 'refuse_send_json' ), PHP_INT_MIN, 1 );
        }
        self::$running[] = $what;
        $mark            = Created_Objects::start();
        try {
            return $fn();
        } catch ( Wp_Die_Refusal $e ) {
            throw $e->with_created( Created_Objects::since( $mark ) );
        } finally {
            Created_Objects::stop();
            array_pop( self::$running );
            if ( array() === self::$running ) {
                \remove_action( 'doing_it_wrong_run', array( self::class, 'refuse_send_json' ), PHP_INT_MIN );
            }
            foreach ( self::FILTERS as $hook ) {
                \remove_filter( $hook, $filter, PHP_INT_MAX );
            }
            self::unwind_current_filter( $hooks );
            self::unwind_dispatching( $server, $dispatching );
            Inner_Request_Method::end_since( $frames );
        }
    }

    public static function filter_for( callable $handler ): \Closure {
        return static function ( $previous ) use ( $handler ) {
            return static function ( $message = '', $title = '', $args = array() ) use ( $handler, $previous ): void {
                if ( self::after_fatal() ) {
                    if ( is_callable( $previous ) ) {
                        call_user_func( $previous, $message, $title, $args );
                    }
                    return;
                }
                call_user_func( $handler, $message, $title, $args );
            };
        };
    }

    public static function after_fatal(): bool {
        $error = error_get_last();
        return is_array( $error ) && isset( $error['type'] ) && 0 !== ( (int) $error['type'] & self::FATAL_ERRORS );
    }

    public static function refuse_send_json( $function ): void {
        if ( 'wp_send_json' !== $function || array() === self::$running ) {
            return;
        }
        $said = 'It was stopped before it printed anything.';
        throw new Wp_Die_Refusal(
            sprintf( '%s answered with wp_send_json(), which ends the request, so its answer could not be read.', (string) end( self::$running ) ), // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            $said . ' Changes made before that may already be saved.',
            'wp_send_json()',
            $said,
            (string) end( self::$running )
        );
    }

    private static function refuse( string $what, $message ): void {
        $text = '';
        if ( $message instanceof \WP_Error ) {
            $text = (string) $message->get_error_message();
        } elseif ( is_string( $message ) ) {
            $text = $message;
        }
        $text = trim( (string) preg_replace( '/\s+/u', ' ', \wp_strip_all_tags( $text ) ) );
        if ( function_exists( 'mb_strlen' ) ? mb_strlen( $text, 'UTF-8' ) > self::MESSAGE_LIMIT : strlen( $text ) > self::MESSAGE_LIMIT ) {
            $text = rtrim( function_exists( 'mb_substr' ) ? mb_substr( $text, 0, self::MESSAGE_LIMIT, 'UTF-8' ) : substr( $text, 0, self::MESSAGE_LIMIT ) ) . '…';
        }
        $said = '' === $text ? 'It gave no message.' : 'Its message: "' . $text . '".';
        throw new Wp_Die_Refusal(
            sprintf( '%s was stopped by wp_die() before it finished.', $what ), // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            $said . ' Changes made before that may already be saved.', // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            'wp_die()',
            $said, // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            $what
        );
    }

    private static function current_filter_depth(): int {
        return isset( $GLOBALS['wp_current_filter'] ) && is_array( $GLOBALS['wp_current_filter'] ) ? count( $GLOBALS['wp_current_filter'] ) : 0;
    }

    private static function unwind_current_filter( int $depth ): void {
        if ( self::current_filter_depth() > $depth ) {
            array_splice( $GLOBALS['wp_current_filter'], $depth );
        }
    }

    private static function dispatching_depth( $server ): ?int {
        if ( ! $server instanceof \WP_REST_Server || ! property_exists( $server, 'dispatching_requests' ) ) {
            return null;
        }
        $read = \Closure::bind(
            function (): int {
                return is_array( $this->dispatching_requests ) ? count( $this->dispatching_requests ) : 0;
            },
            $server,
            \WP_REST_Server::class
        );
        return $read();
    }

    private static function unwind_dispatching( $server, ?int $depth ): void {
        if ( null === $depth || ! $server instanceof \WP_REST_Server || ! property_exists( $server, 'dispatching_requests' ) ) {
            return;
        }
        $cut = \Closure::bind(
            function () use ( $depth ): void {
                if ( is_array( $this->dispatching_requests ) && count( $this->dispatching_requests ) > $depth ) {
                    array_splice( $this->dispatching_requests, $depth );
                }
            },
            $server,
            \WP_REST_Server::class
        );
        $cut();
    }
}
