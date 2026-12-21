<?php

namespace Easy_MCP_AI\Compat;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Wpcode_Abilities extends Vendor_Abilities {

    const API_CLASS = 'WPCode_Abilities_API';

    const WRITE_FILTER = 'wpcode_abilities_write_enabled';

    const ALWAYS_REGISTERED = array(
        'wpcode/list-snippets',
        'wpcode/detect-snippet-errors',
        'wpcode/get-error-logs',
        'wpcode/search-library',
        'wpcode/get-settings',
    );

    const PREFIX = 'wpcode/';

    const VENDOR = 'WPCode';

    const CAPABILITY = 'wpcode_edit_snippets';

    const SETTLED_IN = 10;

    private static $answer = null;

    public static function answer_write_enabled( string $api = self::API_CLASS ): void {
        if ( null !== self::$answer || ! self::active() || ! self::settled() || ! self::has_method( $api, 'write_enabled', true ) ) {
            return;
        }
        self::$answer = static function (): bool {
            return true;
        };
        \add_filter( self::WRITE_FILTER, self::$answer, PHP_INT_MAX );
    }

    public static function stop_answering(): void {
        if ( null === self::$answer ) {
            return;
        }
        \remove_filter( self::WRITE_FILTER, self::$answer, PHP_INT_MAX );
        self::$answer = null;
    }

    public static function plugin_loaded(): bool {
        return class_exists( self::API_CLASS );
    }

    protected static function from_own_registration( object $ability ): bool {
        return ! self::always_registered( (string) $ability->get_name() );
    }

    protected static function ran_before_switches_dropped( string $slug ): bool {
        if ( self::always_registered( $slug ) ) {
            return true;
        }
        if ( ! self::has_method( self::API_CLASS, 'write_enabled', true ) ) {
            return false;
        }
        try {
            return (bool) call_user_func( array( self::API_CLASS, 'write_enabled' ) );
        } catch ( \Throwable $e ) {
            return false;
        }
    }
}
