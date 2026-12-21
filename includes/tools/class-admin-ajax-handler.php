<?php

namespace Easy_MCP_AI\Tools;

use Easy_MCP_AI\MCP\Wp_Die_Trap;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Admin_Ajax_Handler {

    public static function run( callable $handler, array $request, string $what ): array {
        $replied    = new \RuntimeException( $what . ' replied.' );
        $guard      = array( Wp_Die_Trap::class, 'refuse_send_json' );
        $guard_at   = \has_action( 'doing_it_wrong_run', $guard );
        $doing_ajax = static function (): bool {
            return true;
        };
        $quiet      = static function ( $trigger, $function = '' ) {
            return 'wp_send_json' === $function ? false : $trigger;
        };
        $die        = Wp_Die_Trap::filter_for(
            static function () use ( $replied ): void {
                throw $replied;
            }
        );
        $saved_get     = $_GET; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        $saved_post    = $_POST; // phpcs:ignore WordPress.Security.NonceVerification.Missing
        $saved_request = $_REQUEST; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        $level         = ob_get_level();
        $output        = '';
        $finished      = false;
        $_GET          = $request['_GET'] ?? $_GET; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        $_POST         = $request['_POST'] ?? $_POST; // phpcs:ignore WordPress.Security.NonceVerification.Missing
        $_REQUEST      = $request['_REQUEST'] ?? $_REQUEST; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        try {
            Wp_Die_Trap::run(
                static function () use ( $handler, $guard, $guard_at, $doing_ajax, $quiet, $die ): void {
                    if ( false !== $guard_at ) {
                        \remove_action( 'doing_it_wrong_run', $guard, $guard_at );
                    }
                    \add_filter( 'wp_doing_ajax', $doing_ajax, PHP_INT_MAX );
                    \add_filter( 'doing_it_wrong_trigger_error', $quiet, PHP_INT_MAX, 2 );
                    foreach ( Wp_Die_Trap::FILTERS as $filter ) {
                        \add_filter( $filter, $die, PHP_INT_MAX );
                    }
                    ob_start();
                    $handler();
                },
                $what
            );
        } catch ( \RuntimeException $e ) {
            if ( $e !== $replied ) {
                throw $e;
            }
            $finished = true;
        } finally {
            try {
                $thrown = null;
                while ( ob_get_level() > $level ) {
                    try {
                        $output = (string) ob_get_clean() . $output;
                    } catch ( \Throwable $e ) {
                        $thrown = $thrown ?? $e;
                    }
                }
                if ( null !== $thrown ) {
                    throw $thrown;
                }
            } finally {
                foreach ( Wp_Die_Trap::FILTERS as $filter ) {
                    \remove_filter( $filter, $die, PHP_INT_MAX );
                }
                \remove_filter( 'doing_it_wrong_trigger_error', $quiet, PHP_INT_MAX );
                \remove_filter( 'wp_doing_ajax', $doing_ajax, PHP_INT_MAX );
                if ( false !== $guard_at && false === \has_action( 'doing_it_wrong_run', $guard ) ) {
                    \add_action( 'doing_it_wrong_run', $guard, $guard_at, 1 );
                }
                $_GET     = $saved_get;
                $_POST    = $saved_post;
                $_REQUEST = $saved_request;
            }
        }
        return array(
            'replied' => $finished,
            'output'  => $output,
        );
    }
}
