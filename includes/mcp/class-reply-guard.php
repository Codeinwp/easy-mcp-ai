<?php
namespace Easy_MCP_AI\MCP;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Reply_Guard {

    const PRINTED_MAX = 500;

    const FATAL_TYPES = E_ERROR | E_PARSE | E_CORE_ERROR | E_COMPILE_ERROR | E_USER_ERROR | E_RECOVERABLE_ERROR;

    private static $shutting_down = false;

    private static $registered = false;

    private static $calls = array();

    public static function run( $id, callable $step ) {
        if ( ! self::$registered ) {
            self::$registered = true;
            $mark             = static function (): void {
                self::$shutting_down = true;
            };
            if ( function_exists( 'add_action' ) ) {
                \add_action( 'shutdown', $mark, PHP_INT_MIN );
            }
            register_shutdown_function( $mark );
        }
        $call       = new \stdClass();
        $call->open = true;
        $call->id   = $id;
        $call->drop = 0;
        $level      = ob_get_level() + 1;
        self::$calls[ $level ] = $call;
        if ( ! ob_start( array( self::class, 'hold' ) ) ) {
            unset( self::$calls[ $level ] );
            return $step();
        }
        try {
            return $step();
        } finally {
            $call->open = false;
            if ( ob_get_level() === $level ) {
                ob_end_flush();
            }
        }
    }

    public static function hold( string $buffer, int $phase ): string {
        $level = ob_get_level();
        $call  = self::$calls[ $level ] ?? null;
        if ( $phase & PHP_OUTPUT_HANDLER_FINAL ) {
            unset( self::$calls[ $level ] );
        }
        if ( null === $call ) {
            return $buffer;
        }
        if ( ! $call->open ) {
            $cut         = min( $call->drop, strlen( $buffer ) );
            $call->drop -= $cut;
            return (string) substr( $buffer, $cut );
        }
        if ( ! self::$shutting_down || ! ( $phase & PHP_OUTPUT_HANDLER_FINAL ) ) {
            return $buffer;
        }
        if ( ! ( $phase & PHP_OUTPUT_HANDLER_CLEAN ) && class_exists( Output_Guard::class, false ) ) {
            Output_Guard::drop_before_reply();
        }
        return self::interrupted_reply( $call->id, $buffer );
    }

    public static function returned_calls(): array {
        return array_filter(
            self::$calls,
            static function ( $call ): bool {
                return ! $call->open;
            }
        );
    }

    public static function outermost_running(): ?int {
        foreach ( self::$calls as $level => $call ) {
            if ( $call->open ) {
                return $level;
            }
        }
        return null;
    }

    private static function interrupted_reply( $id, string $printed ): string {
        if ( ! headers_sent() ) {
            header( 'Content-Type: application/json; charset=UTF-8', true, 200 );
        }
        $last    = error_get_last();
        $fatal   = is_array( $last ) && ( $last['type'] & self::FATAL_TYPES );
        $content = array(
            array(
                'type' => 'text',
                'text' => 'Error: The call ended the request before it returned a result: '
                    . ( $fatal
                        ? 'PHP stopped with a fatal error (' . rtrim( Server::sanitize_error_message( (string) $last['message'] ), '.' ) . ').'
                        : 'the code called exit, die, wp_die() or wp_send_json(), or a function that does.' )
                    . ' Anything it changed before that point stays changed.',
            ),
        );
        $printed = trim( $printed );
        if ( '' !== $printed && ! $fatal ) {
            $content[] = array(
                'type' => 'text',
                'text' => 'Printed before the request ended: ' . Server::sanitize_error_message( $printed, self::PRINTED_MAX ),
            );
        }
        $reply = json_encode( // phpcs:ignore WordPress.WP.AlternativeFunctions.json_encode_json_encode -- the flags decide what happens to bytes that are not UTF-8; wp_json_encode() would re-encode the whole reply its own way.
            JSON_RPC::success_response(
                $id,
                array(
                    'content' => $content,
                    'isError' => true,
                )
            ),
            Server::RESULT_JSON_FLAGS | JSON_INVALID_UTF8_SUBSTITUTE | JSON_PARTIAL_OUTPUT_ON_ERROR
        );
        return is_string( $reply ) ? $reply : '';
    }
}
