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
        $started    = ob_start(
            static function ( $buffer, $phase ) use ( $call, $id ) {
                if ( ! $call->open || ! self::$shutting_down || ! ( $phase & PHP_OUTPUT_HANDLER_FINAL ) ) {
                    return $buffer;
                }
                return self::interrupted_reply( $id, (string) $buffer );
            }
        );
        if ( ! $started ) {
            return $step();
        }
        $level = ob_get_level();
        try {
            return $step();
        } finally {
            $call->open = false;
            if ( ob_get_level() === $level ) {
                ob_end_flush();
            }
        }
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
