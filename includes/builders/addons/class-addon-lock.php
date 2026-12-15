<?php

namespace Easy_MCP_AI\Builders\Addons;

use Easy_MCP_AI\MCP\Detailed_Runtime_Error;
use Easy_MCP_AI\Option_Lock;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Addon_Lock {

    const HOLDER = 'wp_update_elementor_addon_modules';

    private static $held = array();

    public static function run( string $name, int $ttl, int $wait, callable $run ) {
        $outer               = self::$held[ $name ] ?? null;
        self::$held[ $name ] = Option_Lock::acquire_waiting( $name, $ttl, $wait, self::HOLDER );
        try {
            return $run();
        } finally {
            Option_Lock::release( $name, self::$held[ $name ] );
            if ( null === $outer ) {
                unset( self::$held[ $name ] );
            } else {
                self::$held[ $name ] = $outer;
            }
        }
    }

    public static function keep( string $name, int $ttl, string $not_saved ): void {
        $renewed = Option_Lock::renew( $name, self::$held[ $name ] ?? '' );
        if ( '' === $renewed ) {
            throw Detailed_Runtime_Error::fitted( Option_Lock::lost_cause( self::HOLDER, $ttl ) . ', so ' . $not_saved . '.' ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        self::$held[ $name ] = $renewed;
    }
}
