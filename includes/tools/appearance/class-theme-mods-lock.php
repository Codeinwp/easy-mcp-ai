<?php

namespace Easy_MCP_AI\Tools\Appearance;

use Easy_MCP_AI\Option_Lock;
use Easy_MCP_AI\Tools\Delete_Outcome;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Theme_Mods_Lock {

    const NAME = 'easy_mcp_ai_theme_mods_lock';

    const TTL = 30;

    const WAIT = 10;

    public static function hold( string $holder, $stylesheet, callable $writes ) {
        $lock = Option_Lock::acquire_waiting( self::NAME, self::TTL, self::WAIT, $holder );
        try {
            self::forget_cached();
            if ( get_option( 'stylesheet' ) !== $stylesheet ) {
                throw new \RuntimeException( 'The active theme changed while this call ran, so nothing was changed. Read the theme mods again and send the call again.' );
            }
            if ( null === Delete_Outcome::stored_theme_mods() ) {
                throw new \RuntimeException( 'A database error stopped the theme mods being read, so nothing was changed.' );
            }
            return $writes(
                static function () use ( &$lock, $holder ): void {
                    $renewed = Option_Lock::renew( self::NAME, $lock );
                    if ( '' === $renewed ) {
                        throw new \RuntimeException( Option_Lock::lost_cause( $holder, self::TTL ) . ', so it stopped. Earlier writes stay; read the theme mods again.' ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
                    }
                    $lock = $renewed;
                }
            );
        } finally {
            Option_Lock::release( self::NAME, $lock );
        }
    }

    private static function forget_cached(): void {
        wp_cache_delete( 'alloptions', 'options' );
        wp_cache_delete( 'notoptions', 'options' );
        wp_cache_delete( 'theme_mods_' . get_option( 'stylesheet' ), 'options' );
        $theme_name = get_option( 'current_theme' );
        if ( false === $theme_name ) {
            $theme_name = wp_get_theme()->get( 'Name' );
        }
        wp_cache_delete( 'mods_' . $theme_name, 'options' );
    }
}
